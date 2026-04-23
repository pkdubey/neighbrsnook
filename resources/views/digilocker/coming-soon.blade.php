<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiLocker Feature Coming Soon</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 2em;
            font-weight: 600;
        }
        .content {
            padding: 40px;
        }
        .message {
            font-size: 1.2em;
            color: #555;
            margin-bottom: 30px;
            text-align: center;
        }
        .user-info {
            background: #f7f9fc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .user-info p {
            margin: 5px 0;
            color: #666;
        }
        .user-info strong {
            color: #333;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        .btn-secondary:hover {
            background: #cbd5e0;
            transform: translateY(-2px);
        }
        .footer {
            text-align: center;
            padding: 20px;
            background: #f7f9fc;
            color: #999;
            font-size: 0.9em;
        }
        .status-badge {
            background: #fbbf24;
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            display: inline-block;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚧 DigiLocker Verification</h1>
            <div class="status-badge">Coming Soon</div>
        </div>
        
        <div class="content">
            <div class="message">
                {{ $message }}
            </div>
            
            @if(isset($user))
            <div class="user-info">
                <h3>Your Account</h3>
                <p><strong>Name:</strong> {{ $user->name }}</p>
                <p><strong>Email:</strong> {{ $user->email }}</p>
                <p><strong>Current Status:</strong> 
                    @if($user->digilocker_verified)
                        <span style="color: #48bb78;">✓ Verified</span>
                    @else
                        <span style="color: #fbbf24;">⏳ Not Verified</span>
                    @endif
                </p>
            </div>
            @endif
            
            <div class="action-buttons">
                <a href="{{ url('/profile') }}" class="btn btn-primary">Go to Profile</a>
                <a href="{{ url('/') }}" class="btn btn-secondary">Return Home</a>
            </div>
            
            <div style="text-align: center; margin-top: 30px; color: #999; font-size: 0.9em;">
                <p>In the meantime, you can complete your verification by uploading documents manually.</p>
            </div>
        </div>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} Your Application. All rights reserved.</p>
        </div>
    </div>
</body>
</html>