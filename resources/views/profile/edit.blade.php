@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app')
@section('title', 'Profile')
@section(auth()->user()->isAdmin() ? 'admin' : 'content')
    <h1 class="h3 mb-3">Profile</h1>
    <div class="row g-4">
        <div class="col-md-6"><form method="POST" action="{{ route('profile.update') }}" class="card card-body">
            @csrf @method('PATCH')
            <h2 class="h5">Details</h2>
            <x-field name="name" label="Name" :value="$user->name" required />
            <x-field name="email" label="Email" type="email" :value="$user->email" required help="You must verify a new email again." />
            <x-field id="profile_password" name="current_password" label="Current password (only needed to change your email)" type="password" />
            <x-field name="phone" label="Phone" :value="$user->phone" />
            <button class="btn btn-accent">Save</button>
        </form></div>
        <div class="col-md-6"><form method="POST" action="{{ route('password.update') }}" class="card card-body">
            @csrf @method('PUT')
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Change password</h2>
                <a class="small" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            @if (session('status') === 'password-updated')<div class="alert alert-success">Password changed.</div>@endif
            <x-field name="current_password" label="Current password" type="password" bag="updatePassword" required />
            <x-field name="password" label="New password" type="password" bag="updatePassword" required help="8 to 16 characters with uppercase, lowercase, number and special character." />
            <x-password-rules target="password" confirm="password_confirmation" />
            <x-field name="password_confirmation" label="Confirm new password" type="password" required />
            <button class="btn btn-accent">Change password</button>
        </form></div>
    </div>
@endsection
