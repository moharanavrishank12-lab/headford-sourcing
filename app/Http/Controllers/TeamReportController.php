<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Read-only daily numbers for the AI teams (Support, Sales, Finance, Field, Tech, Marketing).
 * Locked by TEAM_REPORT_TOKEN in .env; when that is empty the address does not exist (404).
 * Gives counts, order numbers and statuses only: no emails, phone numbers, names or bank details.
 */
class TeamReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $token = (string) config('importsetu.team_report_token');
        abort_if($token === '' || strlen($token) < 32, 404);
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 404);

        $day = $request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date)
            ? Carbon::parse($request->date, 'UTC') : now('UTC');

        return response()->json(\App\Support\OpsNumbers::for($day));
    }
}
