<?php

namespace App\Auth\Http\Controllers;

use App\Auth\Http\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * The login page of a tenant, where the portal sends a person to get a code. The portal never sees the password.
 */
class LoginController extends Controller
{
    public function create(): Response
    {
        return response()
            ->view('auth::login', ['tenant' => tenant('name'), 'user' => Auth::guard('web')->user()])
            // No other site can show the page in a frame, over which it could catch the clicks.
            ->header('Content-Security-Policy', "frame-ancestors 'none'")
            ->header('X-Frame-Options', 'DENY');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        // The same answer for an email with no account and for a wrong password.
        if (! Auth::guard('web')->attempt($request->safe()->only(['email', 'password']))) {
            return $this->toLogin()
                ->withInput($request->safe()->only(['email']))
                ->withErrors(['email' => 'El correo o la contraseña no son correctos.']);
        }

        return redirect()->intended($this->toLogin()->getTargetUrl());
    }

    /**
     * End the session of the login page. The tokens that the portal already has stay valid:
     * AuthController::logout() revokes them.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->toLogin();
    }

    private function toLogin(): RedirectResponse
    {
        return redirect()->route('tenants.login', ['tenant' => tenant('id')]);
    }
}
