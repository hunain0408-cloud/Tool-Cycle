@extends('layouts.app')
@section('title', 'Register')
@section('content')
    <form method="POST" action="{{ route('register') }}" class="card card-body auth-card mx-auto">
        @csrf
        <h1 class="h3">Create an account</h1>
        <div class="mb-3">
            @foreach (['customer' => 'Register as a customer', 'seller' => 'Register as a shop owner'] as $value => $text)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="account_type" id="type_{{ $value }}" value="{{ $value }}" @checked(old('account_type', request('type') === 'seller' ? 'seller' : 'customer') === $value)>
                    <label class="form-check-label" for="type_{{ $value }}">{{ $text }}</label>
                </div>
            @endforeach
        </div>
        <x-field name="name" label="Full name" required />
        <x-field name="email" label="Email" type="email" required />
        <x-field name="password" label="Password" type="password" required help="8 to 16 characters with uppercase, lowercase, number and special character." />
        <x-password-rules target="password" confirm="password_confirmation" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required />
        <fieldset id="sellerFields">
            <h2 class="h5">Shop details</h2>
            <x-field name="shop_name" label="Shop name" required placeholder="e.g. Karachi Hardware Tools" />
            <x-field name="whatsapp" label="WhatsApp number" required placeholder="03001234567" />
            <x-choice name="city" label="City" :options="array_combine(config('toolcycle.cities'), config('toolcycle.cities'))" required />
            <x-field name="address" label="Shop address" required />
        </fieldset>
        <button class="btn btn-accent">Register</button>
        <p class="mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Login</a></p>
    </form>
@endsection
@push('scripts')
<script>
    // Shop details are shown, and required, only for shop owner accounts.
    const sellerFields = document.getElementById('sellerFields');
    const radios = document.querySelectorAll('[name=account_type]');
    const refresh = () => {
        const isSeller = document.getElementById('type_seller').checked;
        sellerFields.hidden = !isSeller;
        sellerFields.disabled = !isSeller;
    };
    radios.forEach((radio) => radio.addEventListener('change', refresh));
    refresh();
</script>
@endpush
