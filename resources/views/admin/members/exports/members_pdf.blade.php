<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Members PDF</title>
    <style>
        body {
            font-size: 10px;
            /* Chhota font */
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 4px;
            text-align: left;
        }
    </style>

</head>

<body>
    <h2>Members List</h2>
    <table>
        <thead>
            <tr>
                @foreach($headings as $heading)
                <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($data as $row)
            <tr>
                @foreach($row as $value)
                <td>{{ $value }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>