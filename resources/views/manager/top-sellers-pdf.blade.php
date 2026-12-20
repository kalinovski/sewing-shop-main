<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<title>Самые продаваемые — {{ $generatedAt->format('d.m.Y') }}</title>
<style>
    @page { margin: 14mm 12mm 12mm; }
    * { font-family: 'DejaVu Sans', sans-serif; }
    body { color: #1f2937; font-size: 8.5pt; }
    .page { page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    h1 { margin: 0; font-size: 15pt; font-weight: normal; color: #4a3c78; }
    .sub { margin: 2pt 0 10pt; color: #6b7280; font-size: 8pt; }
    table.grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .grid th { padding: 5pt 6pt; background: #4a3c78; color: #fff; font-weight: normal; font-size: 9pt; text-align: left; }
    .grid th .from { display: block; font-size: 7pt; color: #d8d0ee; }
    .grid th.place { text-align: center; }
    .grid td { padding: 4pt 5pt; border-bottom: 0.6pt solid #e5e7eb; vertical-align: top; }
    .grid tr.odd td { background: #faf9fd; }
    .grid td.place { text-align: center; vertical-align: middle; font-size: 14pt; color: #9ca3af; }
    table.item { width: 100%; border-collapse: collapse; }
    .item td { padding: 0; border: 0; vertical-align: top; background: transparent !important; }
    .item td.pic { width: 42pt; padding-right: 5pt; }
    .item img { width: 40pt; height: 40pt; border-radius: 4pt; }
    .nopic { width: 40pt; height: 40pt; background: #e5e7eb; border-radius: 4pt; }
    .name { font-size: 8pt; line-height: 1.25; color: #111827; }
    .nums { margin-top: 3pt; }
    .badge { background: #efebf8; color: #4a3c78; font-weight: bold; padding: 1pt 4pt; border-radius: 3pt; }
    .units { font-size: 10pt; }
    .empty { color: #9ca3af; }
    .foot { margin-top: 8pt; color: #9ca3af; font-size: 7pt; }
</style>
</head>
<body>
@foreach ($shops as $shop)
    <div class="page">
        <h1>Самые продаваемые — {{ $shop['shop'] }}</h1>
        <div class="sub">Продажи на Etsy, топ-{{ $top }} по числу проданных штук · сформировано {{ $generatedAt->format('d.m.Y') }}</div>

        <table class="grid">
            <colgroup>
                <col style="width: 22pt">
                @foreach ($shop['periods'] as $period)
                    <col>
                @endforeach
            </colgroup>
            <thead>
                <tr>
                    <th class="place" style="width: 3%">#</th>
                    @foreach ($shop['periods'] as $period)
                        <th style="width: {{ round(97 / max(1, count($shop['periods'])), 2) }}%">
                            {{ $period['label'] }}
                            @if ($period['from'])
                                <span class="from">с {{ \Carbon\Carbon::parse($period['from'])->format('d.m.Y') }}</span>
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for ($i = 0; $i < $top; $i++)
                    <tr class="{{ $i % 2 ? 'odd' : '' }}">
                        <td class="place">{{ $i + 1 }}</td>
                        @foreach ($shop['periods'] as $period)
                            @php($row = $period['rows'][$i] ?? null)
                            <td>
                                @if ($row)
                                    <table class="item">
                                        <tr>
                                            <td class="pic">
                                                @if ($row['image_data'])
                                                    <img src="{{ $row['image_data'] }}" alt="">
                                                @else
                                                    <div class="nopic"></div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="name">{{ \Illuminate\Support\Str::limit($row['name'], 70) }}</div>
                                                <div class="nums">
                                                    <span class="badge units">{{ $row['units'] }}</span>
                                                    <span class="badge">${{ number_format($row['revenue'], 0, '.', ' ') }}</span>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                @else
                                    <span class="empty">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endfor
            </tbody>
        </table>
        <div class="foot">Первое число — проданные штуки, второе — выручка без скидок и налога.</div>
    </div>
@endforeach
</body>
</html>
