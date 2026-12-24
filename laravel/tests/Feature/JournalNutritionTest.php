<?php

namespace Tests\Feature;

use App\Livewire\MemberJournal;
use App\Livewire\MemberNutrition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Livewire\Livewire;

class JournalNutritionTest extends TestCase
{
    use RefreshDatabase;

    public function test_journal_updates_a_daily_entry_and_preserves_its_status(): void
    {
        $member = $this->member('journal@example.test');
        $date = today()->subDays(2)->toDateString();

        $this->actingAs($member)->get('/journal')->assertOk();

        $journal = Livewire::test(MemberJournal::class)
            ->set('date', $date)
            ->set('weight', '68.45')
            ->set('notes', 'First entry')
            ->call('save')->assertHasNoErrors()->assertSee('First entry');

        $entry = $member->journalEntries()->sole();
        $journal->call('setStarred', $entry->id, true)
            ->call('setArchived', $entry->id, true)
            ->assertDontSee('First entry')
            ->set('filter', 'archived')
            ->call('editEntry', $entry->id)
            ->assertSet('weight', '68.45')
            ->set('notes', 'Revised entry')
            ->call('save')->assertSee('Revised entry');

        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseHas('journal_entries', [
            'user_id' => $member->id, 'date' => $date, 'notes' => 'Revised entry', 'starred' => 1, 'archived' => 1,
        ]);

        $journal->call('setArchived', $entry->id, false)
            ->set('filter', 'starred')->assertSee('Revised entry')
            ->call('deleteEntry', $entry->id)->assertDontSee('Revised entry');
        $this->assertDatabaseMissing('journal_entries', ['id' => $entry->id]);
    }

    public function test_meals_and_totals_are_scoped_to_the_selected_day_and_member(): void
    {
        $member = $this->member('nutrition@example.test');
        $other = $this->member('other@example.test');
        $private = $other->nutritionLogs()->create([
            'date' => today(), 'meal_type' => 'lunch', 'food_item' => 'Private meal', 'calories' => 900,
        ]);
        $member->nutritionLogs()->create([
            'date' => today()->subDay(), 'meal_type' => 'dinner', 'food_item' => 'Yesterday dinner', 'calories' => 650,
        ]);

        $this->actingAs($member)->get('/nutrition')->assertOk()->assertDontSee('Private meal');

        $nutrition = Livewire::test(MemberNutrition::class)
            ->set('food', 'Oatmeal')->set('calories', '-1')
            ->call('logMeal')->assertHasErrors(['calories'])
            ->set('calories', '220')->set('protein', '11.50')->set('fat', '0')
            ->call('logMeal')->assertHasNoErrors()->assertSee('Oatmeal')->assertSee('11.5 g')
            ->assertDontSee('Private meal')->assertDontSee('Yesterday dinner');

        $own = $member->nutritionLogs()->where('date', today()->toDateString())->sole();
        $this->assertSame('0.00', $own->fat);

        Livewire::test(MemberNutrition::class)->call('deleteMeal', $private->id)->assertStatus(404);
        $nutrition->call('deleteMeal', $own->id)->assertDontSee('Oatmeal')
            ->set('date', today()->subDay()->toDateString())->assertSee('Yesterday dinner');
    }

    public function test_private_journal_entries_cannot_be_read_or_modified_by_another_member(): void
    {
        $member = $this->member('member@example.test');
        $other = $this->member('other@example.test');
        $entry = $other->journalEntries()->create(['date' => today(), 'mood' => '😊', 'notes' => 'Private journal']);

        $this->actingAs($member)->get('/journal')->assertOk()->assertDontSee('Private journal');

        Livewire::test(MemberJournal::class)->call('editEntry', $entry->id)->assertStatus(404);
        Livewire::test(MemberJournal::class)->call('setStarred', $entry->id, true)->assertStatus(404);
        Livewire::test(MemberJournal::class)->call('setArchived', $entry->id, true)->assertStatus(404);
        Livewire::test(MemberJournal::class)->call('deleteEntry', $entry->id)->assertStatus(404);
        $this->assertDatabaseHas('journal_entries', ['id' => $entry->id, 'starred' => 0, 'archived' => 0]);
    }

    private function member(string $email): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'test-password']);
    }
}
