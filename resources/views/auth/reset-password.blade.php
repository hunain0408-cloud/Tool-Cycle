@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
    <form method="POST" action="{{ route('password.store') }}" class="card card-body auth-card mx-auto">
        @csrf
        <h1 class="h3">Set a new password</h1>
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" :value="$request->email" required />
        <x-field name="password" label="New password" type="password" required help="8 to 16 characters with uppercase, lowercase, number and special character." />
        <x-password-rules target="password" confirm="password_confirmation" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required />
        <button class="btn btn-accent">Save password</button>
    </form>
@endsection
