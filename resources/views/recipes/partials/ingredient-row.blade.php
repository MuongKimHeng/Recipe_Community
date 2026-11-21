@php
    $name = is_string($row['name'] ?? null) ? $row['name'] : '';
    $quantity = is_string($row['quantity'] ?? null) ? $row['quantity'] : '';
    $unit = is_string($row['unit'] ?? null) ? $row['unit'] : '';
@endphp

<div class="row g-2 mb-2 ingredient-row">
    <div class="col-md-5">
        <input type="text" name="ingredients[{{ $index }}][name]" value="{{ $name }}" placeholder="Ingredient"
            aria-label="Ingredient name"
            class="form-control @error('ingredients.' . $index . '.name') is-invalid @enderror">
        @error('ingredients.' . $index . '.name')
        <div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <input type="text" name="ingredients[{{ $index }}][quantity]" value="{{ $quantity }}"
            placeholder="Quantity (e.g. 1/2)" aria-label="Ingredient quantity"
            class="form-control @error('ingredients.' . $index . '.quantity') is-invalid @enderror">
        @error('ingredients.' . $index . '.quantity')
        <div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <input type="text" name="ingredients[{{ $index }}][unit]" value="{{ $unit }}" placeholder="Unit (g, ml, tbsp)"
            aria-label="Ingredient unit"
            class="form-control @error('ingredients.' . $index . '.unit') is-invalid @enderror">
        @error('ingredients.' . $index . '.unit')
        <div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-outline-danger w-100 remove-row"
            aria-label="Remove ingredient">&times;</button>
    </div>
</div>