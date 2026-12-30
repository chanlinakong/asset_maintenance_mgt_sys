<aside
    class="fixed inset-y-0 left-0 z-50 flex h-dvh w-64 max-w-[85vw] flex-col
           transform bg-white shadow-lg transition-transform duration-300
           lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex h-full flex-col">

        {{-- Logo: fixed --}}
        <div class="flex h-16 shrink-0 items-center gap-3 border-b px-6">

            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.8">

                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v11H3z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 11h4l3 4v3h-7z" />
                    <circle cx="7" cy="18" r="2" />
                    <circle cx="18" cy="18" r="2" />

                </svg>
            </div>

            <span class="text-base font-bold tracking-tight text-gray-900">
                Vehicle Maintenance
            </span>

        </div>

        {{-- Navigation: scrollable --}}
        <nav x-data="{
            scrollTimeout: null,
            handleScroll() {
                this.$el.classList.add('is-scrolling');
        
                clearTimeout(this.scrollTimeout);
        
                this.scrollTimeout = setTimeout(() => {
                    this.$el.classList.remove('is-scrolling');
                }, 700);
            }
        }" @scroll.passive="handleScroll()"
            class="sidebar-scrollbar min-h-0 flex-1 space-y-1 overflow-x-hidden overflow-y-auto overscroll-contain p-4">
            {{-- OVERVIEW --}}
            <div>

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Overview
                </p>

                {{-- Dashboard --}}
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('dashboard')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 14l4-4 4 4 6-7" />

                    </svg>

                    <span>Dashboard</span>
                </a>

            </div>

            {{-- FLEET --}}
            <div class="pt-5">

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Fleet
                </p>

                {{-- Vehicles --}}
                <a href="{{ route('vehicles.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('vehicles.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13l2-6h14l2 6M5 13h14v6H5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 19v2m10-2v2M3 15v3h2m16-3v3h-2" />
                        <circle cx="7.5" cy="16" r="1" />
                        <circle cx="16.5" cy="16" r="1" />

                    </svg>

                    <span>Vehicles</span>
                </a>

                {{-- Cranes --}}
                <a href="{{ route('cranes.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('cranes.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M8 9h.01M16 9h.01M12 9h.01" />

                    </svg>

                    <span>Cranes</span>
                </a>

                {{-- Spare Parts --}}
                <a href="{{ route('parts.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('parts.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.5 7.5 12 12m0 0L3.5 7.5M12 12v9" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m3.5 7.5 8.5-5 8.5 5v9L12 21l-8.5-4.5v-9Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m7.5 5.2 8.5 5" />

                    </svg>

                    <span>Spare Parts</span>
                </a>

                {{-- Defect Types --}}
                <a href="{{ route('defect-types.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('defect-types.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5zM9 12h6m-6 4h6" />

                    </svg>

                    <span>Defect Types</span>
                </a>

            </div>

            {{-- VEHICLE OPERATIONS --}}
            <div class="pt-5">

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Vehicle Operations
                </p>

                {{-- Inspection --}}
                <a href="{{ route('inspections.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('inspections.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5z" />

                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 16 1.5 1.5L20 14" />

                    </svg>

                    <span>Inspection</span>
                </a>

                {{-- After Inspection --}}
                <a href="{{ route('after-inspections.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('after-inspections.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v14h14V7a2 2 0 00-2-2h-2" />

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5z" />

                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 14 2 2 4-4" />

                    </svg>

                    <span>After Inspection</span>
                </a>

                {{-- Schedule Replacement --}}
                <a href="{{ route('schedule-replacements.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('schedule-replacements.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v14h14V7a2 2 0 00-2-2h-2" />

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5z" />

                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 14 2 2 4-4" />

                    </svg>

                    <span>Schedule Replacement</span>
                </a>

            </div>

            <div class="pt-5">

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Crane Operations
                </p>

                {{-- Crane Inspection --}}
                <a href="{{ route('crane-inspections.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('crane-inspections.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v14h14V7a2 2 0 00-2-2h-2" />

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5z" />

                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h3" />

                        <path stroke-linecap="round" stroke-linejoin="round" d="m16 16 1.5 1.5L21 14" />

                    </svg>

                    <span>Crane Inspection</span>
                </a>
            </div>

            {{-- MAINTENANCE MANAGEMENT --}}
            <div class="pt-5">

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Maintenance Management
                </p>

                {{-- Vehicle Maintenance --}}
                <a href="{{ route('maintenance.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('maintenance.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M14.7 6.3a5 5 0 00-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 006.4-6.4l-3 3-3-3 3-3z" />

                    </svg>

                    <span>Vehicle Repairing</span>
                </a>

                {{-- Crane Maintenance --}}
                <a href="{{ route('crane-maintenance.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('crane-maintenance.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9 17v-2a3 3 0 0 1 3-3h3m-6 5H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6m-6 5h3m0 0v3m0-3 3 3M7 8h6M7 11h3" />

                    </svg>

                    <span>Crane Repairing</span>
                </a>

                {{-- Setting Schedule --}}
                <a href="{{ route('maintenance-schedules.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('maintenance-schedules.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <rect x="3" y="5" width="18" height="16" rx="2" />

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16 3v4M8 3v4M3 10h18M8 14h2m4 0h2m-8 3h2" />

                    </svg>

                    <span>Setting Schedule</span>
                </a>

            </div>

            {{-- INVENTORY --}}
            <div class="pt-5">

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Inventory
                </p>

                {{-- Transactions --}}
                <a href="{{ route('inventory.transactions.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('inventory.transactions.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />

                    </svg>

                    <span>Transactions</span>
                </a>

                {{-- Stock Overview --}}
                <a href="{{ route('inventory.stock.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('inventory.stock.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.73V8Z" />

                        <path stroke-linecap="round" stroke-linejoin="round" d="m3.3 7 8.7 5 8.7-5M12 22V12" />

                    </svg>

                    <span>Stock Overview</span>
                </a>

            </div>

            {{-- ANALYTICS --}}
            <div class="pt-5">

                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Analytics
                </p>

                {{-- Reports --}}
                <a href="{{ route('reports.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('reports.*')
                        ? 'bg-blue-50 text-blue-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7" />

                    </svg>

                    <span>Reports</span>
                </a>

            </div>

            {{-- ADMINISTRATION --}}
            @if (auth()->user()->role->value === 'admin')
                <div class="pt-5">

                    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Administration
                    </p>

                    {{-- Settings --}}
                    <a href="{{ route('settings.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('settings.*')
                            ? 'bg-blue-50 text-blue-700'
                            : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">

                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">

                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10.325 4.317a1.724 1.724 0 013.35 0 1.724 1.724 0 002.573 1.066 1.724 1.724 0 012.372 2.372 1.724 1.724 0 001.066 2.573 1.724 1.724 0 010 3.35 1.724 1.724 0 00-1.066 2.573 1.724 1.724 0 01-2.372 2.372 1.724 1.724 0 00-2.573 1.066 1.724 1.724 0 01-3.35 0 1.724 1.724 0 00-2.573-1.066 1.724 1.724 0 01-2.372-2.372 1.724 1.724 0 00-1.066-2.573 1.724 1.724 0 010-3.35A1.724 1.724 0 005.38 7.755a1.724 1.724 0 012.372-2.372 1.724 1.724 0 002.573-1.066z" />

                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />

                        </svg>

                        <span>Settings</span>
                    </a>

                </div>
            @endif

        </nav>

        {{-- Footer: fixed --}}
        <div class="shrink-0 border-t p-4">
            <div class="text-sm text-gray-500">
                Vehicle Maintenance System
            </div>
        </div>

    </div>
</aside>
