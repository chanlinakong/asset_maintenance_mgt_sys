@extends('layouts.app')

@section('title', 'Notifications')

@section('content')

    <div class="space-y-6">

        {{-- Page heading --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Notifications
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Maintenance schedules that currently require attention.
                </p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf

                    <button
                        type="submit"
                        class="text-sm font-medium text-gray-600 transition hover:text-gray-900"
                    >
                        Mark all as read
                    </button>
                </form>
            @endif

        </div>

        {{-- Summary --}}
        <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500">

            <span>
                {{ $notifications->total() }}
                {{ Str::plural('schedule', $notifications->total()) }}
                requiring attention
            </span>

            <span>
                {{ $unreadCount }} unread
            </span>

        </div>

        {{-- Notification list --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            @forelse ($notifications as $item)

                @php
                    $schedule = $item->schedule;
                    $notification = $item->notification;

                    $currentKilometers = $schedule->vehicle?->current_kilometers;

                    // Always use the schedule's current status.
                    $status = $item->current_status;

                    // Calculate the current reason, not the historical
                    // reason stored in the notification record.
                    $currentDueReason = $schedule->alertDueReason(
                        $currentKilometers
                    );

                    $statusLabel = match ($status) {
                        'overdue' => 'Overdue',
                        'due_soon' => 'Due Soon',
                        default => 'Unknown',
                    };

                    $statusClasses = match ($status) {
                        'overdue' => 'bg-red-100 text-red-700',
                        'due_soon' => 'bg-yellow-100 text-yellow-700',
                        default => 'bg-gray-100 text-gray-600',
                    };

                    $iconClasses = match ($status) {
                        'overdue' => 'bg-red-50 text-red-600',
                        'due_soon' => 'bg-yellow-50 text-yellow-700',
                        default => 'bg-gray-100 text-gray-600',
                    };

                    $dueReasonLabel = match ($currentDueReason) {
                        'date' => 'By date',
                        'kilometers' => 'By mileage',
                        'both' => 'By date and mileage',
                        default => null,
                    };

                    $message = match ($status) {
                        'overdue' => 'This maintenance schedule is overdue and requires attention.',
                        'due_soon' => 'This maintenance schedule is approaching its due date or mileage limit.',
                        default => 'This maintenance schedule requires attention.',
                    };
                @endphp

                <a
                    href="{{ route('notifications.read', $notification->id) }}"
                    class="block border-b border-gray-100 p-5 transition hover:bg-gray-50
                        {{ $item->has_unread ? 'bg-blue-50/60' : 'bg-white' }}"
                >

                    <div class="flex gap-4">

                        {{-- Icon --}}
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconClasses }}">

                            @if ($status === 'overdue')
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 9v4m0 4h.01M10.3 3.86L1.82 18a2 2 0 001.7 3h16.96a2 2 0 001.7-3L13.7 3.86a2 2 0 00-3.4 0z" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            @endif

                        </div>

                        {{-- Content --}}
                        <div class="min-w-0 flex-1">

                            <div class="flex flex-wrap items-start justify-between gap-3">

                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-900">
                                        {{ $schedule->title }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $schedule->vehicle?->vehicle_code ?? 'Vehicle unavailable' }}

                                        @if ($schedule->vehicle?->name)
                                            · {{ $schedule->vehicle->name }}
                                        @endif
                                    </p>
                                </div>

                                {{-- Current status and reason --}}
                                <div class="flex shrink-0 flex-col items-start gap-1.5 sm:items-end">

                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                            {{ $statusLabel }}
                                        </span>

                                        @if ($item->has_unread)
                                            <span
                                                class="h-2 w-2 rounded-full bg-blue-600"
                                                title="Unread notification">
                                            </span>
                                        @endif
                                    </div>

                                    @if ($dueReasonLabel)
                                        <span class="text-xs text-gray-500">
                                            {{ $dueReasonLabel }}
                                        </span>
                                    @endif

                                </div>

                            </div>

                            <p class="mt-2 text-sm text-gray-600">
                                {{ $message }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">

                                <p class="text-xs text-gray-400">
                                    Latest notification:
                                    {{ $notification->created_at->format('d M Y, h:i A') }}
                                    · {{ $notification->created_at->diffForHumans() }}
                                </p>

                                <span class="text-xs font-medium
                                    {{ $item->has_unread ? 'text-blue-700' : 'text-gray-400' }}">
                                    {{ $item->has_unread ? 'Unread' : 'Read' }}
                                </span>

                            </div>

                        </div>

                    </div>

                </a>

            @empty

                <div class="p-12 text-center">

                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-50">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-6 w-6 text-green-600"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M5 13l4 4L19 7" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-gray-900">
                        All maintenance schedules are up to date
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        There are currently no overdue or due-soon schedules requiring attention.
                    </p>

                </div>

            @endforelse

        </div>

        {{-- Pagination --}}
        <div>
            {{ $notifications->links() }}
        </div>

    </div>

@endsection
