<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "class_connect";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$adminUsername = $_SESSION['email']; // Get the admin email from session

if (empty($adminUsername)) {
    echo "Email is empty or not set.";
    exit();
}

// Fetch admin details
$stmt = $conn->prepare("SELECT name, department, email, app_password FROM admins WHERE email = ?");
if ($stmt === false) {
    echo "Error preparing statement: " . $conn->error;
    exit();
}

$stmt->bind_param("s", $adminUsername);
if (!$stmt->execute()) {
    echo "Error executing query: " . $stmt->error;
    exit();
}

$stmt->bind_result($adminName, $adminDepartment, $adminEmail, $adminAppPassword);
if (!$stmt->fetch()) {
    echo "No admin found with the email: " . $adminUsername;
    exit();
}
$stmt->close();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Send email function
function sendEmail($teacherEmail, $teacherPassword, $adminEmail, $adminAppPassword) {
    require 'vendor/autoload.php'; // Ensure PHPMailer is included
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $adminEmail;  // Admin email
        $mail->Password = $adminAppPassword;  // Admin app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom($adminEmail, 'Admin');
        $mail->addAddress($teacherEmail); // Teacher's email

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Teacher Registration Details';
        $mail->Body = "Dear Teacher,<br><br>Your registration was successful. Here are your login details:<br><br>Email: $teacherEmail<br>Password: $teacherPassword<br><br>Best regards,<br>$adminName";

        $mail->send();
    } catch (Exception $e) {
        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) && !empty($_POST['id']) ? $_POST['id'] : null;
    $email = $_POST['email'];  // Use email field
    $name = $_POST['name'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    $department = $_POST['department'];

    // Encrypt the password (if necessary)
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    if ($id) {
        $sql = "UPDATE teachers SET email='$email', name='$name', password='$hashedPassword', role='$role', department='$department' WHERE id=$id";
    } else {
        $sql = "INSERT INTO teachers (email, name, password, role, department) VALUES ('$email', '$name', '$hashedPassword', '$role', '$department')";
    }

    if ($conn->query($sql)) {
        // Send email after successful insertion or update
        sendEmail($email, $password, $adminEmail, $adminAppPassword);
        header("Location: registration_teachers.php");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM teachers WHERE id=$id");
    header("Location: manage_teachers.php");
    exit();
}

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>
