<?php

namespace App\Http\Controllers\Manager\Concerns;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait SyncsContentRelations
{
    protected function syncTags(Model $model, array $tagNames): void
    {
        if (! method_exists($model, 'tags')) {
            return;
        }

        $tagIds = [];

        foreach ($tagNames as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $code = Str::slug($name);

            if ($code === '') {
                $code = 'tag-'.Str::random(8);
            }

            $tag = Tag::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name],
            );

            $tagIds[] = $tag->id;
        }

        $model->tags()->sync($tagIds);
    }

    protected function syncVideoLinks(Model $model, array $urls): void
    {
        if (! method_exists($model, 'externalLinks')) {
            return;
        }

        $urls = array_values(array_filter(array_map(
            fn ($url) => trim((string) $url),
            $urls,
        )));

        $model->externalLinks()->where('type', 'youtube')->delete();

        foreach ($urls as $index => $url) {
            $model->externalLinks()->create([
                'type' => 'youtube',
                'label' => 'Video',
                'url' => $url,
                'sort_order' => $index,
            ]);
        }
    }
}
