<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $church }} report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1 { font-size: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
    </style>
</head>
<body>
    <h1>{{ $church }} — financial summary</h1>
    <p>{{ $from }} to {{ $until }}</p>
    <p>Offerings: {{ \App\Support\Money::format($summary['offerings']) }}</p>
    <p>Approved expenses: {{ \App\Support\Money::format($summary['expenses']) }}</p>
    <table>
        <thead>
            <tr><th>Fund</th><th>Balance</th></tr>
        </thead>
        <tbody>
            @foreach ($summary['funds'] as $fund)
                <tr>
                    <td>{{ $fund['name'] }}</td>
                    <td>{{ \App\Support\Money::format($fund['balance']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
