<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Setting;
use App\Services\LandedCost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class BuyerController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('buyer.dashboard', [
            'rfqs' => $user->rfqs()->with('category')->withCount('visibleQuotes as quotes_count')->latest()->get(),
            'orders' => $user->orders()->latest()->get(),
        ]);
    }

    public function createRfq(Request $request)
    {
        $product = $request->filled('product') ? Product::visible()->with('supplier.category')->find($request->query('product')) : null;

        return view('buyer.rfq-create', [
            'categories' => Category::active()->get(),
            'selected' => $product?->category_id ?? $request->query('category'),
            'product' => $product,
            'minOrder' => (float) Setting::get('min_order_usd'),
        ]);
    }

    public function storeRfq(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id', function ($attr, $value, $fail) {
                if (! Category::active()->whereKey($value)->exists()) {
                    $fail('We do not source this category.');
                }
            }],
            'product_id' => 'nullable|exists:products,id',
            'product_name' => 'required|string|max:150',
            'description' => 'required|string|max:3000',
            'quantity' => 'required|integer|min:1|max:10000000',
            'unit' => 'required|in:pcs,sets,pairs,kg',
            'target_price_usd' => 'nullable|numeric|min:0|max:100000',
            'reference_link' => 'nullable|url|max:500',
            'ship_to_state' => 'nullable|string|max:60',
            'needed_by' => 'nullable|date|after:today',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        if (! empty($data['product_id']) && ! Product::visible()->whereKey($data['product_id'])->exists()) {
            unset($data['product_id']);
        }
        if ($request->hasFile('image')) {
            $data['image_path'] = \App\Services\ImageSanitizer::store($request->file('image'), 'rfqs');
            if (! $data['image_path']) {
                return back()->withErrors(['image' => 'That image could not be read. Please upload a JPG, PNG or WebP photo.'])->withInput();
            }
        }
        unset($data['image']);

        $rfq = $request->user()->rfqs()->create($data);
        ActivityLog::record('rfq_created', $rfq->reference . ' ' . $rfq->product_name);

        return redirect()->route('rfqs.show', $rfq)->with('ok', "Request {$rfq->reference} received. You will get factory quotes within 3-5 business days.");
    }

    public function showRfq(Request $request, Rfq $rfq)
    {
        abort_unless($rfq->user_id === $request->user()->id, 404);
        $rfq->load(['category', 'visibleQuotes.supplier.category', 'order']);

        return view('buyer.rfq-show', ['rfq' => $rfq]);
    }

    public function cancelRfq(Request $request, Rfq $rfq)
    {
        abort_unless($rfq->user_id === $request->user()->id, 404);
        $request->validate(['sure' => 'accepted'], ['sure.accepted' => 'Tick the box to confirm the cancellation.']);
        if ($rfq->order || in_array($rfq->status, ['accepted', 'closed', 'cancelled'], true)) {
            return back()->withErrors(['rfq' => 'This request already has an order and cannot be cancelled here. Please contact support.']);
        }
        $rfq->update(['status' => 'cancelled']);
        $rfq->quotes()->whereIn('status', ['sent', 'pending_review'])->update(['status' => 'rejected']);
        ActivityLog::record('rfq_cancelled', $rfq->reference);

        return back()->with('ok', 'Request cancelled.');
    }

    public function acceptQuote(Request $request, Quote $quote)
    {
        $rfq = $quote->rfq;
        abort_unless($rfq->user_id === $request->user()->id, 404);
        $request->validate(['confirm' => 'accepted'], ['confirm.accepted' => 'Tick the box to accept the quote and the Buyer terms.']);

        $order = DB::transaction(function () use ($quote, $rfq, $request) {
            // Lock the request so two quick clicks cannot create two orders.
            $rfq = Rfq::whereKey($rfq->id)->lockForUpdate()->first();
            $quote = Quote::whereKey($quote->id)->lockForUpdate()->first();
            if ($quote->status !== 'sent' || $rfq->order()->exists() || ! in_array($rfq->status, ['quoted', 'sourcing'], true)) {
                return null;
            }

            $quote->update(['status' => 'accepted']);
            $rfq->quotes()->where('id', '!=', $quote->id)->whereIn('status', ['sent', 'pending_review'])->update(['status' => 'rejected']);
            $rfq->update(['status' => 'accepted']);

            $fob = round($quote->unit_price_usd * $rfq->quantity, 2);
            $order = Order::create([
                'user_id' => $request->user()->id,
                'rfq_id' => $rfq->id,
                'quote_id' => $quote->id,
                'product_name' => $rfq->product_name,
                'quantity' => $rfq->quantity,
                'fob_total_usd' => $fob,
                'estimated_landed_total_usd' => $quote->landed_cost_per_unit_usd ? round($quote->landed_cost_per_unit_usd * $rfq->quantity, 2) : null,
                'service_fee_usd' => $quote->service_fee_usd ?: LandedCost::serviceFee($fob),
                'status' => 'confirmed',
            ]);
            OrderEvent::create(['order_id' => $order->id, 'status' => 'confirmed', 'note' => "Quote {$quote->option_label} accepted by the buyer.", 'created_by' => $request->user()->id]);

            return $order;
        });

        if (! $order) {
            return back()->withErrors(['quote' => 'This quote can no longer be accepted (the request already has an order or the quote was withdrawn).']);
        }
        ActivityLog::record('quote_accepted', $order->order_number);

        return redirect()->route('orders.show', $order)->with('ok', "Order {$order->order_number} confirmed. We will email the fee invoice and the factory payment steps within one business day.");
    }

    public function showOrder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load(['events', 'quote.supplier.category', 'rfq']);

        return view('buyer.order-show', ['order' => $order]);
    }

    public function account(Request $request)
    {
        return view('buyer.account', ['user' => $request->user()]);
    }

    public function updateAccount(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'company' => 'required|string|max:150',
            'website' => 'nullable|url|max:200',
            'phone' => 'nullable|string|max:30',
            'country' => 'required|string|max:60',
            'state' => 'nullable|string|max:60',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            ActivityLog::record('password_changed');
        }
        $user->update($data);

        return back()->with('ok', 'Account updated.');
    }
}
