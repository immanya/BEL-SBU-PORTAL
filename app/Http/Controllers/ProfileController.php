<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function show(Request $request): View
    {
        $user = $request->user()->load(['role:id,slug,name', 'sbu:id,code,name', 'department:id,code,name', 'manager:id,employee_id,name']);

        return view('profile.show', [
            'user' => $user,
            'minPasswordLength' => (int) config('bel.security.password_min_length', 10),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'designation' => ['nullable', 'string', 'max:120'],
            'phone_ext' => ['nullable', 'string', 'max:30'],
        ]);

        $old = $user->only(['name', 'email', 'designation', 'phone_ext']);
        $user->update([
            'name' => trim($validated['name']),
            'email' => ! empty($validated['email']) ? trim($validated['email']) : null,
            'designation' => ! empty($validated['designation']) ? trim($validated['designation']) : null,
            'phone_ext' => ! empty($validated['phone_ext']) ? trim($validated['phone_ext']) : null,
        ]);

        $this->security->log(
            $user->id, $user->sbu_id, 'profile_updated', User::class, $user->id,
            "Updated profile details for {$user->employee_id}.",
            $old, $user->only(array_keys($old)), $request
        );

        return back()->with('success', 'Profile details updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $minLen = (int) config('bel.security.password_min_length', 10);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min($minLen)->mixedCase()->numbers()->symbols()],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $this->security->updatePassword($user, $validated['password'], $request);

        return back()->with('success', 'Password changed successfully.');
    }
}
