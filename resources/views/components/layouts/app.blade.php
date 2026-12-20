<!DOCTYPE html>
<html lang="en">
@php
    $settings = [];
    try { $settings = \App\Models\SystemSetting::allGrouped(); } catch (Throwable $e) {}
    $systemName = $settings['system_name'] ?? 'Gym Management System';
    $systemColor = $settings['system_color'] ?? '#1d4ed8';
    $systemLogo = $settings['system_logo'] ?? '';
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Gym Management System' }}</title>
    <x-site-icon :logo="$systemLogo" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @if(request()->routeIs('members', 'memberships', 'admin.users', 'attendance', 'payments', 'inventory', 'expenses', 'reports'))
        <link rel="stylesheet" href="{{ asset('css/admin-tables.css') }}?v={{ filemtime(public_path('css/admin-tables.css')) }}">
    @endif
    @livewireStyles
    <style>
        body { font-family: 'Inter', sans-serif; }
        svg.lucide { display:inline-block; flex:none; vertical-align:middle }
        .sidebar-nav-link .lucide { width:19px; height:19px }
        #collapseSidebar {
            position:absolute; right:-1px; top:17px; transform:translateX(50%);
            display:grid; place-items:center; width:30px; height:30px; z-index:2;
            background:#fff; color:#253756; border:1px solid #d6dfeb; border-radius:50%;
            box-shadow:0 2px 6px #10274b22;
        }
        #collapseSidebar:hover { background:#eff6ff; color:#1d4ed8 }
        #collapseSidebar .lucide { transition:transform .18s ease }
        .sidebar-collapsed #collapseSidebar .lucide { transform:rotate(180deg) }
        #openLogoutModal {
            border:1px solid #ced9ea; color:#17243c; background:#fff;
            box-shadow:0 2px 5px #0f172a1f;
        }
        #openLogoutModal:hover { background:#fff1f2; color:#be123c; border-color:#fda4af }
        #openLogoutModal:focus-visible, #collapseSidebar:focus-visible { outline:3px solid #93c5fd; outline-offset:2px }
        .account-dialog { margin:auto; width:min(395px,calc(100vw - 32px)); padding:0; border:0; border-radius:20px; color:#101f37; box-shadow:0 24px 80px #0619364d }
        .account-dialog::backdrop { background:#0b183a73; backdrop-filter:blur(4px) }
        .sidebar-collapsed .nav-label, .sidebar-collapsed .brand-name, .sidebar-collapsed .section-label { display:none; }
        .sidebar-collapsed .nav-item { justify-content:center; }
        .sidebar-nav-link { color: rgba(255, 255, 255, 0.78); }
        .sidebar-nav-link:hover, .sidebar-nav-link.active { background: rgba(255, 255, 255, 0.16); color: #fff; }
        .sidebar-muted { color: rgba(255, 255, 255, 0.58); }
        @media (max-width:767px) {
            #mainContent { margin-left:0 !important }
            #sidebar { visibility:hidden; transform:translateX(-100%) }
            #sidebar.mobile-open { visibility:visible; transform:none }
        }
        @keyframes gms-spin { to { transform: rotate(360deg); } }
        .gms-spinner { animation: gms-spin .75s linear infinite; }

        #loginPassword::-ms-reveal,
        #loginPassword::-ms-clear { display: none; }
        #loginPassword::-webkit-credentials-auto-fill-button,
        #loginPassword::-webkit-textfield-decoration-container { display: none; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
@auth
    <div id="appShell" class="flex min-h-screen">
        <button type="button" id="sidebarBackdrop" aria-label="Close menu" class="fixed inset-0 z-30 hidden bg-slate-950/40 md:hidden"></button>
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-black/10 shadow-xl transition-all duration-200" style="background-color: {{ $systemColor }}">
            <div class="flex h-16 shrink-0 items-center px-4">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" aria-label="Gym home">
                    @if($systemLogo)
                        <img src="{{ asset('storage/'.$systemLogo) }}" class="h-10 w-10 shrink-0 rounded-lg bg-white object-contain ring-1 ring-white/20" alt="{{ $systemName }} logo">
                    @else
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/15 text-white ring-1 ring-white/20"><x-icon name="dumbbell" /></div>
                    @endif
                    <div class="brand-name min-w-0"><p class="truncate text-sm font-bold text-white">{{ $systemName }}</p><p class="sidebar-muted text-[11px]">GMS · POS · CRM</p></div>
                </a>
                <button id="collapseSidebar" type="button" title="Collapse sidebar" aria-label="Collapse sidebar" aria-controls="sidebar" aria-expanded="true">
                    <x-icon name="chevron-left" size="18" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="section-label sidebar-muted px-3 pb-2 text-[11px] font-bold uppercase tracking-wider">Management</p>
                <a href="{{ route('dashboard') }}" aria-label="Dashboard" title="Dashboard" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-icon name="layout-dashboard" class="w-5" /><span class="nav-label">Dashboard</span></a>
                <a href="{{ route('members') }}" aria-label="Members" title="Members" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('members') || request()->routeIs('admin.users') ? 'active' : '' }}"><x-icon name="users" class="w-5" /><span class="nav-label">Members</span></a>
                <a href="{{ route('memberships') }}" aria-label="Memberships" title="Memberships" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('memberships') ? 'active' : '' }}"><x-icon name="badge-check" class="w-5" /><span class="nav-label">Memberships</span></a>
                <a href="{{ route('attendance') }}" aria-label="Attendance" title="Attendance" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('attendance') ? 'active' : '' }}"><x-icon name="calendar-check" class="w-5" /><span class="nav-label">Attendance</span></a>

                <p class="section-label sidebar-muted px-3 pb-2 pt-5 text-[11px] font-bold uppercase tracking-wider">Operations</p>
                <a href="{{ route('pos') }}" aria-label="POS / Billing" title="POS / Billing" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('pos') ? 'active' : '' }}"><x-icon name="receipt-text" class="w-5" /><span class="nav-label">POS / Billing</span></a>
                <a href="{{ route('payments') }}" aria-label="Payments" title="Payments" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('payments') ? 'active' : '' }}"><x-icon name="circle-check" class="w-5" /><span class="nav-label">Payments</span></a>
                <a href="{{ route('inventory') }}" aria-label="Inventory" title="Inventory" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('inventory') ? 'active' : '' }}"><x-icon name="package" class="w-5" /><span class="nav-label">Inventory</span></a>
                <a href="{{ route('expenses') }}" aria-label="Expenses" title="Expenses" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('expenses') ? 'active' : '' }}"><x-icon name="shopping-bag" class="w-5" /><span class="nav-label">Expenses</span></a>
                <a href="{{ route('reports') }}" aria-label="Reports" title="Reports" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('reports') ? 'active' : '' }}"><x-icon name="chart-pie" class="w-5" /><span class="nav-label">Reports</span></a>
                <a href="{{ route('recycle-bin') }}" aria-label="Recycle Bin" title="Recycle Bin" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('recycle-bin') ? 'active' : '' }}"><x-icon name="trash-2" class="w-5" /><span class="nav-label">Recycle Bin</span></a>

                <p class="section-label sidebar-muted px-3 pb-2 pt-5 text-[11px] font-bold uppercase tracking-wider">Administration</p>
                <a href="{{ route('admin.settings') }}" aria-label="Site Administration" title="Site Administration" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('admin.settings') ? 'active' : '' }}"><x-icon name="sliders-horizontal" class="w-5" /><span class="nav-label">Site Administration</span></a>
            </nav>

            <div class="shrink-0 border-t border-white/20 p-3">
                <a href="{{ route('profile') }}" aria-label="Profile" title="Profile" class="sidebar-nav-link nav-item flex items-center gap-3 rounded-lg px-3 py-2.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/20 text-sm font-bold text-white ring-1 ring-white/25">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                    <div class="nav-label min-w-0"><p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p><p class="sidebar-muted text-xs">{{ ucfirst(auth()->user()->role) }}</p></div>
                </a>
                <button type="button" id="openLogoutModal" aria-haspopup="dialog" aria-label="Sign out" title="Sign out"
                        class="nav-item mt-2 flex h-11 w-full items-center justify-center gap-2 rounded-lg text-sm font-semibold">
                    <x-icon name="log-out" size="18" /><span class="nav-label">Sign out</span>
                </button>
            </div>
        </aside>

        <div id="mainContent" class="ml-64 min-w-0 flex-1 transition-all duration-200">
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
                <button type="button" id="openSidebar" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false" class="h-9 w-9 rounded-lg border border-slate-200 md:hidden"><x-icon name="menu" /></button>
                <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold text-slate-900">{{ $systemName }}</p><p class="text-xs text-slate-500">Gym Management System</p></div>
                <a href="{{ route('notifications') }}" aria-label="Notifications" title="Notifications" class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50"><x-icon name="bell" /></a>
            </header>
            <main class="p-3 sm:p-6">{{ $slot ?? '' }}</main>
        </div>
        @if(request()->routeIs('dashboard') && session()->pull('show_welcome', false))
            <dialog id="welcomeModal" class="account-dialog" aria-labelledby="welcomeTitle" aria-describedby="welcomeMessage">
                <form method="dialog" class="relative overflow-hidden rounded-[20px] bg-white p-7 text-center">
                    <div class="absolute inset-x-0 top-0 h-1.5" style="background:{{ $systemColor }}"></div>
                    <button type="submit" aria-label="Close welcome" class="absolute right-4 top-4 grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100">
                        <x-icon name="x" size="18" />
                    </button>
                    <div class="mx-auto mt-2 grid h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-blue-700">
                        <x-icon name="hand" size="32" class="rotate-[-15deg]" />
                    </div>
                    <h2 id="welcomeTitle" class="mt-5 break-words text-2xl font-bold tracking-tight">Welcome back, {{ auth()->user()->name }}!</h2>
                    <p id="welcomeMessage" class="mt-2 break-words text-sm leading-6 text-slate-600">You’re signed in to {{ $systemName }}.</p>
                    <button type="submit" autofocus class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                        Continue to dashboard <x-icon name="arrow-right" size="17" />
                    </button>
                </form>
            </dialog>
        @endif

        <dialog id="logoutModal" class="account-dialog" aria-labelledby="logoutModalTitle">
            <div class="bg-white p-6">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-800"><x-icon name="log-out" size="22" /></div>
                <h2 id="logoutModalTitle" class="mt-4 text-center text-lg font-bold">Sign out?</h2>
                <p class="mt-2 text-center text-sm text-slate-500">Are you sure you want to end your session?</p>
                <div class="mt-6 flex gap-3">
                    <form method="dialog" class="flex-1">
                        <button type="submit" autofocus class="w-full rounded-lg border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</button>
                    </form>
                    <form id="logoutForm" method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button id="confirmLogout" type="submit" class="flex h-full w-full items-center justify-center gap-2 rounded-lg border border-slate-900 bg-slate-900 px-4 py-3 text-sm font-bold text-white disabled:opacity-75">
                            <x-icon name="log-out" size="16" /><span>Sign out</span>
                        </button>
                    </form>
                </div>
            </div>
        </dialog>

        @if(session('success') || session('error'))
            @php
                $actionMessage = session('success') ?: session('error');
                $actionSuccess = (bool) session('success');
            @endphp
            <div id="actionNoticeModal" class="fixed left-1/2 top-1/2 z-200 w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 -translate-y-1/2 rounded-xl border border-slate-200 bg-white p-5 text-center shadow-2xl" role="alert">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $actionSuccess ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                        <x-icon :name="$actionSuccess ? 'circle-check' : 'circle-alert'" />
                    </div>
                    <div class="min-w-0 flex-1"><p class="text-sm font-bold text-slate-900">{{ $actionSuccess ? 'Success' : 'Action failed' }}</p><p class="mt-1 text-sm text-slate-500">{{ $actionMessage }}</p></div>
                    <button type="button" id="closeActionNotice" aria-label="Close notice" class="text-slate-400 hover:text-slate-700"><x-icon name="x" /></button>
                </div>
            </div>
        @endif
    </div>
@else
    <main class="min-h-screen">{{ $slot ?? '' }}</main>
@endauth

<script>
(function () {
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('mainContent');
    const button = document.getElementById('collapseSidebar');
    const mobile = window.matchMedia('(max-width:767px)');
    const menu = document.getElementById('openSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    function showMenu(open) {
        sidebar.classList.toggle('mobile-open', open);
        backdrop.classList.toggle('hidden', !open);
        menu.setAttribute('aria-expanded', String(open));
    }
    if (sidebar && button) {
        function apply(collapsed) {
            sidebar.classList.toggle('sidebar-collapsed', collapsed);
            sidebar.style.width = collapsed ? '72px' : '256px';
            if (main) main.style.marginLeft = collapsed ? '72px' : '256px';
            const label = mobile.matches ? 'Close menu' : (collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            button.title = label;
            button.setAttribute('aria-label', label);
            button.setAttribute('aria-expanded', String(!collapsed));
        }
        function syncSidebar() {
            showMenu(false);
            apply(!mobile.matches && localStorage.getItem('gymSidebarCollapsed') === 'true');
        }
        syncSidebar();
        mobile.addEventListener('change', syncSidebar);
        menu.addEventListener('click', () => showMenu(true));
        backdrop.addEventListener('click', () => showMenu(false));
        document.addEventListener('keydown', event => { if (event.key === 'Escape') showMenu(false); });
        button.addEventListener('click', function () {
            if (mobile.matches) return showMenu(false);
            const collapsed = !sidebar.classList.contains('sidebar-collapsed');
            localStorage.setItem('gymSidebarCollapsed', String(collapsed));
            apply(collapsed);
        });
    }

    const welcome = document.getElementById('welcomeModal');
    const logout = document.getElementById('logoutModal');
    if (!logout) return;

    welcome?.showModal();
    for (const dialog of [welcome, logout]) {
        if (!dialog) continue;
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
        window.addEventListener('pagehide', () => dialog.close());
    }

    const confirmButton = document.getElementById('confirmLogout');
    document.getElementById('openLogoutModal').addEventListener('click', () => {
        if (mobile.matches) showMenu(false);
        confirmButton.disabled = false;
        confirmButton.querySelector('span').textContent = 'Sign out';
        logout.showModal();
    });
    document.getElementById('logoutForm').addEventListener('submit', () => {
        confirmButton.disabled = true;
        confirmButton.querySelector('span').textContent = 'Signing out…';
    });

    const actionNotice = document.getElementById('actionNoticeModal');
    const closeActionNotice = document.getElementById('closeActionNotice');

    if (actionNotice) {
        const hideNotice = () => {
            actionNotice.style.opacity = '0';
            actionNotice.style.transform = 'translateY(-8px)';
            setTimeout(() => actionNotice.remove(), 180);
        };

        actionNotice.style.transition = 'opacity 180ms ease, transform 180ms ease';
        if (closeActionNotice) closeActionNotice.addEventListener('click', hideNotice);
        setTimeout(hideNotice, 3000);
    }
})();
</script>
@livewireScripts
</body>
</html>
