<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdminMembers extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filter = 'all';

    #[Locked]
    public ?int $selectedId = null;

    public string $name = '';
    public string $email = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function editMember(int $id): void
    {
        Gate::authorize('access-admin');
        $member = User::query()->find($id);
        abort_unless($member, 404);

        $this->resetValidation();
        $this->selectedId = $member->id;
        $this->name = $member->name;
        $this->email = $member->email;
    }

    public function cancelEdit(): void
    {
        $this->reset('selectedId', 'name', 'email');
        $this->resetValidation();
    }

    public function saveMember(): void
    {
        Gate::authorize('access-admin');
        abort_if($this->selectedId === null, 404);
        $this->name = trim($this->name);
        $this->email = trim($this->email);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($this->selectedId)],
        ]);

        try {
            $this->updateAccount($this->selectedId, static fn (User $user) => $user->fill($data));
        } catch (UniqueConstraintViolationException) {
            $this->addError('email', 'This email is already in use.');

            return;
        }

        $this->cancelEdit();
        session()->flash('member-status', 'Account details updated.');
    }

    public function setRole(int $id, string $role): void
    {
        Gate::authorize('access-admin');
        abort_if($id === Auth::id(), 403);
        validator(['role' => $role], ['role' => ['required', Rule::in(['user', 'admin'])]])->validate();

        $this->updateAccount($id, static function (User $user) use ($role): void {
            if ($user->disabled_at !== null) {
                throw ValidationException::withMessages(['account' => 'Restore this account before changing its role.']);
            }

            $user->role = $role;
        });

        $this->resetPage();
        session()->flash('member-status', 'Account role updated.');
    }

    public function setDisabled(int $id, bool $disabled): void
    {
        Gate::authorize('access-admin');
        abort_if($id === Auth::id(), 403);

        $this->updateAccount($id, static function (User $user) use ($disabled): void {
            if ($disabled && $user->disabled_at === null) {
                $user->disabled_at = now();
                $user->access_version++;
            } elseif (! $disabled) {
                $user->disabled_at = null;
            }
        });

        $this->resetPage();
        session()->flash('member-status', $disabled ? 'Account deactivated.' : 'Account restored.');
    }

    public function render(): View
    {
        Gate::authorize('access-admin');

        $search = trim(mb_substr($this->search, 0, 100));
        $users = User::query()->orderBy('name')->orderBy('id');

        if ($search !== '') {
            $users->where(function ($query) use ($search): void {
                $query->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%');
            });
        }

        match ($this->filter) {
            'members' => $users->where('role', 'user')->whereNull('disabled_at'),
            'admins' => $users->where('role', 'admin')->whereNull('disabled_at'),
            'disabled' => $users->whereNotNull('disabled_at'),
            default => null,
        };

        return view('livewire.admin-members', [
            'accounts' => $users->simplePaginate(15),
            'adminId' => Auth::id(),
        ])->layout('layouts.app');
    }

    private function updateAccount(int $id, callable $change): void
    {
        $adminId = Auth::id();

        DB::transaction(static function () use ($adminId, $id, $change): void {
            $users = User::query()->whereKey([$adminId, $id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($users->get($adminId)?->isAdmin(), 403);

            $user = $users->get($id);
            abort_unless($user, 404);

            $change($user);
            $user->save();
        }, attempts: 3);
    }
}
