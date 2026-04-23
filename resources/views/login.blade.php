<!-- resources/views/login.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <title>Login - Neighbrsnook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .login-container {
            width: 100%;
            max-width: 500px;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: none;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px 15px 0 0 !important;
            padding: 30px;
        }
        .logo {
            font-size: 2.5rem;
            color: white;
            margin-bottom: 10px;
        }
        .spinner {
            width: 60px;
            height: 60px;
            border-width: 4px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card">
            <div class="card-header text-center">
                <div class="logo">
                    <i class="fas fa-users"></i>
                </div>
                <h2 class="text-white mb-0">Neighbrsnook</h2>
                <p class="text-white-50 mb-0">Authentication Required</p>
            </div>
            
            <div class="card-body p-4">
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        {{ session('info') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                
                <div class="text-center mb-4">
                    @if($has_token ?? false)
                        <div class="alert alert-warning">
                            <i class="fas fa-key me-2"></i>
                            Authentication token detected. Attempting to login...
                        </div>
                        
                        <div class="my-4">
                            <div class="spinner-border spinner text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-3 text-muted">Authenticating with token...</p>
                        </div>
                        
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                 style="width: 100%"></div>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <p class="mb-0">
                                Please use the Neighbrsnook mobile app to login, 
                                or wait to be redirected automatically.
                            </p>
                        </div>
                        
                        <div class="text-center my-4">
                            <i class="fas fa-mobile-alt fa-3x text-muted mb-3"></i>
                            <p class="text-muted">
                                If you arrived here from DigiLocker verification, 
                                you should be redirected automatically.
                            </p>
                        </div>
                    @endif
                </div>
                
                <div class="text-center mt-4">
                    @if($has_token ?? false)
                        <a href="/login?token={{ urlencode($token ?? '') }}" 
                           class="btn btn-primary me-2">
                            <i class="fas fa-redo me-1"></i> Retry Authentication
                        </a>
                    @endif
                    
                    <a href="/" class="btn btn-outline-primary">
                        <i class="fas fa-home me-1"></i> Go to Homepage
                    </a>
                </div>
            </div>
            
            <div class="card-footer text-center bg-light">
                <small class="text-muted">
                    <i class="fas fa-lock me-1"></i>
                    Secure authentication system
                </small>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-redirect logic
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const token = urlParams.get('token');
            
            console.log('Login page loaded');
            console.log('Has token in URL:', !!token);
            
            // If we have a token, try to redirect immediately
            if (token) {
                console.log('Token found, attempting auto-redirect...');
                
                // Try to redirect to profile immediately
                setTimeout(() => {
                    console.log('Attempting redirect to profile with token...');
                    window.location.href = '/profile?token=' + encodeURIComponent(token);
                }, 1000);
                
                // Fallback redirect after 5 seconds
                setTimeout(() => {
                    console.log('Fallback redirect to profile...');
                    window.location.href = '/profile?token=' + encodeURIComponent(token);
                }, 5000);
            } else {
                // If no token, check if already logged in
                setTimeout(() => {
                    console.log('Checking if already logged in...');
                    window.location.href = '/profile';
                }, 3000);
            }
            
            // Debug info
            console.log('Session status:', {
                hasToken: !!token,
                currentUrl: window.location.href,
                tokenLength: token ? token.length : 0
            });
        });
    </script>
</body>
</html>