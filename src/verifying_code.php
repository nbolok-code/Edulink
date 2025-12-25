<?php
session_start();

// Check if the verification code and email are stored in the session
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['email'])) {
    header("Location: forgot_password.php"); // Redirect to the email input page if no session data
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredCode = trim($_POST['verification_code']);

    // Verify the entered code with the code stored in the session
    if ($enteredCode == $_SESSION['verification_code']) {
        // Code matches, proceed to the password reset page
        header("Location: reset_password.php");
        exit;
    } else {
        // Code doesn't match, display an error
        $error = "The verification code is incorrect. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code</title>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        /* Existing Body Styling */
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

        /* Updated Login Container Styling */
        .login-container {
            background-color: black;
            padding: 30px;
            border-radius: 12px;
            width: 350px;
            text-align: center;
            box-shadow: 
                0 4px 12px rgba(0, 0, 0, 0.5), 
                0 0 15px rgba(255, 255, 255, 0.6);
            transition: box-shadow 0.3s ease;
        }

        /* Hover Effect */
        .login-container:hover {
            box-shadow: 
                0 4px 12px rgba(0, 0, 0, 0.5), 
                0 0 25px rgba(255, 255, 255, 0.9);
        }

        /* Title and Labels Styling */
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

        /* Input Fields Styling */
        .login-container input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 20px;
            border-radius: 6px;
            background-color: #0d1117;
            color: white;
            border: 1px solid #6f42c1;
            transition: 0.3s ease;
        }

        /* Focus Effect on Input */
        .login-container input:focus {
            border-color: #58a6ff;
            outline: none;
            box-shadow: 0 0 5px #58a6ff;
        }

        /* Button Styling */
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

        /* Button Hover Effect */
        .login-container button:hover {
            background-color: #4b0082;
        }

        /* Button Active Effect */
        .login-container button:active {
            transform: scale(0.98);
        }

        /* Error Message Styling */
        .error {
            color: red;
            font-size: 14px;
            margin: 10px 0;
        }

        /* Link Button for Login Page */
        .login-container a button {
            background-color: #007bff;
            padding: 12px;
            width: 100%;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-size: 16px;
            font-weight: bold;
            margin-top: 15px;
            transition: background-color 0.3s ease;
        }

        /* Button Hover Effect for Link Button */
        .login-container a button:hover {
            background-color: #0056b3;
        }

        /* Button Active Effect for Link Button */
        .login-container a button:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Verify Your Code</h2>
        <p>Please enter the verification code sent to your email.</p>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="text" name="verification_code" placeholder="Enter Code" required>
            <button type="submit">Verify Code</button>
        </form>

        <!-- Go to Login Page Button -->
        <a href="loggin_in.php">
            <button type="button">Go to Login Page</button>
        </a>
    </div>
</body>
</html>

