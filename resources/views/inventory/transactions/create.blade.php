@extends('layouts.app')

@section('title', 'New Inventory Transaction')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">

        <div>
            <a href="{{ route('inventory.transactions.index') }}" class="text-sm text-gray-500 hover:text-gray-900">
                &larr; Back to Inventory Transactions
            </a>

            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                New Inventory Transaction
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Create a draft transaction. Stock will only change after posting.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <form action="{{ route('inventory.transactions.store') }}" method="POST">
                @csrf

                @include('inventory.transactions._form', [
                    'transaction' => null,
                ])
            </form>
        </div>
    </div>
@endsection
