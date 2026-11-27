@extends('layouts.app')

@section('title', 'Edit comment')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h4 mb-3">Edit comment on "{{ $comment->recipe->title }}"</h1>

        <form method="POST" action="{{ route('comments.update', $comment) }}" novalidate>
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="body" class="form-label">Comment</label>
                <textarea id="body" name="body" rows="4"
                          class="form-control @error('body') is-invalid @enderror">{{ old('body', $comment->body) }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('recipes.show', $comment->recipe_id) }}#comments" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection