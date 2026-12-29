<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->with(['product.images', 'buyer.sellerProfile', 'seller.sellerProfile', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('sender_id', '!=', $user->id)->whereNull('read_at')])
            ->latest('updated_at')
            ->paginate(20);

        return view('chats.index', ['conversations' => $conversations, 'me' => $user]);
    }

    public function start(Request $request, Product $product)
    {
        $user = $request->user();

        abort_if($product->isStoreProduct(), 403);

        if ($product->seller_id === $user->id) {
            return redirect()->route('chats.index')->with('error', 'You cannot chat with yourself about your own listing.');
        }

        $existing = Conversation::where('product_id', $product->id)->where('buyer_id', $user->id)->first();
        if (! $existing) {
            abort_unless(Product::listed()->whereKey($product->id)->exists(), 404);
            $existing = Conversation::create([
                'product_id' => $product->id,
                'buyer_id' => $user->id,
                'seller_id' => $product->seller_id,
            ]);
        }

        return redirect()->route('chats.show', $existing);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load(['product.images', 'buyer', 'seller.sellerProfile', 'messages.sender']);

        return view('chats.show', [
            'conversation' => $conversation,
            'me' => $user,
            'other' => $conversation->otherUser($user),
        ]);
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);

        $after = max(0, (int) $request->query('after', 0));
        $messages = $conversation->messages()
            ->with('sender')
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->get();

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $product = $conversation->product()->withTrashed()->first();

        return response()->json([
            'product_status' => $product?->status ?? 'deleted',
            'product_status_label' => $product ? (Product::STATUSES[$product->status] ?? ucfirst($product->status)) : 'Removed',
            'messages' => $messages->map(fn (Message $m) => $this->serializeMessage($m, $user->id))->values(),
        ]);
    }

    public function store(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $message = new Message(['body' => trim($data['body'])]);
        $message->conversation_id = $conversation->id;
        $message->sender_id = $user->id;
        $message->save();
        $conversation->touch();

        if ($request->expectsJson()) {
            $message->setRelation('sender', $user);
            $product = $conversation->product()->withTrashed()->first();

            return response()->json([
                'product_status' => $product?->status ?? 'deleted',
                'product_status_label' => $product ? (Product::STATUSES[$product->status] ?? ucfirst($product->status)) : 'Removed',
                'message' => $this->serializeMessage($message, $user->id),
            ]);
        }

        return back();
    }

    public function markSold(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->seller_id === $user->id, 403);

        $product = $conversation->product;
        abort_unless($product !== null, 404);

        $product->update(['status' => 'sold']);

        $notice = new Message(['body' => 'This item has been marked as Sold.']);
        $notice->conversation_id = $conversation->id;
        $notice->sender_id = $user->id;
        $notice->save();
        $conversation->touch();

        return back()->with('success', 'Product marked as Sold.');
    }

    private function serializeMessage(Message $message, int $viewerId): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'mine' => $message->sender_id === $viewerId,
            'sender' => $message->sender->name,
            'time' => $message->created_at->format('d M, h:i A'),
        ];
    }
}
