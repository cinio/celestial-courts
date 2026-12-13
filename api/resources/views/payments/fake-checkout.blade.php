@extends('payments.layout')
@section('title', 'Pay')
@section('content')
    <div class="test">Test checkout: no real money moves. Set PAYMENT_GATEWAY=paymongo to use PayMongo.</div>
    <div class="card">
        <h1>{{ $facility?->name }}</h1>
        <p class="muted">
            {{ $court?->name }}
            @if ($weeks) · {{ $weeks }} weeks, paid upfront @elseif ($payment->booking) · {{ $payment->booking->start_at->format('D M j, g:i A') }} @endif
        </p>
        <div class="amount">₱{{ number_format((float) $payment->amount, 2) }}</div>
        @foreach ($methods as $method)
            <a class="button primary" href="{{ $method['url'] }}">Pay with {{ $method['label'] }}</a>
        @endforeach
        <a class="button danger" href="{{ $failUrl }}">Fail the payment</a>
        <a class="button secondary" href="{{ $cancelUrl }}">Back to the app</a>
    </div>
@endsection
