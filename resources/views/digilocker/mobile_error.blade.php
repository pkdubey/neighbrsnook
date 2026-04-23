<!DOCTYPE html>
<html>
<head>
    <title>Verification Failed</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f56565 0%, #c53030 100%);
        }
        .container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .error-icon {
            font-size: 80px;
            color: #f56565;
            margin-bottom: 20px;
        }
        .btn {
            background: #f56565;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #e53e3e;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-icon">✗</div>
        <h2>Verification Failed</h2>
        <p>{{ $message ?? 'An error occurred during DigiLocker verification.' }}</p>
        
        <p>Please try again or contact support if the issue persists.</p>
        
        <a href="neighbrsnook://home" class="btn">Return to App</a>
        
        <div style="margin-top: 30px; font-size: 12px; color: #666;">
            <p>Platform: {{ $platform }}</p>
        </div>
    </div>
</body>
</html>