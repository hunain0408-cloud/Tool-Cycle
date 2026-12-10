@extends('layouts.app')
@section('title', 'FAQ')
@section('content')
    <div class="mx-auto" style="max-width: 760px">
        <h1 class="mb-3">Frequently asked questions</h1>
        @foreach ([
            'What is the difference between Our Store and Sellers?' => 'Our Store tools are sold by ToolCycle and ordered online. Seller tools belong to approved shop owners or approved customer listings, whom you contact directly.',
            'How do I pay?' => 'Store orders are paid in cash on delivery. For seller tools, you agree with the seller.',
            'How do I sell tools?' => 'Shop owners can choose "Register as a shop owner" and wait for account approval. Normal customers can also list a tool from their dashboard, and each listing goes live after admin approval.',
            'What if a tool is not available?' => 'Send a product request from the contact page and we will look into it.',
            'What if a seller cheats me?' => 'Report the seller from the contact page with proof. We may suspend or block the account, but we are not responsible for losses in deals with sellers.',
        ] as $question => $answer)
            <details class="card card-body mb-2"><summary class="fw-bold">{{ $question }}</summary><p class="mt-2 mb-0">{{ $answer }}</p></details>
        @endforeach
    </div>
@endsection
