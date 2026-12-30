@extends('layouts.app')

@section('title', 'Add Warehouse Part Setting')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">

        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Add Warehouse Part Setting
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Configure stock limits and replenishment settings for a part in a warehouse.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('warehouse-part-settings.store') }}" method="POST">
                @csrf

                @include('warehouse-part-settings._form')
            </form>
        </div>

    </div>
@endsection
