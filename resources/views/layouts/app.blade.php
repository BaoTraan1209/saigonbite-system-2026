
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SaigonBite')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">

    @yield('styles')
    <link rel="stylesheet" href="{{ asset('css/system-ui.css') }}?v=20261130-1">
</head>

<body class="staff-shell">

    
    <header class="sb-header">

        <a href="{{ url('/') }}" class="sb-logo">
            <span class="sb-logo-icon">S</span>
            <span>Saigon<span class="sb-orange">Bite</span></span>
        </a>

        <nav class="sb-nav">

            <a href="{{ url('/') }}">
                Dashboard
            </a>

            @if(in_array(auth()->user()->role, ['admin', 'kitchen'], true))
                <a href="{{ url('/kitchen') }}" class="{{ request()->is('kitchen*') ? 'active' : '' }}">Kitchen Orders</a>
            @endif
            @if(in_array(auth()->user()->role, ['admin', 'delivery'], true))
                <a href="{{ url('/deliveries') }}" class="{{ request()->is('deliveries*') ? 'active' : '' }}">Deliveries</a>
            @endif

        </nav>

        <div class="sb-user">
            <div class="sb-avatar">
                @yield('role_short', 'SB')
            </div>

            <div>
                <strong>@yield('role', 'Staff')</strong>
                <small>SaigonBite</small>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-left:16px">
                @csrf
                <button type="submit" style="border:1px solid currentColor;border-radius:20px;background:transparent;padding:7px 10px;color:inherit;cursor:pointer">Switch account</button>
            </form>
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
