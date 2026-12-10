@extends('layouts.app')
@section('title', 'Verify email')
@section('content')
    <div class="card card-body auth-card mx-auto">
        <h1 class="h3">Verify your email</h1>
        <p>We sent a 6-digit verification code and a verification link to <strong>{{ auth()->user()->email }}</strong>.</p>
        @if (session('status') === 'verification-link-sent')<div class="alert alert-success">A new verification code and link have been sent.</div>@endif

        <form method="POST" action="{{ route('verification.code') }}" class="mb-3">
            @csrf
            <x-field name="code" label="Enter 6-digit verification code" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="123456" required autofocus />
            <button class="btn btn-accent w-100">Verify email with code</button>
        </form>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn btn-outline-secondary w-100">Send code & link again</button>
        </form>
        <a class="mt-3 d-inline-block" href="{{ route('profile.edit') }}">Wrong email? Change it</a>
    </div>
@endsection
