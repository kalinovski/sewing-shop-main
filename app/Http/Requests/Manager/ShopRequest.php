<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $shopId = $this->route('shop');

        return [
            'code' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('shops', 'code')->ignore($shopId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'badge_label' => ['nullable', 'string', 'max:80'],
            'theme' => ['required', Rule::in(['lilac', 'mint'])],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Укажите код магазина.',
            'code.unique' => 'Магазин с таким кодом уже есть.',
            'code.regex' => 'Код: только латиница в нижнем регистре, цифры и дефис.',
            'name.required' => 'Укажите название.',
            'theme.in' => 'Тема: lilac или mint.',
        ];
    }
}
