<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $church }} — Audit Trail Extract</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 12px; }
        h1 { font-size: 16px; color: #065f46; margin: 0; }
        .meta { font-size: 9px; color: #6b7280; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e5e7eb; padding: 4px 6px; text-align: left; }
        th { background-color: #f9fafb; text-transform: uppercase; font-size: 9px; color: #4b5563; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $church }} — Audit Trail Extract</h1>
    </div>
    <div class="meta">Generated: {{ now()->format('d M Y H:i') }} &bull; Latest {{ $activities->count() }} entries</div>
    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User</th>
                <th>Action</th>
                <th>Record Type</th>
                <th>Event</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($activities as $item)
                <tr>
                    <td>{{ $item->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td>{{ $item->causer?->name ?? 'System' }}</td>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->subject_type ?? '—' }}</td>
                    <td>{{ $item->event ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
