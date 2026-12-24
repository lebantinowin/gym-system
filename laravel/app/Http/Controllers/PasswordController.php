<?php

namespace App\Http\Controllers;

use App\Rules\BcryptPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('changePassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'bail', 'required', 'string', 'confirmed', Password::min(12), new BcryptPassword,
            ],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return redirect()->route('profile')->with('password-status', 'Password updated.');
    }
}
