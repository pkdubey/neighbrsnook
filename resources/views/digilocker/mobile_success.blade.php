<!DOCTYPE html>
<html>
<head>
    <title>Verification Successful</title>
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
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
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
        .success-icon {
            font-size: 80px;
            color: #4CAF50;
            margin-bottom: 20px;
        }
        .btn {
            background: #4CAF50;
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
            background: #388E3C;
        }
    </style>
    <script>
        // Try to open the app with success deep link
        function openApp() {
            window.location.href = "{{ $deepLink }}";
            
            // If still on page after 2 seconds, show manual open option
            setTimeout(function() {
                if (!document.hidden) {
                    document.getElementById('manual-open').style.display = 'block';
                }
            }, 2000);
        }
        
        window.onload = openApp;
    </script>
</head>
<body>
    <div class="container">
        <div class="success-icon">✓</div>
        <h2>Verification Successful!</h2>
        <p>Your DigiLocker verification has been completed successfully.</p>
        
        <div style="text-align: left; background: #f5f5f5; padding: 15px; border-radius: 10px; margin: 20px 0;">
            <p><strong>User:</strong> {{ $user->name ?? $user->email }}</p>
            <p><strong>Verified At:</strong> {{ $user->digilocker_verified_at }}</p>
            <p><strong>Documents:</strong> {{ isset($user->digilocker_documents['items']) ? count($user->digilocker_documents['items']) : 0 }} fetched</p>
        </div>
        
        <p>You will be redirected back to the app shortly...</p>
        
        <div id="manual-open" style="display: none; margin-top: 30px;">
            <p>If you are not redirected automatically:</p>
            <a href="{{ $deepLink }}" class="btn">Open App</a>
        </div>
        
        <div style="margin-top: 30px; font-size: 12px; color: #666;">
            <p>State: {{ $state }}</p>
            <p>Platform: {{ $platform }}</p>
        </div>
    </div>
</body>
</html>