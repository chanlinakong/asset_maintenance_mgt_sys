@extends('layouts.app')

@section('title', 'Edit Crane')

@section('content')
    <div class="mx-auto max-w-5xl">

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Edit Crane</h1>
            <p class="mt-1 text-sm text-gray-500">
                Update the information for {{ $crane->crane_code }}.
            </p>
        </div>

        <form method="POST" action="{{ route('cranes.update', $crane) }}" class="rounded-xl bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            @include('cranes._form')

            <div class="mt-8 flex justify-end gap-3 border-t border-gray-200 pt-5">
                <a href="{{ route('cranes.show', $crane) }}"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Update Crane
                </button>
            </div>
        </form>
    </div>
@endsection
