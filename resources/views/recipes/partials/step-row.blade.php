@php
    $text = is_string($body ?? null) ? $body : '';
@endphp

<div class="mb-2 step-row">
    <div class="input-group">
        <span class="input-group-text step-number"></span>
        <textarea name="steps[{{ $index }}]" rows="2" placeholder="Describe this step" aria-label="Step text"
            class="form-control @error('steps.' . $index) is-invalid @enderror">{{ $text }}</textarea>
        <button type="button" class="btn btn-outline-danger remove-row" aria-label="Remove step">&times;</button>
    </div>
    @error('steps.' . $index)
    <div class="text-danger small">{{ $message }}</div>@enderror
</div>