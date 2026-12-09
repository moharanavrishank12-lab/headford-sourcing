<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ContactGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class VendorController extends Controller
{
    public const INDIAN_STATES = ['Andhra Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Odisha', 'Punjab', 'Rajasthan', 'Tamil Nadu', 'Telangana', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal', 'Other'];

    /* ---------- Registration ---------- */

    public function showRegister(Request $request)
    {
        // Remember which invite link the factory came from (letters, numbers and dashes only).
        if (preg_match('/^[a-z0-9][a-z0-9\-]{0,59}$/i', (string) $request->query('src'))) {
            $request->session()->put('signup_source', strtolower($request->query('src')));
        }
        return view('vendor.register', ['categories' => Category::active()->get(), 'states' => self::INDIAN_STATES]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'company' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'required|string|max:30',
            'state' => 'required|in:' . implode(',', self::INDIAN_STATES),
            'city' => 'required|string|max:100',
            'category_id' => ['required', 'exists:categories,id', fn ($a, $v, $fail) => Category::active()->whereKey($v)->exists() ? null : $fail('We do not source this category.')],
            'products' => 'required|string|max:2000',
            'gstin' => ['required', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'iec' => ['nullable', 'string', 'regex:/^[A-Z0-9]{10}$/i'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => 'accepted',
            'company_url' => 'prohibited',
        ], ['gstin.regex' => 'Enter a valid 15-character GSTIN, e.g. 09ABCDE1234F1Z5.', 'iec.regex' => 'IEC is a 10-character code.']);
        if (! AuthController::captchaOk($request)) {
            return back()->withErrors(['email' => 'Please complete the security check.'])->withInput($request->except('password', 'password_confirmation'));
        }
        if (Supplier::where('gstin', strtoupper($data['gstin']))->exists()) {
            return back()->withErrors(['gstin' => 'This GSTIN is already registered. If it is your company, ask the existing account holder or contact support.'])->withInput($request->except('password', 'password_confirmation'));
        }

        $source = $request->session()->pull('signup_source');
        $user = DB::transaction(function () use ($data, $source) {
            $supplier = Supplier::create([
                'name' => $data['company'], 'category_id' => $data['category_id'], 'country' => 'India', 'signup_source' => $source,
                'state' => $data['state'], 'city' => $data['city'], 'products' => ContactGuard::mask($data['products']),
                'gstin' => strtoupper($data['gstin']), 'iec' => isset($data['iec']) ? strtoupper($data['iec']) : null,
                'docs_status' => 'pending', 'is_verified' => false, 'is_public' => false, 'approval' => 'pending',
            ]);

            return User::create([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'company' => $data['company'],
                'country' => 'India', 'state' => $data['state'], 'city' => $data['city'], 'password' => $data['password'],
                'role' => 'vendor', 'supplier_id' => $supplier->id,
                'terms_accepted_at' => now(), 'terms_version' => \App\Support\Cms::termsVersion(),
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('register', 'vendor: ' . $data['company'], $user->id);

        if (config('importsetu.require_email_verification')) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice');
        }

        return redirect()->route('vendor.dashboard')->with('ok', 'Registration received. Add your products now. Our team will call you and visit your factory before your account goes live.');
    }

    private function supplier(Request $request): Supplier
    {
        $s = $request->user()->supplier;
        abort_unless($s, 403, 'No company profile linked to this login.');

        return $s;
    }

    private function approved(Supplier $s): bool
    {
        return $s->approval === 'approved';
    }

    private function leadsQuery(Supplier $s)
    {
        // Factories only see requests our team has reviewed and sent out ("Finding factories").
        return Rfq::with('category')
            ->whereIn('status', ['sourcing', 'quoted'])
            ->whereDoesntHave('order')
            ->when($s->category_id, fn ($q) => $q->where('category_id', $s->category_id));
    }

    private function ownQuote(Supplier $s, int $rfqId): ?Quote
    {
        return Quote::where('rfq_id', $rfqId)->where('supplier_id', $s->id)->whereNotNull('submitted_by')->first();
    }

    /* ---------- Dashboard ---------- */

    public function dashboard(Request $request)
    {
        $s = $this->supplier($request);
        $quotes = Quote::where('supplier_id', $s->id)->whereNotNull('submitted_by');

        return view('vendor.dashboard', [
            'supplier' => $s,
            'stats' => [
                'Products listed' => $s->products()->count(),
                'Open buyer requests' => $this->approved($s) ? $this->leadsQuery($s)->count() : 0,
                'Quotes sent' => (clone $quotes)->count(),
                'Orders won' => (clone $quotes)->where('status', 'accepted')->count(),
            ],
            'leads' => $this->approved($s) ? $this->leadsQuery($s)->latest()->take(5)->get() : collect(),
            'recentQuotes' => (clone $quotes)->with('rfq')->latest()->take(5)->get(),
        ]);
    }

    /* ---------- Buyer requests ---------- */

    public function leads(Request $request)
    {
        $s = $this->supplier($request);

        return view('vendor.leads', [
            'supplier' => $s,
            'leads' => $this->approved($s) ? $this->leadsQuery($s)->latest()->paginate(15) : null,
            'myQuoteRfqIds' => Quote::where('supplier_id', $s->id)->whereNotNull('submitted_by')->pluck('rfq_id')->all(),
        ]);
    }

    public function lead(Request $request, Rfq $rfq)
    {
        $s = $this->supplier($request);
        abort_unless($this->approved($s) && $this->leadsQuery($s)->whereKey($rfq->id)->exists(), 404);

        return view('vendor.lead', [
            'rfq' => $rfq->load('category'),
            // The factory never sees the buyer's name, store, target price, or any contact detail.
            'description' => ContactGuard::mask($rfq->description),
            'myQuote' => $this->ownQuote($s, $rfq->id),
            'usdInr' => (float) Setting::get('usd_inr'),
        ]);
    }

    public function submitQuote(Request $request, Rfq $rfq)
    {
        $s = $this->supplier($request);
        abort_unless($this->approved($s) && $this->leadsQuery($s)->whereKey($rfq->id)->exists(), 404);

        $data = $request->validate([
            'price_currency' => 'required|in:INR,USD',
            'price_original' => 'required|numeric|min:0.01|max:10000000',
            'moq' => 'nullable|integer|min:1',
            'lead_time_days' => 'required|integer|min:1|max:365',
            'sample_cost_usd' => 'nullable|numeric|min:0|max:10000',
            'notes' => 'nullable|string|max:2000',
        ]);
        $rate = (float) Setting::get('usd_inr');
        $data['unit_price_usd'] = round($data['price_currency'] === 'INR' ? $data['price_original'] / max($rate, 1) : $data['price_original'], 4);
        $data['flagged'] = ContactGuard::has($data['notes'] ?? null);
        $data['notes'] = ContactGuard::mask($data['notes'] ?? null);

        $existing = $this->ownQuote($s, $rfq->id);
        if ($existing && $existing->status !== 'pending_review') {
            return back()->withErrors(['quote' => 'This quote was already reviewed and cannot be changed.']);
        }
        if ($existing) {
            $existing->update($data);
        } else {
            Quote::create($data + ['rfq_id' => $rfq->id, 'supplier_id' => $s->id, 'submitted_by' => $request->user()->id, 'option_label' => 'Factory quote', 'status' => 'pending_review']);
        }
        ActivityLog::record('vendor_quote_submitted', $rfq->reference . ' by ' . $s->name . ($data['flagged'] ? ' (contact details removed)' : ''));

        return redirect()->route('vendor.quotes')->with('ok', $data['flagged']
            ? 'Quote submitted. We removed phone/email/website details from your notes: all contact with buyers goes through HeadFord Sourcing.'
            : 'Quote submitted. Our team will review it and send it to the buyer.');
    }

    public function quotes(Request $request)
    {
        $s = $this->supplier($request);

        return view('vendor.quotes', ['quotes' => Quote::with('rfq')->where('supplier_id', $s->id)->whereNotNull('submitted_by')->latest()->paginate(20)]);
    }

    /* ---------- Products ---------- */

    public function products(Request $request)
    {
        $s = $this->supplier($request);

        return view('vendor.products', ['supplier' => $s, 'products' => $s->products()->with('category')->latest()->get()]);
    }

    public function productForm(Request $request, ?Product $product = null)
    {
        $s = $this->supplier($request);
        if ($product?->exists) {
            abort_unless($product->supplier_id === $s->id, 404);
        }

        return view('vendor.product-form', [
            'product' => $product?->exists ? $product : new Product(['is_active' => true, 'unit' => 'pcs', 'category_id' => $s->category_id]),
            'categories' => Category::active()->get(),
        ]);
    }

    public function saveProduct(Request $request, ?Product $product = null)
    {
        $s = $this->supplier($request);
        if ($product?->exists) {
            abort_unless($product->supplier_id === $s->id, 404);
        } elseif ($s->products()->count() >= 200) {
            return back()->withErrors(['name' => 'Product limit reached (200). Contact support to list more.']);
        }

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => ['required', 'exists:categories,id', fn ($a, $v, $fail) => Category::active()->whereKey($v)->exists() ? null : $fail('We do not source this category.')],
            'description' => 'nullable|string|max:3000',
            'price_usd_min' => 'nullable|numeric|min:0|max:100000',
            'price_usd_max' => 'nullable|numeric|min:0|max:100000|gte:price_usd_min',
            'moq' => 'nullable|integer|min:1',
            'unit' => 'required|in:pcs,sets,pairs,kg',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        if ($request->hasFile('image')) {
            $data['image_path'] = \App\Services\ImageSanitizer::store($request->file('image'), 'products');
            if (! $data['image_path']) {
                return back()->withErrors(['image' => 'That image could not be read. Please upload a JPG, PNG or WebP photo.'])->withInput();
            }
        }
        unset($data['image']);
        $data['is_active'] = $request->boolean('is_active');
        $data['flagged'] = ContactGuard::has($data['name']) || ContactGuard::has($data['description'] ?? null);
        $data['description'] = ContactGuard::mask($data['description'] ?? null);

        $product?->exists ? $product->update($data) : $s->products()->create($data);

        return redirect()->route('vendor.products')->with('ok', $data['flagged']
            ? 'Product saved but hidden: it contained contact details (phone, email, website). Remove them and save again to show it.'
            : 'Product saved.');
    }

    public function deleteProduct(Request $request, Product $product)
    {
        abort_unless($product->supplier_id === $this->supplier($request)->id, 404);
        $product->delete();

        return back()->with('ok', 'Product deleted.');
    }

    /* ---------- Company profile ---------- */

    public function profile(Request $request)
    {
        return view('vendor.profile', ['supplier' => $this->supplier($request), 'user' => $request->user(), 'categories' => Category::active()->get(), 'states' => self::INDIAN_STATES]);
    }

    public function saveProfile(Request $request)
    {
        $s = $this->supplier($request);
        $data = $request->validate([
            'company' => 'required|string|max:150',
            'category_id' => ['required', 'exists:categories,id', fn ($a, $v, $fail) => Category::active()->whereKey($v)->exists() ? null : $fail('We do not source this category.')],
            'state' => 'required|in:' . implode(',', self::INDIAN_STATES),
            'city' => 'required|string|max:100',
            'products' => 'nullable|string|max:2000',
            'about' => 'nullable|string|max:3000',
            'moq' => 'nullable|string|max:60',
            'years_in_business' => 'nullable|integer|min:0|max:200',
            'workers' => 'nullable|integer|min:0|max:100000',
            'gstin' => ['required', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'iec' => ['nullable', 'string', 'regex:/^[A-Z0-9]{10}$/i'],
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:30',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['gstin.regex' => 'Enter a valid 15-character GSTIN.', 'iec.regex' => 'IEC is a 10-character code.']);

        $gstin = strtoupper($data['gstin']);
        $iec = isset($data['iec']) ? strtoupper($data['iec']) : null;
        if (Supplier::where('gstin', $gstin)->where('id', '!=', $s->id)->exists()) {
            return back()->withErrors(['gstin' => 'This GSTIN belongs to another registered company.']);
        }

        // Changing the legal identity after verification sends the company back for re-verification.
        $identityChanged = $gstin !== $s->gstin || $iec !== $s->iec || $data['company'] !== $s->name;
        $update = [
            'name' => $data['company'], 'category_id' => $data['category_id'], 'state' => $data['state'], 'city' => $data['city'],
            'products' => ContactGuard::mask($data['products'] ?? null), 'about' => ContactGuard::mask($data['about'] ?? null),
            'moq' => $data['moq'] ?? null, 'years_in_business' => $data['years_in_business'] ?? null, 'workers' => $data['workers'] ?? null,
            'gstin' => $gstin, 'iec' => $iec,
        ];
        if ($identityChanged && $s->docs_status === 'verified') {
            $update += ['docs_status' => 'pending', 'is_verified' => false];
            ActivityLog::record('supplier_identity_changed', $s->name . ' -> ' . $data['company'] . ' / ' . $gstin);
        }
        $s->update($update);

        $userData = ['name' => $data['name'], 'phone' => $data['phone'], 'company' => $data['company'], 'state' => $data['state'], 'city' => $data['city']];
        if (! empty($data['password'])) {
            $userData['password'] = $data['password'];
            ActivityLog::record('password_changed');
        }
        $request->user()->update($userData);

        return back()->with('ok', $identityChanged && ($update['docs_status'] ?? null) === 'pending'
            ? 'Profile saved. Because the company name or registration numbers changed, our team will verify the documents again.'
            : 'Profile saved.');
    }
}
