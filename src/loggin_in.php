<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Epidemic Alert Login</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --text: #334155;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }
        
        html, body {
            width: 100%;
            overflow-x: hidden;
            font-family: 'Space Grotesk', sans-serif;
            background: white;
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        body {
            padding: 16px;
            position: fixed;
            width: 100%;
            height: 100%;
        }
        
        .login-container {
            background: white;
            border-radius: 8px;
            width: 100%;
            max-width: 320px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin: auto;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 24px;
        }
        
        .login-header h2 {
            font-size: clamp(18px, 5vw, 20px);
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--primary);
            word-break: break-word;
        }
        
        .login-header p {
            color: var(--text);
            font-size: clamp(12px, 3.5vw, 13px);
            opacity: 0.8;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .form-group {
            position: relative;
            width: 100%;
        }
        
        .form-group i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 14px;
            opacity: 0.7;
        }
        
        .form-control {
            padding: 10px 12px 10px 36px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: clamp(13px, 4vw, 14px);
            width: 100%;
            background: #f8fafc;
            font-family: 'Space Grotesk', sans-serif;
            -webkit-appearance: none;
        }
        
        select.form-control {
            padding-right: 30px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
        }
        
        .password-toggle {
            position: absolute;
            right: 16px; /* Increased from 10px to 16px for better spacing */
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            cursor: pointer;
            background: none;
            border: none;
            font-size: 14px;
            padding: 8px;
            z-index: 2;
        }

        
        .btn {
            padding: 10px;
            border-radius: 6px;
            font-weight: 500;
            font-size: clamp(14px, 4vw, 15px);
            cursor: pointer;
            transition: all 0.2s;
            font-family:space grotesk;
            border: none;
            width: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #1d4ed8;
        }
        
        .btn-loading .btn-text {
            visibility: hidden;
            opacity: 0;
        }
        
        .btn-loading::after {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            margin: auto;
            border: 2px solid transparent;
            border-top-color: white;
            border-radius: 50%;
            animation: button-loading-spinner 1s ease infinite;
        }
        
        @keyframes button-loading-spinner {
            from { transform: rotate(0turn); }
            to { transform: rotate(1turn); }
        }
        
        .forgot-link {
            text-align: center;
            margin-top: 8px;
        }
        
        .forgot-link a {
            color: var(--primary);
            text-decoration: none;
            font-size: clamp(12px, 3.5vw, 13px);
        }
        
        .forgot-link a:hover {
            text-decoration: underline;
        }
        
        .g-recaptcha {
            margin: 12px 0;
            transform: scale(0.85);
            transform-origin: left;
            overflow: hidden;
            width: 100%;
        }
        
        @media (max-width: 350px) {
            .login-container {
                padding: 20px 16px;
            }
            
            .login-form {
                gap: 12px;
            }
            
            .g-recaptcha {
                transform: scale(0.75);
            }
        }
        
        /* Prevent zoom on input focus on mobile */
        @media screen and (max-width: 480px) {
            input, select, textarea {
                font-size: 16px !important;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2>Epidemic Alert</h2>
            <p>Secure access for authorized personnel</p>
        </div>
        
        <form id="loginForm" class="login-form" action="login.php" method="POST">
            <div class="form-group">
                <i class="fas fa-user-tag"></i>
                <select class="form-control" id="role" name="role" required>
                    <option value="">Select role</option>
                    <option value="admin">Admin</option>
                    <option value="reporter">Reporter</option>
                    <option value="healthcare">Healthcare</option>
                </select>
            </div>
            
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="email" class="form-control" name="email" id="email" placeholder="Email address" required>
            </div>
            
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                <button type="button" class="password-toggle" onclick="togglePassword()">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            
            <div class="g-recaptcha" data-sitekey="6LfdQpIqAAAAALkF2nfX0UvUbVJndGC21ztaNgVU"></div>
            
            <button type="submit" class="btn btn-primary" id="loginBtn">
                <span class="btn-text">Sign In</span>
            </button>
            
            <div class="forgot-link">
                <a href="forgot_password.php">Forgot password?</a>
            </div>
        </form>
    </div>

    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle i');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
        
        document.getElementById('loginForm').addEventListener('submit', function(event) {
            const loginBtn = document.getElementById('loginBtn');
            loginBtn.classList.add('btn-loading');
            
            var recaptchaResponse = grecaptcha.getResponse();
            if (recaptchaResponse.length === 0) {
                event.preventDefault();
                loginBtn.classList.remove('btn-loading');
                alert('Please complete the reCAPTCHA');
            }
        });
        
        // Prevent horizontal scrolling on all devices
        window.addEventListener('scroll', function() {
            if (window.scrollX !== 0) {
                window.scrollTo(0, window.scrollY);
            }
        });
        
        // Ensure proper viewport scaling on mobile
        document.addEventListener('touchmove', function(e) {
            e.preventDefault();
        }, { passive: false });
    </script>
</body>
</html>