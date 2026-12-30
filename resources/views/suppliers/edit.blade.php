@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')

    <div class="mx-auto max-w-4xl space-y-6">

        {{-- Page Header --}}
        <div>
            <a href="{{ route('suppliers.index') }}" class="text-sm text-gray-500 hover:text-indigo-600">
                &larr; Back to Suppliers
            </a>

            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                Edit Supplier
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Update supplier information and contact details.
            </p>
        </div>

        {{-- Form Container --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
                @csrf
                @method('PUT')

                @include('suppliers._form')

            </form>

        </div>

    </div>

@endsection
