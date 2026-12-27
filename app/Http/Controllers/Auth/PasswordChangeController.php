<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function show(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $this->security->updatePassword($request->user(), $request->string('password')->toString(), $request);

        return redirect()->route('foundation.design-system')
            ->with('success', 'Your password has been updated securely.');
    }
}
