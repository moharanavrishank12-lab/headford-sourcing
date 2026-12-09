<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OpsRun;
use App\Models\Setting;
use App\Support\Autopilot;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AutopilotController extends Controller
{
    public function index()
    {
        $last = collect(array_keys(Autopilot::JOBS))->mapWithKeys(fn ($j) => [$j => OpsRun::where('job', $j)->latest('id')->first()]);

        return view('admin.autopilot', [
            'jobs' => Autopilot::JOBS, 'last' => $last,
            'runs' => OpsRun::latest('id')->paginate(30),
            'master' => Setting::get('autopilot_enabled') !== '0',
            'email' => Setting::get('ops_report_email'),
            'enquiryAck' => Setting::get('enquiry_autoreply') !== '0',
            'lastTick' => Setting::get('autopilot_last_tick'),
            'reportTo' => Autopilot::reportEmail(),
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['ops_report_email' => 'nullable|email|max:150']);
        Setting::put('ops_report_email', $data['ops_report_email'] ?? '');
        Setting::put('autopilot_enabled', $request->boolean('autopilot_enabled') ? '1' : '0');
        Setting::put('enquiry_autoreply', $request->boolean('enquiry_autoreply') ? '1' : '0');
        foreach (array_keys(Autopilot::JOBS) as $j) {
            Setting::put('autopilot_off_' . $j, $request->boolean('job_' . $j) ? '0' : '1');
        }
        ActivityLog::record('autopilot_settings', 'Autopilot settings saved');

        return back()->with('ok', 'Autopilot settings saved.');
    }

    public function runNow(Request $request, string $job)
    {
        abort_unless(isset(Autopilot::JOBS[$job]), 404);
        $run = Autopilot::run($job);
        ActivityLog::record('autopilot_run', "{$job} run by hand: {$run->headline}");

        return back()->with('ok', Autopilot::JOBS[$job][1] . ' Result: ' . $run->headline);
    }

    public function show(OpsRun $run)
    {
        return view('admin.autopilot-run', ['run' => $run, 'job' => Autopilot::JOBS[$run->job] ?? ['', $run->job, '']]);
    }
}
