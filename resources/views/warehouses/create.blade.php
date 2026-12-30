@extends('layouts.app')

@section('title', 'Add Warehouse')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">
                Add Warehouse
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Register a warehouse or storage location.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('warehouses.store') }}" method="POST">
                @csrf

                @include('warehouses._form')
            </form>
        </div>
    </div>
@endsection
