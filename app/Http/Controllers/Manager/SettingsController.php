<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\SiteSetting;
use App\Services\Marketing\CoverStyler;
use App\Support\FooterMenu;
use App\Payments\OrderPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'settings' => SiteSetting::allKnown(),
            'payments_connected' => OrderPayments::enabled(),
            'cover_default_prompt' => CoverStyler::DEFAULT_PROMPT,
            'cover_aspect_ratio' => CoverStyler::aspectRatioFrom(CoverStyler::prompt()),
            'cover_shops' => Shop::query()->where('kind', 'store')->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    /** A 12-hour link that lets one browser see the site while it is closed. */
    public function previewLink(): JsonResponse
    {
        $link = \App\Support\SiteGate::link();

        return response()->json(['url' => $link['url'], 'expires_at' => $link['expires_at']->toIso8601String()]);
    }

    /** Withdraws every preview link and lets-in given out so far. */
    public function resetPreviewLinks(): JsonResponse
    {
        \App\Support\SiteGate::resetLinks();

        return response()->json(['message' => 'Все выданные ссылки отозваны.']);
    }

    public function footerMenu(): JsonResponse
    {
        return response()->json($this->footerMenuPayload());
    }

    public function updateFooterMenu(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reset' => ['nullable', 'boolean'],
            'columns' => ['nullable', 'array', 'max:'.FooterMenu::MAX_COLUMNS],
            'columns.*.title' => ['nullable', 'string', 'max:60'],
            'columns.*.items' => ['nullable', 'array', 'max:'.FooterMenu::MAX_ITEMS],
            'columns.*.items.*.type' => ['required', \Illuminate\Validation\Rule::in(['system', 'page', 'url', 'categories', 'social'])],
            'columns.*.items.*.label' => ['nullable', 'string', 'max:80'],
            'columns.*.items.*.url' => ['nullable', 'string', 'max:300'],
        ], [
            'columns.max' => 'Не больше '.FooterMenu::MAX_COLUMNS.' колонок.',
            'columns.*.items.max' => 'Не больше '.FooterMenu::MAX_ITEMS.' ссылок в колонке.',
        ]);

        if ($data['reset'] ?? false) {
            SiteSetting::set('footer_menu', []);

            return response()->json(['message' => 'Подвал возвращён к исходному виду.'] + $this->footerMenuPayload());
        }

        $errors = [];
        foreach ($data['columns'] ?? [] as $c => $column) {
            foreach ($column['items'] ?? [] as $i => $item) {
                if ($item['type'] !== 'url') {
                    continue;
                }
                $where = 'Колонка '.($c + 1).', ссылка '.($i + 1).': ';
                if (trim((string) ($item['label'] ?? '')) === '') {
                    $errors["columns.$c.items.$i.label"] = $where.'нужна подпись.';
                } elseif (! FooterMenu::validUrl(trim((string) ($item['url'] ?? '')))) {
                    $errors["columns.$c.items.$i.url"] = $where.'адрес должен начинаться с https://, / или mailto:';
                }
            }
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        // Saved even when it matches the default, so later changes to defaults() do not move it.
        SiteSetting::set('footer_menu', FooterMenu::sanitize($request->input('columns', [])));

        return response()->json(['message' => 'Сохранено.'] + $this->footerMenuPayload());
    }

    private function footerMenuPayload(): array
    {
        return [
            'columns' => FooterMenu::columns(),
            'is_default' => SiteSetting::get('footer_menu', []) === [],
            'system_links' => collect(FooterMenu::SYSTEM_LINKS)->map(fn ($link, $key) => [
                'key' => $key,
                'label' => $link[0],
                'name' => FooterMenu::SYSTEM_LINK_NAMES[$key],
            ])->values(),
            'pages' => \App\Models\Page::query()->orderBy('title')->get(['code', 'title', 'is_published'])
                ->map(fn ($page) => ['code' => $page->code, 'title' => $page->title, 'published' => $page->is_published]),
        ];
    }

    public function contacts(): JsonResponse
    {
        return response()->json([
            'contacts' => SiteSetting::contacts(),
            'social_networks' => SiteSetting::SOCIAL_NETWORKS,
        ]);
    }

    public function updateContacts(Request $request): JsonResponse
    {
        $rules = [
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:300'],
            'hours' => ['nullable', 'string', 'max:150'],
            'topics' => ['nullable', 'array', 'max:20'],
            'topics.*' => ['nullable', 'string', 'max:120'],
            'social_links' => ['nullable', 'array', 'max:30'],
            'social_links.*.network' => ['required', \Illuminate\Validation\Rule::in(array_keys(SiteSetting::SOCIAL_NETWORKS))],
            'social_links.*.url' => ['nullable', 'url:http,https', 'max:300'],
            'social_links.*.label' => ['nullable', 'string', 'max:80'],
        ];
        $data = $request->validate($rules, [
            'email.email' => 'Проверьте email.',
            'social_links.*.url.url' => 'Ссылка на соцсеть должна начинаться с https://',
        ]);

        SiteSetting::set('contacts', [
            'email' => trim((string) ($data['email'] ?? '')),
            'phone' => trim((string) ($data['phone'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'hours' => trim((string) ($data['hours'] ?? '')),
            'topics' => array_values(array_filter(array_map(fn ($t) => trim((string) $t), $data['topics'] ?? []))),
            // Rows without a link are dropped.
            'social_links' => collect($data['social_links'] ?? [])
                ->map(fn ($link) => [
                    'network' => $link['network'],
                    'url' => trim((string) ($link['url'] ?? '')),
                    'label' => trim((string) ($link['label'] ?? '')),
                ])
                ->filter(fn ($link) => $link['url'] !== '')
                ->values()->all(),
        ]);

        return response()->json([
            'message' => 'Контакты сохранены',
            'contacts' => SiteSetting::contacts(),
            'social_networks' => SiteSetting::SOCIAL_NETWORKS,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sales_enabled' => ['required', 'boolean'],
            'site_closed' => ['sometimes', 'boolean'],
            'cover_style_prompt' => ['nullable', 'string', 'max:8000'],
            'cover_style_prompts_by_shop' => ['nullable', 'array'],
            'cover_style_prompts_by_shop.*' => ['nullable', 'string', 'max:8000'],
        ]);

        // Only shops that really have their own text; the rest use the common prompt.
        $data['cover_style_prompts_by_shop'] = collect($data['cover_style_prompts_by_shop'] ?? [])
            ->map(fn ($text) => trim((string) $text))
            ->filter()
            ->all();

        // Empty = back to the built-in prompt.
        $data['cover_style_prompt'] = trim((string) ($data['cover_style_prompt'] ?? '')) ?: CoverStyler::DEFAULT_PROMPT;

        foreach ($data as $key => $value) {
            SiteSetting::set($key, $value);
        }

        return response()->json([
            'message' => 'Настройки сохранены',
            'settings' => SiteSetting::allKnown(),
            'payments_connected' => OrderPayments::enabled(),
            'cover_default_prompt' => CoverStyler::DEFAULT_PROMPT,
            'cover_aspect_ratio' => CoverStyler::aspectRatioFrom(CoverStyler::prompt()),
            'cover_shops' => Shop::query()->where('kind', 'store')->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }
}
