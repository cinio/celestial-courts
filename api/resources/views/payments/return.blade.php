@extends('payments.layout')
@section('title', $result === 'paid' ? 'Payment received' : 'Payment not finished')
@section('content')
    <div class="card center">
        @if ($result === 'paid')
            <h1>Payment received</h1>
            <p class="muted">Your booking is confirmed. You can close this window and go back to the app.</p>
        @else
            <h1>Payment not finished</h1>
            <p class="muted">Nothing was charged. Go back to the app to pay before your booking's time runs out.</p>
        @endif
    </div>
@endsection
