<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Captcha;
use App\Services\Totp;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public static function captchaOk(Request $request): bool
    {
        return Captcha::passes($request->input('cf-turnstile-response'), $request->ip());
    }

    /* ---------- Login (+ 2-step for admins) ---------- */

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! self::captchaOk($request)) {
            return back()->withErrors(['email' => 'Please complete the security check.'])->onlyInput('email');
        }

        if (! Auth::validate($cred)) {
            ActivityLog::record('login_failed', 'Email: ' . $cred['email']);

            return back()->withErrors(['email' => 'Email or password is incorrect.'])->onlyInput('email');
        }

        $user = User::where('email', $cred['email'])->first();
        if (! $user->is_active) {
            return back()->withErrors(['email' => 'Your account is paused. Please contact support.'])->onlyInput('email');
        }

        // Second step for accounts with 2-step login turned on.
        if ($user->hasTwoFactor()) {
            $request->session()->put('2fa.user', $user->id);
            $request->session()->put('2fa.remember', $request->boolean('remember'));

            return redirect()->route('2fa.challenge');
        }

        return $this->finishLogin($request, $user, $request->boolean('remember'));
    }

    private function finishLogin(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('login', $user->role, $user->id);

        return redirect()->intended($user->homeRoute());
    }

    public function showChallenge(Request $request)
    {
        abort_unless($request->session()->has('2fa.user'), 404);

        return view('auth.two-factor-challenge');
    }

    public function challenge(Request $request)
    {
        $id = $request->session()->get('2fa.user');
        abort_unless($id, 404);
        $request->validate(['code' => 'required|string|max:32']);

        $key = '2fa|' . $id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many wrong codes. Wait a minute and try again.']);
        }

        $user = User::findOrFail($id);
        $input = trim($request->input('code'));
        $ok = Totp::verify($user->two_factor_secret, $input) || $user->useRecoveryCode($input);

        if (! $ok) {
            RateLimiter::hit($key, 60);
            ActivityLog::record('2fa_failed', null, $user->id);

            return back()->withErrors(['code' => 'That code is not correct. Use the 6-digit code from your authenticator app.']);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull('2fa.remember');
        $request->session()->forget('2fa.user');

        return $this->finishLogin($request, $user, $remember);
    }

    /* ---------- Buyer registration ---------- */

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'company' => 'required|string|max:150',
            'website' => 'nullable|url|max:200',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'country' => 'required|string|max:60',
            'state' => 'nullable|string|max:60',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'terms' => 'accepted',
            'company_url' => 'prohibited', // honeypot
        ]);
        unset($data['terms'], $data['company_url']);
        if (! self::captchaOk($request)) {
            return back()->withErrors(['email' => 'Please complete the security check.'])->withInput($request->except('password', 'password_confirmation'));
        }

        $user = User::create($data + ['role' => 'buyer', 'terms_accepted_at' => now(), 'terms_version' => \App\Support\Cms::termsVersion()]);
        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('register', 'buyer: ' . $data['company'], $user->id);

        if (config('importsetu.require_email_verification')) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice');
        }

        return redirect()->route('dashboard')->with('ok', 'Welcome! Post your first sourcing request to get factory quotes.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /* ---------- Email verification ---------- */

    public function verifyNotice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->homeRoute());
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        ActivityLog::record('email_verified');

        return redirect($request->user()->homeRoute())->with('ok', 'Email confirmed. Your account is ready.');
    }

    public function resendVerification(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('ok', 'A new confirmation link has been sent to ' . $request->user()->email . '.');
    }

    /* ---------- Forgot / reset password ---------- */

    public function showForgot()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        if (! self::captchaOk($request)) {
            return back()->withErrors(['email' => 'Please complete the security check.']);
        }
        Password::sendResetLink($request->only('email'));
        ActivityLog::record('password_reset_requested', 'Email: ' . $request->email);

        // Same message whether or not the email exists, so nobody can test which emails are registered.
        return back()->with('ok', 'If that email is registered, a reset link is on its way. It works for 60 minutes.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'must_change_password' => false])->save();
            event(new PasswordReset($user));
            ActivityLog::record('password_reset', null, $user->id);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Password changed. Log in with your new password.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired. Request a new one.']);
    }
}
