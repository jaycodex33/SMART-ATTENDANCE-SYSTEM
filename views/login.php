<?php
/**
 * Admin Login Page
 * Standalone view (not wrapped in dashboard layouts)
 */
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Attendance System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="public/css/style.css">
    
    <style>
        body.login-page {
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.15), transparent),
                        radial-gradient(circle at bottom left, rgba(6, 182, 212, 0.1), transparent),
                        var(--bg-primary);
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            position: relative;
        }
        
        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 40px 30px;
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            position: relative;
            z-index: 2;
            animation: cardIn 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        
        .brand-logo {
            font-size: 48px;
            color: var(--accent);
            text-shadow: 0 0 20px var(--accent-glow);
            margin-bottom: 15px;
            animation: brandFloat 3s ease-in-out infinite;
        }

        @keyframes cardIn {
            0% { opacity: 0; transform: translateY(28px) scale(0.97); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes brandFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        .login-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(70px);
            opacity: 0.5;
            pointer-events: none;
            animation: orbFloat 14s ease-in-out infinite;
        }

        .login-orb.one {
            width: 320px;
            height: 320px;
            top: -120px;
            left: -100px;
            background: var(--accent);
        }

        .login-orb.two {
            width: 280px;
            height: 280px;
            bottom: -120px;
            right: -80px;
            background: var(--info);
            animation-delay: -5s;
        }

        .login-orb.three {
            width: 200px;
            height: 200px;
            top: 45%;
            left: 55%;
            background: var(--success);
            opacity: 0.25;
            animation-delay: -9s;
        }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(40px, -30px) scale(1.1); }
            66% { transform: translate(-30px, 25px) scale(0.95); }
        }
    </style>
</head>
<body class="login-page">

    <div class="login-orb one"></div>
    <div class="login-orb two"></div>
    <div class="login-orb three"></div>

    <!-- Floating Theme Switcher -->
    <div style="position: absolute; top: 24px; right: 24px; z-index: 10;">
        <button class="theme-toggle-btn btn btn-glass-secondary border rounded-circle" id="themeToggleBtn" title="Toggle Theme" style="padding: 10px; width: 44px; height: 44px;">
            <i class="fas fa-sun"></i>
        </button>
    </div>

    <div class="glass-card login-card text-center">
        <div class="brand-logo">
            <i class="fas fa-fingerprint"></i>
        </div>
        <h3 class="mb-1 text-white font-weight-bold" style="font-family: 'Outfit';">Admin Portal</h3>
        <p class="text-secondary mb-4" style="font-size: 14px;">Smart Attendance System Using Face Recognition</p>
        
        <!-- Error Banner Container -->
        <div id="loginErrorMsg" class="alert alert-danger d-none py-2 px-3 text-start" style="font-size: 13px; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.25); color: #f87171;" role="alert">
            <i class="fas fa-exclamation-circle me-1"></i> <span>Error message placeholder</span>
        </div>

        <form id="loginForm">
            <!-- Hidden CSRF -->
            <input type="hidden" name="csrf_token" id="csrfToken" value="<?= get_csrf_token() ?>">

            <!-- Username Field -->
            <div class="text-start mb-3">
                <label for="username" class="form-label-glass">Username</label>
                <div class="position-relative">
                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-secondary" style="font-size:14px;"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control-glass ps-5" id="username" name="username" placeholder="Enter username" required autocomplete="username">
                </div>
            </div>

            <!-- Password Field -->
            <div class="text-start mb-4">
                <label for="password" class="form-label-glass">Password</label>
                <div class="position-relative">
                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-secondary" style="font-size:14px;"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control-glass ps-5" id="password" name="password" placeholder="Enter password" required autocomplete="current-password">
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-glass btn-glass-primary w-100 justify-content-center p-2 mb-2" id="submitBtn">
                <i class="fas fa-sign-in-alt"></i> Access Dashboard
            </button>
        </form>
    </div>

    <!-- Core main.js loads base toggling -->
    <script src="public/js/main.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const errorMsg = document.getElementById('loginErrorMsg');
            
            // Toggle spinner or loading state
            submitBtn.setAttribute('disabled', 'true');
            submitBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Authenticating...';
            errorMsg.classList.add('d-none');

            const payload = {
                username: document.getElementById('username').value,
                password: document.getElementById('password').value,
                csrf_token: document.getElementById('csrfToken').value
            };

            try {
                const response = await fetch('api/auth.php?action=login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Success! Redirect to dashboard
                    window.location.href = result.redirect;
                } else {
                    // Fail! Show error msg
                    errorMsg.querySelector('span').innerText = result.message || 'Authentication failed.';
                    errorMsg.classList.remove('d-none');
                    submitBtn.removeAttribute('disabled');
                    submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Access Dashboard';
                }
            } catch (err) {
                console.error(err);
                errorMsg.querySelector('span').innerText = 'Network error. Please try again later.';
                errorMsg.classList.remove('d-none');
                submitBtn.removeAttribute('disabled');
                submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Access Dashboard';
            }
        });
    </script>
</body>
</html>
