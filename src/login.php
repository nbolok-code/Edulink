<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader
require 'vendor/autoload.php';
session_start(); // Start session early to avoid issues

// Database connection parameters
$host = 'localhost';
$db = 'class_connect';
$user = 'root';
$pass = '';

// Create a database connection
$conn = new mysqli($host, $user, $pass, $db);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Your reCAPTCHA secret key
    $secret = '6LfdQpIqAAAAAPhSpfFed8Eg7ZiO97lhBGaND3bZ';

    // Verify the reCAPTCHA
    if (empty($_POST['g-recaptcha-response'])) {
        die("Please complete the reCAPTCHA verification.");
    }

    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    $verify_response = file_get_contents($verify_url . '?secret=' . $secret . '&response=' . $_POST['g-recaptcha-response']);
    $response_data = json_decode($verify_response);

    if (!$response_data->success) {
        die("reCAPTCHA verification failed. Please try again.");
    }

    // Sanitize inputs
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Validate inputs
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email format");
    }

    if (empty($password)) {
        die("Password cannot be empty");
    }

    if (!in_array($role, ['student', 'teacher', 'admin'])) {
        die("Invalid role specified");
    }

    // Initialize session variables
    $isAuthenticated = false;
    $name = $department = $year = '';

    try {
        // Check for students
        if ($role === 'student') {
            $stmt = $conn->prepare("SELECT id, name, department, year, password FROM students WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($id, $name, $department, $year, $db_password);
                $stmt->fetch();

                if (password_verify($password, $db_password) || $password === $db_password) {
                    $isAuthenticated = true;
                    $_SESSION['user_id'] = $id;
                }
            }
            $stmt->close();
        }
        // Check for teachers
        elseif ($role === 'teacher') {
            $stmt = $conn->prepare("SELECT id, name, department, password FROM teachers WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($id, $name, $department, $db_password);
                $stmt->fetch();

                if (password_verify($password, $db_password) || $password === $db_password) {
                    $isAuthenticated = true;
                    $year = ''; // Teachers don't have year
                    $_SESSION['user_id'] = $id;
                }
            }
            $stmt->close();
        }
        // Check for admins
        elseif ($role === 'admin') {
            $stmt = $conn->prepare("SELECT id, name, department, password FROM admins WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($id, $name, $department, $db_password);
                $stmt->fetch();

                if (password_verify($password, $db_password) || $password === $db_password) {
                    $isAuthenticated = true;
                    $year = ''; // Admins don't have year
                    $_SESSION['user_id'] = $id;
                }
            }
            $stmt->close();
        }

        // Handle successful authentication
        if ($isAuthenticated) {
            $_SESSION['email'] = $email;
            $_SESSION['department'] = $department;
            $_SESSION['year'] = $year;
            $_SESSION['name'] = $name;
            $_SESSION['role'] = $role;

            // Generate verification code
            $verification_code = rand(100000, 999999);

            // Store in session with expiry
            $_SESSION['verification_code'] = $verification_code;
            $_SESSION['verification_expiry'] = time() + 300;

            // Send email with PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'kmonger859@gmail.com';
                $mail->Password   = 'yihv tktr zgrq xysi';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('kmonger859@gmail.com', 'CLASS CONNECT');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Verification Code';
                $mail->Body    = 'Your verification code is: <strong>' . $verification_code . '</strong><br><br>This code will expire in 5 minutes.';

                $mail->send();

                // Redirect to verification page
                header("Location: verify_code.php");
                exit;
            } catch (Exception $e) {
                error_log("Email sending error: " . $e->getMessage());
                die("Error sending verification email. Please try again later.");
            }
        } else {
            // Authentication failed
            $error_message = "Invalid credentials or user not found.";
        }
    } catch (Exception $e) {
        error_log("Database error: " . $e->getMessage());
        die("A system error occurred. Please try again later.");
    }
}

// Show error if authentication failed
if (isset($error_message)) {
    echo "
    <div style='background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px; text-align: center;'>
        $error_message
    </div>";
}

$conn->close();
?>
