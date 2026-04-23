<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Interests List</title>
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
                <th>#ID</th>
                <th>Interest Name</th>
                <th>Status</th>
                <th>Admin_ID</th>
                <th>Created At</th>
            </tr>
        </thead>

        <tbody>
            @foreach($data as $item)
            <tr>
                <td>{{ $item->id }}</td>

                <td>{{ $item->interest_name }}</td>

                <td>
                    {{ $item->status == 1 ? 'Active' : 'Inactive' }}
                </td>

                <td>
                    {{ $item->admin->name ?? 'N/A' }}
                </td>

                <td>
                    {{ $item->created_at->format('d-m-y') }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>