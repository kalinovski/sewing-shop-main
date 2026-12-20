<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $productId = $this->route('product');

        return [
            'code' => [
                'required',
                'string',
                'max:120',
                'alpha_dash',
                Rule::unique('products', 'code')->ignore($productId ? (int) $productId : null),
            ],
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'skill_level' => ['nullable', Rule::in(array_keys(\App\Models\Product::SKILL_LEVELS))],
            'sew_time' => ['nullable', Rule::in(array_keys(\App\Models\Product::SEW_TIMES))],
            'size' => ['nullable', Rule::in(array_keys(\App\Models\Product::SIZES))],
            'is_free' => ['sometimes', 'boolean'],
            'is_bundle' => ['sometimes', 'boolean'],
            'collection_id' => ['nullable', 'integer', 'exists:collections,id'],
            'is_published' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'print_formats' => ['sometimes', 'nullable', 'string', 'max:120'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'etsy_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'related_product_ids' => ['nullable', 'array'],
            'related_product_ids.*' => ['integer', Rule::exists('products', 'id')->where('kind', 'pattern'), 'distinct'],
            'shop_id' => ['required', 'integer', Rule::exists('shops', 'id')->where('kind', 'store')],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', Rule::exists('tags', 'id')->where('type', 'filter')],
            'keyword_names' => ['sometimes', 'array', 'max:50'],
            'keyword_names.*' => ['string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Укажите код товара.',
            'code.unique' => 'Такой код уже используется.',
            'code.alpha_dash' => 'Код может содержать только буквы, цифры, дефис и подчёркивание.',
            'name.required' => 'Укажите название.',
            'price.required' => 'Укажите цену.',
            'skill_level.in' => 'Выберите один из уровней: beginner, intermediate, advanced.',
            'sew_time.in' => 'Выберите время шитья из списка.',
            'size.in' => 'Выберите размер из списка.',
            'category_ids.*.exists' => 'Выбранный раздел не найден.',
            'etsy_url.url' => 'Укажите корректный URL Etsy.',
            'youtube_url.url' => 'Укажите корректный URL YouTube.',
            'related_product_ids.*.exists' => 'Один из связанных товаров не найден.',
            'related_product_ids.*.distinct' => 'Связанные товары не должны повторяться.',
            'shop_id.required' => 'Выберите магазин.',
            'shop_id.exists' => 'Выбранный магазин не найден.',
            'collection_id.exists' => 'Выбранная коллекция не найдена.',
            'tag_ids.*.exists' => 'Один из фильтров не найден.',
            'keyword_names.max' => 'Не больше 50 ключевых слов.',
            'keyword_names.*.max' => 'Ключевое слово длиннее 100 символов.',
            'print_formats.max' => 'Форматы печати — не длиннее 120 символов.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_free' => $this->boolean('is_free'),
            'is_bundle' => $this->boolean('is_bundle'),
            'is_published' => $this->boolean('is_published'),
            'is_featured' => $this->boolean('is_featured'),
            'currency' => strtoupper((string) ($this->input('currency') ?: 'USD')),
            'category_ids' => array_values(array_filter((array) $this->input('category_ids', []))),
            'etsy_url' => $this->filled('etsy_url') ? $this->input('etsy_url') : null,
            'youtube_url' => $this->filled('youtube_url') ? $this->input('youtube_url') : null,
            'related_product_ids' => array_values(array_unique(array_map(
                'intval',
                array_filter((array) $this->input('related_product_ids', [])),
            ))),
        ]);
    }
}
