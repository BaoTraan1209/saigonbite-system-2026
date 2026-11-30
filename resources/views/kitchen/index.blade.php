
@extends('layouts.app')

@section('title', 'Kitchen Orders | SaigonBite')

@section('role', 'Kitchen Staff')

@section('role_short', 'KS')

@section('styles')
    <link rel="stylesheet"
          href="{{ asset('css/kitchen.css') }}">
@endsection

@section('content')

    <h1 class="page-title">
        Kitchen Order Management
    </h1>

    <p class="page-description">
        View accepted orders and manage food
        preparation status.
    </p>

    

    <div class="stats-grid">

        <div class="stat-card confirmed">
            <span>Confirmed</span>
            <h2 id="count-confirmed">0</h2>
            <small>Orders waiting</small>
        </div>

        <div class="stat-card preparing">
            <span>Preparing</span>
            <h2 id="count-preparing">0</h2>
            <small>In progress</small>
        </div>

        <div class="stat-card ready">
            <span>Ready</span>
            <h2 id="count-ready">0</h2>
            <small>Awaiting pickup</small>
        </div>

        <div class="stat-card on-hold">
            <span>New Orders</span>
            <h2 id="count-submitted">0</h2>
            <small>Awaiting confirmation</small>
        </div>

    </div>

    <section class="order-card">

        <div class="order-card-header">

            <div>
                <h2>Accepted Orders</h2>
                <p>Manage kitchen preparation.</p>
            </div>

            <input type="search"
                id="search-order"
                placeholder="Search order ID...">

        </div>

        <div class="filter-tabs">

            <button class="filter-btn active"
                    data-status="all">
                All Orders
            </button>

            <button class="filter-btn"
                    data-status="submitted">
                New Orders
            </button>

            <button class="filter-btn"
                    data-status="accepted">
                Confirmed
            </button>

            <button class="filter-btn"
                    data-status="preparing">
                Preparing
            </button>

            <button class="filter-btn"
                    data-status="ready">
                Ready
            </button>

        </div>

        <div class="table-wrapper">

            <table class="order-table">

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Hub</th>
                        <th>Items</th>
                        <th>Order Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody id="order-table-body">

                    <tr>
                        <td colspan="6">
                            Loading orders...
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

        <p id="order-count"></p>

    </section>


@endsection
@section('scripts')
    <script src="{{ asset('js/kitchen.js') }}"></script>
@endsection
