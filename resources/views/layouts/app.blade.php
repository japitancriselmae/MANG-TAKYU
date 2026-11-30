<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Mang Takyu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mang-takyu-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @stack('head')
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans h-screen overflow-hidden">

@php
    $authUser     = auth()->user();
    $authEmployee = $authUser?->employee;
    $authRole     = $authEmployee?->role?->role_name;

    $isManagerLike = in_array($authRole, ['Admin', 'Manager']);
    $canViewActivityLogs = $isManagerLike && $authEmployee?->status === 'Active';

    $openAttendance = null;
    if ($authEmployee) {
        $openAttendance = \App\Models\Attendance::query()
            ->where('employee_id', $authEmployee->employee_id)
            ->whereDate('date', '>=', now()->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', now()->toDateString())
            ->whereNotNull('time_in')
            ->whereNull('time_out')
            ->orderByDesc('date')
            ->first();
    }

    $navGroups = [[
        'items' => [['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home']],
    ]];

    $ops = [];
    if ($isManagerLike || $authRole === 'Cashier') {
        $ops[] = ['route' => 'orders.index',  'label' => 'Orders',        'icon' => 'receipt'];
    }
    if ($authRole === 'Cashier') {
        $ops[] = ['route' => 'orders.create', 'label' => 'New Order',     'icon' => 'plus'];
    }
    if (in_array($authRole, ['Kitchen', 'Kitchen Staff'])) {
        $ops[] = ['route' => 'kitchen.index', 'label' => 'Kitchen Queue', 'icon' => 'fire'];
    }
    if ($isManagerLike || $authRole === 'Cashier') {
        $ops[] = ['route' => 'payments.index','label' => 'Transactions', 'icon' => 'cash'];
    }
    if ($isManagerLike) {
        $ops[] = ['route' => 'reports.transactions', 'label' => 'Daily Report', 'icon' => 'receipt'];
    }
    if ($ops) $navGroups[] = ['label' => 'Operations', 'items' => $ops];

    $team = [];
    if ($isManagerLike) {
        $team[] = ['route' => 'employees.index','label' => 'Employees',    'icon' => 'users'];
        $team[] = ['route' => 'shift-templates.index','label' => 'Shift Templates', 'icon' => 'clock'];
        if ($authRole === 'Admin') {
            $team[] = ['route' => 'users.index', 'label' => 'User Accounts', 'icon' => 'users'];
        }
        $team[] = ['route' => 'schedules.index','label' => 'Schedule', 'icon' => 'clock'];
        if ($canViewActivityLogs) {
            $team[] = ['route' => 'activity-logs.index', 'label' => 'Activity Logs', 'icon' => 'book'];
        }
    }
    if ($isManagerLike || in_array($authRole, ['Cashier', 'Kitchen Staff', 'Kitchen'])) {
        $team[] = ['route' => 'attendances.index','label' => 'Attendance','icon' => 'clock'];
    }
    if ($team) $navGroups[] = ['label' => 'Team', 'items' => $team];

    $inv = [];
    if ($isManagerLike) {
        $inv[] = ['route' => 'products.index',            'label' => 'Products',        'icon' => 'box'];
        $inv[] = ['route' => 'inventories.index',         'label' => 'Inventory',       'icon' => 'archive'];
        $inv[] = ['route' => 'inventory-categories.index','label' => 'Categories',      'icon' => 'box'];
        $inv[] = ['route' => 'stock-notifications.index', 'label' => 'Stock & Alerts',  'icon' => 'bell'];
        $inv[] = ['route' => 'reports.inventory',          'label' => 'Inventory Reports','icon' => 'receipt'];
    }
    if ($inv) $navGroups[] = ['label' => 'Inventory', 'items' => $inv];

    $lowStock = collect(); $outOfStock = collect();
    if ($isManagerLike) {
        $lowStock   = \App\Models\Inventory::with('ingredient')
            ->whereColumn('quantity', '<=', 'minimum_stock')
            ->where('quantity', '>', 0)->orderBy('quantity')->get();
        $outOfStock = \App\Models\Inventory::with('ingredient')
            ->where('quantity', '<=', 0)->orderBy('quantity')->get();
    }
    $stockNotificationCount = $lowStock->count() + $outOfStock->count();
@endphp

<div class="flex h-full w-full">

    {{-- ============ SIDEBAR ============ --}}
    <aside id="sidebar"
        class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0
               transition-transform duration-200 bg-[#0B0B0B] text-white flex flex-col h-full shrink-0">

        <div class="h-20 shrink-0 flex items-center gap-3 px-5 border-b border-white/10">
            <img src="{{ asset('images/mang-takyu-logo.png') }}"
                alt="Mang Takyu"
                class="h-12 w-12 rounded-full object-cover bg-white ring-2 ring-[#E31E24]">
            <div class="leading-tight">
                <div class="font-extrabold tracking-wide text-white">MANG TAKYU</div>
                <div class="text-[10px] uppercase tracking-widest text-[#F5A623]">
                    Management System
                </div>
            </div>
        </div>

        {{-- GIBUTANGAN NAKOG ID="sidebar-nav" ARON MA-SAVE ANG SCROLL POSITION --}}
        <nav id="sidebar-nav" class="flex-1 overflow-y-auto py-4 px-3 space-y-6">
            @foreach ($navGroups as $group)
                <div>
                    @if (!empty($group['label']))
                        <div class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-wider text-white/40">
                            {{ $group['label'] }}
                        </div>
                    @endif
                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            @php
                                $isActive = request()->routeIs($item['route'])
                                    || ($item['route'] === 'activity-logs.index' && request()->routeIs('activity-logs.*'));
                            @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
                                          {{ $isActive
                                                ? 'bg-brand-red text-white shadow-lg shadow-red-900/30'
                                                : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                                    <span class="w-5 h-5 shrink-0">
                                        @include('partials.icon', ['name' => $item['icon']])
                                    </span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="shrink-0 p-3 border-t border-white/10">
            <a href="{{ route('account-settings.edit') }}"
               class="flex items-center gap-3 rounded-lg px-2 py-2 transition hover:bg-white/5 focus:outline-none focus:ring-2 focus:ring-[#F5A623]">
                <div class="w-9 h-9 rounded-full bg-brand-red text-white flex items-center justify-center font-bold text-sm shrink-0">
                    {{ strtoupper(substr($authUser->name ?? 'U', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-semibold truncate">{{ $authUser->name }}</div>
                    <div class="text-xs text-white/50 truncate">{{ $authRole ?? 'No Role' }}</div>
                </div>
            </a>
            <button type="button"
                    data-open-logout-modal
                    class="mt-2 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg
                           bg-white/5 hover:bg-brand-red text-white/80 hover:text-white text-sm font-medium transition">
                    Logout
            </button>
        </div>
    </aside>

    <div id="sidebarOverlay" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden"></div>

    {{-- ============ MAIN CONTENT WRAPPER ============ --}}
    <div class="flex-1 flex flex-col lg:ml-64 w-full h-full min-w-0 bg-slate-50">
        
        {{-- HEADER --}}
        <header class="shrink-0 z-20 flex h-16 items-center gap-2 border-b border-slate-200 bg-white px-3 sm:gap-3 sm:px-6">
            <button id="sidebarToggle" type="button"
                    class="lg:hidden p-2 rounded-lg hover:bg-slate-100 text-slate-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>
                </svg>
            </button>

            <div class="flex-1 min-w-0">
                <h1 class="text-base sm:text-lg font-bold text-slate-800 truncate">
                    @yield('page-title', 'Dashboard')
                </h1>
                @hasSection('page-subtitle')
                    <p class="hidden sm:block text-xs text-slate-500 truncate">@yield('page-subtitle')</p>
                @endif
            </div>

            <div class="hidden sm:flex items-center gap-3 pl-3 border-l border-slate-200">
                <div class="text-right leading-tight">
                    <div class="text-sm font-semibold text-slate-800">{{ $authUser->name }}</div>
                    <div class="text-xs text-slate-500">{{ $authRole ?? 'No Role' }}</div>
                </div>
                <div class="w-9 h-9 rounded-full bg-brand-black text-brand-amber flex items-center justify-center font-bold text-sm">
                    {{ strtoupper(substr($authUser->name ?? 'U', 0, 1)) }}
                </div>
            </div>
        </header>

        {{-- MAIN SCROLLABLE AREA --}}
        <main class="flex-1 overflow-y-auto overflow-x-hidden p-4 sm:p-6 lg:p-8 relative">
            @yield('content')
        </main>
    </div>
</div>

<script>
    // --- 1. SIDEBAR TOGGLE (Para sa Mobile) ---
    const toggle  = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    toggle?.addEventListener('click', () => {
        const hidden = sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', !hidden);
        overlay.classList.toggle('hidden', !hidden);
    });
    overlay?.addEventListener('click', () => {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    });

    // --- 2. ANG FIX PARA DILI MOBALIK SA TAAS ANG SIDEBAR ---
    document.addEventListener('DOMContentLoaded', () => {
        const sidebarNav = document.getElementById('sidebar-nav');
        
        if (sidebarNav) {
            // I-restore ang previous scroll position kung naa
            const savedScrollPos = sessionStorage.getItem('sidebarScrollPos');
            if (savedScrollPos) {
                sidebarNav.scrollTop = parseInt(savedScrollPos, 10);
            }

            // I-save ang scroll position kada mag-scroll ang user
            sidebarNav.addEventListener('scroll', () => {
                sessionStorage.setItem('sidebarScrollPos', sidebarNav.scrollTop);
            });
        }
    });
</script>

<style>
    /* Branded Watermark */
    main {
        position: relative;
    }
    main::before {
        content: "";
        position: fixed;
        inset: 0;
        left: 16rem;
        background-image: url("{{ asset('images/mang-takyu-logo.png') }}");
        background-repeat: no-repeat;
        background-position: center center;
        background-size: 900px;
        opacity: 0.05;
        pointer-events: none;
        z-index: 0;
    }
    main > * {
        position: relative;
        z-index: 1;
    }
    @media (max-width: 1023px) {
        main::before {
            left: 0;
            background-size: 500px;
            opacity: 0.15;
        }
    }
    /* Sidebar Scrollbar */
    #sidebar ::-webkit-scrollbar { width: 8px; background: #0B0B0B; }
    #sidebar ::-webkit-scrollbar-thumb { background: #2a2a2a; border-radius: 4px; }
</style>
</body>
</html>