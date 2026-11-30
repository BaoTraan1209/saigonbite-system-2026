
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SaigonBite')</title>

    @yield('styles')
</head>

<body>

    
    <header class="sb-header">

        <a href="{{ url('/') }}" class="sb-logo">
            <span class="sb-logo-icon">S</span>
            <span>Saigon<span class="sb-orange">Bite</span></span>
        </a>

        <nav class="sb-nav">

            <a href="{{ url('/') }}">
                Dashboard
            </a>

            <a href="{{ url('/kitchen') }}"
               class="{{ request()->is('kitchen*') ? 'active' : '' }}">
                Kitchen Orders
            </a>

            <a href="{{ url('/deliveries') }}"
               class="{{ request()->is('deliveries*') ? 'active' : '' }}">
                Deliveries
            </a>

        </nav>

        <div class="sb-user">
            <div class="sb-avatar">
                @yield('role_short', 'SB')
            </div>

            <div>
                <strong>@yield('role', 'Staff')</strong>
                <small>SaigonBite</small>
            </div>
        </div>

    </header>

    
    <main class="sb-container">

        @yield('content')

    </main>

    
    <footer class="sb-footer">
        &copy; 2026 SaigonBite.
        Online Food Delivery Hub Platform.
    </footer>

    @yield('scripts')

</body>
</html>
