<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; // Ensure PHPMailer is included

// Database connection (replace with your own credentials)
$host = 'localhost';
$dbname = 'class_connect';
$username = 'root';
$password = '';
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve the form data
    $name = $_POST['name'];
    $email = $_POST['email']; // Using email as the unique identifier
    // Using username as unique identifier
    $password = $_POST['password'];
    $role = $_POST['role'];
    $department = $_POST['department'];

    // Encrypt the password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Use prepared statements to insert data into the database
    $stmt = $conn->prepare("INSERT INTO teachers (name, email, password, role, department) 
                            VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name,  $email, $hashedPassword, $role, $department);

    if ($stmt->execute()) {
        // If the teacher is added successfully, send an email with the plain password
        sendEmail($email, $password);
        echo "Teacher registered successfully!";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Function to send the email
function sendEmail($email, $password) {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'kmonger859@gmail.com';  // Your Gmail email address
        $mail->Password = 'yihv tktr zgrq xysi';  // The app password you generated
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('your-email@gmail.com', 'Admin');
        $mail->addAddress($email); // Teacher's email

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Teacher Registration Details';
        $mail->Body    = "Dear Teacher,<br><br>Your registration was successful. Here are your login details:<br><br>
                          Email: $email<br>Password: $password<br><br>Best regards,<br>Admin";

        $mail->send();
    } catch (Exception $e) {
        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}
?>
