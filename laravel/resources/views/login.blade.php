<x-layouts.app>
    <section class="panel login">
        <h1>Sign in</h1>
        <form method="post" action="{{ route('login') }}" class="fields">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
            </label>
            @error('email') <p class="error" role="alert">{{ $message }}</p> @enderror
            <label>Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            @error('password') <p class="error" role="alert">{{ $message }}</p> @enderror
            <button type="submit">Sign in</button>
        </form>
    </section>
</x-layouts.app>
