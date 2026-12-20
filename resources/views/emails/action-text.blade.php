{!! config('shop.name') !!}

{!! $heading !!}

@foreach($lines as $line)
{!! $line !!}

@endforeach
@if($button ?? null)
{!! $button !!}:
{!! $url !!}
@endif

@foreach($after ?? [] as $line)
{!! $line !!}

@endforeach
@isset($unsubscribeUrl)
--
{!! __('You get this because you joined our newsletter.') !!} {!! __('Unsubscribe') !!}: {!! $unsubscribeUrl !!}
@endisset
