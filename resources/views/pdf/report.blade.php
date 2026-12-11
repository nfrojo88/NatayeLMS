<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $table->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th, tfoot td { background: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ $table->title }}</h1>
    <div class="muted">{{ $school->name }} · {{ $table->subtitle }} · printed {{ now($school->tz())->format('M j, Y H:i') }}</div>
    <table>
        <thead><tr>@foreach ($table->columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($table->rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($table->columns) }}">No data.</td></tr>
            @endforelse
        </tbody>
        @if ($table->totals)
            <tfoot><tr>@foreach ($table->totals as $cell)<td>{{ $cell }}</td>@endforeach</tr></tfoot>
        @endif
    </table>
    @foreach ($table->notes as $note)
        <p class="muted">{{ $note }}</p>
    @endforeach
</body>
</html>
