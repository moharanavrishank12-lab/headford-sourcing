<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Enquiry;
use App\Models\OpsRun;
use App\Models\Order;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Setting;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Autopilot: the fixed, rule-based daily work of every team, done by the website itself
 * (no AI needed). A "tick" every 15 minutes (GitHub schedule or a server cron) runs whatever is due.
 * Times are India time. Each job can be switched off in Admin > Autopilot.
 */
class Autopilot
{
    public const TZ = 'Asia/Kolkata';

    // key => [team, what it does, when]
    public const JOBS = [
        'health' => ['Tech', 'Checks database, storage, disk space and errors. Emails an alert when something is wrong.', 'every hour'],
        'factory_nudges' => ['Support / Factory Scout', 'Day 3 and day 7 reminder to newly registered factories that have not added products yet.', 'daily 11:00'],
        'ceo_report' => ['CEO', "Daily report: every team's numbers and the list of things waiting for you.", 'daily 21:00'],
        'cleanup' => ['Tech', 'Deletes old autopilot logs, sessions and one-time notices so the server stays fast.', 'daily 03:30'],
    ];

    public static function enabled(string $job): bool
    {
        return Setting::get('autopilot_enabled') !== '0' && Setting::get('autopilot_off_' . $job) !== '1';
    }

    /** Runs every job that is due now. Returns what ran. */
    public static function tick(?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->setTimezone(self::TZ);
        $ran = [];
        foreach (array_keys(self::JOBS) as $job) {
            if (self::enabled($job) && self::isDue($job, $now)) {
                $ran[$job] = self::run($job, $now)->status;
            }
        }
        Setting::put('autopilot_last_tick', $now->toDateTimeString());

        return $ran;
    }

    public static function isDue(string $job, Carbon $now): bool
    {
        $when = self::JOBS[$job][2];
        $last = OpsRun::where('job', $job)->latest('id')->first();
        if ($when === 'every hour') {
            return ! $last || $last->created_at->lte($now->copy()->subMinutes(55));
        }
        [$h, $m] = array_map('intval', explode(':', substr($when, 6)));
        if ($now->lt($now->copy()->setTime($h, $m))) {
            return false;
        }

        return ! OpsRun::where('job', $job)->whereDate('run_date', $now->toDateString())->exists();
    }

    public static function run(string $job, ?Carbon $now = null): OpsRun
    {
        $now = ($now ?? now())->copy()->setTimezone(self::TZ);
        try {
            [$status, $headline, $data] = match ($job) {
                'health' => self::health($now),
                'factory_nudges' => self::factoryNudges($now),
                'ceo_report' => self::ceoReport($now),
                'cleanup' => self::cleanup($now),
            };
        } catch (\Throwable $e) {
            Log::error("Autopilot {$job} failed: " . $e->getMessage());
            [$status, $headline, $data] = ['failed', 'Failed: ' . mb_substr($e->getMessage(), 0, 200), null];
        }

        return OpsRun::create(['job' => $job, 'run_date' => $now->toDateString(), 'status' => $status, 'headline' => mb_substr($headline, 0, 255), 'data' => $data]);
    }

    public static function reportEmail(): ?string
    {
        $to = trim((string) (Setting::get('ops_report_email') ?: Setting::get('support_email')));

        return filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : null;
    }

    // Sends a message only once per key (e.g. "nudge3:supplier:12"). Returns false if it was already sent.
    public static function once(string $key, callable $send): bool
    {
        if (DB::table('ops_notices')->where('key', $key)->exists()) {
            return false;
        }
        $send();
        DB::table('ops_notices')->insert(['key' => mb_substr($key, 0, 150), 'sent_at' => now()]);

        return true;
    }

    /* ---------------- Jobs ---------------- */

    private static function health(Carbon $now): array
    {
        $problems = [];
        try {
            DB::select('select 1');
        } catch (\Throwable $e) {
            $problems[] = 'Database not answering';
        }
        foreach (['storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'public/uploads'] as $d) {
            if (! is_writable(base_path($d))) {
                $problems[] = "Folder not writable: {$d}";
            }
        }
        $free = @disk_free_space(base_path());
        if ($free !== false && $free < 1_000_000_000) {
            $problems[] = 'Less than 1 GB disk space left (' . round($free / 1e9, 2) . ' GB)';
        }
        $errors = OpsNumbers::errorsToday(now('UTC'));
        if ($errors >= 10) {
            $problems[] = "{$errors} errors in the log today";
        }
        if ($problems && ($to = self::reportEmail())) {
            self::once('health:' . $now->toDateString() . ':' . md5(implode('|', $problems)), fn () => Mail::raw(
                "Autopilot health check found a problem on " . config('app.url') . ":\n\n- " . implode("\n- ", $problems) . "\n\nTech team: please check today.",
                fn ($m) => $m->to($to)->subject('[Alert] ' . Setting::get('site_name') . ': ' . $problems[0])
            ));
        }

        return [$problems ? 'alert' : 'ok', $problems ? implode('; ', $problems) : 'All good', ['problems' => $problems, 'errors_today' => $errors, 'disk_free_gb' => $free !== false ? round($free / 1e9, 1) : null]];
    }

    private static function factoryNudges(Carbon $now): array
    {
        $sent = 0;
        $candidates = Supplier::where('approval', 'pending')->where('created_at', '<=', now()->subDays(3))->where('created_at', '>=', now()->subDays(30))
            ->withCount('products')->with('users')->get()->where('products_count', 0);
        foreach ($candidates as $s) {
            $days = (int) $s->created_at->diffInDays(now());
            $step = $days >= 7 ? 7 : 3;
            foreach ($s->users->where('is_active', true) as $u) {
                $ok = self::once("nudge{$step}:supplier:{$s->id}", fn () => Mail::raw(
                    Cms::t('email.factory_nudge_line') . "\n\n" . route('vendor.products') . "\n\n" . Cms::t('email.signature'),
                    fn ($m) => $m->to($u->email)->subject(Cms::t('email.factory_nudge_subject'))
                ));
                $sent += $ok ? 1 : 0;
                break; // one person per factory
            }
        }

        return ['ok', "{$sent} reminder(s) sent to new factories", ['sent' => $sent, 'checked' => $candidates->count()]];
    }

    private static function ceoReport(Carbon $now): array
    {
        $n = OpsNumbers::for(now('UTC'));
        $todo = array_filter([
            'Buyer requests waiting for your review' => Rfq::where('status', 'new')->count(),
            'Factory quotes waiting for your check' => Quote::where('status', 'pending_review')->count(),
            'Factories waiting for your approval' => Supplier::where('approval', 'pending')->count(),
            'Contact enquiries not handled' => Enquiry::where('is_handled', false)->count(),
            'Orders with weekly update overdue' => count($n['operations']['orders_weekly_update_overdue']),
            'Orders with our fee not fully paid' => count($n['finance']['orders_fee_unpaid']),
            'Orders waiting for inspection' => count($n['field']['orders_waiting_inspection']),
            'Errors in the log today' => $n['tech']['errors_today'] ?? $n['tech']['errors_logged_today'],
        ]);
        $health = OpsRun::where('job', 'health')->latest('id')->first();
        $data = ['numbers' => $n, 'todo' => $todo, 'health' => $health?->headline];
        $headline = $todo ? count($todo) . ' thing(s) need you: ' . implode(', ', array_map(fn ($k, $v) => "{$v} {$k}", array_keys($todo), $todo)) : 'Nothing waiting for you today';

        if ($to = self::reportEmail()) {
            Mail::send('emails.ceo-report', ['d' => $data, 'date' => $now, 'site' => Setting::get('site_name')], fn ($m) => $m->to($to)
                ->subject(Setting::get('site_name') . ' daily report ' . $now->format('d M') . ($todo ? ' - ' . count($todo) . ' to do' : ' - all clear')));
        }
        ActivityLog::record('autopilot_report', $headline);

        return [$todo ? 'alert' : 'ok', $headline, $data];
    }

    private static function cleanup(Carbon $now): array
    {
        $runs = OpsRun::where('created_at', '<', now()->subDays(120))->delete();
        $notices = DB::table('ops_notices')->where('sent_at', '<', now()->subDays(120))->delete();
        $sessions = 0;
        foreach (glob(storage_path('framework/sessions/*')) ?: [] as $f) {
            if (is_file($f) && basename($f) !== '.gitignore' && filemtime($f) < time() - 3 * 86400) {
                @unlink($f) && $sessions++;
            }
        }

        return ['ok', "Removed {$runs} old run(s), {$notices} notice(s), {$sessions} old session file(s)", compact('runs', 'notices', 'sessions')];
    }
}
