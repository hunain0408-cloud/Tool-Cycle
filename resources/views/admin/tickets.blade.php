@extends('layouts.admin')
@section('title', 'Tickets')
@section('admin')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Tickets</h1>
        <div class="d-flex flex-wrap gap-1">
            @foreach (['' => 'All', 'open' => 'Open', 'approved' => 'Approved', 'rejected' => 'Rejected', 'closed' => 'Closed'] as $key => $label)
                <a class="btn btn-sm {{ (string) ($status ?? '') === $key ? 'btn-navy' : 'btn-outline-secondary' }}" href="{{ route('admin.tickets', $key ? ['status' => $key] : []) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    @forelse ($tickets as $ticket)
        <div class="card card-body mb-3">
            <div class="d-flex justify-content-between"><strong>{{ $ticket->token }} &middot; {{ $ticket::TYPES[$ticket->type] }}</strong><span class="badge text-bg-secondary">{{ ucfirst($ticket->status) }}</span></div>
            <p class="mb-1 fw-bold">{{ $ticket->subject }}</p><p style="white-space: pre-line">{{ $ticket->details }}</p>
            <p class="small text-muted">{{ $ticket->name }}, {{ $ticket->email }}, {{ $ticket->created_at->diffForHumans() }}
                @if ($ticket->reportedSeller) &middot; Reported:
                    @if ($ticket->reportedSeller->isSeller())
                        <a href="{{ route('admin.sellers.show', $ticket->reportedSeller) }}">{{ $ticket->reportedSeller->name }}</a>
                    @else
                        <a href="{{ route('admin.customers') }}">{{ $ticket->reportedSeller->name }} (Customer)</a>
                    @endif
                @endif
                @if ($ticket->proof_path) &middot; <a href="{{ route('admin.tickets.proof', $ticket) }}" target="_blank">View proof</a>@endif</p>
            @if ($ticket->status === 'open')
                <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="mb-2">@csrf @method('PATCH')
                    <input name="admin_reply" class="form-control mb-2" placeholder="Reply (sent by email)" aria-label="Reply">
                    <button name="status" value="approved" class="btn btn-sm btn-success">Approve</button> <button name="status" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button> <button name="status" value="closed" class="btn btn-sm btn-outline-secondary">Close</button></form>
            @elseif ($ticket->admin_reply)<p class="note">Reply: {{ $ticket->admin_reply }}</p>@endif
            <form method="POST" action="{{ route('admin.tickets.destroy', $ticket) }}" onsubmit="return confirm('Delete this ticket?')">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Delete</button></form>
        </div>
    @empty
        <p class="text-muted">No tickets found.</p>
    @endforelse
    {{ $tickets->links() }}
@endsection
