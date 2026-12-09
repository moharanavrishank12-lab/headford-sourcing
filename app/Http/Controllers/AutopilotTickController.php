<?php

namespace App\Http\Controllers;

use App\Support\Autopilot;
use Illuminate\Http\Request;

/** Called every 15 minutes (GitHub schedule or server cron). Secret derived from APP_KEY. */
class AutopilotTickController extends Controller
{
    public static function token(): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return hash_hmac('sha256', 'headford-autopilot-tick', $key);
    }

    public function __invoke(Request $request)
    {
        abort_unless(hash_equals(self::token(), (string) $request->header('X-Autopilot-Token')), 404);

        return response()->json(['ok' => true, 'ran' => (object) Autopilot::tick()]);
    }
}
