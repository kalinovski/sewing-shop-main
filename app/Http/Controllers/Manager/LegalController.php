<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Services\Legal\LegalData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** «Юридические данные»: seller details shown in Terms, Privacy Policy and the checkout consents. */
class LegalController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function update(Request $request): JsonResponse
    {
        $rules = [LegalData::DB_IN_KZ => ['sometimes', 'boolean']];
        foreach (LegalData::FIELDS as $key => [, $multi]) {
            if ($multi) {
                $rules[$key] = ['nullable', 'array'];
                foreach (array_keys(LegalData::LOCALES) as $locale) {
                    $rules["{$key}.{$locale}"] = ['nullable', 'string', 'max:5000'];
                }
            } else {
                $rules[$key] = ['nullable', 'string', 'max:500'];
            }
        }
        $rules['bin'][] = 'regex:/^\d{12}$/';
        $rules['email'][] = 'email';
        $rules['website_url'][] = 'url';

        $data = $request->validate($rules, [
            'bin.regex' => 'БИН — ровно 12 цифр (с ведущими нулями).',
            'email.email' => 'Укажите корректный email.',
            'website_url.url' => 'Укажите адрес сайта целиком, с https://',
        ]);

        LegalData::save($data);

        return response()->json(['message' => 'Юридические данные сохранены'] + $this->payload());
    }

    private function payload(): array
    {
        $values = LegalData::values();
        $locales = array_keys(LegalData::LOCALES);

        $fields = [];
        $form = [];
        foreach (LegalData::FIELDS as $key => [$label, $multi, $required]) {
            $fields[] = ['key' => $key, 'label' => $label, 'multilingual' => $multi, 'required' => $required];
            $v = $values[$key] ?? null;
            $form[$key] = $multi
                ? collect($locales)->mapWithKeys(fn ($l) => [$l => is_array($v) ? (string) ($v[$l] ?? '') : ''])->all()
                : (is_array($v) ? '' : (string) ($v ?? ''));
        }
        $form[LegalData::DB_IN_KZ] = (bool) ($values[LegalData::DB_IN_KZ] ?? false);

        $missing = collect(LegalData::missing())->map(fn ($langs, $key) => [
            'key' => $key,
            'label' => LegalData::FIELDS[$key][0] ?? $key,
            'languages' => $langs,
        ])->values();

        $previews = [];
        foreach (['terms' => 'Условия продажи', 'privacy' => 'Политика конфиденциальности'] as $doc => $title) {
            $previews[] = ['document' => $doc, 'title' => $title, 'links' => [
                ['locale' => 'en', 'url' => route("legal.{$doc}")],
                ['locale' => 'ru', 'url' => route("legal.{$doc}.lang", ['legal' => 'ru'])],
                ['locale' => 'kk', 'url' => route("legal.{$doc}.lang", ['legal' => 'kk'])],
            ]];
        }

        return [
            'fields' => $fields,
            'locales' => LegalData::LOCALES,
            'db_key' => LegalData::DB_IN_KZ,
            'values' => $form,
            'missing' => $missing,
            'ready' => $missing->isEmpty(),
            'versions' => [
                'terms' => LegalData::version('terms'),
                'privacy' => LegalData::version('privacy'),
                'consent' => LegalData::version('consent'),
            ],
            'previews' => $previews,
        ];
    }
}
