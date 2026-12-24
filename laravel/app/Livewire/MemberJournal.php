<?php

namespace App\Livewire;

use App\Models\JournalEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MemberJournal extends Component
{
    use WithPagination;

    private const MOODS = ['😊' => 'Good', '😁' => 'Great', '😐' => 'Okay', '😠' => 'Frustrated'];
    private const FILTERS = ['active' => 'Active', 'starred' => 'Starred', 'archived' => 'Archived'];

    public string $filter = 'active';
    public string $date = '';
    public string $mood = '😊';
    public ?string $weight = null;
    public ?string $chest = null;
    public ?string $waist = null;
    public ?string $hips = null;
    public ?string $notes = null;

    public function mount(): void
    {
        $this->date = today()->toDateString();
        $this->loadDate();
    }

    public function updatedDate(): void
    {
        $this->loadDate();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        $measurement = ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,999.99'];
        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'mood' => ['required', Rule::in(array_keys(self::MOODS))],
            'weight' => $measurement,
            'chest' => $measurement,
            'waist' => $measurement,
            'hips' => $measurement,
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        foreach (['weight', 'chest', 'waist', 'hips', 'notes'] as $field) {
            $data[$field] = filled($data[$field]) ? trim($data[$field]) : null;
        }

        $data['user_id'] = Auth::id();
        JournalEntry::upsert([$data], ['user_id', 'date'], ['mood', 'weight', 'chest', 'waist', 'hips', 'notes']);

        $this->resetPage();
        session()->flash('journal-status', 'Journal entry saved.');
    }

    public function editEntry(int $id): void
    {
        $entry = $this->findEntry($id);
        $this->date = $entry->date->toDateString();
        $this->loadDate();
    }

    public function setStarred(int $id, bool $starred): void
    {
        $entry = $this->findEntry($id);
        $entry->starred = $starred;
        $entry->save();
        $this->resetPage();
    }

    public function setArchived(int $id, bool $archived): void
    {
        $entry = $this->findEntry($id);
        $entry->archived = $archived;
        $entry->save();
        $this->resetPage();
    }

    public function deleteEntry(int $id): void
    {
        $entry = $this->findEntry($id);
        $entry->delete();

        if ($entry->date->toDateString() === $this->date) {
            $this->loadDate();
        }

        $this->resetPage();
        session()->flash('journal-status', 'Journal entry deleted.');
    }

    public function render(): View
    {
        $query = Auth::user()->journalEntries()->where('archived', $this->filter === 'archived');

        if ($this->filter === 'starred') {
            $query->where('starred', true);
        }

        return view('livewire.member-journal', [
            'moods' => self::MOODS,
            'filters' => self::FILTERS,
            'entries' => $query->orderByDesc('date')->simplePaginate(10),
        ])->layout('layouts.app');
    }

    private function findEntry(int $id): JournalEntry
    {
        $entry = Auth::user()->journalEntries()->find($id);
        abort_unless($entry, 404);

        return $entry;
    }

    private function loadDate(): void
    {
        $this->resetValidation();
        $entry = null;

        if (validator(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()) {
            $entry = Auth::user()->journalEntries()->where('date', $this->date)->first();
        }

        $this->mood = isset(self::MOODS[$entry?->mood]) ? $entry->mood : array_key_first(self::MOODS);
        $this->weight = $entry?->weight;
        $this->chest = $entry?->chest;
        $this->waist = $entry?->waist;
        $this->hips = $entry?->hips;
        $this->notes = $entry?->notes;
    }
}
