
@extends('layouts.app')

@section('title', 'Delivery Details | SaigonBite')
@section('role', 'Shipper')
@section('role_short', 'SP')

@section('styles')
    <link rel="stylesheet"
          href="{{ asset('css/kitchen.css') }}">

    <link rel="stylesheet"
          href="{{ asset('css/delivery.css') }}">
@endsection

@section('content')

<div id="delivery-details-page"
     data-delivery-id="{{ $deliveryId }}">

    <p class="breadcrumb">
        WORKSPACE / DELIVERY / DETAILS
    </p>

    <h1 class="page-title">
        Delivery Details
    </h1>

    <p class="page-description">
        Review delivery information and confirm
        order pickup.
    </p>

    <p id="page-message" role="status"></p>

    <div class="details-grid">

        <!-- LEFT COLUMN -->

        <div class="details-left">

            <!-- ORDER INFORMATION -->

            <section class="detail-card">

                <div class="detail-header">

                    <h2 id="order-code">
                        Loading...
                    </h2>

                    <span id="delivery-status"
                          class="status-badge">
                        —
                    </span>

                </div>

                <p class="muted" id="order-meta"></p>

                <hr>

                <div class="info-row">
                    <span>Order total</span>
                    <strong id="order-total">—</strong>
                </div>

                <div class="info-row">
                    <span>Payment method</span>
                    <strong id="payment-method">—</strong>
                </div>

            </section>

            <!-- CUSTOMER INFORMATION -->

            <section class="detail-card">

                <h2>Delivery Information</h2>

                <p class="muted">
                    Customer information and delivery
                    destination.
                </p>

                <hr>

                <div class="info-row">
                    <span>Customer</span>
                    <strong id="customer-name">—</strong>
                </div>

                <div class="info-row">
                    <span>Phone number</span>
                    <strong id="customer-phone">—</strong>
                </div>

                <div class="info-row">
                    <span>Delivery address</span>
                    <strong id="delivery-address">—</strong>
                </div>

                <div class="info-row">
                    <span>Order notes</span>
                    <strong id="order-notes">—</strong>
                </div>

            </section>

        </div>

        <!-- RIGHT COLUMN -->

        <section class="detail-card">

            <h2>Pickup Confirmation</h2>

            <p class="muted">
                Assign a shipper and confirm
                pickup from the kitchen hub.
            </p>

            <hr>

            <p class="muted">Pickup status</p>

            <span id="pickup-status"
                  class="status-badge">
                —
            </span>

            <!-- SHIPPER INFORMATION -->

            <div class="form-group">

                <label for="shipper-name">
                    Shipper name
                </label>

                <input type="text"
                       id="shipper-name"
                       maxlength="100"
                       placeholder="Enter shipper name"
                       disabled>

            </div>

            <div class="form-group">

                <label for="shipper-phone">
                    Shipper phone
                </label>

                <input type="tel"
                       id="shipper-phone"
                       maxlength="20"
                       placeholder="Enter phone number"
                       disabled>

            </div>

            <button id="assign-shipper"
                    class="primary-btn"
                    type="button"
                    disabled>
                Assign Shipper
            </button>

            <button id="confirm-pickup"
                    class="primary-btn"
                    type="button"
                    disabled>
                Confirm Pickup
            </button>

            <a id="delivery-result-link"
               class="primary-btn"
               href="{{ route('deliveries.result', ['id' => $deliveryId]) }}"
               hidden>
                Confirm Delivery Outcome
            </a>

            <p id="pickup-description"
               class="muted small-text">
                Loading pickup information...
            </p>

        </section>

    </div>

    <a href="{{ route('deliveries.index') }}"
       class="back-link">
        &larr; Back to Ready Orders
    </a>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/delivery-details.js') }}">
    </script>
@endsection
