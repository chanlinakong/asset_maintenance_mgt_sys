@extends('layouts.app')

@section('title', 'Edit Warehouse')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Edit Warehouse
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Update warehouse information.
                </p>
            </div>

            <a href="{{ route('warehouses.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                Back to warehouses
            </a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('warehouses.update', $warehouse) }}" method="POST">
                @csrf
                @method('PUT')

                @include('warehouses._form')
            </form>
        </div>
    </div>
@endsection
