<!DOCTYPE html>
<html>
<head>
    <title>DigiLocker Error</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            text-align: center;
        }
        .container {
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .error-icon {
            color: #f44336;
            font-size: 48px;
            margin-bottom: 20px;
        }
        h1 {
            color: #333;
        }
        p {
            color: #666;
            margin: 20px 0;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 10px;
        }
        .btn:hover {
            background: #45a049;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-icon">❌</div>
        <h1>DigiLocker Verification Failed</h1>
        
        @if(isset($error))
        <p>{{ $error }}</p>
        @else
        <p>An error occurred during DigiLocker verification.</p>
        @endif
        
        <a href="/profile" class="btn">Go to Profile</a>
        <a href="/digilocker/initiate" class="btn">Try Again</a>
    </div>
</body>
</html>