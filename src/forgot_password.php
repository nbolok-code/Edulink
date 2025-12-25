<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Database connection
    $conn = new mysqli("localhost", "root", "", "class_connect");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Check if the email exists in any of the tables (students, teachers, admins)
    $stmt = $conn->prepare("
        SELECT 'student' AS role FROM students WHERE email = ?
        UNION 
        SELECT 'teacher' AS role FROM teachers WHERE email = ?
        UNION 
        SELECT 'admin' AS role FROM admins WHERE email = ?
    ");
    $stmt->bind_param("sss", $email, $email, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Generate a 6-digit verification code
        $verificationCode = random_int(100000, 999999);

        // Store the verification code and email in the session
        $_SESSION['verification_code'] = $verificationCode;
        $_SESSION['email'] = $email;

        // Send the verification code via email using PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'kmonger859@gmail.com'; // Replace with your email
            $mail->Password = 'yihv tktr zgrq xysi'; // Replace with your app password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('kmonger859@gmail.com', 'EpiWarn');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Verification Code';
            $mail->Body = "Your verification code is <b>$verificationCode</b>. Enter this code to reset your password.";
            $mail->AltBody = "Your verification code is $verificationCode. Enter this code to reset your password.";

            $mail->send();

            // Redirect to the verify code page
            header("Location: verifying_code.php");
            exit; // Stop further script execution
        } catch (Exception $e) {
            echo "Email could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        echo "Email not found.";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot password</title>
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
        /* Main container for the login form */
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

.g-recaptcha {
    width: 100%;
    border-radius:7px;
    max-width: 400px; /* You can adjust this */
}

.error-message {
    color: red;
    font-size: 14px;
    display: none;
}
.login-container a button { 
    background-color: #007bff;  /* Change the color to blue for the link button */
    padding: 12px; 
    width: 100%; 
    border: none; 
    border-radius: 6px; 
    cursor: pointer; 
    color: white;
    font-size: 16px;
    font-weight: bold;
    margin-top: 15px;  /* Add some spacing from the form button */
    transition: background-color 0.3s ease;
}

.login-container a button:hover { 
    background-color: #0056b3;  /* Darker shade for hover */
}

.login-container a button:active { 
    transform: scale(0.98);
}

    </style>
</head>
<body>
  <!-- Password Reset Form with Styling -->
<div class="login-container">
    <h2>Reset Password</h2>
    <form method="POST">
        <label for="email">Enter your email:</label>
        <input type="email" name="email" id="email" required>
        <button type="submit">Submit</button>
    </form>
    
    <!-- Go to Login Page Button -->
    <a href="loggin_in.php">
        <button type="button">Go to Login Page</button>
    </a>
</div>


    
</body>
</html>

