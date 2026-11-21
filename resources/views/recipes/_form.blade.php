@php
    $currentRecipe = $recipe ?? null;

    // old() holds the previous submission after a validation error; otherwise use the saved recipe.
    $ingredientRows = old('ingredients', $currentRecipe
        ? $currentRecipe->ingredients->map(fn($i): array => ['name' => $i->name, 'quantity' => $i->quantity, 'unit' => $i->unit])->all()
        : []);
    $stepRows = old('steps', $currentRecipe ? $currentRecipe->steps->pluck('body')->all() : []);

    if (!is_array($ingredientRows) || $ingredientRows === []) {
        $ingredientRows = [['name' => '', 'quantity' => '', 'unit' => '']];
    }
    if (!is_array($stepRows) || $stepRows === []) {
        $stepRows = [''];
    }

    $selectedTags = collect((array) old('tags', $currentRecipe ? $currentRecipe->tags->pluck('id')->all() : []))
        ->filter(fn($value): bool => is_scalar($value))
        ->map(fn($value): int => (int) $value)
        ->all();
@endphp

@if ($errors->any())
    <div class="alert alert-danger">Please fix the highlighted fields below.</div>
@endif

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="mb-3">
            <label for="title" class="form-label">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $currentRecipe?->title) }}"
                class="form-control @error('title') is-invalid @enderror">
            @error('title')
            <div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" rows="4"
                class="form-control @error('description') is-invalid @enderror">{{ old('description', $currentRecipe?->description) }}</textarea>
            @error('description')
            <div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="servings" class="form-label">Servings</label>
                <input type="number" id="servings" name="servings"
                    value="{{ old('servings', $currentRecipe?->servings) }}"
                    class="form-control @error('servings') is-invalid @enderror">
                @error('servings')
                <div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-8 mb-3">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id"
                    class="form-select @error('category_id') is-invalid @enderror">
                    <option value="">Choose a category...</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $currentRecipe?->category_id) === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                <div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mb-1">
            <span class="form-label d-block">Dietary tags</span>
            @foreach ($tags as $tag)
                <div class="form-check form-check-inline">
                    <input type="checkbox" class="form-check-input" id="tag-{{ $tag->id }}" name="tags[]"
                        value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags, true))>
                    <label class="form-check-label" for="tag-{{ $tag->id }}">{{ $tag->name }}</label>
                </div>
            @endforeach
            @if ($errors->has('tags') || $errors->has('tags.*'))
                <div class="text-danger small">{{ $errors->first('tags') ?: $errors->first('tags.*') }}</div>
            @endif
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Ingredients</span>
        <button type="button" id="add-ingredient" class="btn btn-sm btn-outline-primary">+ Add ingredient</button>
    </div>
    <div class="card-body">
        @error('ingredients')
        <div class="text-danger small mb-2">{{ $message }}</div>@enderror

        <div id="ingredient-rows">
            @foreach ($ingredientRows as $index => $row)
                @include('recipes.partials.ingredient-row', ['index' => $index, 'row' => $row])
            @endforeach
        </div>

        <template id="ingredient-template">
            @include('recipes.partials.ingredient-row', ['index' => '__INDEX__', 'row' => []])
        </template>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Preparation steps</span>
        <button type="button" id="add-step" class="btn btn-sm btn-outline-primary">+ Add step</button>
    </div>
    <div class="card-body">
        @error('steps')
        <div class="text-danger small mb-2">{{ $message }}</div>@enderror

        <div id="step-rows">
            @foreach ($stepRows as $index => $body)
                @include('recipes.partials.step-row', ['index' => $index, 'body' => $body])
            @endforeach
        </div>

        <template id="step-template">
            @include('recipes.partials.step-row', ['index' => '__INDEX__', 'body' => ''])
        </template>
    </div>
</div>

<div class="d-flex gap-2 mb-5">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ $currentRecipe ? route('recipes.show', $currentRecipe) : route('recipes.index') }}"
        class="btn btn-outline-secondary">Cancel</a>
</div>

@push('scripts')
    <script>
        // Adds and removes ingredient/step rows without reloading the page.
        document.addEventListener('DOMContentLoaded', function () {
            function setupRows(containerId, templateId, addButtonId, rowSelector) {
                var container = document.getElementById(containerId);
                var template = document.getElementById(templateId);
                var addButton = document.getElementById(addButtonId);
                var nextIndex = container.children.length;

                function renumber() {
                    container.querySelectorAll('.step-number').forEach(function (element, i) {
                        element.textContent = String(i + 1);
                    });
                }

                addButton.addEventListener('click', function () {
                    container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex)));
                    nextIndex++;
                    renumber();
                });

                container.addEventListener('click', function (event) {
                    var button = event.target.closest('.remove-row');
                    if (!button || container.children.length <= 1) {
                        return; // always keep at least one row
                    }
                    button.closest(rowSelector).remove();
                    renumber();
                });

                renumber();
            }

            setupRows('ingredient-rows', 'ingredient-template', 'add-ingredient', '.ingredient-row');
            setupRows('step-rows', 'step-template', 'add-step', '.step-row');
        });
    </script>
@endpush