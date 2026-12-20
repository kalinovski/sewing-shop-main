<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BlogPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $postId = $this->route('blogPost');

        return [
            'code' => [
                'required',
                'string',
                'max:120',
                'alpha_dash',
                Rule::unique('blog_posts', 'code')->ignore($postId ? (int) $postId : null),
            ],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'blog_category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'read_time_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'is_published' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'tag_names' => ['nullable', 'array'],
            'tag_names.*' => ['string', 'max:100'],
            'video_urls' => ['nullable', 'array'],
            'video_urls.*' => ['nullable', 'url', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Укажите код поста.',
            'code.unique' => 'Такой код уже используется.',
            'code.alpha_dash' => 'Код может содержать только буквы, цифры, дефис и подчёркивание.',
            'title.required' => 'Укажите заголовок.',
            'blog_category_id.exists' => 'Выбранная категория не найдена.',
            'video_urls.*.url' => 'Укажите корректный URL видео.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'blog_category_id' => $this->filled('blog_category_id') ? (int) $this->input('blog_category_id') : null,
            'tag_names' => $this->normalizeTagNames(),
            'video_urls' => array_values(array_filter((array) $this->input('video_urls', []))),
        ]);
    }

    private function normalizeTagNames(): array
    {
        $tags = (array) $this->input('tag_names', []);

        if (count($tags) === 1 && is_string($tags[0]) && str_contains($tags[0], ',')) {
            $tags = explode(',', $tags[0]);
        }

        return array_values(array_filter(array_map(
            fn ($tag) => trim((string) $tag),
            $tags,
        )));
    }
}
