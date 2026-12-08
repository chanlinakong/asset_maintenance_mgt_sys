<header class="sticky top-0 z-30 border-b bg-white">

    <div class="flex h-16 items-center justify-between px-4 sm:px-6">

        {{-- Mobile menu button --}}
        <button type="button" @click="sidebarOpen = !sidebarOpen" class="rounded-lg p-2 hover:bg-gray-100 lg:hidden">
            ☰
        </button>

        {{-- Page title --}}
        <div class="hidden sm:block">
            <h1 class="text-lg font-semibold">

            </h1>
        </div>

        {{-- User area --}}
        <div class="flex items-center gap-3">

            <button x-show="canInstall" x-cloak @click="installApp" type="button"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.8">
                    <rect x="6" y="2.5" width="12" height="19" rx="2" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 18.5h4" />
                </svg>
                <span>Install</span>
            </button>

            @auth
                @inject('currentMaintenanceAlerts', 'App\Services\CurrentMaintenanceAlerts')

                @php
                    $user = auth()->user();

                    // Count unread current schedules, not individual notification events.
                    $unreadNotificationCount = $currentMaintenanceAlerts->unreadCount($user);

                    // Keep the five latest historical notification events in the dropdown.
                    $recentNotifications = $user->notifications()
                        ->latest()
                        ->limit(5)
                        ->get();
                @endphp

                <div x-data="{ open: false }" class="relative">

                    <button @click="open = !open" type="button" aria-label="Notifications" :aria-expanded="open"
                        class="relative rounded-lg p-2 text-gray-600 transition hover:bg-gray-100 hover:text-gray-900">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 21h4" />
                        </svg>

                        @if ($unreadNotificationCount > 0)
                            <span
                                class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-bold text-white">
                                {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                            </span>
                        @endif
                    </button>

                    <div x-cloak x-show="open" @click.outside="open = false" @keydown.escape.window="open = false"
                        x-transition
                        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-black/5">

                        {{-- Header --}}
                        <div class="flex items-center justify-between border-b border-gray-100 p-4">
                            <div>
                                <h3 class="font-semibold text-gray-900">
                                    Notifications
                                </h3>

                                <p class="mt-0.5 text-xs text-gray-500">
                                    {{ $unreadNotificationCount }}
                                    unread {{ Str::plural('schedule', $unreadNotificationCount) }}
                                </p>
                            </div>
                        </div>

                        {{-- Recent notification events --}}
                        <div class="max-h-96 overflow-y-auto">

                            @forelse ($recentNotifications as $notification)

                                            @php
                                                $reason = $notification->data['reason'] ?? null;
                                                $dueReason = $notification->data['due_reason'] ?? null;

                                                $statusLabel = match ($reason) {
                                                    'overdue' => 'Overdue',
                                                    'due_soon' => 'Due Soon',
                                                    default => 'Notification',
                                                };

                                                $statusClasses = match ($reason) {
                                                    'overdue' => 'bg-red-100 text-red-700',
                                                    'due_soon' => 'bg-yellow-100 text-yellow-700',
                                                    default => 'bg-gray-100 text-gray-600',
                                                };

                                                $dueReasonLabel = match ($dueReason) {
                                                    'date' => 'By date',
                                                    'kilometers' => 'By mileage',
                                                    'both' => 'By date and mileage',
                                                    default => null,
                                                };
                                            @endphp

                                            <a href="{{ route('notifications.read', $notification->id) }}" class="block border-b border-gray-100 p-4 transition hover:bg-gray-50
                                                {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/60' }}">
                                                <div class="flex gap-3">

                                                    {{-- Status icon --}}
                                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg
                                                    {{ $reason === 'overdue'
                                ? 'bg-red-50 text-red-600'
                                : ($reason === 'due_soon'
                                    ? 'bg-yellow-50 text-yellow-700'
                                    : 'bg-gray-100 text-gray-600') }}">

                                                        @if ($reason === 'overdue')
                                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M12 9v4m0 4h.01M10.3 3.86L1.82 18a2 2 0 001.7 3h16.96a2 2 0 001.7-3L13.7 3.86a2 2 0 00-3.4 0z" />
                                                            </svg>
                                                        @elseif ($reason === 'due_soon')
                                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                        @else
                                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                                            </svg>
                                                        @endif

                                                    </div>

                                                    {{-- Content --}}
                                                    <div class="min-w-0 flex-1">

                                                        <div class="flex items-start justify-between gap-2">
                                                            <p class="truncate text-sm font-semibold text-gray-900">
                                                                {{ $notification->data['title'] ?? 'Notification' }}
                                                            </p>

                                                            @if (!$notification->read_at)
                                                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-blue-600"
                                                                    title="Unread notification">
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                                            <span
                                                                class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusClasses }}">
                                                                {{ $statusLabel }}
                                                            </span>

                                                            @if ($dueReasonLabel)
                                                                <span class="text-[11px] text-gray-500">
                                                                    {{ $dueReasonLabel }}
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <p class="mt-2 text-xs leading-5 text-gray-600">
                                                            {{ $notification->data['message'] ?? 'You have a new notification.' }}
                                                        </p>

                                                        <p class="mt-2 text-[11px] text-gray-400">
                                                            {{ $notification->created_at->diffForHumans() }}
                                                        </p>

                                                    </div>
                                                </div>
                                            </a>

                            @empty

                                <div class="p-6 text-center">
                                    <p class="text-sm font-medium text-gray-700">
                                        You're all caught up.
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        No notifications yet.
                                    </p>
                                </div>

                            @endforelse

                        </div>

                        {{-- Footer --}}
                        <div class="border-t border-gray-100 p-3 text-center">
                            <a href="{{ route('notifications.index') }}"
                                class="text-sm font-medium text-gray-700 transition hover:text-gray-900">
                                View current maintenance alerts
                            </a>
                        </div>

                    </div>
                </div>
            @endauth

            @auth
                @php
                    $user = auth()->user();

                    $initials = collect(explode(' ', trim($user->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');

                    $avatarUrl = $user->avatar_path
                        ? asset('storage/' . $user->avatar_path)
                        : null;
                @endphp

                <div x-data="{ open: false }" class="relative flex items-center gap-3">

                    {{-- User name and role --}}
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-medium text-gray-900">
                            {{ $user->name }}
                        </p>

                        <p class="text-xs text-gray-500">
                            {{ str($user->role->value)->replace('_', ' ')->title() }}
                        </p>
                    </div>

                    {{-- Avatar and dropdown trigger --}}
                    <button type="button" @click="open = !open" @keydown.escape.window="open = false"
                        :aria-expanded="open.toString()" aria-label="Open user menu" class="flex h-10 w-10 shrink-0 items-center justify-center
                                                       overflow-hidden rounded-full border border-gray-200
                                                       bg-gray-100 transition hover:ring-2 hover:ring-blue-200">

                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="" class="h-full w-full object-cover">
                        @else
                            <span class="text-sm font-semibold text-gray-600">
                                {{ $initials ?: '?' }}
                            </span>
                        @endif
                    </button>

                    {{-- Dropdown menu --}}
                    <div x-cloak x-show="open" @click.outside="open = false" x-transition class="absolute right-0 top-full z-50 mt-3 w-60
                                                       overflow-hidden rounded-xl border border-gray-200
                                                       bg-white py-2 shadow-lg">

                        {{-- Account summary --}}
                        <div class="border-b border-gray-100 px-4 py-3">
                            <p class="truncate text-sm font-semibold text-gray-900">
                                {{ $user->name }}
                            </p>

                            <p class="truncate text-xs text-gray-500">
                                {{ $user->email }}
                            </p>
                        </div>

                        {{-- My Account --}}
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-3 text-sm
                                                           text-gray-700 hover:bg-gray-50">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <circle cx="12" cy="8" r="4" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 21v-2a7 7 0 0114 0v2" />
                            </svg>

                            <span>My Account</span>
                        </a>

                        {{-- Logout --}}
                        <div class="border-t border-gray-100 pt-2">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <button type="submit" class="flex w-full items-center gap-3 px-4 py-3
                                                                   text-left text-sm text-red-600
                                                                   hover:bg-red-50">

                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M18 15l3-3m0 0l-3-3m3 3H9" />
                                    </svg>

                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endauth


        </div>

    </div>

</header>