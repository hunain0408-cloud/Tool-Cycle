@extends('layouts.app')
@section('title', 'Confirm password')
@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" class="card card-body auth-card mx-auto">
        @csrf
        <h1 class="h3">Confirm your password</h1>
        <x-field name="password" label="Password" type="password" required />
        <button class="btn btn-accent">Confirm</button>
    </form>
@endsection
