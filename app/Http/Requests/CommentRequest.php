<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Used for both creating and editing a comment, so the rule exists once. */
class CommentRequest extends FormRequest
{
    /** Route middleware ("auth", "can:update,comment") already decided. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }
}