
@extends('layouts.app')

@section('title', 'Ready Orders | SaigonBite')
@section('role', 'Shipper')
@section('role_short', 'SP')

@section('styles')
    <link rel="stylesheet"
          href="{{ asset('css/kitchen.css') }}">

    <link rel="stylesheet"
          href="{{ asset('css/delivery.css') }}">
@endsection

@section('content')

<p class="breadcrumb">
    WORKSPACE / DELIVERY
</p>

<h1 class="page-title">Ready Orders</h1>

<p class="page-description">
    View orders ready for delivery and
    available for shipper pickup.
</p>

<!-- STATISTICS -->

<div class="delivery-stats">

    <div class="stat-card ready">

        <span>READY FOR PICKUP</span>

        <h2 id="count-waiting">0</h2>

        <small>Orders available</small>

    </div>

    <div class="stat-card preparing">

        <span>DELIVERING</span>

        <h2 id="count-delivering">0</h2>

        <small>Orders in progress</small>

    </div>

</div>

<!-- DELIVERY LIST -->

<section class="order-card">

    <div class="order-card-header">

        <div>
            <h2>Ready Orders</h2>

            <p>
                Select an order to view
                delivery information.
            </p>
        </div>

        <input type="search"
               id="search-delivery"
               placeholder="Search order ID...">

    </div>

    <div class="filter-tabs">

        <button class="filter-btn active"
                data-status="available">
            Ready Orders
        </button>

        <button class="filter-btn"
                data-status="picked_up">
            Delivering
        </button>

        <button class="filter-btn"
                data-status="delivered">
            Delivered
        </button>

        <button class="filter-btn"
                data-status="failed">
            Failed
        </button>

        <button class="filter-btn"
                data-status="all">
            All Orders
        </button>

    </div>

    <div class="table-wrapper">

        <table class="order-table">

            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Hub</th>
                    <th>Ready Time</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody id="delivery-table-body">
                <tr>
                    <td colspan="6">
                        Loading deliveries...
                    </td>
                </tr>
            </tbody>

        </table>

    </div>

    <p id="delivery-count"
       class="muted">
    </p>

</section>

@endsection

@section('scripts')
    <script src="{{ asset('js/delivery.js') }}">
    </script>
@endsection
