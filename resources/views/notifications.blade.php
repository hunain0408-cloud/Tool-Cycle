@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app')
@section('title', 'Notifications')
@section(auth()->user()->isAdmin() ? 'admin' : 'content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="h3 mb-0">Notifications</h1>
        @if (($unreadCount ?? 0) > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-navy"><i class="bi bi-check2-all me-1"></i>Mark all as read ({{ $unreadCount }})</button>
            </form>
        @endif
    </div>
    <div class="list-group">
        @forelse ($notifications as $item)
            <a class="list-group-item list-group-item-action {{ $item->read_at ? '' : 'list-group-item-warning' }}" href="{{ route('notifications.open', $item->id) }}">
                <strong>{{ $item->data['title'] }}</strong> <span class="small text-muted">{{ $item->created_at->diffForHumans() }}</span><br>{{ $item->data['message'] }}
            </a>
        @empty
            <p class="text-muted">No notifications yet.</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endsection
