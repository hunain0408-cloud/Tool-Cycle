@extends('layouts.admin-auth')
@section('title', 'Admin Login')
@section('content')
    <h1 class="h3 mb-1">Administrator Sign In</h1>
    <p class="small text-muted mb-3">Authorized ToolCycle administrators only.</p>
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="email" label="Admin Email" type="email" required autofocus />
        <x-field name="password" label="Password" type="password" required />
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
        <button class="btn btn-navy w-100">Sign in to Admin Panel</button>
    </form>
    <div class="d-flex justify-content-between mt-3 small">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        <a href="{{ config('app.url') }}">Back to Storefront</a>
    </div>
@endsection
