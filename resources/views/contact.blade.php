@extends('layouts.app')
@section('title', 'Contact')
@section('content')
    <form method="POST" action="{{ route('contact.store') }}" enctype="multipart/form-data" class="card card-body mx-auto" style="max-width: 680px">
        @csrf
        <h1 class="h3">Contact us</h1>
        <p class="text-muted">Ask a question, request a tool or report a seller. You will get a token number.</p>
        <x-choice name="type" label="What is it about?" :options="App\Models\Ticket::TYPES" :value="request('type', 'general_query')" required />
        <x-field name="name" label="Your name" :value="auth()->user()?->name" required />
        <x-field name="email" label="Your email" type="email" :value="auth()->user()?->email" required />
        <fieldset id="reportFields">
            <x-choice name="reported_seller_id" label="Seller" :options="$sellers->mapWithKeys(fn ($s) => [$s->id => $s->sellerProfile?->shop_name ?: $s->name])" :value="request('seller')" />
            <x-field name="proof" label="Proof (photo or screenshot)" type="file" accept="image/*" />
        </fieldset>
        <x-field name="subject" label="Subject" :value="request('subject')" required />
        <div class="mb-3"><label class="form-label" for="details">Details</label><textarea id="details" name="details" rows="5" required class="form-control @error('details') is-invalid @enderror">{{ old('details') }}</textarea>@error('details')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <button class="btn btn-accent">Send</button>
    </form>
@endsection
@push('scripts')
<script>
    // The seller and proof fields are only for seller reports.
    const type = document.getElementById('type');
    const report = document.getElementById('reportFields');
    const refresh = () => { report.hidden = report.disabled = type.value !== 'seller_report'; };
    type.addEventListener('change', refresh);
    refresh();
</script>
@endpush
