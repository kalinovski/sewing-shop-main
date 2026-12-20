{{-- One-button shop email: big type, one clear action, the link written out as a fallback. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $button ?? $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#fbfaf7;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbfaf7;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e6e1d8;border-radius:12px;">
                <tr>
                    <td style="padding:28px 32px 8px;font-family:Georgia,'Times New Roman',serif;font-size:22px;color:#2f5d50;font-weight:bold;">
                        {{ config('shop.name') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 32px 0;font-family:Arial,Helvetica,sans-serif;color:#1e1c1a;">
                        <h1 style="margin:0 0 16px;font-size:28px;line-height:1.3;">{{ $heading }}</h1>
                        @foreach($lines as $line)
                            <p style="margin:0 0 16px;font-size:19px;line-height:1.55;">{{ $line }}</p>
                        @endforeach
                    </td>
                </tr>
                @if($button ?? null)
                <tr>
                    <td align="center" style="padding:12px 32px 24px;">
                        <a href="{{ $url }}" style="display:inline-block;background:#2f5d50;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:21px;font-weight:bold;text-decoration:none;padding:18px 36px;border-radius:10px;">{{ $button }}</a>
                    </td>
                </tr>
                @endif
                <tr>
                    <td style="padding:0 32px 28px;font-family:Arial,Helvetica,sans-serif;color:#5c5650;">
                        @foreach($after ?? [] as $line)
                            <p style="margin:0 0 12px;font-size:17px;line-height:1.5;">{{ $line }}</p>
                        @endforeach
                        @if($button ?? null)
                        <p style="margin:20px 0 0;font-size:15px;line-height:1.5;">{{ __('If the button does not work, copy this address into your browser:') }}<br>
                            <a href="{{ $url }}" style="color:#2f5d50;word-break:break-all;">{{ $url }}</a></p>
                        @endif
                    </td>
                </tr>
            </table>
            <p style="margin:16px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#8a837a;">{{ config('shop.name') }} · {{ config('shop.tagline') }}</p>
            @isset($unsubscribeUrl)
                <p style="margin:8px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#8a837a;">{{ __('You get this because you joined our newsletter.') }} <a href="{{ $unsubscribeUrl }}" style="color:#5c5650;">{{ __('Unsubscribe') }}</a></p>
            @endisset
        </td>
    </tr>
</table>
</body>
</html>
