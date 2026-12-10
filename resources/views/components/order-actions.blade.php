@props(['order'])
@if ($order::NEXT[$order->status])
    <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="d-flex gap-2">
        @csrf @method('PATCH')
        @foreach ($order::NEXT[$order->status] as $status)
            <button name="status" value="{{ $status }}" class="btn btn-sm {{ in_array($status, ['rejected', 'cancelled']) ? 'btn-outline-danger' : 'btn-success' }}">{{ ['approved' => 'Approve', 'rejected' => 'Reject', 'dispatched' => 'Mark dispatched', 'delivered' => 'Mark delivered', 'cancelled' => 'Cancel'][$status] }}</button>
        @endforeach
    </form>
@endif
