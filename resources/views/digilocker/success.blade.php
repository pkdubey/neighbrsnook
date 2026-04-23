<!DOCTYPE html>
<html>
<head>
    <title>DigiLocker Success</title>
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
        .success-icon {
            color: #4CAF50;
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
        <div class="success-icon">✅</div>
        <h1>DigiLocker Verification Successful</h1>
        
        @if(isset($user))
        <p>Welcome, {{ $user->name }}!</p>
        <p>Your DigiLocker verification has been completed successfully.</p>
        @else
        <p>Your DigiLocker verification has been completed successfully.</p>
        @endif
        
        <a href="/profile" class="btn">Go to Profile</a>
    </div>
</body>
</html>