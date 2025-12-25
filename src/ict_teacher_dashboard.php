<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['email'])) { // Changed from 'username' to 'email'
    header("Location: loggin_in.php");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: loggin_in.php");
    exit();
}

// Database connection
$host = 'localhost';
$db = 'class_connect';
$user = 'root';
$pass = '';

// Connect to the database
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve teacher details based on email
$email = $_SESSION['email']; // Changed from 'username' to 'email'

$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE email = ?"); // Updated to use email
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);

if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}
$stmt->close();

// Fetch assigned years for the teacher
$query = "SELECT DISTINCT year FROM assigned_classes WHERE teacher_id = ? AND department = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $teacher_id, $department);
$stmt->execute();
$result = $stmt->get_result();

$assigned_years = [];
while ($row = $result->fetch_assoc()) {
    $assigned_years[] = $row['year'];
}
$stmt->close();

$conn->close();

// Check if the teacher has assigned classes
if (empty($assigned_years)) {
    echo "No classes assigned to you for this department.";
    exit();
}

// Handle year selection and redirect
if (isset($_POST['year'])) {
    $selected_year = $_POST['year'];

    header("Location: {$department}_{$selected_year}_teacher_dashboard.php");
    exit(); // Always use exit after header redirection to ensure no further script execution
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Select Year</title>
       
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">


    <style>
        body {
            font-family: 'rubik', sans-serif;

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
            background-color: #4b0082;
        }

        .login-container button:active {
            transform: scale(0.98);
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
        <h1>Welcome, <?php echo htmlspecialchars($name); ?></h1>
        <h2>Select the year you want to access:</h2>
        <form method="POST">
            <select name="year" required>
                <?php foreach ($assigned_years as $year): ?>
                    <option value="<?php echo $year; ?>">Year <?php echo $year; ?></option>
                <?php endforeach; ?>
            </select>
            <br>
            <button type="submit">Go to Dashboard</button>
        </form>

        <form method="get">
            <button type="submit" class="logout-btn" name="logout">Logout</button>
        </form>
    </div>

    <footer>
        <p>&copy; 2024 Class Connect System</p>
    </footer>
</body>
</html>
