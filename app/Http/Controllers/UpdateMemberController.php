<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UpdateMemberController extends Controller
{
    public function __invoke(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->role === 'user', 404);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email,'.$member->id,
            'fitness_goal' => 'nullable|string|max:255',
            'weight' => 'nullable|numeric|min:1|max:999',
            'height' => 'nullable|numeric|min:1|max:999',
            'gender' => 'nullable|in:male,female,other',
            'birth_date' => 'nullable|date|before_or_equal:today',
            'membership_status' => 'required|in:member,non_member',
            'profile_picture' => 'nullable|image|max:2048',
        ]);

        // A failed upload or save must leave the previous picture available.
        unset($data['profile_picture']);
        if ($request->hasFile('profile_picture')) {
            $path = $request->file('profile_picture')->store('profile_pictures', 'public');
            if (! $path) {
                throw ValidationException::withMessages(['profile_picture' => 'Unable to save the photo.']);
            }
            $data['profile_picture'] = $path;
        }

        $member->update($data);

        return redirect()->route('members')->with('success', 'Member updated successfully.');
    }
}
