<?php

namespace App\Http\Requests\Post;

use App\Models\Post;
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
    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'publish_at.after' => 'Choose a time in the future to post it.',
            'publish_at.before' => 'Posts can be scheduled up to 60 days ahead.',
        ];
    }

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
            'publish_at' => ['nullable', 'date', 'after:now', 'before:'.now()->addDays(60)->toDateTimeString()],
            'pin_days' => ['nullable', 'integer', Rule::in([0, ...array_keys(Post::PIN_DAYS)])],
        ];
    }
}
