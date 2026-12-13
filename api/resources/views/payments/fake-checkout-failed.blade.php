@extends('payments.layout')
@section('title', 'Payment failed')
@section('content')
    <div class="test">Test checkout: no real money moves.</div>
    <div class="card center">
        <h1>Payment didn't go through</h1>
        <p class="muted">{{ $message }}</p>
        <a class="button primary" href="{{ $retryUrl }}">Try again</a>
        <a class="button secondary" href="{{ $cancelUrl }}">Back to the app</a>
    </div>
@endsection
