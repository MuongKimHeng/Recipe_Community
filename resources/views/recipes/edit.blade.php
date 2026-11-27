@extends('layouts.app')

@section('title', 'Edit '.$recipe->title)

@section('content')
    <h1 class="h3 mb-4">Edit recipe</h1>

    <form method="POST" action="{{ route('recipes.update', $recipe) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('recipes._form', ['recipe' => $recipe, 'submitLabel' => 'Save changes'])
    </form>
@endsection