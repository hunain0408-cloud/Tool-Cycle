@extends('layouts.admin')
@section('title', 'Admin Overview')
@section('admin')
    <h1 class="h3 mb-3">Overview</h1>
    <div class="row g-3">
        @foreach ($cards as $card)
            <div class="col-6 col-md-4">
                <a href="{{ $card['url'] }}" class="card card-body h-100 text-decoration-none admin-stat-card {{ $card['highlight'] && $card['count'] > 0 ? 'border-warning' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold">{{ $card['label'] }}</span>
                        <span class="cat-icon mb-0" style="width: 36px; height: 36px; font-size: 1rem;"><i class="bi bi-{{ $card['icon'] }}"></i></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end mt-auto">
                        <div class="h2 mb-0 text-dark">{{ $card['count'] }}</div>
                        <span class="small fw-semibold text-accent">View <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
