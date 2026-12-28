<?php

namespace App\Http\Requests\Post;

use App\Support\Uploads;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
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
            'body' => ['nullable', 'string', 'max:5000', 'required_without:link'],
            'link' => ['nullable', 'url', 'max:2048'],
            'visibility' => ['required', Rule::in(['public', 'friends', 'group'])],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'images' => ['nullable', 'array', 'max:4', Uploads::totalRule('images')],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_announcement' => ['sometimes', 'boolean'],
            'audience_grade' => ['nullable', 'string', 'max:50'],
            'audience_section' => ['nullable', 'string', 'max:50'],
        ];
    }
}
