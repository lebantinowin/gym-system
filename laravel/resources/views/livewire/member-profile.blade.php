<section>
    <div class="page-heading"><h1>Profile</h1></div>

    <div class="profile-grid">
        <section class="panel">
            <h2>Personal details</h2>
            @if (session('profile-status'))
                <p class="status" role="status">{{ session('profile-status') }}</p>
            @endif
            <form wire:submit="save" class="fields">
                <label>Name
                    <input wire:model="name" autocomplete="name" maxlength="100" required>
                    @error('name') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Email
                    <input type="email" wire:model="email" autocomplete="email" maxlength="255" required>
                    @error('email') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Fitness goal
                    <textarea wire:model="goal" rows="3" maxlength="2000"></textarea>
                    @error('goal') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <div class="field-row">
                    <label>Weight (kg)
                        <input type="number" wire:model="weight" min="0.01" max="999.99" step="0.01">
                        @error('weight') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Height (cm)
                        <input type="number" wire:model="height" min="0.01" max="999.99" step="0.01">
                        @error('height') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                </div>
                <button type="submit">Save profile</button>
            </form>
        </section>

        <section class="panel">
            <h2>Change password</h2>
            @if (session('password-status'))
                <p class="status" role="status">{{ session('password-status') }}</p>
            @endif
            <form method="post" action="{{ route('profile.password') }}" class="fields">
                @csrf
                @method('PUT')
                <label>Current password
                    <input type="password" name="current_password" autocomplete="current-password" required>
                    @error('current_password', 'changePassword') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>New password
                    <input type="password" name="password" autocomplete="new-password" minlength="12" required>
                    @error('password', 'changePassword') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Confirm new password
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                </label>
                <button type="submit">Update password</button>
            </form>
        </section>
    </div>
</section>
