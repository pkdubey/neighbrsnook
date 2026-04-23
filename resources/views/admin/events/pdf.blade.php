<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Events List</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid #000; }
        th, td { padding: 6px; text-align: center; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
    <h2 style="text-align:center;">Events List</h2>
    <table>
        <thead>
            <tr>
                <th>#ID</th>
                <th>Title</th>
                <th>Event ID</th>
                <th>Neighborhood</th>
                <th>Created By</th>
                <th>Event Date</th>
                <th>Status</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            @foreach($polls as $event)
            <tr>
                <td>{{ $event->id }}</td>
                <td>{{ $event->title }}</td>
                <td>{{ $event->id }}</td>
                <td>{{ $event->neighborhood->name ?? '-' }}</td>
                <td>{{ $event->user->first_name ?? 'N/A' }} {{ $event->user->last_name ?? '' }}</td>
                <td>{{ \Carbon\Carbon::parse($event->event_date)->format('d M Y') }}</td>
                <td>{{ $event->status ? 'Active' : 'Inactive' }}</td>
                <td>{{ $event->created_at->format('d M Y h:i A') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
