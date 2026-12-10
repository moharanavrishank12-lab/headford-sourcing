<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ContactGuard;
use App\Services\LandedCost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function dashboard()
    {
        $active = Order::where('status', '!=', 'delivered');

        return view('admin.dashboard', [
            'stats' => [
                'New buyer requests' => Rfq::where('status', 'new')->count(),
                'Factory quotes to review' => Quote::where('status', 'pending_review')->count(),
                'Factories waiting approval' => Supplier::where('approval', 'pending')->count(),
                'Products hidden (contact details)' => Product::where('flagged', true)->count(),
                'Active orders' => (clone $active)->count(),
                'Weekly updates overdue' => (clone $active)->where(fn ($q) => $q->whereNull('last_update_at')->orWhere('last_update_at', '<', now()->subDays(7)))->count(),
                'Fees not fully paid ($)' => number_format((float) Order::where('fee_status', '!=', 'paid')->sum('service_fee_usd'), 0),
                'Open enquiries' => Enquiry::where('is_handled', false)->count(),
            ],
            'latestRfqs' => Rfq::with('user')->latest()->take(6)->get(),
            'activeOrders' => Order::with('user')->where('status', '!=', 'delivered')->orderBy('last_update_at')->take(6)->get(),
        ]);
    }

    /* ---------- Buyer requests ---------- */

    public function rfqs(Request $request)
    {
        $rfqs = Rfq::with(['user', 'category'])->withCount('quotes')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.rfqs', ['rfqs' => $rfqs]);
    }

    public function rfq(Rfq $rfq)
    {
        $rfq->load(['user', 'category', 'quotes.supplier', 'order']);

        return view('admin.rfq', [
            'rfq' => $rfq,
            'suppliers' => Supplier::where('approval', 'approved')->orderBy('name')->get(),
            'usdInr' => (float) Setting::get('usd_inr'),
            'minOrder' => (float) Setting::get('min_order_usd'),
            'minMargin' => (float) Setting::get('min_margin_usd'),
            'inspectionFee' => (float) Setting::get('inspection_fee'),
        ]);
    }

    public function updateRfq(Request $request, Rfq $rfq)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Rfq::STATUS))],
            'admin_note' => 'nullable|string|max:3000',
        ]);
        if ($rfq->order && $data['status'] !== $rfq->status && in_array($data['status'], ['new', 'sourcing', 'quoted', 'cancelled'], true)) {
            return back()->withErrors(['status' => 'This request already has an order; manage it from the order page.']);
        }
        $rfq->update($data);
        ActivityLog::record('rfq_updated', "{$rfq->reference} -> {$data['status']}");

        return back()->with('ok', 'Request updated.');
    }

    // Business checks shown before a quote goes to the buyer.
    public static function quoteChecks(Rfq $rfq, float $unitUsd, float $travel = 0): array
    {
        $fob = round($unitUsd * $rfq->quantity, 2);
        $fee = LandedCost::serviceFee($fob);
        $margin = $fee - $travel;

        return [
            'fob' => $fob,
            'fee' => $fee,
            'margin' => round($margin, 2),
            'min_order_ok' => $fob >= (float) Setting::get('min_order_usd'),
            'margin_ok' => $margin >= (float) Setting::get('min_margin_usd'),
        ];
    }

    private function landed(Rfq $rfq, float $unitUsd, ?float $freight = null, string $mode = 'sea'): array
    {
        return LandedCost::calculate([
            'origin' => 'india', 'unit_price_usd' => $unitUsd, 'quantity' => $rfq->quantity, 'mode' => $mode,
            'mfn_rate' => $rfq->category->us_mfn_rate ?? 0, 'freight_usd' => $freight, 'include_fee' => true,
        ]);
    }

    public function storeQuote(Request $request, Rfq $rfq)
    {
        abort_if($rfq->order || in_array($rfq->status, ['accepted', 'closed', 'cancelled'], true), 422, 'This request is closed.');
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'option_label' => 'required|string|max:40',
            'price_currency' => 'required|in:INR,USD',
            'price_original' => 'required|numeric|min:0.01',
            'moq' => 'nullable|integer|min:1',
            'lead_time_days' => 'nullable|integer|min:1|max:365',
            'sample_cost_usd' => 'nullable|numeric|min:0',
            'freight_usd' => 'nullable|numeric|min:0',
            'mode' => 'required|in:sea,air',
            'travel_usd' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:2000',
            'override_checks' => 'nullable|boolean',
        ]);
        $supplier = Supplier::find($data['supplier_id']);
        if ($supplier->approval !== 'approved') {
            return back()->withErrors(['supplier_id' => 'Only approved factories can be quoted.'])->withInput();
        }

        $unit = round($data['price_currency'] === 'INR' ? $data['price_original'] / max((float) Setting::get('usd_inr'), 1) : $data['price_original'], 4);
        $checks = self::quoteChecks($rfq, $unit, (float) ($data['travel_usd'] ?? 0));
        if ((! $checks['min_order_ok'] || ! $checks['margin_ok']) && ! $request->boolean('override_checks')) {
            return back()->withErrors(['price_original' => sprintf(
                'Profit rules not met: order value $%s (minimum $%s), margin $%s (minimum $%s). Tick "Send anyway" only if Jiten agreed.',
                number_format($checks['fob']), number_format((float) Setting::get('min_order_usd')), number_format($checks['margin']), number_format((float) Setting::get('min_margin_usd'))
            )])->withInput();
        }

        $est = $this->landed($rfq, $unit, isset($data['freight_usd']) ? (float) $data['freight_usd'] : null, $data['mode']);
        $rfq->quotes()->create([
            'supplier_id' => $supplier->id,
            'option_label' => $data['option_label'],
            'price_currency' => $data['price_currency'],
            'price_original' => $data['price_original'],
            'unit_price_usd' => $unit,
            'moq' => $data['moq'] ?? null,
            'lead_time_days' => $data['lead_time_days'] ?? null,
            'sample_cost_usd' => $data['sample_cost_usd'] ?? null,
            'landed_cost_per_unit_usd' => $est['per_unit'],
            'service_fee_usd' => $est['service_fee'],
            'notes' => ContactGuard::mask($data['notes'] ?? null),
            'status' => 'sent',
        ]);
        if (in_array($rfq->status, ['new', 'sourcing'], true)) {
            $rfq->update(['status' => 'quoted']);
        }
        ActivityLog::record('quote_added', "{$rfq->reference} {$data['option_label']} \${$unit}" . ($request->boolean('override_checks') ? ' (profit rules overridden)' : ''));

        return back()->with('ok', 'Quote sent. The buyer can now see it in their dashboard.');
    }

    public function approveQuote(Request $request, Quote $quote)
    {
        abort_unless($quote->status === 'pending_review', 422);
        $rfq = $quote->rfq;
        abort_if($rfq->order || in_array($rfq->status, ['accepted', 'closed', 'cancelled'], true), 422, 'This request is closed.');

        $checks = self::quoteChecks($rfq, $quote->unit_price_usd);
        if ((! $checks['min_order_ok'] || ! $checks['margin_ok']) && ! $request->boolean('override_checks')) {
            return back()->withErrors(['quote' => sprintf('Profit rules not met for this quote (order value $%s). Tick "Send anyway" only if Jiten agreed.', number_format($checks['fob']))]);
        }

        $est = $this->landed($rfq, $quote->unit_price_usd);
        $n = $rfq->quotes()->whereIn('status', ['sent', 'accepted', 'rejected'])->count();
        $quote->update([
            'status' => 'sent',
            'option_label' => 'Option ' . chr(65 + min($n, 25)),
            'landed_cost_per_unit_usd' => $est['per_unit'],
            'service_fee_usd' => $est['service_fee'],
            'notes' => ContactGuard::mask($quote->notes),
        ]);
        if (in_array($rfq->status, ['new', 'sourcing'], true)) {
            $rfq->update(['status' => 'quoted']);
        }
        ActivityLog::record('vendor_quote_approved', "{$rfq->reference} from " . ($quote->supplier?->name ?? '?'));

        return back()->with('ok', 'Factory quote approved and sent to the buyer.');
    }

    public function rejectQuote(Quote $quote)
    {
        abort_unless($quote->status === 'pending_review', 422);
        $quote->update(['status' => 'rejected']);
        ActivityLog::record('vendor_quote_rejected', "{$quote->rfq->reference} from " . ($quote->supplier?->name ?? '?'));

        return back()->with('ok', 'Factory quote rejected.');
    }

    public function deleteQuote(Quote $quote)
    {
        abort_if($quote->status === 'accepted', 422, 'An accepted quote cannot be deleted.');
        ActivityLog::record('quote_deleted', $quote->rfq->reference . ' ' . $quote->option_label);
        $quote->delete();

        return back()->with('ok', 'Quote removed.');
    }

    /* ---------- Orders ---------- */

    public function orders(Request $request)
    {
        $orders = Order::with('user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('overdue'), fn ($q) => $q->where('status', '!=', 'delivered')->where(fn ($w) => $w->whereNull('last_update_at')->orWhere('last_update_at', '<', now()->subDays(7))))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.orders', ['orders' => $orders]);
    }

    public function order(Order $order)
    {
        $order->load(['user', 'events', 'quote.supplier', 'rfq']);

        return view('admin.order', ['order' => $order]);
    }

    public function updateOrder(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STAGES))],
            'note' => 'nullable|string|max:2000',
            'shipping_mode' => 'nullable|in:sea,air',
            'tracking_ref' => 'nullable|string|max:100',
            'eta' => 'nullable|date',
            'inspection_result' => 'nullable|in:pass,fail',
            'fee_status' => ['required', Rule::in(array_keys(Order::FEE))],
        ]);

        // Policy: nothing ships before a passed inspection and a fully paid fee.
        $after = array_search($data['status'], array_keys(Order::STAGES), true);
        $shippedIndex = array_search('shipped', array_keys(Order::STAGES), true);
        if ($after >= $shippedIndex && ($data['inspection_result'] ?? null) !== 'pass') {
            return back()->withErrors(['status' => 'Cannot mark as shipped: the pre-shipment inspection has not passed.'])->withInput();
        }
        if ($after >= $shippedIndex && $data['fee_status'] !== 'paid') {
            return back()->withErrors(['status' => 'Cannot mark as shipped: our fee is not fully paid. Release the inspection report only after payment.'])->withInput();
        }

        $changed = $order->status !== $data['status'];
        $order->fill(collect($data)->except('note')->all());
        if ($changed || ! empty($data['note'])) {
            $order->last_update_at = now();
        }
        $order->save();

        if ($changed || ! empty($data['note'])) {
            OrderEvent::create([
                'order_id' => $order->id,
                'status' => $data['status'],
                'note' => ContactGuard::mask($data['note'] ?? null),
                'created_by' => $request->user()->id,
            ]);
        }
        ActivityLog::record('order_updated', "{$order->order_number} -> {$data['status']}, fee {$data['fee_status']}");
        if ($data['status'] === 'delivered' && $order->rfq) {
            $order->rfq->update(['status' => 'closed']);
        }

        return back()->with('ok', 'Order updated. The buyer sees it on their tracking page.');
    }

    /* ---------- Factories ---------- */

    public function suppliers(Request $request)
    {
        $suppliers = Supplier::with('category')->withCount(['products', 'users'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%' . $request->q . '%')->orWhere('gstin', 'like', '%' . $request->q . '%')))
            ->when($request->filled('approval'), fn ($q) => $q->where('approval', $request->approval))
            ->orderByRaw("CASE WHEN approval = 'pending' THEN 0 ELSE 1 END")->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.suppliers', ['suppliers' => $suppliers]);
    }

    public function supplierForm(?Supplier $supplier = null)
    {
        return view('admin.supplier-form', [
            'supplier' => $supplier?->exists ? $supplier : new Supplier(['docs_status' => 'pending', 'approval' => 'pending', 'country' => 'India']),
            'categories' => Category::orderBy('name')->get(),
            'states' => \App\Http\Controllers\VendorController::INDIAN_STATES,
        ]);
    }

    public function saveSupplier(Request $request, ?Supplier $supplier = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'public_alias' => 'nullable|string|max:120',
            'category_id' => 'nullable|exists:categories,id',
            'state' => 'nullable|string|max:60',
            'city' => 'nullable|string|max:100',
            'products' => 'nullable|string|max:2000',
            'about' => 'nullable|string|max:3000',
            'moq' => 'nullable|string|max:60',
            'years_in_business' => 'nullable|integer|min:0|max:200',
            'workers' => 'nullable|integer|min:0|max:100000',
            'gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i', Rule::unique('suppliers', 'gstin')->ignore($supplier?->id)],
            'iec' => ['nullable', 'string', 'regex:/^[A-Z0-9]{10}$/i'],
            'docs_status' => ['required', Rule::in(array_keys(Supplier::DOCS))],
            'field_score' => 'nullable|integer|min:0|max:10',
            'visited_on' => 'nullable|date|before_or_equal:' . now('Asia/Kolkata')->toDateString(), // India date: visits happen in India
            'internal_notes' => 'nullable|string|max:3000',
        ]);
        $data['gstin'] = isset($data['gstin']) ? strtoupper($data['gstin']) : null;
        $data['iec'] = isset($data['iec']) ? strtoupper($data['iec']) : null;
        $data['public_alias'] = ContactGuard::mask($data['public_alias'] ?? null);
        $data['is_verified'] = $request->boolean('is_verified');

        // The "Verified" badge needs both a field visit score of 7+ and checked documents.
        if ($data['is_verified'] && (($data['field_score'] ?? 0) < 7 || $data['docs_status'] !== 'verified' || empty($data['visited_on']))) {
            return back()->withErrors(['is_verified' => 'Verified needs: documents verified, a field visit date, and a field score of 7 or more.'])->withInput();
        }

        $supplier?->exists ? $supplier->update($data) : Supplier::create($data + ['country' => 'India']);
        ActivityLog::record('supplier_saved', $data['name'] . ($data['is_verified'] ? ' (verified)' : ''));

        return redirect()->route('admin.suppliers')->with('ok', 'Factory saved.');
    }

    public function setSupplierApproval(Request $request, Supplier $supplier)
    {
        $data = $request->validate(['approval' => 'required|in:approved,rejected,pending']);
        if ($data['approval'] === 'approved' && $supplier->docs_status !== 'verified') {
            return back()->withErrors(['approval' => "Verify {$supplier->name}'s documents (GSTIN, IEC, bank account in the company name) before approving."]);
        }
        $supplier->update(['approval' => $data['approval'], 'is_public' => $data['approval'] === 'approved']);
        ActivityLog::record('supplier_' . $data['approval'], $supplier->name);

        return back()->with('ok', $data['approval'] === 'approved' ? 'Factory approved. Its products are live and it can see buyer requests.' : 'Factory status updated.');
    }

    public function deleteSupplier(Supplier $supplier)
    {
        if (Quote::where('supplier_id', $supplier->id)->where('status', 'accepted')->exists()) {
            return back()->withErrors(['supplier' => 'This factory has accepted orders. Reject it instead of deleting, so the order history stays complete.']);
        }
        ActivityLog::record('supplier_deleted', $supplier->name);
        User::where('supplier_id', $supplier->id)->update(['is_active' => false]);
        $supplier->delete();

        return back()->with('ok', 'Factory deleted and its logins paused.');
    }

    /* ---------- Product moderation ---------- */

    public function products(Request $request)
    {
        $products = Product::with(['supplier', 'category'])
            ->when($request->boolean('flagged', true), fn ($q) => $q->where('flagged', true))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.products', ['products' => $products]);
    }

    public function moderateProduct(Request $request, Product $product)
    {
        $data = $request->validate(['action' => 'required|in:clear,hide']);
        if ($data['action'] === 'clear') {
            if (ContactGuard::has($product->name) || ContactGuard::has($product->description)) {
                return back()->withErrors(['product' => "\"{$product->name}\" still contains contact details. Ask the factory to remove them."]);
            }
            $product->update(['flagged' => false]);
        } else {
            $product->update(['is_active' => false]);
        }
        ActivityLog::record('product_' . $data['action'], $product->name);

        return back()->with('ok', 'Product updated.');
    }

    /* ---------- Categories, settings, people ---------- */

    public function categories()
    {
        return view('admin.categories', ['categories' => Category::orderBy('sort_order')->get()]);
    }

    public function saveCategory(Request $request, ?Category $category = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'short_description' => 'nullable|string|max:200',
            'hts_hint' => 'nullable|string|max:120',
            'us_mfn_rate' => 'required|numeric|min:0|max:100',
            'china_list_rate' => 'required|numeric|min:0|max:100',
            'compliance' => ['required', Rule::in(array_keys(Category::COMPLIANCE))],
            'compliance_note' => 'nullable|string|max:2000',
            'seo_title' => 'nullable|string|max:70',
            'seo_description' => 'nullable|string|max:170',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] ??= 0;

        if ($category?->exists) {
            $category->update($data);
        } else {
            $data['slug'] = Str::slug($data['name']) . '-' . substr(bin2hex(random_bytes(2)), 0, 3);
            Category::create($data);
        }
        ActivityLog::record('category_saved', "{$data['name']} US duty {$data['us_mfn_rate']}%");

        return back()->with('ok', 'Category saved.');
    }

    public function settings()
    {
        return view('admin.settings', ['values' => collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn ($k) => [$k => Setting::get($k)])]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'site_name' => 'required|string|max:60',
            'usd_inr' => 'required|numeric|min:1|max:1000',
            'india_extra_tariff' => 'required|numeric|min:0|max:200',
            'china_extra_tariff' => 'required|numeric|min:0|max:200',
            'tariff_note' => 'required|string|max:600',
            'mpf_rate' => 'required|numeric|min:0|max:5',
            'mpf_min' => 'required|numeric|min:0',
            'mpf_max' => 'required|numeric|min:0|gte:mpf_min',
            'hmf_rate' => 'required|numeric|min:0|max:5',
            'insurance_rate' => 'required|numeric|min:0|max:10',
            'freight_rate' => 'required|numeric|min:0|max:100',
            'broker_fee' => 'required|numeric|min:0',
            'service_fee_rate' => 'required|numeric|min:0|max:50',
            'min_service_fee' => 'required|numeric|min:0',
            'inspection_fee' => 'required|numeric|min:0',
            'min_order_usd' => 'required|numeric|min:0',
            'min_margin_usd' => 'required|numeric|min:0',
            'whatsapp_number' => 'nullable|string|max:20',
            'support_email' => 'nullable|email|max:150',
            'turnstile_site_key' => 'nullable|string|max:100',
            'turnstile_secret' => 'nullable|string|max:100',
        ]);
        if (($data['turnstile_secret'] ?? '') === '') {
            unset($data['turnstile_secret']);
        }
        if ($request->boolean('captcha_off')) {
            $data['turnstile_site_key'] = '';
            $data['turnstile_secret'] = '';
        }
        foreach ($data as $k => $v) {
            Setting::put($k, (string) $v);
        }
        ActivityLog::record('settings_saved', "India +{$data['india_extra_tariff']}%, China +{$data['china_extra_tariff']}%, fee {$data['service_fee_rate']}%");

        return back()->with('ok', 'Settings saved. The calculator and new quotes use these values.');
    }

    public function users()
    {
        return view('admin.users', ['users' => User::withCount(['rfqs', 'orders'])->orderByDesc('id')->paginate(30)]);
    }

    public function toggleUser(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot pause your own account.');
        $user->update(['is_active' => ! $user->is_active]);
        ActivityLog::record($user->is_active ? 'user_activated' : 'user_paused', $user->email);

        return back()->with('ok', $user->is_active ? 'Account re-activated.' : 'Account paused.');
    }

    public function activity(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->action))
            ->latest('created_at')->latest('id')->paginate(40)->withQueryString();

        return view('admin.activity', ['logs' => $logs, 'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action')]);
    }

    public function enquiries()
    {
        return view('admin.enquiries', ['enquiries' => Enquiry::latest()->paginate(30)]);
    }

    public function toggleEnquiry(Enquiry $enquiry)
    {
        $enquiry->update(['is_handled' => ! $enquiry->is_handled]);

        return back();
    }

    public function account(Request $request)
    {
        return view('admin.account', ['user' => $request->user()]);
    }

    public function saveAccount(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($request->user()->id)],
            'current_password' => 'required|current_password',
            'password' => [$request->user()->must_change_password ? 'required' : 'nullable', 'confirmed', Password::min(10)->letters()->numbers()->mixedCase()],
        ]);
        unset($data['current_password']);
        $changed = ! empty($data['password']);
        if (! $changed) {
            unset($data['password']);
        }
        if ($changed && Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Choose a password different from the current one.']);
        }
        $user = $request->user();
        $user->update($data);
        if ($changed) {
            $user->forceFill(['must_change_password' => false])->save();
            ActivityLog::record('admin_password_changed');
            if (! $user->hasTwoFactor()) {
                return redirect()->route('admin.2fa.setup')->with('ok', 'Password changed. Now turn on 2-step login.');
            }
        }

        return back()->with('ok', 'Account updated.');
    }
}
