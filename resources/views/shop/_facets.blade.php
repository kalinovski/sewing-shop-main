{{--
    Filter panel shared by the catalog and the search page.
    $panel     — CatalogFilters::panel()
    $catalogFilters — the current filters
    $urlFor    — fn (CatalogFilters $filters): string, a page URL with these filters (other parameters kept)
    $formAction, $formKeep — action and hidden fields (without price) for the price form
--}}
@php
    $chosenCount = count($catalogFilters->chosen());
@endphp
<details class="st-facets" data-st-facets>
    <summary class="st-facets__toggle">
        <i class="ph ph-sliders-horizontal" data-icon aria-hidden="true"></i>
        {{ __('Filters') }} @if($chosenCount)<span class="st-facets__badge">{{ $chosenCount }}</span>@endif
    </summary>
    <script>if (window.matchMedia('(min-width: 961px)').matches) document.currentScript.parentElement.open = true;</script>

    <div class="st-facets__body">
        @foreach($panel as $group)
            <section class="st-facet" aria-labelledby="facet-{{ $group['param'] }}">
                <h2 class="st-facet__title" id="facet-{{ $group['param'] }}">{{ __($group['label']) }}</h2>

                @if($group['param'] === 'price')
                    <form method="get" action="{{ $formAction }}" class="st-price">
                        @foreach($formKeep as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <label>
                            <span>{{ __('From $') }}</span>
                            <input type="number" name="price_min" min="0" step="1" inputmode="numeric"
                                   value="{{ $catalogFilters->priceMin !== null ? \App\Services\Catalog\CatalogFilters::number($catalogFilters->priceMin) : '' }}"
                                   placeholder="{{ $group['price']['min'] }}">
                        </label>
                        <label>
                            <span>{{ __('to $') }}</span>
                            <input type="number" name="price_max" min="0" step="1" inputmode="numeric"
                                   value="{{ $catalogFilters->priceMax !== null ? \App\Services\Catalog\CatalogFilters::number($catalogFilters->priceMax) : '' }}"
                                   placeholder="{{ $group['price']['max'] }}">
                        </label>
                        <button type="submit" class="st-btn st-btn--outline">{{ __('Show') }}</button>
                    </form>
                @else
                    @if($group['param'] === 'avoid')
                        <p class="st-facet__hint">{{ __('Don\'t like sewing these? Tick them and we\'ll hide such patterns.') }}</p>
                    @elseif($group['param'] === 'lang')
                    @endif
                    <ul class="st-facet__list">
                        @foreach($group['options'] as $option)
                            @php $zero = ! $option['on'] && $option['count'] === 0; @endphp
                            <li>
                                @if($option['fixed'] ?? false)
                                    {{-- Always there (English instructions): ticked, not clickable. --}}
                                    <span class="st-facet__opt is-on is-fixed" aria-disabled="true" title="{{ __('Every pattern has English instructions') }}">
                                        <span class="st-facet__box" aria-hidden="true"><i class="ph ph-check" data-icon></i></span>
                                        <span class="st-facet__name">{{ __($option['label']) }}</span>
                                        <span class="st-facet__count">{{ $option['count'] }}</span>
                                        <span class="st-visually-hidden">{{ __('(every pattern)') }}</span>
                                    </span>
                                @else
                                <a href="{{ $urlFor($catalogFilters->toggle($group['param'], $option['value'])) }}"
                                   @class(['st-facet__opt', 'is-on' => $option['on'], 'is-zero' => $zero, 'is-single' => $option['single']])
                                   @if($option['on']) aria-current="true" @endif
                                   rel="nofollow">
                                    <span class="st-facet__box" aria-hidden="true">@if($option['on'])<i class="ph ph-check" data-icon></i>@endif</span>
                                    <span class="st-facet__name">{{ __($option['label']) }}</span>
                                    @if($group['param'] !== 'avoid')<span class="st-facet__count">{{ $option['count'] }}</span>@endif
                                    <span class="st-visually-hidden">{{ $option['on'] ? __('(chosen, click to remove)') : '' }}</span>
                                </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>
</details>
