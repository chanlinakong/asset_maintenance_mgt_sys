@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">
                Report Crane Maintenance
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Create a maintenance record for a crane.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <form method="POST" action="{{ route('crane-maintenance.store') }}">
                @csrf

                @include('crane-maintenance._form', [
                    'maintenance' => null,
                    'selectedCrane' => $selectedCrane ?? null,
                ])

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('crane-maintenance.index') }}"
                        class="rounded-lg border px-4 py-2 transition-colors
                              hover:border-gray-400 hover:bg-gray-100 hover:text-gray-900
                              focus:outline-none">
                        Cancel
                    </a>

                    <button type="submit"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-white transition-colors
                                   hover:bg-gray-700 focus:outline-none">
                        Save
                    </button>
                </div>
            </form>

        </div>
    </div>
@endsection
