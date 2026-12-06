<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1 { font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background: #f5f5f5; }
    </style>
</head>
<body>
    <h1>{{ $report->title }}</h1>
    @if($report->summary)
        <p>{{ $report->summary }}</p>
    @endif
    <table>
        <thead>
        <tr>
            @foreach((array) $report->columns as $col)
                <th>{{ $col['label'] ?? $col['key'] }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach((array) $report->rows as $row)
            <tr>
                @foreach((array) $report->columns as $col)
                    <td>{{ data_get($row, $col['key']) }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>