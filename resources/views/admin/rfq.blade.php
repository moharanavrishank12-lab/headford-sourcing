@extends('layouts.admin')
@section('title', $rfq->reference)
@section('content')
<div class="page-head">
  <div><a class="small" href="{{ route('admin.rfqs') }}">&larr; Buyer requests</a><h1>{{ $rfq->product_name }}</h1><p class="muted" style="margin:6px 0 0">{{ $rfq->reference }} &middot; {{ $rfq->created_at->format('d M Y, h:i A') }}</p></div>
  @include('partials.rfq-status')
</div>
<div class="grid split-2-1">
  <div class="grid">
    <div class="card">
      <h3>Request</h3>
      <dl class="kv">
        <dt>Category</dt><dd>{{ $rfq->category?->name }} @if ($rfq->category) @include('partials.compliance-badge', ['category' => $rfq->category]) <span class="small muted">US duty est. {{ $rfq->category->us_mfn_rate }}% + {{ \App\Models\Setting::get('india_extra_tariff') }}%</span>@endif</dd>
        <dt>Quantity</dt><dd>{{ number_format($rfq->quantity) }} {{ $rfq->unit }}</dd>
        <dt>Target landed</dt><dd>{{ $rfq->target_price_usd ? '$' . number_format($rfq->target_price_usd, 2) . ' per unit (never share with factories)' : '-' }}</dd>
        <dt>Ship to</dt><dd>{{ $rfq->ship_to_state ?: '-' }}</dd>
        <dt>Needed by</dt><dd>{{ $rfq->needed_by?->format('d M Y') ?? '-' }}</dd>
        <dt>Specification</dt><dd style="white-space:pre-line">{{ $rfq->description }}</dd>
        @if (\App\Services\ContactGuard::has($rfq->description))<dt></dt><dd><span class="badge badge-warn">Contains contact details: hidden from factories</span></dd>@endif
        @if ($rfq->reference_link)<dt>Reference</dt><dd><a href="{{ $rfq->reference_link }}" target="_blank" rel="noopener nofollow">{{ \Illuminate\Support\Str::limit($rfq->reference_link, 60) }}</a></dd>@endif
      </dl>
      @if ($rfq->image_path)<img src="{{ asset('uploads/' . $rfq->image_path) }}" alt="Reference photo" style="max-width:320px;border-radius:10px;margin-top:12px">@endif
    </div>

    <div class="card">
      @php $pending = $rfq->quotes->where('status', 'pending_review'); $shown = $rfq->quotes->where('status', '!=', 'pending_review'); @endphp
      @if ($pending->isNotEmpty())
        <h3>Factory quotes waiting for review ({{ $pending->count() }})</h3>
        @foreach ($pending as $q)
          @php $chk = \App\Http\Controllers\Admin\AdminController::quoteChecks($rfq, $q->unit_price_usd); @endphp
          <div style="padding:12px;margin-bottom:10px;border:1.5px solid var(--orange);border-radius:12px;background:var(--orange-soft)">
            <b>{{ $q->supplier?->name }}</b> @if ($q->supplier) @include('partials.verify-badge', ['supplier' => $q->supplier]) @endif @if ($q->flagged)<span class="badge badge-warn">Contact details removed from notes</span>@endif
            <div class="small">{{ $q->price_currency === 'INR' ? '₹' . number_format($q->price_original, 2) . ' = ' : '' }}${{ number_format($q->unit_price_usd, 4) }}/unit &middot; order value ${{ number_format($chk['fob']) }} &middot; our fee ${{ number_format($chk['fee']) }} @if ($q->moq) &middot; MOQ {{ $q->moq }} @endif &middot; {{ $q->lead_time_days }} days @if ($q->sample_cost_usd) &middot; sample ${{ number_format($q->sample_cost_usd, 2) }} @endif</div>
            @if (! $chk['min_order_ok'] || ! $chk['margin_ok'])<div class="small" style="color:var(--bad);font-weight:700;margin-top:4px">Below the minimum order value of ${{ number_format($minOrder) }}.</div>@endif
            @if ($q->notes)<div class="small" style="white-space:pre-line;margin-top:4px">{{ $q->notes }}</div>@endif
            <div class="btn-row" style="margin-top:10px;align-items:center">
              <form method="post" action="{{ route('admin.quotes.approve', $q) }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">@csrf
                @if (! $chk['min_order_ok'] || ! $chk['margin_ok'])<label class="check small"><input type="checkbox" name="override_checks" value="1"> Send anyway (Jiten agreed)</label>@endif
                <button class="btn btn-primary btn-sm" type="submit">Approve and send to buyer</button></form>
              <form method="post" action="{{ route('admin.quotes.reject', $q) }}" data-confirm="Reject this factory quote?">@csrf<button class="btn btn-ghost btn-sm" type="submit">Reject</button></form>
            </div>
          </div>
        @endforeach
      @endif
      <h3>Quotes sent to buyer ({{ $shown->count() }})</h3>
      @forelse ($shown as $q)
        <div style="padding:12px 0;border-bottom:1px dashed var(--line);display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div><b>{{ $q->option_label }}</b> &middot; {{ $q->supplier?->name ?? 'No factory linked' }}
            <div class="small">${{ number_format($q->unit_price_usd, 4) }}/unit FOB &middot; landed ${{ number_format($q->landed_cost_per_unit_usd, 2) }}/unit &middot; fee ${{ number_format($q->service_fee_usd) }} @if ($q->moq) &middot; MOQ {{ $q->moq }} @endif @if ($q->lead_time_days) &middot; {{ $q->lead_time_days }} days @endif</div></div>
          <div style="display:flex;gap:8px;align-items:center">
            <span class="badge {{ ['accepted' => 'badge-ok', 'rejected' => 'badge-grey'][$q->status] ?? 'badge-blue' }}">{{ ucfirst($q->status) }}</span>
            @if ($q->status !== 'accepted')<form method="post" action="{{ route('admin.quotes.delete', $q) }}" data-confirm="Delete this quote?">@csrf @method('delete')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form>@endif
          </div>
        </div>
      @empty
        <p class="muted">No quotes sent yet.</p>
      @endforelse
    </div>

    @if (! $rfq->order && ! in_array($rfq->status, ['accepted', 'closed', 'cancelled']))
    <form method="post" action="{{ route('admin.quotes.store', $rfq) }}" class="card form">
      @csrf
      <h3>Add a quote yourself</h3>
      <div class="form-row">
        <div><label for="option_label">Option name</label><input id="option_label" name="option_label" type="text" required value="{{ old('option_label', 'Option ' . chr(65 + $shown->count())) }}"></div>
        <div><label for="supplier_id">Factory</label><select id="supplier_id" name="supplier_id" required><option value="">Choose an approved factory</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }} ({{ $s->city }})</option>@endforeach</select></div>
      </div>
      <div class="form-row-3">
        <div><label for="price_original">Factory price per unit</label><input id="price_original" name="price_original" type="number" min="0" step="0.01" required value="{{ old('price_original') }}"></div>
        <div><label for="price_currency">Currency</label><select id="price_currency" name="price_currency"><option value="INR" @selected(old('price_currency') === 'INR')>INR (₹{{ number_format($usdInr, 2) }} = $1)</option><option value="USD" @selected(old('price_currency', 'USD') === 'USD')>USD</option></select></div>
        <div><label for="moq">MOQ</label><input id="moq" name="moq" type="number" min="1" value="{{ old('moq') }}"></div>
      </div>
      <div class="form-row-3">
        <div><label for="lead_time_days">Production days</label><input id="lead_time_days" name="lead_time_days" type="number" min="1" value="{{ old('lead_time_days') }}"></div>
        <div><label for="sample_cost_usd">Sample (USD)</label><input id="sample_cost_usd" name="sample_cost_usd" type="number" min="0" step="0.01" value="{{ old('sample_cost_usd') }}"></div>
        <div><label for="mode">Shipping</label><select id="mode" name="mode"><option value="sea">Sea</option><option value="air" @selected(old('mode') === 'air')>Air</option></select></div>
      </div>
      <div class="form-row">
        <div><label for="freight_usd">Freight quote total (USD)</label><input id="freight_usd" name="freight_usd" type="number" min="0" step="1" value="{{ old('freight_usd') }}"><div class="hint">From the forwarder. Empty = estimate.</div></div>
        <div><label for="travel_usd">Our travel cost for this order (USD)</label><input id="travel_usd" name="travel_usd" type="number" min="0" step="1" value="{{ old('travel_usd', 0) }}"><div class="hint">Used for the ${{ number_format($minMargin) }} minimum margin rule.</div></div>
      </div>
      <div><label for="notes">Notes for the buyer</label><textarea id="notes" name="notes" placeholder="Material, packing, payment terms 30/70, certificates">{{ old('notes') }}</textarea></div>
      <label class="check small"><input type="checkbox" name="override_checks" value="1"> Send even if profit rules fail (only if Jiten agreed)</label>
      <button class="btn btn-primary" type="submit">Send quote to buyer</button>
    </form>
    @endif
  </div>

  <div class="grid">
    <div class="card">
      <h3>Buyer</h3>
      <dl class="kv" style="grid-template-columns:1fr">
        <dt>Name</dt><dd>{{ $rfq->user->name }}</dd>
        <dt>Company</dt><dd>{{ $rfq->user->company ?: '-' }}</dd>
        <dt>Website</dt><dd>@if ($rfq->user->website)<a href="{{ $rfq->user->website }}" target="_blank" rel="noopener nofollow">{{ $rfq->user->website }}</a>@else - @endif</dd>
        <dt>Email</dt><dd><a href="mailto:{{ $rfq->user->email }}">{{ $rfq->user->email }}</a></dd>
        <dt>Phone</dt><dd>{{ $rfq->user->phone ?: '-' }}</dd>
        <dt>Location</dt><dd>{{ collect([$rfq->user->state, $rfq->user->country])->filter()->join(', ') }}</dd>
      </dl>
    </div>
    @if ($rfq->status === 'new')
      <form method="post" action="{{ route('admin.rfq.update', $rfq) }}" class="card form" style="border-color:var(--orange-line);background:var(--orange-soft)">
        @csrf
        <h3>Send to factories</h3>
        <p class="small" style="margin:0">Check the request first: real brand, no contact details in the photo, a category we source. Then matching factories can see it and quote.</p>
        <input type="hidden" name="status" value="sourcing"><input type="hidden" name="admin_note" value="{{ $rfq->admin_note }}">
        <button class="btn btn-primary" type="submit">Send to factories</button>
      </form>
    @endif
    <form method="post" action="{{ route('admin.rfq.update', $rfq) }}" class="card form">
      @csrf
      <h3>Status and internal note</h3>
      <div><label for="status">Status</label><select id="status" name="status">@foreach (\App\Models\Rfq::STATUS as $k => $v)<option value="{{ $k }}" @selected($rfq->status === $k)>{{ $v }}</option>@endforeach</select></div>
      <div><label for="admin_note">Internal note (never shown)</label><textarea id="admin_note" name="admin_note">{{ $rfq->admin_note }}</textarea></div>
      <button class="btn btn-dark" type="submit">Save</button>
    </form>
    @if ($rfq->order)<a class="btn btn-blue" href="{{ route('admin.order', $rfq->order) }}">Open order {{ $rfq->order->order_number }}</a>@endif
  </div>
</div>
@endsection
