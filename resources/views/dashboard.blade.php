@extends('admin.layout')

@section('title', auth()->user()->role === 'admin' ? 'Admin Workspace | SaigonBite' : 'Manager Reports | SaigonBite')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/hubs.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reports.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=20261130-2">
@endpush

@section('content')
<div class="operations-workspace">
    <div class="operations-heading">
        <div>
            <div class="eyebrow">SAIGONBITE WORKSPACE</div>
            <h1>{{ auth()->user()->role === 'admin' ? 'Operations overview' : 'Performance reports' }}</h1>
            <p>Welcome back, {{ auth()->user()->name }}. Review the latest activity across SaigonBite.</p>
        </div>
        @if(auth()->user()->role === 'admin')
            <a class="button secondary" href="{{ route('admin.dashboard') }}">Catalog overview</a>
        @endif
    </div>

    @if(auth()->user()->role === 'admin')
    <section class="operations-stats" aria-label="Platform totals">
        <article><span>Orders</span><strong>{{ $stats['orders'] }}</strong></article>
        <article><span>Hubs</span><strong>{{ $stats['hubs'] }}</strong></article>
        <article><span>Brands</span><strong>{{ $stats['brands'] }}</strong></article>
        <article><span>Deliveries</span><strong>{{ $stats['deliveries'] }}</strong></article>
    </section>

    <nav class="operations-tabs" aria-label="Operations modules">
        <button type="button" data-panel="orders">Orders</button>
        <button type="button" data-panel="hubs">Hubs</button>
        <button type="button" data-panel="kitchen">Kitchen</button>
        <button type="button" data-panel="kitchen-staff">Kitchen Accounts</button>
        <button type="button" data-panel="deliveries">Deliveries</button>
        <button type="button" data-panel="reports">Reports</button>
    </nav>
    @endif

    <section id="panel" class="operations-panel" data-active-panel="{{ $activePanel }}" aria-live="polite">
        <div class="operations-empty"><h2>{{ auth()->user()->role === 'admin' ? 'Choose a workspace section' : 'Loading reports' }}</h2><p>{{ auth()->user()->role === 'admin' ? 'Use the navigation above to manage hubs, orders, kitchen activity, deliveries, and reports.' : 'Your report summary is loading.' }}</p></div>
    </section>
</div>

@include('admin.hubs')
@include('manager.reports')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/hubs.js') }}"></script>
    <script src="{{ asset('assets/js/reports.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}?v=20261130-2"></script>
@endpush
