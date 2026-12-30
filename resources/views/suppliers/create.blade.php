@extends('layouts.app')

@section('title', 'Add Supplier')

@section('content')

    <div class="mx-auto max-w-4xl space-y-6">

        {{-- Page Header --}}
        <div>
            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                Add Supplier
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Register a new supplier in your supplier directory.
            </p>
        </div>

        {{-- Form Container --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf

                @include('suppliers._form')

            </form>

        </div>

    </div>

@endsection
