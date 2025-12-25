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
    
    
    $response = $_POST['g-recaptcha-response'];
    
    
    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    $verify_response = file_get_contents($verify_url . '?secret=' . $secret . '&response=' . $response);
    $response_data = json_decode($verify_response);
    
    if ($response_data->success) {
        
        $username = $_POST['username'];
        $password = $_POST['password'];
        $role = $_POST['role'];

        // Add your login logic here, for example, check username and password from the database
        // If login is successful
        echo "Login successful!";
    } else {
        echo "reCAPTCHA verification failed. Please try again.";
    }
}
// Check if the login form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role']; // Get the role from the form

    // Initialize variables for session data
    $isAuthenticated = false;
    $name = $department = $year = '';

    // Check for students
    if ($role === 'student') {
        $stmt = $conn->prepare("SELECT password, name, department, year FROM students WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($db_password, $name, $department, $year);
            $stmt->fetch();
            
            if ($password === $db_password) {
                $isAuthenticated = true;
            }
        }
        $stmt->close();
    }

    // Check for teachers if not authenticated as a student
    if (!$isAuthenticated && $role === 'teacher') {
        $stmt = $conn->prepare("SELECT password, name, department FROM teachers WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($db_password, $name, $department);
            $stmt->fetch();
            
            if ($password === $db_password) {
                $isAuthenticated = true;
                $year = ''; // Leave year empty as it may not apply to teachers
            }
        }
        $stmt->close();
    }

    // Check for admin role
    if (!$isAuthenticated && $role === 'admin') {
        $stmt = $conn->prepare("SELECT password, name, department FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($db_password, $name, $department);
            $stmt->fetch();
            
            if ($password === $db_password) {
                $isAuthenticated = true;
                $year = ''; // Leave year empty as it may not apply to admins
            }
        }
        $stmt->close();
    }

    // Handle successful authentication
    if ($isAuthenticated) {
        session_start();
        $_SESSION['username'] = $username;
        $_SESSION['department'] = $department;
        $_SESSION['year'] = $year;
        $_SESSION['name'] = $name;
        $_SESSION['role'] = $role;

        // Redirect based on role, department, and year
        if ($role === 'admin') {
            header("Location: {$department}_admin_dashboard.php");
        } else if ($role === 'teacher') {
            header("Location: {$department}_teacher_dashboard.php");
        } else if ($role === 'student') {
            header("Location: {$department}_year{$year}_student_dashboard.php");
        }
        exit;
    }else {
        echo "
        <div style='background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px; text-align: center;'>
            Invalid username or password. Please try again.
        </div>";
    }
    
}

// Close the connection
$conn->close();
?>
