@extends('layouts.app')

@section('title', 'Edit Inventory Transaction')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">

        <div>
            <a href="{{ route('inventory.transactions.show', $transaction) }}"
                class="text-sm text-gray-500 hover:text-gray-900">
                &larr; Back to Transaction
            </a>

            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                Edit Draft Transaction
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Update {{ $transaction->transaction_number }}.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <form action="{{ route('inventory.transactions.update', $transaction) }}" method="POST">
                @csrf
                @method('PUT')
                @include('inventory.transactions._form')
            </form>
        </div>
    </div>
@endsection
