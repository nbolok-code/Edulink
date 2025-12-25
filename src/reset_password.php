<?php
session_start();


if (!isset($_SESSION['email'])) {
    header("Location: forgot_password.php"); 
    exit;
}


$conn = new mysqli("localhost", "root", "", "class_connect");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);
    $email = $_SESSION['email'];

   
    $stmt = $conn->prepare("SELECT email FROM students WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

   
    if ($result->num_rows == 0) {
        $stmt = $conn->prepare("SELECT email FROM teachers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
    }

    
    if ($result->num_rows == 0) {
        $stmt = $conn->prepare("SELECT email FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
    }

    if ($result->num_rows > 0) {
        
        if ($newPassword === $confirmPassword) {
        
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            
            $stmt = $conn->prepare("UPDATE students SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashedPassword, $email);
            $stmt->execute();

            if ($stmt->affected_rows == 0) {
               
                $stmt = $conn->prepare("UPDATE teachers SET password = ? WHERE email = ?");
                $stmt->bind_param("ss", $hashedPassword, $email);
                $stmt->execute();
            }

            if ($stmt->affected_rows == 0) {
                
                $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = ?");
                $stmt->bind_param("ss", $hashedPassword, $email);
                $stmt->execute();
            }

            if ($stmt->affected_rows > 0) {
                echo '<script>alert("Password updated successfully!");</script>';
            } else {
                echo '<script>alert("Password could not be updated.");</script>';
            }
            } else {
                echo '<script>alert("Passwords do not match.");</script>';
            }
            } else {
                echo '<script>alert("Email not found in the database.");</script>';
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
    <title>Password Reset</title>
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

        
        .login-container:hover {
            box-shadow: 
                0 4px 12px rgba(0, 0, 0, 0.5), 
                0 0 25px rgba(255, 255, 255, 0.9);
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
        <h2>Reset Your Password</h2>
        
        <form method="POST">
            <label for="new_password">Enter new password:</label>
            <input type="password" name="new_password" id="new_password" required>
            <br>

            <label for="confirm_password">Confirm new password:</label>
            <input type="password" name="confirm_password" id="confirm_password" required>
            <br>

            <button type="submit">Reset Password</button>
        </form>

        <!-- Go to Login Page Button -->
        <a href="loggin_in.php">
            <button type="button">Go to Login Page</button>
        </a>
    </div>
</body>
</html>

