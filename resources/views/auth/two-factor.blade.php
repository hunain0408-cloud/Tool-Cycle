@extends('layouts.admin-auth')
@section('title', 'Sign-in code')
@section('content')
    <h1 class="h3 mb-1">Enter your sign-in code</h1>
    <p class="small text-muted mb-3">We sent a 6-digit code to the administrator email. It expires in 10 minutes.</p>
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf
        <x-field name="code" label="6-digit code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" placeholder="123456" required autofocus />
        <button class="btn btn-navy w-100">Verify and sign in</button>
    </form>
    <form method="POST" action="{{ route('two-factor.resend') }}" class="mt-2">
        @csrf
        <button class="btn btn-outline-secondary w-100">Send a new code</button>
    </form>
    <a class="small mt-3" href="{{ route('login') }}">Back to sign in</a>
@endsection
