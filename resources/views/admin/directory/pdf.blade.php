<!DOCTYPE html>
<html>
<head>
    <title>Directories Export</title>
    <style>
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        table, th, td { border: 1px solid black; padding: 6px; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
    <h2>📚 Directory List</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Category</th>
                <th>Neighborhoods</th>
                <th>Contact</th>
            </tr>
        </thead>
        <tbody>
            @foreach($directories as $index => $directory)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $directory->name }}</td>
                    <td>{{ $directory->category->title ?? 'N/A' }}</td>
                    <td>{{ $directory->neighborhoods->pluck('name')->join(', ') }}</td>
                    <td>{{ $directory->contact_one }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
