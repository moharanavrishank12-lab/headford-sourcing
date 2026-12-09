<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * The day's numbers for every team. Used by the team report link and the Autopilot daily report.
 * Counts, order numbers and statuses only: no emails, names, phone numbers or bank details.
 */
class OpsNumbers
{
    public static function for(Carbon $day): array
    {
        $day = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();
        $in = fn ($q) => $q->whereBetween('created_at', [$day, $end]);

        $active = Order::where('status', '!=', 'delivered')->get();

        return [
            'date' => $day->toDateString(),
            'generated_at' => now('UTC')->toAtomString(),
            'sales' => [
                'new_buyer_accounts' => $in(User::where('role', 'buyer'))->count(),
                'new_enquiries' => $in(Enquiry::query())->count(),
                'enquiries_not_handled' => Enquiry::where('is_handled', false)->count(),
                'new_sourcing_requests' => $in(Rfq::query())->count(),
            ],
            'operations' => [
                'requests_waiting_admin_review' => Rfq::where('status', 'new')->count(),
                'requests_with_factories' => Rfq::where('status', 'sourcing')->count(),
                'factory_quotes_waiting_review' => Quote::where('status', 'pending_review')->count(),
                'new_orders' => $in(Order::query())->count(),
                'active_orders_by_stage' => $active->countBy('status'),
                'orders_weekly_update_overdue' => $active->filter->updateOverdue()->pluck('order_number')->values(),
            ],
            'finance' => [
                'fees_unpaid_usd' => round((float) Order::where('fee_status', 'unpaid')->sum('service_fee_usd'), 2),
                'fees_half_paid_usd' => round((float) Order::where('fee_status', 'half')->sum('service_fee_usd') / 2, 2),
                'orders_fee_unpaid' => Order::where('fee_status', '!=', 'paid')->pluck('order_number'),
                'fob_value_new_orders_usd' => round((float) $in(Order::query())->sum('fob_total_usd'), 2),
            ],
            'field' => [
                'new_factory_signups' => $in(Supplier::query())->count(),
                'factories_waiting_documents_check' => Supplier::where('docs_status', 'pending')->count(),
                'factories_waiting_visit' => Supplier::where('docs_status', 'verified')->whereNull('visited_on')->count(),
                'orders_waiting_inspection' => Order::where('status', 'inspection')->whereNull('inspection_result')->pluck('order_number'),
            ],
            'factory_scout' => [
                'new_factory_signups_by_source' => $in(Supplier::query())->get(['signup_source'])->countBy(fn ($s) => $s->signup_source ?: 'direct'),
                'factory_signups_last_7_days' => Supplier::where('created_at', '>=', now()->subDays(7))->count(),
                'factories_waiting_jiten_approval' => Supplier::where('approval', 'pending')->count(),
                'approved_factories_total' => Supplier::where('approval', 'approved')->count(),
            ],
            'support' => [
                'products_hidden_for_review' => Product::where('flagged', true)->count(),
            ],
            'marketing' => [
                'guides_live' => Post::live()->where('type', 'post')->count(),
                'guides_published_today' => Post::live()->whereBetween('published_at', [$day, $end])->count(),
                'drafts_waiting' => Post::where('status', 'draft')->count(),
            ],
            'tech' => [
                'errors_logged_today' => self::errorsToday($day),
                'php' => PHP_VERSION,
            ],
        ];
    }

    public static function errorsToday(Carbon $day): int
    {
        $f = storage_path('logs/laravel.log');
        if (! is_file($f)) {
            return 0;
        }
        $fh = fopen($f, 'r');
        fseek($fh, max(0, filesize($f) - 5_000_000)); // last 5 MB is plenty for one day
        $n = 0;
        $needle = '[' . $day->toDateString();
        while (($line = fgets($fh)) !== false) {
            if (str_starts_with($line, $needle) && preg_match('/\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $line)) {
                $n++;
            }
        }
        fclose($fh);

        return $n;
    }
}
