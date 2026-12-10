@if (! empty($adminUnreadPopup))
<div class="modal fade" id="adminNotificationsModal" tabindex="-1" aria-labelledby="adminNotificationsModalLabel" aria-hidden="true" data-auto-modal data-dismiss-url="{{ route('notifications.dismiss-popup') }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background: var(--navy);">
                <h2 class="modal-title h5 mb-0 text-white d-flex align-items-center gap-2" id="adminNotificationsModalLabel">
                    <i class="bi bi-bell-fill text-warning"></i>
                    <span>Unread Notifications</span>
                    <span class="badge bg-warning text-dark">{{ $adminUnreadPopup['total'] }}</span>
                </h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="list-group list-group-flush">
                    @foreach ($adminUnreadPopup['items'] as $item)
                        <a class="list-group-item list-group-item-action admin-notif-item py-3" href="{{ route('notifications.open', $item->id) }}" data-dismiss-trigger>
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <strong class="text-dark">{{ $item->data['title'] ?? 'Notification' }}</strong>
                                <span class="small text-muted text-nowrap">{{ $item->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="small text-muted mt-1">{{ $item->data['message'] ?? '' }}</div>
                        </a>
                    @endforeach
                </div>
                @if ($adminUnreadPopup['total'] > $adminUnreadPopup['items']->count())
                    <div class="px-3 py-2 small text-muted border-top bg-light">
                        And {{ $adminUnreadPopup['total'] - $adminUnreadPopup['items']->count() }} more unread {{ Str::plural('notification', $adminUnreadPopup['total'] - $adminUnreadPopup['items']->count()) }}.
                    </div>
                @endif
            </div>
            <div class="modal-footer justify-content-between flex-wrap gap-2">
                <form method="POST" action="{{ route('notifications.read-all') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-navy btn-sm">
                        <i class="bi bi-check2-all me-1"></i>Mark all as read
                    </button>
                </form>
                <div class="d-flex gap-2">
                    <a href="{{ route('notifications') }}" class="btn btn-accent btn-sm" data-dismiss-trigger>View all</a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Later</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
