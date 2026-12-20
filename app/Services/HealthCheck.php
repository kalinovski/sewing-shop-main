<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Product;
use App\Models\Translation;
use App\Support\Locales;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data health of the shop: to-dos for the owner (files to download from Etsy, mail to import)
 * and catalog checks (products without a price, PDF, sources, translations…).
 * Every item disappears by itself once the data is there.
 */
class HealthCheck
{
    private const MONTHS = ['', 'январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];

    private string $tz;

    private CarbonImmutable $today;

    /** @var Collection<int, object> */
    private Collection $shops;

    public function __construct(private ?int $shopId = null)
    {
        $this->tz = (string) (config('services.etsy.stats_timezone') ?: config('app.timezone') ?: 'UTC');
        $this->today = CarbonImmutable::now($this->tz)->startOfDay();
        $this->shops = DB::table('shops')->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'color'])->keyBy('id');
    }

    /** @return array<string, mixed> */
    public function report(): array
    {
        return [
            'tasks' => $this->tasks(),
            'checks' => $this->catalogChecks(),
            'today' => $this->today->toDateString(),
        ];
    }

    // ================================================================ to-dos

    /** @return list<array<string, mixed>> */
    private function tasks(): array
    {
        $tasks = [];
        $orderShops = DB::table('etsy_orders')->whereNotNull('shop_id')
            ->when($this->shopId, fn ($q) => $q->where('shop_id', $this->shopId))
            ->selectRaw('shop_id, MIN(order_datetime) first_at, MAX(email_datetime) last_mail')
            ->groupBy('shop_id')->get();

        foreach ($orderShops as $s) {
            $shop = $this->shops[$s->shop_id]->name ?? '#'.$s->shop_id;
            $last = $s->last_mail ? CarbonImmutable::parse($s->last_mail, 'UTC')->setTimezone($this->tz) : null;
            if ($last && $last->lt($this->today->subDay())) {
                $tasks[] = [
                    'id' => 'mail-'.$s->shop_id,
                    'group' => 'Почта',
                    'severity' => $last->lt($this->today->subDays(3)) ? 'high' : 'medium',
                    'shop_id' => (int) $s->shop_id,
                    'shop' => $shop,
                    'title' => "Загрузить продажи из почты — {$shop}",
                    'detail' => 'Последнее письмо о продаже загружено '.$last->format('d.m.Y H:i').'. Без свежих продаж статистика и аналитика отстают.',
                    'steps' => ['Откройте «Статистика» и нажмите «Загрузить продажи».'],
                    'link' => '/stats',
                    'link_label' => 'Открыть статистику',
                ];
            }

            [$ordersMissing, $statementsMissing] = $this->missingMonths((int) $s->shop_id, CarbonImmutable::parse($s->first_at, 'UTC')->setTimezone($this->tz));

            if ($ordersMissing) {
                $tasks[] = [
                    'id' => 'orders-'.$s->shop_id,
                    'group' => 'Файлы Etsy',
                    'severity' => 'low',
                    'shop_id' => (int) $s->shop_id,
                    'shop' => $shop,
                    'title' => "Скачать файлы заказов (страны) — {$shop}: ".count($ordersMissing).' мес.',
                    'detail' => 'Без них не видно, из каких стран покупатели. Нет за '.$this->monthList($ordersMissing).'.',
                    'months' => $ordersMissing,
                    'steps' => [
                        "В Etsy переключитесь на магазин «{$shop}».",
                        'Настройки → Варианты (Options) → Загрузка данных (Download Data).',
                        'Тип CSV: Orders, выберите месяц и год, нажмите Download CSV. Повторите для каждого месяца.',
                        'В «Бизнес-аналитике» нажмите «Загрузить CSV Etsy» и выберите все скачанные файлы сразу.',
                    ],
                    'link' => '/analytics?tab=countries',
                    'link_label' => 'Открыть «Страны»',
                ];
            }
            if ($statementsMissing) {
                $tasks[] = [
                    'id' => 'statements-'.$s->shop_id,
                    'group' => 'Файлы Etsy',
                    'severity' => 'low',
                    'shop_id' => (int) $s->shop_id,
                    'shop' => $shop,
                    'title' => "Скачать выписки за месяц — {$shop}: ".count($statementsMissing).' мес.',
                    'detail' => 'Без них не видно фактических комиссий, рекламы и сколько остаётся чистыми. Нет за '.$this->monthList($statementsMissing).'.',
                    'months' => $statementsMissing,
                    'steps' => [
                        "В Etsy переключитесь на магазин «{$shop}».",
                        'Финансы → Выписки за месяц (Monthly statements).',
                        'Выберите месяц и нажмите Download CSV. Повторите для каждого месяца.',
                        'В «Бизнес-аналитике» нажмите «Загрузить CSV Etsy».',
                    ],
                    'link' => '/analytics?tab=finance',
                    'link_label' => 'Открыть «Финансы»',
                ];
            }
        }


        $unlinked = DB::table('etsy_order_items')->whereNull('etsy_order_items.product_id')
            ->join('etsy_orders', 'etsy_orders.id', '=', 'etsy_order_items.order_id')
            ->when($this->shopId, fn ($q) => $q->where('etsy_orders.shop_id', $this->shopId))
            ->count();
        if ($unlinked) {
            $tasks[] = [
                'id' => 'unlinked',
                'group' => 'Почта',
                'severity' => 'high',
                'title' => "Привязать продажи без товара: {$unlinked}",
                'detail' => 'Эти продажи не попадают в статистику выкроек: товар переименован или его ещё нет в каталоге.',
                'steps' => ['Откройте «Порядок», отметьте строки одного товара и нажмите «Привязать к товару».'],
                'link' => '/sanitise',
                'link_label' => 'Открыть «Порядок»',
            ];
        }

        $rank = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($tasks, fn ($a, $b) => [$rank[$a['severity']], $a['title']] <=> [$rank[$b['severity']], $b['title']]);

        return $tasks;
    }

    /**
     * Full months since the shop's first order that still lack the sold-orders CSV (countries)
     * or the monthly statement. The current month is not asked for until it is over.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function missingMonths(int $shopId, CarbonImmutable $first): array
    {
        $months = [];
        for ($m = $first->startOfMonth(); $m->lt($this->today->startOfMonth()); $m = $m->addMonth()) {
            $months[] = $m->format('Y-m');
        }
        if (! $months) {
            return [[], []];
        }

        $offset = CarbonImmutable::now($this->tz)->format('P');
        $countries = DB::table('etsy_orders')->where('shop_id', $shopId)
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(order_datetime, '+00:00', ?), '%Y-%m') m, COUNT(*) n, SUM(ship_country IS NOT NULL) c", [$offset])
            ->groupBy('m')->get()->keyBy('m');
        $statements = DB::table('etsy_statement_lines')->where('shop_id', $shopId)->distinct()->pluck('month')->flip();

        $ordersMissing = array_values(array_filter($months, fn ($m) => isset($countries[$m]) && $countries[$m]->n > 0 && $countries[$m]->c / $countries[$m]->n < 0.9));
        $statementsMissing = array_values(array_filter($months, fn ($m) => ! isset($statements[$m])));

        return [array_reverse($ordersMissing), array_reverse($statementsMissing)];
    }

    private function monthName(string $ym): string
    {
        [$y, $m] = array_map('intval', explode('-', $ym));

        return self::MONTHS[$m].' '.$y;
    }

    /** Short span of the months, newest first in the list: "май – октябрь 2026". @param list<string> $months */
    private function monthList(array $months): string
    {
        $newest = end($months) === false ? '' : $months[0];
        $oldest = $months[count($months) - 1];
        if (count($months) === 1) {
            return $this->monthName($newest);
        }
        [$y1] = explode('-', $oldest);
        [$y2] = explode('-', $newest);
        $from = $y1 === $y2 ? self::MONTHS[(int) explode('-', $oldest)[1]] : $this->monthName($oldest);

        return $from.' – '.$this->monthName($newest);
    }

    // ================================================================ catalog

    /** @return list<array<string, mixed>> */
    private function catalogChecks(): array
    {
        $products = Product::query()->withTrashed()
            ->where('kind', 'pattern')
            ->when($this->shopId, fn ($q) => $q->where('shop_id', $this->shopId))
            ->orderBy('name')
            ->get();
        $ids = $products->pluck('id')->all();
        $morph = (new Product)->getMorphClass();

        $media = Media::query()->where('mediable_type', $morph)->whereIn('mediable_id', $ids)
            ->get()->groupBy('mediable_id');
        $assets = DB::table('product_assets')->whereIn('product_id', $ids)
            ->selectRaw('product_id, kind, COUNT(*) n')->groupBy('product_id', 'kind')->get()
            ->groupBy('product_id')->map(fn ($g) => $g->pluck('n', 'kind'));
        $translations = DB::table('translations')->where('translatable_type', $morph)->whereIn('translatable_id', $ids)
            ->get(['translatable_id', 'locale', 'field', 'source_hash'])->groupBy('translatable_id');
        $sold = DB::table('etsy_order_items')->join('etsy_orders', 'etsy_orders.id', '=', 'etsy_order_items.order_id')
            ->whereIn('etsy_order_items.product_id', $ids)->selectRaw('etsy_order_items.product_id, MAX(etsy_orders.order_datetime) last')
            ->groupBy('etsy_order_items.product_id')->pluck('last', 'product_id');
        // Sales of each pattern for the "sells poorly" check.
        $sales = DB::table('etsy_order_items')->join('etsy_orders', 'etsy_orders.id', '=', 'etsy_order_items.order_id')
            ->whereIn('etsy_order_items.product_id', $ids)
            ->selectRaw('etsy_order_items.product_id, SUM(etsy_order_items.quantity) units,
                MIN(COALESCE(etsy_orders.order_datetime, etsy_orders.email_datetime)) first_at,
                MAX(COALESCE(etsy_orders.order_datetime, etsy_orders.email_datetime)) last_at')
            ->groupBy('etsy_order_items.product_id')->get()->keyBy('product_id');
        $locales = Locales::prefixed();

        $rows = [];
        foreach ($products as $p) {
            $m = $media[$p->id] ?? collect();
            $main = $m->firstWhere('role', 'main');
            $gallery = $m->where('role', 'gallery')->count();
            $a = $assets[$p->id] ?? collect();
            $tr = ($translations[$p->id] ?? collect())->groupBy('locale');

            $missingLocales = [];
            $outdatedLocales = [];
            foreach ($locales as $loc) {
                $mine = ($tr[$loc] ?? collect())->keyBy('field');
                foreach (['name', 'description'] as $field) {
                    $source = $p->getAttributes()[$field] ?? null;
                    if ($source === null || trim(strip_tags((string) $source)) === '') {
                        continue;
                    }
                    $t = $mine->get($field);
                    if (! $t) {
                        $missingLocales[$loc] = true;
                    } elseif ($t->source_hash !== Translation::hash($source)) {
                        $outdatedLocales[$loc] = true;
                    }
                }
            }

            // Sells poorly: never sold, nothing for 100+ days, or 100+ days old with 5 sales or fewer.
            // Age = since the first sale or since it was added, whichever is earlier.
            $st = $sales[$p->id] ?? null;
            $units = (int) ($st->units ?? 0);
            $since = collect([$p->created_at, $st?->first_at ? CarbonImmutable::parse($st->first_at) : null])->filter()->min();
            $ageDays = $since ? (int) CarbonImmutable::parse($since)->diffInDays($this->today) : 0;
            $idleDays = $st?->last_at ? (int) CarbonImmutable::parse($st->last_at)->diffInDays($this->today) : null;
            $weakNote = '';
            $weak = false;
            // New patterns (under 30 days) get time to find buyers first.
            if (! $p->is_free && $ageDays >= 30) {
                if ($units === 0) {
                    $weak = true;
                    $weakNote = 'ни разу не продавалась'.($ageDays ? " · в каталоге {$ageDays} дн." : '');
                } elseif ($idleDays !== null && $idleDays > 100) {
                    $weak = true;
                    $weakNote = "последняя продажа {$idleDays} дн. назад · всего {$units}";
                } elseif ($ageDays > 100 && $units <= 5) {
                    $weak = true;
                    $weakNote = "всего {$units} за {$ageDays} дн.";
                }
            }

            $rows[] = [
                'p' => $p,
                // Longest without a sale first; never sold on top.
                'weak_rank' => $units === 0 ? 100000 + $ageDays : ($idleDays ?? 0) * 10 - $units,
                'live' => ! $p->deleted_at,
                'published' => ! $p->deleted_at && $p->is_published,
                'thumb' => $main?->thumb_url,
                'flags' => [
                    'price' => ! $p->is_free && (float) $p->price <= 0,
                    'image' => ! $main,
                    'pdf' => ! $p->is_bundle && ! ($a['pdf'] ?? 0),
                    'source' => ! $p->is_bundle && ! ($a['source'] ?? 0),
                    'description' => trim(strip_tags((string) $p->description)) === '',
                    'short' => trim(strip_tags((string) $p->short_description)) === '',
                    'category' => ! $p->category_id,
                    'collection' => ! $p->collection_id,
                    'skill' => ! $p->skill_level,
                    'etsy' => ! $p->etsy_listing_id,
                    'gallery' => $main && $gallery < 3,
                    'translations' => (bool) $missingLocales,
                    'outdated' => (bool) $outdatedLocales,
                    'draft' => ! $p->is_published,
                    'weak' => $weak,
                    'deleted_sold' => (bool) $p->deleted_at && isset($sold[$p->id]) && $sold[$p->id] >= $this->today->subDays(30)->toDateTimeString(),
                ],
                'notes' => [
                    'translations' => $missingLocales ? 'нет: '.implode(', ', array_map('strtoupper', array_keys($missingLocales))) : '',
                    'outdated' => $outdatedLocales ? 'устарели: '.implode(', ', array_map('strtoupper', array_keys($outdatedLocales))) : '',
                    'gallery' => 'фото: '.($gallery + ($main ? 1 : 0)),
                    'price' => 'цена '.number_format((float) $p->price, 2, '.', ''),
                    'weak' => $weakNote,
                ],
            ];
        }

        $defs = [
            ['id' => 'price', 'severity' => 'high', 'scope' => 'published', 'title' => 'Нет цены', 'hint' => 'Опубликованная выкройка с ценой 0 — её можно получить бесплатно или нельзя купить.'],
            ['id' => 'pdf', 'severity' => 'high', 'scope' => 'live', 'title' => 'Нет PDF', 'hint' => 'Покупатель на сайте не получит файл после оплаты. Загрузите PDF в карточке товара.'],
            ['id' => 'image', 'severity' => 'high', 'scope' => 'published', 'title' => 'Нет главной картинки', 'hint' => 'В каталоге и на странице товара будет пустое место.'],
            ['id' => 'description', 'severity' => 'high', 'scope' => 'published', 'title' => 'Нет описания', 'hint' => 'Страница товара без описания плохо продаёт и не находится поиском.'],
            ['id' => 'deleted_sold', 'severity' => 'high', 'scope' => 'all', 'title' => 'Удалён, но продаётся на Etsy', 'hint' => 'Были продажи за последние 30 дней, а на сайте карточка удалена. Восстановите её или проверьте привязку продаж.'],
            ['id' => 'source', 'severity' => 'medium', 'scope' => 'live', 'title' => 'Нет исходников', 'hint' => 'Нет файлов CorelDRAW — их не получится быстро поправить или перевыпустить.'],
            ['id' => 'translations', 'severity' => 'medium', 'scope' => 'live', 'title' => 'Нет перевода', 'hint' => 'Название или описание не переведены на один из языков сайта — там будет английский текст.'],
            ['id' => 'outdated', 'severity' => 'medium', 'scope' => 'live', 'title' => 'Перевод устарел', 'hint' => 'Английский текст изменили после перевода. Обновите перевод в карточке товара.'],
            ['id' => 'weak', 'severity' => 'medium', 'scope' => 'published', 'title' => 'Плохо продаются', 'hint' => 'Не было продаж больше 100 дней, или выкройке больше 100 дней и продано 5 раз или меньше, или ни разу не продавалась. Новинки младше 30 дней не учитываются. Проверьте название, первое фото, описание и теги.'],
            ['id' => 'category', 'severity' => 'medium', 'scope' => 'published', 'title' => 'Нет категории', 'hint' => 'Выкройка не попадёт в разделы каталога.'],
            ['id' => 'gallery', 'severity' => 'low', 'scope' => 'published', 'title' => 'Мало фото', 'hint' => 'Меньше 3 картинок вместе с главной. На Etsy можно до 10 — больше фото помогает продажам.'],
            ['id' => 'short', 'severity' => 'low', 'scope' => 'published', 'title' => 'Нет краткого описания', 'hint' => 'Короткий текст под названием в карточке.'],
            ['id' => 'skill', 'severity' => 'low', 'scope' => 'published', 'title' => 'Не указана сложность', 'hint' => 'Покупатели фильтруют выкройки по уровню.'],
            ['id' => 'collection', 'severity' => 'low', 'scope' => 'published', 'title' => 'Нет коллекции', 'hint' => 'Не обязательно, но коллекции помогают продавать выкройки вместе.'],
            ['id' => 'etsy', 'severity' => 'low', 'scope' => 'live', 'title' => 'Нет ссылки на Etsy', 'hint' => 'Не указан номер листинга Etsy — не связать с отзывами и не обновить из Etsy.'],
            ['id' => 'draft', 'severity' => 'low', 'scope' => 'live', 'title' => 'Не опубликованы', 'hint' => 'Черновики: на сайте их не видно.'],
        ];

        $out = [];
        foreach ($defs as $d) {
            $items = [];
            foreach ($rows as $r) {
                $inScope = match ($d['scope']) {
                    'published' => $r['published'],
                    'live' => $r['live'],
                    default => true,
                };
                if (! $inScope || ! $r['flags'][$d['id']]) {
                    continue;
                }
                $p = $r['p'];
                $items[] = [
                    'product_id' => $p->id,
                    'name' => $p->name,
                    'shop' => $this->shops[$p->shop_id]->name ?? '',
                    'thumb' => $r['thumb'],
                    'note' => $r['notes'][$d['id']] ?? '',
                    'published' => (bool) $r['published'],
                    'rank' => $r['weak_rank'],
                ];
            }
            if ($d['id'] === 'weak') {
                usort($items, fn ($a, $b) => $b['rank'] <=> $a['rank']);
            }
            $items = array_map(fn ($i) => array_diff_key($i, ['rank' => 1]), $items);
            $out[] = [...$d, 'count' => count($items), 'items' => $items, 'of' => count(array_filter($rows, fn ($r) => match ($d['scope']) {
                'published' => $r['published'],
                'live' => $r['live'],
                default => true,
            }))];
        }

        return $out;
    }
}
