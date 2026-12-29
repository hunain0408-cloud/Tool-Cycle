@extends('layouts.app')
@section('back', route('chats.index'))
@section('title', 'Chat - '.($conversation->product?->title ?? 'Tool'))
@section('content')
    @php
        $product = $conversation->product;
        $isSeller = $me->id === $conversation->seller_id;
        $isBuyer = $me->id === $conversation->buyer_id;
        $status = $product?->status ?? 'deleted';
        $statusLabel = $product ? ($product::STATUSES[$status] ?? ucfirst($status)) : 'Removed';
        $lastId = $conversation->messages->last()?->id ?? 0;
    @endphp
    <div class="mx-auto" style="max-width: 820px">
        <div class="card card-body mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <x-thumb :product="$product" size="56" />
                    <div>
                        <h1 class="h5 mb-1">
                            @if ($product && ! $product->trashed())
                                <a class="text-decoration-none" href="{{ route('products.show', $product) }}">{{ $product->title }}</a>
                            @else
                                {{ $product?->title ?? 'Removed tool' }}
                            @endif
                        </h1>
                        <div class="small text-muted">
                            @if ($product)<span class="price me-2">Rs. {{ number_format($product->price) }}</span> &middot; @endif
                            Chatting with <strong>{{ $other->sellerProfile?->shop_name ?: $other->name }}</strong>
                        </div>
                    </div>
                </div>
                <span id="chatStatusBadge" class="badge {{ $status === 'available' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $statusLabel }}</span>
            </div>
        </div>

        <div id="chatSoldBanner" class="alert alert-warning {{ in_array($status, ['sold', 'out_of_stock', 'deleted']) ? '' : 'd-none' }}">
            <i class="bi bi-info-circle me-1"></i>
            <span id="chatSoldBannerText">
                @if ($status === 'sold')
                    This item has been sold.
                @elseif ($status === 'out_of_stock')
                    This item is currently out of stock.
                @elseif ($status === 'deleted')
                    This listing has been removed.
                @endif
            </span>
        </div>

        <div class="card overflow-hidden">
            <div class="chat-log" id="chatMessages" data-poll-url="{{ route('chats.messages', $conversation) }}" data-last-id="{{ $lastId }}">
                @forelse ($conversation->messages as $msg)
                    @php($mine = $msg->sender_id === $me->id)
                    <div class="chat-msg {{ $mine ? 'mine' : '' }}" data-msg-id="{{ $msg->id }}">
                        <div class="chat-bubble {{ $mine ? 'mine' : '' }}">
                            <div>{{ $msg->body }}</div>
                            <div class="chat-meta">{{ $mine ? 'You' : $msg->sender->name }} &middot; {{ $msg->created_at->format('d M, h:i A') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted text-center my-4" id="chatEmptyNote">No messages yet. Say hello or use a quick button below.</p>
                @endforelse
            </div>

            <div class="border-top bg-light px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2">
                    @if ($isBuyer && $status === 'available')
                        <form method="POST" action="{{ route('chats.store', $conversation) }}" data-chat-quick>
                            @csrf
                            <input type="hidden" name="body" value="Is this still available?">
                            <button class="btn btn-sm btn-outline-primary">Is this still available?</button>
                        </form>
                    @endif
                    @if ($isSeller && $status === 'available')
                        <form method="POST" action="{{ route('chats.store', $conversation) }}" data-chat-quick>
                            @csrf
                            <input type="hidden" name="body" value="Yes, this tool is still available.">
                            <button class="btn btn-sm btn-outline-success">Yes, it's available</button>
                        </form>
                    @endif
                </div>
                @if ($isSeller && $product && ! $product->trashed() && $status !== 'sold')
                    <form method="POST" action="{{ route('chats.mark-sold', $conversation) }}" onsubmit="return confirm('Mark this tool as Sold?')">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-danger"><i class="bi bi-check2-circle"></i> Mark as Sold</button>
                    </form>
                @endif
            </div>

            <div id="chatError" class="alert alert-danger small py-2 mb-0 rounded-0 d-none" role="alert"></div>
            <form id="chatForm" method="POST" action="{{ route('chats.store', $conversation) }}" class="border-top p-2 d-flex gap-2 bg-white">
                @csrf
                <input id="chatBodyInput" name="body" class="form-control" maxlength="1000" placeholder="Write a message..." aria-label="Message" required>
                <button class="btn btn-accent px-4"><i class="bi bi-send"></i> Send</button>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
<script>
    const chatBox = document.getElementById('chatMessages');
    const chatForm = document.getElementById('chatForm');
    const chatInput = document.getElementById('chatBodyInput');
    const chatBadge = document.getElementById('chatStatusBadge');
    const chatSoldBanner = document.getElementById('chatSoldBanner');
    const chatSoldText = document.getElementById('chatSoldBannerText');

    const appendChatMessage = (msg) => {
        if (chatBox.querySelector(`[data-msg-id="${msg.id}"]`)) return;
        document.getElementById('chatEmptyNote')?.remove();

        const wrap = document.createElement('div');
        wrap.className = 'chat-msg' + (msg.mine ? ' mine' : '');
        wrap.dataset.msgId = msg.id;

        const bubble = document.createElement('div');
        bubble.className = 'chat-bubble' + (msg.mine ? ' mine' : '');

        const body = document.createElement('div');
        body.textContent = msg.body;

        const meta = document.createElement('div');
        meta.className = 'chat-meta';
        meta.textContent = `${msg.mine ? 'You' : msg.sender} · ${msg.time}`;

        bubble.append(body, meta);
        wrap.append(bubble);
        chatBox.append(wrap);
        chatBox.scrollTop = chatBox.scrollHeight;
        chatBox.dataset.lastId = Math.max(Number(chatBox.dataset.lastId || 0), Number(msg.id));
    };

    const syncChatStatus = (status, label) => {
        if (!chatBadge) return;
        chatBadge.textContent = label;
        chatBadge.className = 'badge ' + (status === 'available' ? 'text-bg-success' : 'text-bg-warning');
        if (status === 'sold' || status === 'out_of_stock' || status === 'deleted') {
            chatSoldBanner?.classList.remove('d-none');
            if (chatSoldText) {
                chatSoldText.textContent = status === 'sold'
                    ? 'This item has been sold.'
                    : (status === 'out_of_stock' ? 'This item is currently out of stock.' : 'This listing has been removed.');
            }
        } else {
            chatSoldBanner?.classList.add('d-none');
        }
    };

    const chatError = document.getElementById('chatError');
    const showChatError = (text) => {
        chatError.textContent = text;
        chatError.classList.toggle('d-none', !text);
    };

    // Returns true when the message was saved.
    const sendChatBody = async (url, text) => {
        showChatError('');
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ body: text }),
        }).catch(() => null);
        if (!res?.ok) {
            showChatError(res?.status === 429
                ? 'You are sending messages too quickly. Please wait a minute.'
                : 'Your message was not sent. Please check your connection and try again.');
            return false;
        }
        const data = await res.json();
        if (data.message) appendChatMessage(data.message);
        if (data.product_status) syncChatStatus(data.product_status, data.product_status_label);
        return true;
    };

    chatForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = chatInput.value.trim();
        if (!text) return;
        chatInput.value = '';
        const sent = await sendChatBody(chatForm.action, text);
        if (!sent && !chatInput.value) chatInput.value = text; // keep the typed message
        chatInput.focus();
    });

    document.querySelectorAll('form[data-chat-quick]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const text = form.querySelector('input[name=body]')?.value ?? '';
            if (text) sendChatBody(form.action, text);
        });
    });

    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
        setInterval(async () => {
            try {
                const after = chatBox.dataset.lastId || 0;
                const res = await fetch(`${chatBox.dataset.pollUrl}?after=${after}`, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                (data.messages || []).forEach(appendChatMessage);
                if (data.product_status) syncChatStatus(data.product_status, data.product_status_label);
            } catch {}
        }, 4000);
    }
</script>
@endpush
