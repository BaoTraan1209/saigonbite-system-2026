
@extends('layouts.app')

@section('title', 'Preparation Status | SaigonBite')
@section('role', 'Kitchen Staff')
@section('role_short', 'KS')

@section('styles')
    <link rel="stylesheet"
          href="{{ asset('css/kitchen.css') }}">
@endsection

@section('content')

<div id="preparation-page"
     data-order-id="{{ $orderId }}">

    <p class="breadcrumb">
        WORKSPACE / KITCHEN / PREPARATION
    </p>

    <h1 class="page-title">
        Preparation Status
    </h1>

    <p class="page-description">
        Track preparation progress and update
        the order status.
    </p>

    <p id="page-message" role="status"></p>

    <div class="details-grid">

        <!-- LEFT COLUMN -->
        <section class="detail-card">

            <div class="detail-header">

                <h2 id="order-code">
                    Loading...
                </h2>

                <span id="order-status"
                      class="status-badge">
                    —
                </span>

            </div>

            <p id="preparation-description"
               class="muted">
                Loading order information...
            </p>

            <!-- PROGRESS BAR -->

            <div class="progress-track">
                <div id="progress-fill"
                     class="progress-fill">
                </div>
            </div>

            <!-- PROGRESS STEPS -->

            <div class="progress-steps">

                <div id="step-confirmed"
                     class="progress-step">
                    <strong>1. Confirmed</strong>
                    <small>Order accepted</small>
                </div>

                <div id="step-preparing"
                     class="progress-step">
                    <strong>2. Preparing</strong>
                    <small>Food preparation</small>
                </div>

                <div id="step-ready"
                     class="progress-step">
                    <strong>3. Ready</strong>
                    <small>Awaiting pickup</small>
                </div>

            </div>

        </section>

        <!-- RIGHT COLUMN -->

        <section class="detail-card">

            <h2>Preparation Checklist</h2>

            <p class="muted">
                Complete all tasks before
                marking the order ready.
            </p>

            <hr>

            <label class="checklist-item">
                <input type="checkbox"
                       class="prep-check">
                Prepare all ordered items
            </label>

            <label class="checklist-item">
                <input type="checkbox"
                       class="prep-check">
                Check item quantities
            </label>

            <label class="checklist-item">
                <input type="checkbox"
                       class="prep-check">
                Pack the complete order
            </label>

            <p id="checklist-count"
               class="muted">
                0/3 tasks completed
            </p>

            <button id="mark-ready"
                    class="primary-btn"
                    type="button"
                    disabled>
                Mark Ready
            </button>

        </section>

    </div>

    <a href="{{ route('kitchen.index') }}"
       class="back-link">
        &larr; Back to Kitchen Orders
    </a>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/kitchen-preparation.js') }}">
    </script>
@endsection
