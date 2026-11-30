
@extends('layouts.app')

@section('title', 'Delivery Result | SaigonBite')
@section('role', 'Shipper')
@section('role_short', 'SH')

@section('styles')

    <link rel="stylesheet"
          href="{{ asset('css/app.css') }}">

    <link rel="stylesheet"
          href="{{ asset('css/delivery.css') }}">

@endsection

@section('content')

<div class="delivery-result-page"
     id="delivery-result-page"
     data-delivery-id="{{ $deliveryId }}">

    <p class="breadcrumb">
        WORKSPACE / DELIVERY
    </p>

    <h1 class="page-title">Delivery Result</h1>

    <p class="page-description">
        Record the delivery outcome and cash collection
        when COD applies.
    </p>

    <div class="result-grid">

        <!-- SUCCESSFUL DELIVERY -->
        <div class="result-card" id="success-section">

            <div class="result-heading">

                <h2>Successful Delivery</h2>

                <span class="result-badge success-badge">
                    DELIVERED
                </span>

            </div>

            <p class="muted">
                Confirm the order has been handed
                to the customer.
            </p>

            <hr>

            <h3>Delivery information</h3>

            <div class="result-info">
                <span>Order ID</span>
                <strong id="success-order-id">—</strong>
            </div>

            <div class="result-info">
                <span>Delivery time</span>
                <strong id="delivery-time">
                    Recorded when confirmed
                </strong>
            </div>

            <hr>

            <h3>Cash on Delivery (COD)</h3>

            <p class="muted small-text">
                Complete this section only when
                the payment method is COD.
            </p>

            <div class="result-form-group"
                 id="cod-section">

                <label for="cod-amount">
                    Cash collected amount
                </label>

                <input
                    type="number"
                    id="cod-amount"
                    min="0"
                    step="1"
                    placeholder="Enter amount collected"
                >

            </div>

            <button type="button"
                    id="confirm-cod"
                    class="result-button secondary-button">

                Confirm COD Collection

            </button>

            <button type="button"
                    id="confirm-success"
                    class="result-button success-button">

                Confirm Successful Delivery

            </button>

            <p class="muted small-text">
                Delivery and payment changes must be
                saved before success is displayed.
            </p>

        </div>


        <!-- FAILED DELIVERY -->

        <section class="result-card">

            <div class="result-heading">

                <h2>Failed Delivery</h2>

                <span class="result-badge failed-badge">
                    FAILED
                </span>

            </div>

            <p class="muted">
                If the order cannot be delivered,
                record the reason.
            </p>

            <hr>

            <h3>Delivery information</h3>

            <div class="result-info">
                <span>Order ID</span>
                <strong id="failed-order-id">—</strong>
            </div>

            <div class="result-form-group">

                <label for="failure-reason">
                    Failure reason
                </label>

                <input
                    type="text"
                    id="failure-reason"
                    maxlength="500"
                    placeholder="Enter the reason for failed delivery..."
                >

            </div>

            <button type="button"
                    id="report-failure"
                    class="result-button failure-button">

                Report Delivery Failure

            </button>

            <p class="muted small-text">
                The failure reason and failed delivery
                status are recorded.
            </p>

        </section>

    </div>

    <div id="result-message"
         role="status"
         aria-live="polite">
    </div>

    <a href="{{ route('deliveries.index') }}"
       class="back-link">

        &larr; Back to Deliveries

    </a>

</div>

@endsection
@section('scripts')
    <script src="{{ asset('js/delivery-result.js') }}"></script>
@endsection
