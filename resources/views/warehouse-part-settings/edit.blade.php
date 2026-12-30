@extends('layouts.app')

@section('title', 'Edit Warehouse Part Setting')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">

        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Edit Warehouse Part Setting
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Update stock limits and replenishment settings.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('warehouse-part-settings.update', $setting) }}" method="POST">
                @csrf
                @method('PUT')

                @include('warehouse-part-settings._form')
            </form>
        </div>

    </div>
@endsection
