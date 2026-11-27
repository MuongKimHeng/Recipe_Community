@php
    // After a validation error, keep the "remove" boxes the user had ticked.
    $markedForRemoval = collect((array) old('remove_images', []))
        ->filter(fn ($value): bool => is_scalar($value))
        ->map(fn ($value): int => (int) $value)
        ->all();
@endphp

@if ($images->isNotEmpty())
    <p class="mb-2">Current images (tick to remove when you save):</p>
    <div class="row g-2 mb-3">
        @foreach ($images as $image)
            <div class="col-6 col-md-3">
                <div class="card h-100">
                    <img src="{{ $image->url() }}" class="card-img-top recipe-card-img" alt="Current recipe image">
                    <div class="card-body p-2">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remove-image-{{ $image->id }}"
                                   name="remove_images[]" value="{{ $image->id }}"
                                   @checked(in_array($image->id, $markedForRemoval, true))>
                            <label class="form-check-label small" for="remove-image-{{ $image->id }}">Remove</label>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<label for="images" class="form-label">Add images (JPG, PNG or WebP, max 2 MB each, up to {{ \App\Http\Requests\RecipeRequest::MAX_IMAGES }} per recipe)</label>
<input type="file" id="images" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp"
       class="form-control @if ($errors->has('images') || $errors->has('images.*')) is-invalid @endif">

@foreach ($errors->get('images') as $message)
    <div class="text-danger small">{{ $message }}</div>
@endforeach
@foreach ($errors->get('images.*') as $messages)
    @foreach ($messages as $message)
        <div class="text-danger small">{{ $message }}</div>
    @endforeach
@endforeach
@error('remove_images.*')<div class="text-danger small">{{ $message }}</div>@enderror