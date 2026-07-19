<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SetOrUpdatePassword;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    /**
     * Update the user's password. If the user has no password yet
     * (Google-only account), the current password is not required.
     */
    public function update(Request $request, SetOrUpdatePassword $setOrUpdatePassword): RedirectResponse
    {
        $rules = [
            'password' => ['required', Password::defaults(), 'confirmed'],
        ];

        if ($request->user()->password !== null) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validateWithBag('updatePassword', $rules);

        try {
            $setOrUpdatePassword->execute(
                $request->user(),
                $validated['password'],
                $validated['current_password'] ?? null,
            );
        } catch (ValidationException $e) {
            throw $e->errorBag('updatePassword');
        }

        return back()->with('status', 'password-updated');
    }
}
