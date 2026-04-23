<!DOCTYPE html>
<html>
<head>
    <title>Posts List</title>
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
<h2 style="text-align:center;">Posts List</h2>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>User</th>
            <th>Created On</th>
            <th>Message</th>
            <th>Neighborhood</th>
            <th>Images Count</th>
            <th>Images Size</th>
            <th>Videos Count</th>
            <th>Videos Size</th>
            <th>Likes</th>
            <th>Comments</th>
        </tr>
    </thead>
    <tbody>
        @foreach($posts as $index => $post)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>{{ $post->user->first_name ?? 'Unknown' }} {{ $post->user->last_name ?? '' }}</td>
            <td>{{ $post->created_at->format('d-m-Y') }}</td>
            <td>{{ Str::limit($post->message, 50) }}</td>
            <td>{{ $post->user->Neighborhood->name ?? 'Not Found' }}</td>
            <td>{{ $post->images->count() }}</td>
            <td>{{ $post->images->sum('image_size') }} KB</td>
            <td>{{ $post->videos->count() }}</td>
            <td>{{ $post->videos->sum('video_size') }} KB</td>
            <td>{{ $post->interactions->where('like_status', 1)->count() }}</td>
            <td>{{ $post->comments->count() }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
