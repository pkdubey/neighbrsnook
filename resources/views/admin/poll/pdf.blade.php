<!DOCTYPE html>
<html>
<head>
    <title>Poll List</title>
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
    <h2 style="text-align:center;">Poll List</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>User</th>
                <th>Question</th>
                <th>Neighborhood</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Votes</th>
                <th>Created On</th>
            </tr>
        </thead>
        <tbody>
            @foreach($polls as $index => $poll)
            @php
                if (now()->lt($poll->start_date)) {
                    $status = 'Upcoming';
                } elseif (now()->gt($poll->end_date)) {
                    $status = 'Ended';
                } else {
                    $status = 'Running';
                }
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $poll->user->first_name ?? 'N/A' }} {{ $poll->user->last_name ?? '' }}</td>
                <td>{{ $poll->question }}</td>
                <td>{{ $poll->neighborhood->name ?? '-' }}</td>
                <td>{{ $poll->start_date->format('d M, Y') }}</td>
                <td>{{ $poll->end_date->format('d M, Y') }}</td>
                <td>{{ $status }}</td>
                <td>{{ $poll->votes()->count() }}</td>
                <td>{{ $poll->created_at->format('d M, Y h:i A') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
