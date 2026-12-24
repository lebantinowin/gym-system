<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\BcryptPassword;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminMemberController
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('access-admin');

        $data = $request->validateWithBag('newMember', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::min(12), new BcryptPassword],
        ]);

        try {
            User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email is already in use.'])->errorBag('newMember');
        }

        return redirect()->route('admin.members')->with('member-status', 'Member account created.');
    }
}
