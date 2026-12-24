<section>
    <div class="page-heading"><h1>Members</h1></div>
    @if (session('member-status'))
        <p class="status" role="status">{{ session('member-status') }}</p>
    @endif
    @error('account') <p class="error" role="alert">{{ $message }}</p> @enderror
    @error('role') <p class="error" role="alert">{{ $message }}</p> @enderror

    <div class="workout-grid">
        @if ($selectedId !== null)
            <section class="panel" wire:key="account-edit-{{ $selectedId }}">
                <h2>Edit account</h2>
                <form wire:submit="saveMember" class="fields">
                    <label>Name
                        <input wire:model="name" autocomplete="name" maxlength="100" required>
                        @error('name') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Email
                        <input type="email" wire:model="email" autocomplete="email" maxlength="255" required>
                        @error('email') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <div class="entry-actions">
                        <button type="submit">Save changes</button>
                        <button type="button" class="secondary" wire:click="cancelEdit">Cancel</button>
                    </div>
                </form>
            </section>
        @else
            <section class="panel" wire:key="account-create">
                <h2>Create member</h2>
                <form method="post" action="{{ route('admin.members.store') }}" class="fields">
                    @csrf
                    <label>Name
                        <input name="name" value="{{ old('name') }}" autocomplete="off" maxlength="100" required>
                        @error('name', 'newMember') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" autocomplete="off" maxlength="255" required>
                        @error('email', 'newMember') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Initial password
                        <input type="password" name="password" autocomplete="new-password" minlength="12" required>
                        @error('password', 'newMember') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Confirm password
                        <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                    </label>
                    <button type="submit">Create member</button>
                </form>
            </section>
        @endif

        <section class="panel table-wrap">
            <div class="page-heading">
                <h2>Account directory</h2>
            </div>
            <div class="field-row">
                <label>Search
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Name or email" maxlength="100">
                </label>
                <label>Show
                    <select wire:model.live="filter">
                        <option value="all">All accounts</option>
                        <option value="members">Active members</option>
                        <option value="admins">Active admins</option>
                        <option value="disabled">Deactivated</option>
                    </select>
                </label>
            </div>

            <table>
                <thead><tr><th scope="col">Account</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr wire:key="account-{{ $account->id }}">
                            <td><strong>{{ $account->name }}</strong><br><span>{{ $account->email }}</span></td>
                            <td>{{ $account->role === 'admin' ? 'Admin' : 'Member' }}</td>
                            <td>{{ $account->disabled_at ? 'Deactivated' : 'Active' }}</td>
                            <td>
                                <div class="entry-actions">
                                    <button class="secondary" type="button" wire:click="editMember({{ $account->id }})">Edit</button>
                                    @if ($account->id !== $adminId)
                                        @if ($account->disabled_at)
                                            <button class="secondary" type="button" wire:click="setDisabled({{ $account->id }}, false)">Restore</button>
                                        @else
                                            <button class="secondary" type="button"
                                                wire:click="setRole({{ $account->id }}, '{{ $account->role === 'admin' ? 'user' : 'admin' }}')"
                                                wire:confirm="Change this account’s permissions?">{{ $account->role === 'admin' ? 'Demote' : 'Promote' }}</button>
                                            <button class="secondary" type="button"
                                                wire:click="setDisabled({{ $account->id }}, true)"
                                                wire:confirm="Deactivate this account?">Deactivate</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No accounts match this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $accounts->links('components.pagination') }}
        </section>
    </div>
</section>
