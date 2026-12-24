@php($brand = \App\Models\SiteSetting::current())
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand->name }}</title>
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('app.css') }}">
</head>
<body style="--accent: {{ $brand->accent_color }}; --accent-text: {{ $brand->foreground($brand->accent_color) }}; --nav-bg: {{ $brand->sidebar_color }}; --nav-text: {{ $brand->foreground($brand->sidebar_color) }};">
@auth
    <div class="app-shell" id="app-shell">
        <aside class="sidebar" id="app-sidebar" aria-label="Sidebar">
            <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="{{ $brand->name }}">
                @include('layouts.brand-mark')
                <span class="nav-label">{{ $brand->name }}</span>
            </a>

            <nav class="sidebar-nav" aria-label="Main navigation">
                <x-nav-link route="dashboard" icon="⌂">Dashboard</x-nav-link>
                @can('access-admin')
                    <div class="nav-heading">Operations</div>
                    <x-nav-link route="admin.pos" icon="▤">Point of Sale</x-nav-link>
                    <x-nav-link route="admin.pos.inventory" icon="▦">Inventory</x-nav-link>
                    <x-nav-link route="admin.crm" icon="◈">CRM Pipeline</x-nav-link>
                    <x-nav-link route="admin.members" icon="◎">Members</x-nav-link>
                    <x-nav-link route="admin.attendance" icon="✓">Attendance roster</x-nav-link>
                    <x-nav-link route="admin.payments" icon="$">Membership payments</x-nav-link>
                    <x-nav-link route="admin.reports" icon="◫">Reports</x-nav-link>
                    <x-nav-link route="admin.site" icon="⚙">Site Administration</x-nav-link>
                @endcan

                <div class="nav-heading">My gym</div>
                <x-nav-link route="attendance" icon="✓">My attendance</x-nav-link>
                <x-nav-link route="workouts" icon="↗">Workouts</x-nav-link>
                <x-nav-link route="journal" icon="▧">Journal</x-nav-link>
                <x-nav-link route="nutrition" icon="◉">Nutrition</x-nav-link>
                <x-nav-link route="profile" icon="○">Profile</x-nav-link>
            </nav>
            <form class="sidebar-footer" method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link" aria-label="Sign out" title="Sign out">
                    <span class="nav-icon" aria-hidden="true">↪</span><span class="nav-label">Sign out</span>
                </button>
            </form>
        </aside>
        <button type="button" id="sidebar-overlay" class="sidebar-overlay" aria-label="Close navigation"></button>

        <div class="app-content">
            <header class="topbar">
                <button type="button" class="secondary sidebar-toggle" id="sidebar-toggle" aria-controls="app-sidebar" aria-expanded="true" aria-label="Toggle navigation">☰</button>
                <span class="topbar-name">{{ auth()->user()->name }}</span>
                <span class="topbar-date">{{ today()->format('D, M j') }}</span>
            </header>
            <main class="app-main">{{ $slot }}</main>
        </div>
    </div>
    <script>
        (() => {
            const shell = document.getElementById('app-shell');
            const toggle = document.getElementById('sidebar-toggle');
            const overlay = document.getElementById('sidebar-overlay');
            const sidebar = document.getElementById('app-sidebar');
            const mobile = matchMedia('(max-width: 54rem)');
            let collapsed = false;
            try { collapsed = localStorage.getItem('gym-sidebar-collapsed') === '1'; } catch {}
            let open = false;

            const update = () => {
                shell.classList.toggle('is-collapsed', !mobile.matches && collapsed);
                shell.classList.toggle('is-open', mobile.matches && open);
                sidebar.inert = mobile.matches && !open;
                toggle.setAttribute('aria-expanded', String(mobile.matches ? open : !collapsed));
            };
            const close = () => {
                open = false;
                update();
                toggle.focus();
            };

            toggle.addEventListener('click', () => {
                if (mobile.matches) {
                    open = !open;
                } else {
                    collapsed = !collapsed;
                    try { localStorage.setItem('gym-sidebar-collapsed', collapsed ? '1' : '0'); } catch {}
                }
                update();
                if (mobile.matches && open) sidebar.querySelector('a')?.focus();
            });
            overlay.addEventListener('click', close);
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && open) close();
            });
            mobile.addEventListener('change', () => { open = false; update(); });
            update();
        })();
    </script>
@else
    <div class="guest-shell">
        <header class="guest-brand">@include('layouts.brand-mark') <strong>{{ $brand->name }}</strong></header>
        <main>{{ $slot }}</main>
    </div>
@endauth
@livewireScripts
</body>
</html>
