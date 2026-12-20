<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Shop;
use App\Services\MediaVariantGenerator;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Moves everything from the smm-admin database into this one (run once).
 *
 *   smm_media_contents      → products (YouTube videos: kind = video)
 *   smm_media_content_files → media (+ files copied to products/{legacy_id}/)
 *   smm_shops               → shops (YouTube "shops": kind = channel)
 *   smm_tags / smm_taggables→ tags (type = keyword) / taggables
 *   users                   → users (is_super_admin)
 *   every other smm_* table → the same table here, with ids remapped
 *
 *   php artisan smm:merge --dry-run
 *   php artisan smm:merge
 */
class MergeSmmAdmin extends Command
{
    protected $signature = 'smm:merge
        {--dry-run : Show what would happen, change nothing}
        {--storage= : smm-admin storage/app/public folder (default: SMM_STORAGE_PATH or ../smm-admin/storage/app/public)}';

    protected $description = 'Move the smm-admin database (catalog, marketing, stats, users) into the shop database';

    /** Tables copied as they are (in this order), with the columns that need new ids. */
    private const TABLES = [
        'smm_platforms' => [],
        'smm_social_networks' => ['shop_id' => 'shop'],
        'smm_social_network_follower_snapshots' => [],
        'smm_shop_files' => ['shop_id' => 'shop'],
        'smm_prompt_templates' => [],
        'smm_system_prompts' => [],
        'smm_business_contexts' => [],
        'smm_campaigns' => [],
        'smm_marketing_plans' => ['priority_product_ids' => 'product[]'],
        'smm_network_ideas' => [],
        'smm_network_idea_files' => [],
        'smm_platform_connections' => ['user_id' => 'user'],
        'smm_content_schedules' => [],
        'smm_schedule_days' => [],
        'smm_content_items' => [
            'media_content_id' => 'product',
            'media_content_file_id' => 'media',
            'media_content_file_ids' => 'media[]',
        ],
        'smm_content_item_media' => [],
        'smm_ai_generations' => [],
        'smm_tasks' => [
            'shop_id' => 'shop',
            'media_content_id' => 'product',
            'selected_media_file_ids' => 'media[]',
        ],
        'smm_publication_history' => ['shop_id' => 'shop', 'media_content_id' => 'product'],
        'smm_etsy_listings' => ['shop_id' => 'shop'],
        'smm_etsy_orders' => ['shop_id' => 'shop'],
        'smm_etsy_order_items' => ['media_content_id' => 'product'],
        'smm_board_projects' => [],
        'smm_board_statuses' => [],
        'smm_board_types' => [],
        'smm_board_section_defs' => [],
        'smm_board_tickets' => ['created_by' => 'user'],
        'smm_board_ticket_sections' => [],
        'smm_board_ticket_files' => [],
        'smm_board_ticket_links' => [],
        'smm_board_ticket_relations' => [],
        'smm_board_ticket_comments' => ['user_id' => 'user'],
    ];

    /** Folders under smm-admin's public disk that keep their path here. */
    private const FOLDERS = ['smm/shops', 'smm/content-items', 'smm/network-ideas', 'smm/board-tickets', 'smm/etsy-listings'];

    /** @var array{user: array<int,int>, shop: array<int,int>, tag: array<int,int>, product: array<int,int>, media: array<int,int>} */
    private array $map = ['user' => [], 'shop' => [], 'tag' => [], 'product' => [], 'media' => []];

    private Connection $smm;

    private string $storage;

    private bool $dry;

    public function handle(MediaVariantGenerator $variants): int
    {
        $this->smm = $this->smmConnection();
        $this->dry = (bool) $this->option('dry-run');
        $this->storage = rtrim((string) ($this->option('storage') ?: env('SMM_STORAGE_PATH', base_path('../smm-admin/storage/app/public'))), '/\\');

        if (! is_dir($this->storage.'/smm')) {
            $this->error("smm-admin files not found in {$this->storage}. Use --storage=");

            return self::FAILURE;
        }

        if (DB::table('smm_social_networks')->exists()) {
            $this->error('Already merged: smm_social_networks is not empty.');

            return self::FAILURE;
        }

        if ($this->dry) {
            DB::beginTransaction();
        }

        try {
            $this->users();
            $this->shops();
            $this->tags();
            $this->products($variants);
            $this->tables();
        } catch (\Throwable $e) {
            if ($this->dry) {
                DB::rollBack();
            }
            throw $e;
        }

        if ($this->dry) {
            DB::rollBack();
            $this->warn('Dry run: nothing was saved, no files were copied.');

            return self::SUCCESS;
        }

        $this->copyFolders();
        $this->info('Done. Next: php artisan catalog:import-sales');

        return self::SUCCESS;
    }

    private function users(): void
    {
        foreach ($this->smm->table('users')->get() as $u) {
            $existing = DB::table('users')->where('email', $u->email)->first();

            $fields = [
                'is_admin' => true,
                'is_super_admin' => true,
                'two_factor_secret' => $u->two_factor_secret,
                'two_factor_recovery_codes' => $u->two_factor_recovery_codes,
                'two_factor_confirmed_at' => $u->two_factor_confirmed_at,
            ];

            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update($fields);
                $this->map['user'][$u->id] = $existing->id;
            } else {
                $this->map['user'][$u->id] = DB::table('users')->insertGetId($fields + [
                    'name' => $u->name,
                    'email' => $u->email,
                    'email_verified_at' => $u->email_verified_at ?? now(),
                    'password' => $u->password,
                    'created_at' => $u->created_at,
                    'updated_at' => now(),
                ]);
            }
        }

        $this->line('Users: '.count($this->map['user']).' super admin(s)');
    }

    private function shops(): void
    {
        $shops = Shop::query()->withoutGlobalScopes()->get();

        foreach ($this->smm->table('smm_shops')->orderBy('id')->get() as $s) {
            $shop = $shops->first(fn (Shop $x) => Str::lower($x->name) === Str::lower($s->name) || $x->code === $s->slug);

            $fields = [
                'color' => $s->color,
                'homepage_url' => $s->homepage_url,
                'base_prompt' => $s->base_prompt,
            ];

            if ($shop) {
                $shop->forceFill($fields)->save();
                $this->line("Shop {$s->name} → {$shop->code}");
            } else {
                $shop = new Shop;
                $shop->forceFill($fields + [
                    'code' => $s->slug,
                    'kind' => 'channel',
                    'name' => $s->name,
                    'is_active' => (bool) $s->is_active,
                    'sort_order' => 100 + (int) $s->sort_order,
                ])->save();
                $this->line("Shop {$s->name} → new channel {$shop->code}");
            }

            $this->map['shop'][$s->id] = $shop->id;
        }
    }

    private function tags(): void
    {
        $now = now();

        foreach ($this->smm->table('smm_tags')->orderBy('id')->get() as $t) {
            $existing = DB::table('tags')->where('type', 'keyword')->where('code', $t->slug)->value('id');

            if ($existing) {
                $this->map['tag'][$t->id] = $existing;

                continue;
            }

            $this->map['tag'][$t->id] = DB::table('tags')->insertGetId([
                'type' => 'keyword',
                'code' => $t->slug,
                'name' => $t->name,
                'is_base' => $t->is_base,
                'sort_order' => $t->sort_order,
                'created_at' => $t->created_at ?? $now,
                'updated_at' => $t->updated_at ?? $now,
            ]);
        }

        $this->line('Keyword tags: '.count($this->map['tag']));
    }

    private function products(MediaVariantGenerator $variants): void
    {
        $categories = Category::query()->pluck('id', 'code');
        $channelShops = Shop::query()->withoutGlobalScopes()->where('kind', 'channel')->pluck('id')->all();
        $created = 0;
        $copied = 0;
        $matched = 0;

        $files = $this->smm->table('smm_media_content_files')->orderBy('sort_order')->orderBy('id')->get()->groupBy('media_content_id');
        $tags = $this->smm->table('smm_taggables')->where('entity_type', 'media_content')->orderBy('id')->get()->groupBy('entity_id');

        foreach ($this->smm->table('smm_media_contents')->orderBy('id')->get() as $row) {
            $shopId = $row->shop_id ? ($this->map['shop'][$row->shop_id] ?? null) : null;
            $isVideo = in_array($shopId, $channelShops, true);
            $listingId = preg_match('~etsy\.com/(?:[a-z-]+/)?listing/(\d+)~i', (string) $row->link, $m) ? (int) $m[1] : null;

            $marketing = [
                'link' => $row->link,
                'etsy_listing_id' => $listingId,
                'is_active' => (bool) $row->is_active,
                'collection' => $row->collection,
                'is_new' => (bool) $row->is_new,
                'is_evergreen' => (bool) $row->is_evergreen,
                'season' => $row->season,
                'features' => $row->features,
                'measurements' => $row->measurements,
                'materials' => $row->materials,
                'listing_url' => $row->listing_url,
                'youtube_url' => $row->youtube_url,
            ];

            $product = Product::query()->withoutGlobalScopes()->where('legacy_id', $row->id)->first();

            if ($product) {
                $product->forceFill($marketing + ['shop_id' => $product->shop_id ?? $shopId])->save();
            } else {
                $isBundle = (bool) $row->is_bundle
                    || preg_match('/\bbundle\b|\bset of\b|\b\d+\s+(sewing\s+)?patterns?\b/i', $row->title) === 1;
                $description = (string) $row->description;

                $product = new Product;
                $product->forceFill($marketing + [
                    'legacy_id' => $row->id,
                    'shop_id' => $shopId,
                    'kind' => $isVideo ? 'video' : 'pattern',
                    'code' => Str::slug(Str::limit($row->title, 80, '')).'-'.$row->id,
                    'name' => Str::limit(preg_replace('/\s+/', ' ', trim($row->title)), 250, ''),
                    'short_description' => Str::limit(trim(preg_replace('/\s+/', ' ', $description)), 280, '…'),
                    'description' => Product::formatDescription($description),
                    'price' => 0,
                    'currency' => 'USD',
                    'skill_level' => $this->skillLevel($description.' '.$row->title),
                    'is_bundle' => $isBundle,
                    // New patterns wait in the manager until they have a price.
                    'is_published' => false,
                    'sort_order' => $row->id,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ])->save();
                $created++;

                if (! $isVideo) {
                    $codes = config("catalog.category_overrides.{$row->id}") ?? $this->guessCategories($row->title, $isBundle);
                    $sync = [];
                    foreach (array_values($codes) as $i => $c) {
                        if ($categories->has($c)) {
                            $sync[$categories[$c]] = ['sort_order' => $i];
                        }
                    }
                    $product->categories()->sync($sync);
                    $product->forceFill(['category_id' => array_key_first($sync)])->save();

                    if ($row->link) {
                        $product->externalLinks()->create(['type' => 'etsy', 'label' => 'Buy on Etsy', 'url' => $row->link, 'sort_order' => 0]);
                    }
                }
            }

            $this->map['product'][$row->id] = $product->id;

            foreach ($tags->get($row->id, collect()) as $t) {
                if (isset($this->map['tag'][$t->tag_id])) {
                    DB::table('taggables')->insertOrIgnore([
                        'tag_id' => $this->map['tag'][$t->tag_id],
                        'taggable_type' => 'product',
                        'taggable_id' => $product->id,
                        'created_at' => $t->created_at,
                        'updated_at' => $t->updated_at,
                    ]);
                }
            }

            [$m, $c] = $this->productFiles($product, $row, $files->get($row->id, collect()), $variants);
            $matched += $m;
            $copied += $c;
        }

        $this->line("Products: {$created} new, ".(count($this->map['product']) - $created)." updated; files: {$matched} already here, {$copied} copied");
    }

    /** @return array{0:int,1:int} matched, copied */
    private function productFiles(Product $product, object $row, $files, MediaVariantGenerator $variants): array
    {
        $existing = Media::query()->where('mediable_type', 'product')->where('mediable_id', $product->id)->get();
        $dir = config('catalog.storage_prefix', 'products').'/'.$row->id;
        $sort = (int) $existing->max('sort_order') + 1;
        $hasMain = $existing->contains('role', 'main');
        $matched = 0;
        $copied = 0;

        foreach ($files as $f) {
            $base = basename($f->path);
            $media = $existing->first(fn (Media $x) => basename($x->path) === $base);
            $info = ['original_name' => $f->original_name, 'mime_type' => $f->mime_type, 'size' => $f->size];

            if ($media) {
                $media->forceFill($info)->save();
                $this->map['media'][$f->id] = $media->id;
                $matched++;

                continue;
            }

            $source = $this->storage.'/'.$f->path;
            $target = $dir.'/'.$base;

            if (! $this->dry) {
                if (! is_file($source)) {
                    $this->warn("Missing file {$source}");

                    continue;
                }
                Storage::disk('public')->put($target, file_get_contents($source));
            }

            $isImage = $f->type === 'image';
            $media = $product->media()->create($info + [
                'type' => $isImage ? 'image' : 'video',
                'role' => $isImage && ! $hasMain ? 'main' : 'gallery',
                'disk' => 'public',
                'path' => $target,
                'alt' => $product->name,
                'sort_order' => $isImage && ! $hasMain ? 0 : $sort++,
            ]);
            $hasMain = $hasMain || $isImage;
            $this->map['media'][$f->id] = $media->id;
            $copied++;

            if ($isImage && ! $this->dry) {
                $variants->generate($media);
            }

            if (! $isImage && $product->kind === 'pattern') {
                $product->files()->create([
                    'file_type' => 'video',
                    'label' => 'Tutorial video',
                    'disk' => 'public',
                    'path' => $target,
                    'size_bytes' => $f->size,
                    'sort_order' => (int) $product->files()->max('sort_order') + 1,
                ]);
            }
        }

        return [$matched, $copied];
    }

    private function tables(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table => $remap) {
            $count = 0;
            $lost = 0;

            $this->smm->table($table)->orderBy('id')->chunk(500, function ($rows) use ($table, $remap, &$count, &$lost) {
                $insert = [];

                foreach ($rows as $row) {
                    $row = (array) $row;

                    foreach ($remap as $column => $kind) {
                        if (! array_key_exists($column, $row) || $row[$column] === null) {
                            continue;
                        }

                        if (str_ends_with($kind, '[]')) {
                            $row[$column] = $this->remapList($row[$column], substr($kind, 0, -2));

                            continue;
                        }

                        $new = $this->map[$kind][(int) $row[$column]] ?? null;
                        $lost += $new === null ? 1 : 0;
                        $row[$column] = $new;
                    }

                    $insert[] = $row;
                }

                DB::table($table)->insert($insert);
                $count += count($insert);
            });

            $this->line(sprintf('%-40s %6d%s', $table, $count, $lost ? "  ({$lost} links to deleted records cleared)" : ''));
        }

        Schema::enableForeignKeyConstraints();
    }

    private function remapList(string $json, string $kind): ?string
    {
        $ids = json_decode($json, true);

        if (! is_array($ids)) {
            return $json;
        }

        $out = [];
        foreach ($ids as $id) {
            if (is_numeric($id) && isset($this->map[$kind][(int) $id])) {
                $out[] = $this->map[$kind][(int) $id];
            }
        }

        return json_encode($out);
    }

    private function copyFolders(): void
    {
        foreach (self::FOLDERS as $folder) {
            $from = $this->storage.'/'.$folder;
            if (is_dir($from)) {
                File::copyDirectory($from, Storage::disk('public')->path($folder));
                $this->line("Copied {$folder}");
            }
        }
    }

    private function skillLevel(string $text): string
    {
        $text = Str::lower($text);

        return match (true) {
            str_contains($text, 'intermediate') => 'intermediate',
            str_contains($text, 'advanced') => 'advanced',
            default => 'beginner',
        };
    }

    /** @return list<string> */
    private function guessCategories(string $title, bool $isBundle): array
    {
        $t = Str::lower($title);
        $codes = $isBundle ? ['bundles'] : [];
        $rules = [
            'phone-bags' => ['phone', 'wristlet'],
            'makeup-bags' => ['cosmetic', 'makeup', 'brush'],
            'pencil-cases' => ['pencil'],
            'book-lovers' => ['book', 'kindle', 'tablet'],
            'holidays' => ['christmas', 'easter', 'halloween', 'gift'],
            'organizers' => ['organizer', 'holder', 'storage'],
            'bags' => ['tote', 'crossbody', 'bag'],
        ];
        foreach ($rules as $code => $words) {
            foreach ($words as $w) {
                if (str_contains($t, $w)) {
                    $codes[] = $code;
                    break;
                }
            }
        }

        return array_values(array_unique($codes ?: ['accessories']));
    }

    private function smmConnection(): Connection
    {
        config(['database.connections.smm' => array_merge(
            config('database.connections.mysql'),
            array_filter([
                'host' => env('SMM_DB_HOST'),
                'port' => env('SMM_DB_PORT'),
                'database' => env('SMM_DB_DATABASE', 'smm-admin'),
                'username' => env('SMM_DB_USERNAME'),
                'password' => env('SMM_DB_PASSWORD'),
            ], fn ($v) => $v !== null),
        )]);

        return DB::connection('smm');
    }
}
