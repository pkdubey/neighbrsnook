<!DOCTYPE html>
<html>
<head>
    <title>Opening DigiLocker...</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .loading {
            display: inline-block;
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .btn {
            background: #667eea;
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
            background: #5a67d8;
        }
    </style>
    <script>
        // Try to open the app first
        function openApp() {
            window.location.href = "{{ $deepLink }}";
            
            // If still on page after 1 second, redirect to browser
            setTimeout(function() {
                if (!document.hidden) {
                    window.location.href = "{{ $authUrl }}";
                }
            }, 1000);
        }
        
        // Open app on page load
        window.onload = openApp;
    </script>
</head>
<body>
    <div class="container">
        <div class="loading"></div>
        <h2>Opening DigiLocker...</h2>
        <p>Please wait while we redirect you to the DigiLocker authentication.</p>
        
        @if($platform === 'ios')
        <p><small>If the app doesn't open automatically, make sure you have the NeighbrSnook app installed.</small></p>
        @endif
        
        <a href="{{ $authUrl }}" class="btn">Open in Browser</a>
        
        <div style="margin-top: 30px; font-size: 12px; color: #666;">
            <p>State: {{ $state }}</p>
            <p>Platform: {{ $platform }}</p>
        </div>
    </div>
</body>
</html>