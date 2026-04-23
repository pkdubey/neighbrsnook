<!DOCTYPE html>
<html>
<head>
    <title>Groups List</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <h2 style="text-align:center;">Groups List</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Group Name</th>
                <th>Created By</th>
                <th>Join Type</th>
                <th>Neighborhood</th>
                <th>Members</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            @foreach($groups as $group)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $group->name }}</td>
                <td>{{ $group->creator->first_name ?? '-' }} {{ $group->creator->last_name ?? '' }}</td>
                <td>{{ ucfirst($group->join_type) }}</td>
                <td>{{ $group->neighborhood->name ?? '-' }}</td>
                <td>{{ $group->members->count() }}</td>
                <td>{{ $group->created_at->format('d-m-Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
