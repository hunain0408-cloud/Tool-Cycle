@extends('layouts.admin')
@section('title', 'Users')
@section('admin')
    <h1 class="h3 mb-3">Users (Customers)</h1>
    <div class="table-responsive"><table class="table bg-white align-middle">
        <thead><tr><th>Name</th><th>Email</th><th>Verified</th><th>Listed tools</th><th>Joined</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->hasVerifiedEmail() ? 'Yes' : 'No' }}</td>
                <td>
                    @if ($user->products_count)
                        <a href="{{ route('manage.products.index', ['seller' => $user->id]) }}">{{ $user->products_count }} {{ Str::plural('tool', $user->products_count) }}</a>
                    @else
                        0
                    @endif
                </td>
                <td>{{ $user->created_at->format('d M Y') }}</td>
                <td><form method="POST" action="{{ route('admin.users.block', $user) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">{{ $user->is_blocked ? 'Unblock' : 'Block' }}</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">No customers yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $users->links() }}
@endsection
