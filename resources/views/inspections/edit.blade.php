@extends('layouts.app')

@section('title', 'Edit Inspection')

@section('content')
    @include('inspections._form', [
        'inspection' => $inspection,
        'formAction' => route('inspections.update', $inspection),
        'formMethod' => 'PUT',
        'submitLabel' => 'Update Inspection',
    ])
@endsection
