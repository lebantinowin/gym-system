<?php

namespace Tests\Feature;

use App\Livewire\MemberProfile;
use App\Livewire\MemberWorkouts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

class MemberToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_update_profile_and_cannot_claim_another_members_email(): void
    {
        $user = User::create(['name' => 'Member', 'email' => 'member@example.test', 'password' => 'current-password']);
        User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'current-password']);

        $this->get('/profile')->assertRedirect('/login');
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Personal details');

        Livewire::test(MemberProfile::class)
            ->set('email', 'other@example.test')
            ->call('save')
            ->assertHasErrors(['email' => 'unique'])
            ->set('email', 'updated@example.test')
            ->set('name', 'Updated Member')
            ->set('goal', 'Train regularly')
            ->set('weight', '68.45')
            ->set('height', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Member',
            'email' => 'updated@example.test',
            'fitness_goal' => 'Train regularly',
            'weight' => 68.45,
            'height' => null,
            'role' => 'user',
        ]);
    }

    public function test_password_change_requires_the_current_password_and_keeps_the_current_session(): void
    {
        $user = User::create(['name' => 'Member', 'email' => 'member@example.test', 'password' => 'current-password']);
        $form = ['password' => 'new-strong-password', 'password_confirmation' => 'new-strong-password'];

        $this->actingAs($user)->from('/profile')->put('/profile/password', $form + ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('changePassword', ['current_password']);
        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));

        $this->put('/profile/password', $form + ['current_password' => 'current-password'])
            ->assertRedirect('/profile')->assertSessionHas('password-status');
        $this->assertTrue(Hash::check('new-strong-password', $user->fresh()->password));
        $this->get('/profile')->assertOk();
    }

    public function test_workout_validation_and_mutations_are_scoped_to_the_signed_in_member(): void
    {
        $user = User::create(['name' => 'Member', 'email' => 'member@example.test', 'password' => 'current-password']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'current-password']);
        $private = $other->workouts()->create([
            'date' => today(), 'type' => 'Yoga', 'duration' => 45, 'notes' => 'Private session',
        ]);

        $this->actingAs($user)->get('/workouts')->assertOk()->assertDontSee('Private session');

        Livewire::test(MemberWorkouts::class)
            ->set('type', 'Cardio')
            ->set('duration', '0')
            ->call('logWorkout')->assertHasErrors(['duration'])
            ->set('duration', '20')
            ->set('calories', '')
            ->set('mood', '😁')
            ->set('notes', 'Morning session')
            ->call('logWorkout')->assertHasNoErrors()->assertSee('Morning session');

        $own = $user->workouts()->sole();
        $this->assertNull($own->calories_burned);
        $this->assertSame(20, $own->duration);

        Livewire::test(MemberWorkouts::class)->call('deleteWorkout', $private->id)->assertStatus(404);
        $this->assertDatabaseHas('workouts', ['id' => $private->id]);

        Livewire::test(MemberWorkouts::class)->call('deleteWorkout', $own->id)->assertDontSee('Morning session');
        $this->assertDatabaseMissing('workouts', ['id' => $own->id]);
    }
}
