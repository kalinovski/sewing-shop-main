<?php

namespace App\Services\Search;

use App\Services\Catalog\CatalogFilters;
use Illuminate\Http\Request;

/** What the visitor asked for on /search: words, section, the catalog filters and the sort order. */
final class SearchQuery
{
    /** Chosen include tags (purpose, style, fabric, language): also used to find articles. @var list<string> */
    public readonly array $tags;

    public readonly CatalogFilters $filters;

    public function __construct(
        public readonly string $text = '',
        ?CatalogFilters $filters = null,
        public readonly string $section = '',
        public readonly string $sort = '',
    ) {
        $this->filters = $filters ?? new CatalogFilters();
        $this->tags = $this->filters->tagCodes();
    }

    public static function fromRequest(Request $request): self
    {
        $sort = $request->string('sort')->toString();
        $allowed = ['best', 'featured', 'popular', 'new', 'low', 'high', 'az'];

        return new self(
            text: mb_substr(trim(preg_replace('/\s+/u', ' ', $request->string('q')->toString())), 0, 120),
            filters: CatalogFilters::fromRequest($request),
            section: $request->string('section')->toString(),
            sort: in_array($sort, $allowed, true) ? $sort : '',
        );
    }

    public function hasText(): bool
    {
        return $this->text !== '';
    }

    public function isEmpty(): bool
    {
        return $this->text === '' && $this->section === '' && $this->filters->isEmpty();
    }

    /** Sort actually used: "best match" when there are words, otherwise our usual order. */
    public function effectiveSort(): string
    {
        if ($this->sort === '' || ($this->sort === 'best' && ! $this->hasText())) {
            return $this->hasText() ? 'best' : 'featured';
        }

        return $this->sort;
    }

    public function withFilters(CatalogFilters $filters): self
    {
        return new self($this->text, $filters, $this->section, $this->sort);
    }

    /** URL parameters for links on the results page; $override replaces single values (null removes). */
    public function params(array $override = [], ?CatalogFilters $filters = null): array
    {
        $params = array_merge(
            ['q' => $this->text],
            ($filters ?? $this->filters)->params(),
            ['section' => $this->section, 'sort' => $this->sort],
            $override,
        );

        return array_filter($params, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }
}
