@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
    <div class="auth-card mx-auto d-grid gap-3">
        <form method="POST" action="{{ route('password.email') }}" class="card card-body">
            @csrf
            <h1 class="h3">Forgot password</h1>
            <p class="text-muted">Enter your email and we will send a 6-digit reset code and a reset link.</p>
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <x-field name="email" label="Email" type="email" :value="auth()->user()?->email" required autofocus />
            <button class="btn btn-accent">Send reset code</button>
        </form>

        <form method="POST" action="{{ route('password.reset.code') }}" class="card card-body">
            @csrf
            <h2 class="h5">Reset password with 6-digit code</h2>
            <p class="small text-muted">Enter the 6-digit code sent to your email and choose a new password.</p>
            <x-field id="reset_email" name="email" label="Email" type="email" :value="session('reset_email', auth()->user()?->email)" required />
            <x-field name="code" label="6-digit reset code" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="123456" required />
            <x-field name="password" label="New password" type="password" required help="8 to 16 characters with uppercase, lowercase, number and special character." />
            <x-password-rules target="password" confirm="password_confirmation" />
            <x-field name="password_confirmation" label="Confirm password" type="password" required />
            <button class="btn btn-navy">Reset password</button>
        </form>
    </div>
@endsection
