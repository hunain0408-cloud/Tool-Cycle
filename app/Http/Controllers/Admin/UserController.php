<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function customers()
    {
        return view('admin.customers', [
            'users' => User::where('role', 'customer')->withCount('products')->latest()->paginate(20),
        ]);
    }

    public function sellers(Request $request)
    {
        $status = $request->query('status');
        $sellers = User::where('role', 'seller')
            ->with('sellerProfile')
            ->withCount('products')
            ->when($status && in_array($status, ['pending', 'approved', 'rejected', 'suspended'], true), fn ($q) => $q
                ->whereRelation('sellerProfile', 'status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.sellers', ['sellers' => $sellers, 'status' => $status]);
    }

    public function showSeller(User $user)
    {
        abort_unless($user->isSeller(), 404);

        return view('admin.seller', ['seller' => $user, 'products' => $user->products()->with('images')->latest()->paginate(20)]);
    }

    public function reviewSeller(Request $request, User $user)
    {
        abort_unless($user->isSeller(), 404);
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected,suspended'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);
        $note = $data['admin_note'] ?? null;

        if ($data['status'] === 'approved' && ! $user->hasVerifiedEmail()) {
            return back()->with('error', 'This seller has not verified their email yet.');
        }

        $user->sellerProfile->forceFill(['status' => $data['status'], 'admin_note' => $note, 'reviewed_at' => now()])->save();

        $message = $data['status'] === 'approved'
            ? 'Your seller account is approved. You can now list your products.'
            : "Your seller account has been {$data['status']}.".($note ? " Reason: {$note}" : '');
        $user->notify(new SiteNotification('Seller account '.$data['status'], $message, route('dashboard')));

        return back()->with('success', "Seller {$data['status']}.");
    }

    public function toggleBlock(User $user)
    {
        abort_if($user->isAdmin(), 403);
        $user->forceFill(['is_blocked' => ! $user->is_blocked])->save();

        return back()->with('success', $user->is_blocked ? 'User blocked.' : 'User unblocked.');
    }
}
