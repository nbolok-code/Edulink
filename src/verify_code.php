<?php
session_start();

// Check if the verification code is set in the session
if (!isset($_SESSION['verification_code'])) {
    $_SESSION['error'] = "Please login first to access verification";
    header("Location: loggin_in.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verification_code'])) {
    if ($_POST['verification_code'] == $_SESSION['verification_code']) {
        
        if (isset($_POST['skip_2fa'])) {
            setcookie("skip_verification", true, time() + (180 * 24 * 60 * 60), "/");
        }

        // Clear verification code from session
        unset($_SESSION['verification_code']);
        unset($_SESSION['verification_expiry']);

        // Redirect based on role
        if ($_SESSION['role'] === 'admin') {
            $_SESSION['success'] = "Login successful! Redirecting to dashboard...";
            header("Location: {$_SESSION['department']}_admin_dashboard.php");
        } elseif ($_SESSION['role'] === 'teacher') {
            $_SESSION['success'] = "Login successful! Redirecting to dashboard...";
            header("Location: {$_SESSION['department']}_teacher_dashboard.php");
        } elseif ($_SESSION['role'] === 'student') {
            $_SESSION['success'] = "Login successful! Redirecting to dashboard...";
            header("Location: {$_SESSION['department']}_year{$_SESSION['year']}_student_dashboard.php");
        }
        exit;
    } else {
        // Incorrect code
        $_SESSION['error'] = "Invalid verification code. Please try again.";
        header("Location: verify_code.php");
        exit;
    }
}

// Check if verification code has expired
if (isset($_SESSION['verification_expiry']) && time() > $_SESSION['verification_expiry']) {
    $_SESSION['error'] = "Verification code has expired. Please login again.";
    unset($_SESSION['verification_code']);
    unset($_SESSION['verification_expiry']);
    header("Location: loggin_in.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code</title>
    <link href="https://fonts.googleapis.com/css2?family=Rubik&display=swap" rel="stylesheet">
    <!-- SweetAlert CSS and JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            font-family: 'Rubik', sans-serif;
            background-repeat: no-repeat;
            background: url('1728490869624.webp');
            background-position: center;
            background-size: cover; 
            color: white;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .login-container {
            background-color: black;
            padding: 30px;
            border-radius: 12px;
            width: 350px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5), 0 0 15px rgba(255, 255, 255, 0.6);
            transition: box-shadow 0.3s ease;
        }

        .login-container:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5), 0 0 25px rgba(255, 255, 255, 0.9);
        }

        h1 {
            font-size: 48px;
            margin-bottom: 20px;
            color: white;
            opacity: 0;
            animation: fadeIn 3s forwards;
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
            background-color: #5a00a3;
        }

        .login-container button:active {
            transform: scale(0.98);
        }

        .remember-me {
            display: flex;
            align-items: center;
            color: #c9d1d9;
            margin-bottom: 20px;
        }

        .remember-me input {
            width: auto;
            margin-right: 10px;
        }

        .logout-btn {
            background-color: #4b0082;
            color: white;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
            width: 100%;
        }

        .logout-btn:hover {
            background-color: #e53d00;
        }

        footer {
            position: fixed;
            bottom: 10px;
            width: 100%;
            text-align: center;
            font-size: 14px;
            color: #aaa;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
    </style>
</head>
<body>
<div class="login-container">
    <h1>Enter Verification Code</h1>
    <form action="verify_code.php" method="POST">
        <label for="verification_code">Verification Code</label>
        <input type="text" name="verification_code" id="verification_code" required placeholder="Enter 6-digit code">

        <div class="remember-me">
            <input type="checkbox" name="skip_2fa" id="skip_2fa" value="1">
            <label for="skip_2fa">
                Skip two-factor authentication on this device from next time on (valid for 180 days from last login)
            </label>
        </div>

        <button type="submit">Verify</button>
    </form>
</div>

<footer>
    &copy; 2024 Your Company
</footer>

<script>
    // Display error popup if exists
    <?php if (isset($_SESSION['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: '<?php echo addslashes($_SESSION['error']); ?>',
            confirmButtonText: 'OK'
        });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    // Display success popup if exists
    <?php if (isset($_SESSION['success'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?php echo addslashes($_SESSION['success']); ?>',
            confirmButtonText: 'OK'
        });
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
</script>
</body>
</html>