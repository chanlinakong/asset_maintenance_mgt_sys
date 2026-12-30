@extends('layouts.app')

@section('title', 'Create Inspection')

@section('content')

    @include('inspections._form', [
        'inspection' => null,
        'formAction' => route('inspections.store'),
        'formMethod' => 'POST',
        'submitLabel' => 'Submit Inspection',
    ])
@endsection
