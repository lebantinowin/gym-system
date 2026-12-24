<?php

namespace App\Livewire;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdminCrm extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $leadId = null;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $source = '';
    public string $stage = 'new';
    public string $followUp = '';
    public string $memberEmail = '';
    public string $note = '';
    public string $search = '';
    public string $filter = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function editLead(int $id): void
    {
        Gate::authorize('access-admin');
        $lead = Lead::query()->with('member:id,email')->find($id);
        abort_unless($lead, 404);
        $this->clearForm();
        $this->leadId = $lead->id;
        $this->name = $lead->name;
        $this->email = $lead->email ?? '';
        $this->phone = $lead->phone ?? '';
        $this->source = $lead->source ?? '';
        $this->stage = $lead->stage;
        $this->followUp = $lead->follow_up_on?->toDateString() ?? '';
        $this->memberEmail = $lead->member?->email ?? '';
    }

    public function clearForm(): void
    {
        $this->reset('leadId', 'name', 'email', 'phone', 'source', 'stage', 'followUp', 'memberEmail', 'note');
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('access-admin');

        foreach (['name', 'email', 'phone', 'source', 'memberEmail', 'note'] as $field) {
            $this->$field = trim($this->$field);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:35'],
            'source' => ['nullable', 'string', 'max:80'],
            'stage' => ['required', Rule::in(array_keys(Lead::STAGES))],
            'followUp' => ['nullable', 'date_format:Y-m-d'],
            'memberEmail' => ['nullable', 'email', Rule::exists(User::class, 'email')->where('role', 'user')],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data): void {
            $lead = $this->leadId ? Lead::query()->lockForUpdate()->find($this->leadId) : new Lead(['created_by' => Auth::id()]);
            abort_unless($lead, 404);
            $oldStage = $lead->stage;
            $oldFollowUp = $lead->follow_up_on?->toDateString();
            $memberId = $data['memberEmail'] === '' ? null : User::query()->where('role', 'user')->where('email', $data['memberEmail'])->firstOrFail()->id;

            $lead->fill([
                'name' => $data['name'], 'email' => $data['email'] ?: null, 'phone' => $data['phone'] ?: null,
                'source' => $data['source'] ?: null, 'stage' => $data['stage'],
                'follow_up_on' => $data['followUp'] ?: null, 'member_id' => $memberId,
            ])->save();

            $events = [];
            if ($lead->wasRecentlyCreated) {
                $events[] = 'Lead added';
            } elseif ($oldStage !== $lead->stage) {
                $events[] = Lead::STAGES[$oldStage].' → '.Lead::STAGES[$lead->stage];
            }
            if ($oldFollowUp !== $lead->follow_up_on?->toDateString()) {
                $events[] = $lead->follow_up_on ? 'Follow-up set for '.$lead->follow_up_on->toDateString() : 'Follow-up cleared';
            }

            if ($events || $data['note'] !== '') {
                $lead->activities()->create([
                    'author_id' => Auth::id(), 'event' => $events ? implode(' · ', $events) : 'Contact note',
                    'note' => $data['note'] ?: null,
                ]);
            }
        }, attempts: 3);

        $this->note = '';
        $this->resetPage();
        session()->flash('crm-status', 'Lead saved.');
        if ($this->leadId === null) {
            $this->clearForm();
        }
    }

    public function render(): View
    {
        Gate::authorize('access-admin');
        $leads = Lead::query()->with('member:id,name')->latest('updated_at')->orderByDesc('id');
        $search = trim(mb_substr($this->search, 0, 120));
        if ($search !== '') {
            $leads->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')
                ->orWhereLike('email', '%'.$search.'%')->orWhereLike('phone', '%'.$search.'%'));
        }
        if ($this->filter === 'due') {
            $leads->whereNotIn('stage', ['won', 'lost'])->where('follow_up_on', '<=', today()->toDateString());
        } elseif (isset(Lead::STAGES[$this->filter])) {
            $leads->where('stage', $this->filter);
        }

        return view('livewire.admin-crm', [
            'leads' => $leads->simplePaginate(12),
            'stages' => Lead::STAGES,
            'counts' => Lead::query()->groupBy('stage')->selectRaw('stage, COUNT(*) as total')->pluck('total', 'stage'),
            'activity' => $this->leadId ? Lead::find($this->leadId)?->activities()->with('author:id,name')->latest('id')->limit(20)->get() : null,
        ])->layout('layouts.app');
    }
}
