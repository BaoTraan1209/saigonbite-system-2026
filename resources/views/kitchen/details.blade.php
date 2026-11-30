
@extends('layouts.app')

@section('title', 'Order Details | SaigonBite')

@section('role', 'Kitchen Staff')

@section('role_short', 'KS')

@section('styles')
    <link rel="stylesheet"
          href="{{ asset('css/kitchen.css') }}">
@endsection

@section('content')

<div id="order-details-page"
     data-order-id="{{ $orderId }}">

    <p class="breadcrumb">
        WORKSPACE / KITCHEN / ORDER DETAILS
    </p>

    <h1 class="page-title">Order Details</h1>

    <p class="page-description">
        Review the confirmed order and start preparation.
    </p>

    <p id="page-message" role="status"></p>

    <div class="details-grid">

        <!-- LEFT COLUMN -->
        <div class="details-left">

            <!-- ORDER INFORMATION -->
            <section class="detail-card">

                <div class="detail-header">
                    <h2 id="order-code">Loading...</h2>

                    <span id="order-status"
                          class="status-badge">
                        —
                    </span>
                </div>

                <p id="order-meta" class="muted"></p>

                <hr>

                <div class="info-row">
                    <span>Customer</span>
                    <strong id="customer-name">—</strong>
                </div>

                <div class="info-row">
                    <span>Delivery address</span>
                    <strong id="delivery-address">—</strong>
                </div>

                <div class="info-row">
                    <span>Payment method</span>
                    <strong id="payment-method">—</strong>
                </div>

            </section>

            <!-- ORDER ITEMS -->
            <section class="detail-card">

                <h2>Order Items</h2>

                <div class="table-wrapper">

                    <table class="order-table">

                        <thead>
                            <tr>
                                <th>Menu Item</th>
                                <th>Quantity</th>
                                <th>Notes</th>
                            </tr>
                        </thead>

                        <tbody id="items-body">
                        </tbody>

                    </table>

                </div>

                <p class="muted" id="total-items">
                    Total items: 0
                </p>

            </section>

        </div>

        <!-- RIGHT COLUMN -->
        <aside class="detail-card preparation-card">

            <h2>Preparation</h2>

            <p class="muted">
                Review the order details before
                starting food preparation.
            </p>

            <hr>

            <p class="muted">Current order status</p>

            <span id="preparation-status"
                  class="status-badge">
                —
            </span>

            <h4>Kitchen instructions</h4>

            <p id="kitchen-instructions" class="muted">
                Prepare all listed items and check
                quantities before packing the order.
            </p>

            <button id="start-preparation"
                    class="primary-btn"
                    type="button"
                    disabled>
                Start Preparation
            </button>
            <a id="continue-preparation"
                class="back-link"
                href="{{ route('kitchen.preparation', ['id' => $orderId]) }}"
                hidden>
                    Continue Preparation &rarr;
            </a>

            <p class="muted small-text">
                The order status will change to
                Preparing after confirmation.
            </p>

        </aside>

    </div>

    <a href="{{ route('kitchen.index') }}"
       class="back-link">
        &larr; Back to Kitchen Orders
    </a>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/kitchen-details.js') }}">
    </script>
@endsection
