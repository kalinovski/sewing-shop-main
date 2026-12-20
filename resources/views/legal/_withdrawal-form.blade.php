{{-- The online withdrawal function, right in the refunds section (also for guests). --}}
<div class="st-legal__withdraw" id="withdraw">
    <h3 lang="{{ $legal }}">{{ \App\Services\Legal\LegalData::line('withdraw', $legal) }}</h3>
    <div lang="{{ app()->getLocale() }}">
        @include('withdrawal._form', ['prefill' => ['name' => auth()->user()?->name, 'email' => auth()->user()?->email]])
    </div>
</div>
