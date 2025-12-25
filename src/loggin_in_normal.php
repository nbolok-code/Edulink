<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { 
            margin: 0; 
            padding: 0; 
            font-family: 'Rubik', sans-serif;
            background-repeat: no-repeat;
            background: url('1728490869624.webp');
            background-position: center;
            background-size: cover; 
            color: white; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
        }
        h1 { 
            font-size: 48px; 
            margin-bottom: 20px; 
            color: white; 
        }
        .login-container { 
    background-color: black; 
    padding: 30px; 
    border-radius: 12px; 
    width: 350px; 
    text-align: center;
    
    /* Adding two shadows: black for inner depth and white for outer glow */
    box-shadow: 
        0 4px 12px rgba(0, 0, 0, 0.5), /* Black inner shadow */
        0 0 15px rgba(255, 255, 255, 0.6); /* White outer glow */
    
    transition: box-shadow 0.3s ease; /* Smooth transition for hover */
}

/* On hover, make the white glow brighter */
.login-container:hover {
    box-shadow: 
        0 4px 12px rgba(0, 0, 0, 0.5), /* Same black inner shadow */
        0 0 25px rgba(255, 255, 255, 0.9); /* Brighter white outer glow on hover */
}

        .login-container h2 { 
            margin-bottom: 30px;
            color: white; 
            font-size: 24px;
        }
        .login-container label {
            display: block; 
            margin: 15px 0 5px; 
            text-align: left; 
            color: #c9d1d9;
            font-size: 14px;
        }
        .login-container input, .login-container select { 
            width: 100%; 
            padding: 12px; 
            margin: 8px 0 20px; 
            border-radius: 6px; 
            background-color: #0d1117; 
            color: white; 
            border: 1px solid #6f42c1; 
            transition: 0.3s ease;
        }
        .login-container input:focus, .login-container select:focus { 
            border-color: #58a6ff;
            outline: none;
            box-shadow: 0 0 5px #58a6ff;
        }
        .login-container button { 
            background-color: #4b0082; 
            padding: 12px; 
            width: 100%; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            color: white;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .login-container button:hover { 
            background-color: #4b0082; 
        }
        .login-container button:active { 
            transform: scale(0.98);
        }
        .login-container input[type="password"] { 
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 20px;
            top: 40px;
            cursor: pointer;
            color: #58a6ff;
        }
        .login-container .forgot-password { 
            color: #c9d1d9; 
            font-size: 14px; 
            margin-top: 10px; 
        }
        .login-container .forgot-password a { 
            color: #58a6ff; 
            text-decoration: none; 
        }
        .login-container .forgot-password a:hover { 
            text-decoration: underline; 
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <form action="login.php" method="POST">
            <label for="role">Select Role:</label>
            <select id="role" name="role" required>
                <option value="">--Select Role--</option>
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
                <option value="admin">Admin</option>
            </select>
        
            <label for="username">Username or Email Address:</label>
            <input type="text" id="username" name="username" placeholder="Enter your username or email" required>
        
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>  
            <span class="password-toggle" onclick="togglePassword()"> <i class="fas fa-eye"></i> </span>

           
            <button type="submit">Sign in</button>
        </form>
        
        <div class="forgot-password">
            <a href="#">Forgot your password?</a>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle i');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
