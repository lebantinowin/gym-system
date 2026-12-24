<?php

use App\Models\User;
use App\Rules\BcryptPassword;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('gym:create-user {--admin : Give the user administrator access}', function (): int {
    $fields = [
        'name' => trim((string) $this->ask('Name')),
        'email' => trim((string) $this->ask('Email')),
        'password' => $this->secret('Password'),
    ];

    $validator = Validator::make($fields, [
        'name' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:255', 'unique:users'],
        'password' => ['bail', 'required', 'string', Password::min(12), new BcryptPassword],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = new User($validator->validated());
    $user->role = $this->option('admin') ? 'admin' : 'user';
    $user->save();

    $this->info('Account created.');

    return 0;
});
