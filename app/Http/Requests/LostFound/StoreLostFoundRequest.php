<?php

namespace App\Http\Requests\LostFound;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLostFoundRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'location' => ['nullable', 'string', 'max:255'],
            'happened_on' => ['nullable', 'date', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            // A new post is either lost or found; "claimed" is for resolving one later.
            'status' => ['required', $this->isMethod('post') ? 'in:lost,found' : 'in:lost,found,claimed'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'happened_on.before_or_equal' => "The date can't be in the future.",
            'happened_on.after' => 'Choose a date within the last year.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => 'item name', 'happened_on' => 'date'];
    }
}
