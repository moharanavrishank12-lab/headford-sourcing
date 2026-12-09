<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TwoFactorController extends Controller
{
    public function setup(Request $request)
    {
        $user = $request->user();
        if ($user->hasTwoFactor()) {
            return view('admin.two-factor', ['enabled' => true, 'codes' => session('recovery_codes')]);
        }

        // Keep the same unconfirmed secret across page reloads.
        $secret = $request->session()->get('2fa.setup_secret') ?: Totp::generateSecret();
        $request->session()->put('2fa.setup_secret', $secret);

        return view('admin.two-factor', [
            'enabled' => false,
            'secret' => $secret,
            'uri' => Totp::uri($secret, $user->email, Setting::get('site_name') ?: 'HeadFord Sourcing'),
        ]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|string|max:10']);
        $secret = $request->session()->get('2fa.setup_secret');
        if (! $secret || ! Totp::verify($secret, $request->code)) {
            return back()->withErrors(['code' => 'That code did not match. Check the time on your phone and try the newest code.']);
        }

        $codes = collect(range(1, 8))->map(fn () => strtoupper(Str::random(5) . '-' . Str::random(5)))->all();
        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();
        $request->session()->forget('2fa.setup_secret');
        ActivityLog::record('2fa_enabled');

        return redirect()->route('admin.2fa.setup')->with('recovery_codes', $codes)->with('ok', '2-step login is on. Save your backup codes now.');
    }

    public function regenerateCodes(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $codes = collect(range(1, 8))->map(fn () => strtoupper(Str::random(5) . '-' . Str::random(5)))->all();
        $request->user()->forceFill(['two_factor_recovery_codes' => $codes])->save();
        ActivityLog::record('2fa_codes_regenerated');

        return redirect()->route('admin.2fa.setup')->with('recovery_codes', $codes)->with('ok', 'New backup codes created. The old ones no longer work.');
    }
}
