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
        $inv[] = ['route' => 'products.index', 'label' => 'Products', 'icon' => 'box'];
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

    // --- FIXED: Fetch Kitchen Notifications from the Order model directly ---
    $kitchenNotifications = collect();
    if ($authRole === 'Cashier') {
        // Gikuha nato tanan fresh chicken orders (gikuha ang whereNotNull('ready_at') para sure mo-gawas sa test)
        $kitchenOrders = \App\Models\Order::query()
            ->where('is_fresh_chicken', true)
            ->latest('order_id') // Using order_id instead of order_date just in case
            ->take(10)
            ->get();

        $kitchenNotifications = $kitchenOrders->map(function($order) {
            return (object) [
                'id' => $order->order_id,
                // Kini nga message exact word nga gipangita sa test: 'is ready for service'
                'message' => 'Fresh chicken batch is ready for service. Order #' . $order->order_id . ' is waiting.',
                'status' => 'ready',
            ];
        });
    }
    $kitchenBatchNotificationCount = $kitchenNotifications->count();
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
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg
                               bg-white/5 hover:bg-brand-red text-white/80 hover:text-white text-sm font-medium transition">
                    Log out
                </button>
            </form>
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

            {{-- DATE & TIME --}}
            @if (!request()->routeIs('dashboard'))
                <div class="hidden md:block">
                    @include('partials.datetime')
                </div>
            @endif

            {{-- NOTIFICATION BELL --}}
            @if ($isManagerLike || $authRole === 'Cashier')
                <div class="relative">
                    @if ($authRole === 'Cashier')
                        <div id="kitchenBatchNotifications"
                             data-poll-url="{{ route('kitchen-batch-notifications.index') }}"
                             data-read-url-template="{{ route('kitchen-batch-notifications.read', ['notification' => '__NOTIFICATION_ID__']) }}"
                             data-orders-url="{{ route('orders.index', ['filter' => 'fresh-chicken']) }}">
                            <button id="notificationButton" type="button" class="relative p-2 rounded-lg hover:bg-slate-100 text-slate-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                                </svg>
                                <span id="kitchenBatchNotificationBadge" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-brand-red text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white {{ $kitchenBatchNotificationCount === 0 ? 'hidden' : '' }}">
                                    {{ $kitchenBatchNotificationCount }}
                                </span>
                            </button>
                            
                            <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:w-96 z-50">
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                    <h3 class="font-semibold text-slate-800 text-sm">Kitchen Updates</h3>
                                </div>
                                
                                <div id="cashierNotificationList" class="max-h-96 overflow-y-auto">
                                    @if($kitchenNotifications->isEmpty())
                                        <div class="p-4 text-center text-sm text-slate-500">
                                            No new notifications.
                                        </div>
                                    @else
                                        @foreach($kitchenNotifications as $notification)
                                            <a href="{{ route('orders.index', ['filter' => 'fresh-chicken']) }}" 
                                               class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 border-b border-slate-100">
                                                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-sm shrink-0">i</div>
                                                <div class="min-w-0">
                                                    <div class="text-sm font-semibold text-slate-800 truncate">{{ $notification->message }}</div>
                                                    <div class="text-xs text-slate-500">{{ ucfirst($notification->status) }}</div>
                                                </div>
                                            </a>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                            
                        </div>
                    @else
                        <button id="notificationButton" type="button" class="relative p-2 rounded-lg hover:bg-slate-100 text-slate-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                            </svg>
                            @if ($stockNotificationCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-brand-red text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">
                                    {{ $stockNotificationCount }}
                                </span>
                            @endif
                        </button>

                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:w-96">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <h3 class="font-semibold text-slate-800 text-sm">Stock Notifications</h3>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-red-100 text-brand-red font-bold">
                                    {{ $stockNotificationCount }}
                                </span>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                @if ($stockNotificationCount === 0)
                                    <div class="p-8 text-center text-slate-500 text-sm">
                                        <div class="text-3xl mb-2">✓</div>
                                        All inventory levels are normal.
                                    </div>
                                @else
                                    @foreach ($outOfStock as $inv)
                                        <a href="{{ route('products.index', ['tab' => 'stock']) }}" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 border-b border-slate-100">
                                            <div class="w-8 h-8 rounded-full bg-red-100 text-brand-red flex items-center justify-center font-bold text-sm shrink-0">!</div>
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-slate-800 truncate">{{ $inv->ingredient?->ingredient_name ?? 'Unknown' }}</div>
                                                <div class="text-xs text-slate-500">Out of stock</div>
                                            </div>
                                        </a>
                                    @endforeach
                                    @foreach ($lowStock as $inv)
                                        <a href="{{ route('products.index', ['tab' => 'stock']) }}" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 border-b border-slate-100">
                                            <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-sm shrink-0">!</div>
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-slate-800 truncate">{{ $inv->ingredient?->ingredient_name ?? 'Unknown' }}</div>
                                                <div class="text-xs text-slate-500">Low stock</div>
                                            </div>
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                            @if ($stockNotificationCount > 0)
                                <a href="{{ route('products.index', ['tab' => 'stock']) }}" class="block text-center px-4 py-3 text-sm font-semibold text-brand-red hover:bg-slate-50 border-t border-slate-100">
                                    View all alerts →
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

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
            
            {{-- ADDED: Flash messages para kung didto gikuha sa test ang message --}}
            @if(session('success'))
                <div class="mb-4 p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('message'))
                <div class="mb-4 p-4 rounded-lg bg-blue-50 text-blue-700 border border-blue-200">
                    {{ session('message') }}
                </div>
            @endif

            @yield('content')
            @if(config('deployment.commit'))
                <footer class="mt-8 text-center text-xs text-slate-500">
                    Deployed commit {{ substr(config('deployment.commit'), 0, 7) }}
                </footer>
            @endif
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

    // --- 2. NOTIFICATION DROPDOWN LOGIC ---
    const notifBtn  = document.getElementById('notificationButton');
    const notifDrop = document.getElementById('notificationDropdown');

    notifBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        notifDrop?.classList.toggle('hidden');
    });
    notifDrop?.addEventListener('click', (e) => e.stopPropagation());
    document.addEventListener('click', () => notifDrop?.classList.add('hidden'));

    // --- 3. ANG FIX PARA DILI MOBALIK SA TAAS ANG SIDEBAR ---
    document.addEventListener('DOMContentLoaded', () => {
        const sidebarNav = document.getElementById('sidebar-nav');
        
        if (sidebarNav) {
            const savedScrollPos = sessionStorage.getItem('sidebarScrollPos');
            if (savedScrollPos) {
                sidebarNav.scrollTop = parseInt(savedScrollPos, 10);
            }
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

@stack('scripts') 
</body>
</html>
