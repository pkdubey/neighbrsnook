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
    <h2 style="text-align:center;">Interests List</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Admin ID</th>
                <th>Status</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $interest)
            <tr>
                <td>{{ $interest->id }}</td>
                <td>{{ $interest->interest_name }}</td>
                <td>{{ $interest->admin_id }}</td>
                <td>{{ $interest->status ? 'Active' : 'Inactive' }}</td>
                <td>{{ $interest->created_at->format('d M Y h:i A') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
