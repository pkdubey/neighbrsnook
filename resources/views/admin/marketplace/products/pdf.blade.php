<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marketplace Products PDF</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #888;
            padding: 5px;
            text-align: center;
        }
        th {
            background: #f1f1f1;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h2 style="text-align:center; margin-bottom:15px;">🛒 Marketplace Products</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Title</th>
                <th>Neighborhood</th>
                <th>Stock</th>
                <th>Sale Type</th>
                <th>Price</th>
                <th>Category</th>
                <th>IMG Count</th>
                <th>Created By</th>
                <th>Seller Name</th>
                <th>Created At</th>
                <th>Updated At</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $index => $p)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $p->p_title }}</td>
                <td>{{ $p->neighborhood->name ?? 'N/A' }}</td>
                <td>{{ $p->p_quantity }}</td>
                <td>{{ ucfirst($p->sale_type) }}</td>
                <td>₹{{ $p->sale_price }}</td>
                <td>{{ $p->category->name ?? 'N/A' }}</td>
                <td>{{ $p->images->count() }}</td>
                <td>{{ $p->user->id }}</td>
                <td>{{ $p->user->first_name ?? 'N/A' }}</td>
                <td>{{ \Carbon\Carbon::parse($p->created_at)->format('d-m-Y H:i:s') }}</td>
                <td>{{ \Carbon\Carbon::parse($p->updated_at)->format('d-m-Y H:i:s') }}</td>
                <td>{{ $p->p_status ? 'Active' : 'Inactive' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
