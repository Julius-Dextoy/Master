<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $name }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #222; text-align: center; }
        h1 { margin: 0 0 4px; font-size: 18px; color: #0a5c0a; }
        p { margin: 4px 0; }
        table { width: 100%; margin-top: 14px; border-collapse: collapse; text-align: left; }
        th { background: #0a5c0a; color: #fff; }
        th, td { padding: 5px 7px; border: 1px solid #bbb; }
        .number { text-align: right; }
    </style>
</head>
<body>
@php($show = fn (int|float|string $value): string => is_float($value) ? number_format($value, 2) : (is_int($value) ? number_format($value) : $value))
<h1>{{ Str::upper($systemName) }}</h1>
<strong>{{ $name }}</strong>
<p>Period: {{ $period }} | Generated: {{ now()->format('m/d/Y') }} by {{ $generatedBy }}</p>
@if ($filters !== '')
    <p>{{ $filters }}</p>
@endif
<table>
    <thead><tr><th>Summary</th><th class="number">Value</th></tr></thead>
    <tbody>
        @foreach ($summary as $label => $value)
            <tr><td>{{ $label }}</td><td class="number">{{ $show($value) }}</td></tr>
        @endforeach
    </tbody>
</table>
<table>
    <thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>@foreach ($row as $value)<td @class(['number' => ! is_string($value)])>{{ $show($value) }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($columns) }}">No records for this report.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
