<?php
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
    
    // Get the reCAPTCHA response
    $response = $_POST['g-recaptcha-response'];
    
    // Verify the reCAPTCHA
    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    $verify_response = file_get_contents($verify_url . '?secret=' . $secret . '&response=' . $response);
    $response_data = json_decode($verify_response);
    
    if ($response_data->success) {
        
        $email = $_POST['email']; // Use 'email' as the input field for the user email
        $password = $_POST['password'];
        $role = $_POST['role'];

        // Initialize variables for session data
        $isAuthenticated = false;
        $name = $department = $year = '';

      // Check for students
if ($role === 'student') {
    $stmt = $conn->prepare("SELECT password, name, department, year FROM students WHERE email = ?");
    $stmt->bind_param("s", $email); // Changed from 'username' to 'email'
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($db_password, $name, $department, $year);
        $stmt->fetch();

        // Check if entered password matches the database password
        if (password_get_info($db_password)['algo'] !== 0) {
            // If the password in the database is hashed, use password_verify
            if (password_verify($password, $db_password)) {
                $isAuthenticated = true;
            }
        } else {
            // If the password in the database is plain text, compare directly
            if ($password === $db_password) {
                $isAuthenticated = true;
            }
        }
    }
    $stmt->close();
}


      // Check for teachers if not authenticated as a student
if (!$isAuthenticated && $role === 'teacher') {
    $stmt = $conn->prepare("SELECT password, name, department FROM teachers WHERE email = ?");
    $stmt->bind_param("s", $email); // Changed from 'username' to 'email'
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($db_password, $name, $department);
        $stmt->fetch();

        // Check if the entered password matches the database password
        if (password_get_info($db_password)['algo'] !== 0) {
            // If the password in the database is hashed, use password_verify
            if (password_verify($password, $db_password)) {
                $isAuthenticated = true;
                $year = ''; // Leave year empty as it may not apply to teachers
            }
        } else {
            // If the password in the database is plain text, compare directly
            if ($password === $db_password) {
                $isAuthenticated = true;
                $year = ''; // Leave year empty as it may not apply to teachers
            }
        }
    }
    $stmt->close();
}

// Check for admin role if not authenticated as student or teacher
if (!$isAuthenticated && $role === 'admin') {
    $stmt = $conn->prepare("SELECT password, name, department FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email); // Changed from 'username' to 'email'
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($db_password, $name, $department);
        $stmt->fetch();

        // Check if the password is hashed or plain-text
        if (password_get_info($db_password)['algo'] !== 0) {
            // The password is hashed, use password_verify
            if (password_verify($password, $db_password)) {
                $isAuthenticated = true;
                $year = ''; // Leave year empty as it may not apply to admins
            }
        } else {
            // The password is plain-text, compare it directly
            if ($password === $db_password) {
                $isAuthenticated = true;
                $year = ''; // Leave year empty as it may not apply to admins
            }
        }
    }
    $stmt->close();
}


        // Handle successful authentication
        if ($isAuthenticated) {
            session_start();
            $_SESSION['email'] = $email;  // The email used to authenticate
            $_SESSION['department'] = $department;
            $_SESSION['year'] = $year;
            $_SESSION['name'] = $name;
            $_SESSION['role'] = $role;

            // Redirect based on role, department, and year
            if ($role === 'admin') {
                header("Location: {$department}_admin_dashboard.php");
            } elseif ($role === 'teacher') {
                header("Location: {$department}_teacher_dashboard.php");
            } elseif ($role === 'student') {
                header("Location: {$department}_year{$year}_student_dashboard.php");
            }
            exit;
        } else {
            echo "
            <div style='background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px; text-align: center;'>
                Invalid email or password. Please try again.
            </div>";
        }
        
    } else {
        echo "reCAPTCHA verification failed. Please try again.";
    }
}

// Close the connection
$conn->close();
?>
