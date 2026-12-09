@extends('layouts.site')
@section('title', 'Confirm your email')
@section('content')
<div class="narrow" style="max-width:560px">
  <div class="page-head"><div><span class="eyebrow">One last step</span><h1>Confirm your email</h1></div></div>
  <div class="card form">
    <p style="margin:0">We sent a confirmation link to <b>{{ auth()->user()->email }}</b>. Open it to activate your account. Check the spam folder if you don't see it in a few minutes.</p>
    <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary" type="submit">Send the link again</button></form>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">Log out</button></form>
  </div>
</div>
@endsection
