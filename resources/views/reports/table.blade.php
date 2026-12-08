<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1f2937; margin: 0; }
        header { border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 12px; }
        h1 { font-size: 16px; margin: 0; color: #1e3a8a; }
        .meta { font-size: 9px; color: #6b7280; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1e3a8a; color: #fff; text-align: left; padding: 5px 6px; font-weight: bold; }
        td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; }
        tr:nth-child(even) td { background: #f3f4f6; }
        .empty { text-align: center; color: #6b7280; padding: 16px; }
        footer { margin-top: 10px; font-size: 9px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
<header>
    <h1>{{ $title }}</h1>
    <div class="meta">{{ config('app.name') }} · Generado el {{ $generatedAt->format('d/m/Y H:i') }}</div>
</header>

<table>
    <thead>
    <tr>
        @foreach ($headings as $heading)
            <th>{{ $heading }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>
            @foreach ($row as $cell)
                <td>{{ $cell }}</td>
            @endforeach
        </tr>
    @empty
        <tr><td class="empty" colspan="{{ count($headings) }}">Sin registros</td></tr>
    @endforelse
    </tbody>
</table>

<footer>Total de registros: {{ count($rows) }}</footer>
</body>
</html>
