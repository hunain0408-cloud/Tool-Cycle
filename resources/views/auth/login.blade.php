@extends('layouts.app')
@section('title', 'Login')
@section('content')
    <div class="card card-body auth-card mx-auto">
        <h1 class="h3">Login</h1>
        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <x-field name="email" label="Email" type="email" required autofocus />
            <x-field name="password" label="Password" type="password" required />
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
            <button class="btn btn-accent w-100">Login</button>
        </form>
        <div class="d-flex justify-content-between mt-3"><a href="{{ route('password.request') }}">Forgot password?</a><a href="{{ route('register') }}">Create an account</a></div>
    </div>
@endsection
