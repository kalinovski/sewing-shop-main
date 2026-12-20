@extends('layouts.app')

@section('title', __('Download your pattern') . ' — ' . config('shop.name'))

@push('styles')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    @if($problem)
        <x-auth-card :title="__('Link not available')" :intro="$problem">
            <p class="st-auth__intro">{{ __('Please message us on Etsy and we will send you a new link.') }}</p>
        </x-auth-card>
    @else
        <x-auth-card :title="__('Download your pattern')" :intro="$share->product?->name">
            <p class="st-file-link__label">{{ $files->count() > 1 ? __('The ZIP contains:') : __('File:') }}</p>
            <ul class="st-file-link__list">
                @foreach($files as $file)
                    <li>{{ $file->original_name }}</li>
                @endforeach
            </ul>

            <a href="{{ $share->downloadUrl() }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg" rel="nofollow">
                <i class="ph ph-download-simple" aria-hidden="true"></i>
                {{ $files->count() > 1 ? __('Download all as ZIP') : __('Download') }}
            </a>

            <x-slot:footer>
                {{ $share->downloadsLeft() === 1
                    ? __('This link works until :date and for :count more download.', ['date' => $share->expires_at->translatedFormat('j F Y'), 'count' => $share->downloadsLeft()])
                    : __('This link works until :date and for :count more downloads.', ['date' => $share->expires_at->translatedFormat('j F Y'), 'count' => $share->downloadsLeft()]) }}
            </x-slot:footer>
        </x-auth-card>
    @endif
@endsection
