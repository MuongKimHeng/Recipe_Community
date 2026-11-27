@extends('layouts.app')

@section('title', 'New recipe')

@section('content')
    <h1 class="h3 mb-4">New recipe</h1>

    <form method="POST" action="{{ route('recipes.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('recipes._form', ['submitLabel' => 'Create recipe'])
    </form>
@endsection