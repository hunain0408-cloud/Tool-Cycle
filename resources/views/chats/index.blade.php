@extends('layouts.app')
@section('title', 'Messages')
@section('content')
    <h1 class="h3 mb-3">Messages</h1>
    @if ($conversations->isEmpty())
        <div class="card card-body text-center py-5">
            <p class="text-muted mb-3">You do not have any chats yet. Open a seller's tool and click "Chat with seller" to start.</p>
            <div><a class="btn btn-accent" href="{{ route('shop', ['source' => 'sellers']) }}">Browse seller tools</a></div>
        </div>
    @else
        <div class="list-group">
            @foreach ($conversations as $conversation)
                @php
                    $other = $conversation->otherUser($me);
                    $product = $conversation->product;
                    $roleLabel = $conversation->buyer_id === $me->id ? 'Buying' : 'Selling';
                @endphp
                <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3 py-3" href="{{ route('chats.show', $conversation) }}">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <x-thumb :product="$product" size="56" />
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <strong>{{ $product?->title ?? 'Deleted tool' }}</strong>
                                <span class="badge text-bg-light border">{{ $roleLabel }}</span>
                                @if ($product)
                                    <span class="badge {{ $product->status === 'available' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $product::STATUSES[$product->status] }}</span>
                                @endif
                            </div>
                            <div class="small text-muted">
                                With {{ $other->sellerProfile?->shop_name ?: $other->name }}
                                @if ($conversation->latestMessage)
                                    &middot; {{ Str::limit($conversation->latestMessage->body, 60) }}
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        @if ($conversation->unread_count > 0)
                            <span class="badge rounded-pill text-bg-danger mb-1">{{ $conversation->unread_count }} new</span><br>
                        @endif
                        <small class="text-muted">{{ ($conversation->latestMessage?->created_at ?? $conversation->updated_at)->diffForHumans() }}</small>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-3">{{ $conversations->links() }}</div>
    @endif
@endsection
