<!DOCTYPE html>
<html>
<head>
    <title>Business List</title>
    <meta charset="utf-8">
        <style>
        table {
            width: 100%;
            border-collapse: collapse;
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

    <h2>Business List</h2>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Business Name</th>
                <th>Owner Name</th>
                <th>Owner Phone</th>
                <th>Category</th>
                <th>Neighborhood</th>
                <th>City</th>                
                <th>Status</th>
                <th>Weekly Off</th>
				<th>Media</td>
				<th>Documents</td>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            @php $i = 1; @endphp
            @foreach($datas as $business)
                <tr>
                    <td>{{ $i++ }}</td>
                    <td>{{ $business->name ?? '' }}</td>
                    <td>{{ $business->user->first_name ?? '' }} {{ $business->user->last_name ?? '' }}</td>
                    <td>{{ $business->user->phone_no ?? '' }}</td>
                    <td>{{ $business->category->title ?? '' }}</td>
                    <td>{{ $business->neighborhood->name ?? '' }}</td>
                    <td>{{ $business->city->name ?? '' }}</td>
                  
                 
                    <td>{{ $business->status == 1 ? 'Active' : 'Inactive' }}</td>
                    <td>
                        @if($business->weeklyOffs && $business->weeklyOffs->count())
                            {{ implode(', ', $business->weeklyOffs->pluck('day_of_week')->toArray()) }}
                        @else
                            -
                        @endif
                    </td>
					<td>
						<strong>Images:</strong> {{ $business->file_stats['images']['count'] }} <br>
						<strong>Size:</strong> {{ $business->file_stats['images']['size_mb'] > 0 ? $business->file_stats['images']['size_mb'] . ' MB' : 'N/A' }}
					</td>
					<td>
						<strong>Documents:</strong> {{ $business->file_stats['documents']['count'] }} <br>
						<strong>Size:</strong> {{ $business->file_stats['documents']['size_mb'] > 0 ? $business->file_stats['documents']['size_mb'] . ' MB' : 'N/A' }}
					</td>

                    <td>{{ $business->created_at ? $business->created_at->format('d-m-Y H:i') : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
