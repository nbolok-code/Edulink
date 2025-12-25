<?php
session_start();

$host = 'localhost';
$db = 'class_connect';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
  
if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}

$email = $_SESSION['email'];  // Use email instead of username

$stmt = $conn->prepare("SELECT name, department, year, password FROM students WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year, $storedPassword);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}

$stmt->close();

// Handling password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['oldPassword'], $_POST['newPassword'], $_POST['confirmPassword'])) {
    $oldPassword = $_POST['oldPassword'];
    $newPassword = $_POST['newPassword'];
    $confirmPassword = $_POST['confirmPassword'];

    // If the password is hashed in the database, use password_verify() to check the old password
    if (password_verify($oldPassword, $storedPassword)) {
        if ($newPassword !== $confirmPassword) {
            echo "<script>alert('New passwords do not match.');</script>";
        } else {
            // Hash the new password before storing it
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            // Update password for student
            $updateStmt = $conn->prepare("UPDATE students SET password = ? WHERE email = ?");
            $updateStmt->bind_param("ss", $hashedPassword, $email);
            if ($updateStmt->execute()) {
                echo "<script>alert('Password updated successfully.');</script>";
            } else {
                echo "<script>alert('Error updating password.');</script>";
            }
            $updateStmt->close();
        }
    } else {
        echo "<script>alert('Old password is incorrect.');</script>";
    }
}

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .sidebar::-webkit-scrollbar-track {
    background: #333;
    border-radius: 5px;
}        .sidebar::-webkit-scrollbar {
    width: 10px;
}

.sidebar::-webkit-scrollbar-thumb {
    background-color: black;
    border-radius: 5px;
    border: 2px solid #333;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background-color: black;
}
         body {
            font-family: 'Rubik', sans-serif;
            background: black;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            color: #eaeaea;
        }

        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Sidebar Styling */
        .sidebar {
            background-color: rgba(0, 0, 0, 0.8);
            color: #eaeaea;
            width: 250px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow-y:auto;
        }
        .sidebar:hover {
            box-shadow: 4px 0 20px rgba(255, 255, 255, 0.5);
        }

        .sidebar h2 {
            font-size: 24px;
            margin: 0 0 20px;
            color: #8a2be2;
            border-bottom: 2px solid #4b0082;
            padding-bottom: 10px;
        }

      

        .sidebar ul {
            list-style-type: none;
            padding: 0;
        }

        .sidebar ul li {
            margin: 10px 0;
        }

        .sidebar ul li a {
            color: #eaeaea;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 10px;
            transition: background 0.3s;
            border-radius: 5px;
        }

        .sidebar ul li a:hover {
            background-color: rgba(148, 0, 211, 0.2);
            padding-left: 20px;
        }

        .sidebar ul li a i {
            margin-right: 10px;
        }

        .sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
            border-radius:10px;
        }
       

        /* Toggle Button Styling */
        .toggle-btn {
            display: none;
            background-color: #4b0082;
            color: #eaeaea;
            padding: 10px;
            position: fixed;
            top: 20px;
            left: 20px;
            border-radius: 5px;
            cursor: pointer;
            z-index: 20;
            font-size: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -320px; /* Hide sidebar off-screen */
                top: 0;
                height: 100%;
                z-index: 15;
                transform: translateX(0);
            }

            .sidebar.open {
                transform: translateX(320px); /* Slide sidebar into view */
            }

            .toggle-btn {
                display: block; /* Show toggle button on smaller screens */
            }

           

            /* When sidebar is open, prevent body scrolling */
            body.sidebar-open {
                overflow: hidden;
            }
        }
        .profile-content::-webkit-scrollbar {
    width: 10px; /* Width of the scrollbar */
        }

        .profile-content::-webkit-scrollbar-track {
        background: #333; /* Background color of the scrollbar track */
        border-radius: 5px;
        }

        .profile-content::-webkit-scrollbar-thumb {
        background-color: black; /* Color of the scrollbar thumb */
        border-radius: 5px;
        border: 2px solid #333; /* Adds padding around the thumb */
        }

        .profile-content::-webkit-scrollbar-thumb:hover {
         background-color: black; /* Color of the thumb on hover */
        }
        .profile-content {
            background-color: rgba(0, 0, 0, 0.8);
        flex: 1;
        padding: 40px;
        height: 80vh; /* Set a fixed height */
        overflow-y: auto;
   
        color: #f0f0f5;
}

.profile-header {
    margin-bottom: 30px;
}

.profile-header h1 {
    font-size: 26px;
    color: #e0e0ff;
    font-weight: bold;
    margin-bottom: 5px;
}

.profile-header p {
    font-size: 14px;
    color: #888;
}

.profile-section {
    background-color: rgba(0, 0, 0, 0.8);
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
}

.profile-form label {
    display: block;
    margin: 15px 0 5px;
    font-size: 14px;
    color: #a0a0f0;
}

.profile-form input {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 5px;
    background-color: #0d1117; 
   
    border: 1px solid #6f42c1; 
    color: #fff;
}

.profile-form input[readonly] {
    background-color: #222;
    color: #ccc;
}

.profile-form small {
    display: block;
    font-size: 12px;
    color: #888;
    margin-bottom: 20px;
}

h2 {
    color: #e0e0ff;
    font-size: 18px;
    margin-top: 25px;
}

.btn-submit {
    padding: 12px 25px;
    background-color: #4b0082;
    color: #fff;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
    transition: background-color 0.3s;
}

.btn-submit:hover {
    background-color: #4b0082;
}
.password-container button {
    padding: 5px 10px;
    cursor: pointer;
}
        /* Main Content Styling */
       
    </style>
</head>
<body>

     <!-- Toggle Button for Sidebar on Mobile -->
     <div class="toggle-btn" onclick="toggleSidebar()">☰</div>

<div class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="user-account" style="text-align: center; margin-bottom: 20px;">
            <img src="https://www.w3schools.com/w3images/avatar2.png" alt="Profile Picture" style="width: 80px; border-radius: 50%;">
            <h4><?php echo htmlspecialchars($name); ?></h4>
            <p><?php echo htmlspecialchars($department . ' Year ' . $year); ?></p>
        </div>

       
          
<ul>
    <li>
        <a href="<?php echo "{$department}_year{$year}_student_dashboard.php"; ?>" 
           class="<?php echo isActive("{$department}_year{$year}_student_dashboard.php"); ?>">
           <i class="fas fa-home"></i> Dashboard
        </a>
    </li>
    <li>
        <a href="<?php echo "{$department}_year{$year}_student_courses.php"; ?>" 
           class="<?php echo isActive("{$department}_year{$year}_student_courses.php"); ?>">
           <i class="fas fa-book"></i> Courses
        </a>
    </li>
    <li>
        <a href="<?php echo "{$department}_timetable.php";?>" class="<?php echo isActive('bba_timetable.php'); ?>">
           <i class="fas fa-calendar-alt"></i> Class Timetable
        </a>
    </li>
    <li>
        <a href="<?php echo "{$department}_exam_timetable.php";?>" class="<?php echo isActive('bba_exam_timetable.php'); ?>">
           <i class="fas fa-calendar-alt"></i> Exam Timetable
        </a>
    </li>
    <li>
        <a href="schedules.php" class="<?php echo isActive('schedules.php'); ?>">
           <i class="fas fa-clock"></i> Class Schedules
        </a>
    </li>
    <li>
        <a href="student_assignments.php" class="<?php echo isActive('student_assignments.php'); ?>">
           <i class="fas fa-tasks"></i> Assignments
        </a>
    </li>
    <li>
        <a href="profile_data.php" class="<?php echo isActive('profile_data.php'); ?>">
           <i class="fas fa-user"></i> Profile
        </a>
    </li>
    <li>
        <a href="<?php echo "{$department}_view_grades.php"; ?>" 
           class="<?php echo isActive("{$department}_view_grades.php"); ?>">
           <i class="fas fa-chart-bar"></i> View Grades
        </a>
    </li>
    <li>
        <a href="viewoutlines.php" class="<?php echo isActive('viewoutlines.php'); ?>">
           <i class="fas fa-list-ul"></i> View Outlines
        </a>
    </li>
    <li>
        <a href="submit_assignment.php" class="<?php echo isActive('submit_assignment.php'); ?>">
           <i class="fas fa-envelope"></i> Submit Assignment
        </a>
    </li>
    <li>
        <a href="students_announcements.php" class="<?php echo isActive('students_announcements.php'); ?>">
           <i class="fas fa-envelope"></i> View Announcements
        </a>
    </li>
    <li>
        <a href="?logout=true">
           <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </li>
</ul>
    </div>
    <main class="profile-content">
    <div class="profile-header">
        <h1>Student Account Settings</h1>
        <p>View and manage your account details</p>
    </div>
    <div class="profile-section">
        <!-- Profile Info Form -->
        <form class="profile-form" method="POST" action="">
            <label for="fullName">Full Name</label>
            <input type="text" id="fullName" value="<?php echo htmlspecialchars($name); ?>" readonly>

            <label for="department">Department</label>
            <input type="text" id="department" value="<?php echo htmlspecialchars($department); ?>" readonly>

            <label for="year">Year of Study</label>
            <input type="text" id="year" value="<?php echo htmlspecialchars($year); ?>" readonly>

        
            <h2>Change Password</h2>

            <label for="oldPassword">Old Password</label>
            <input type="password" id="oldPassword" name="oldPassword" placeholder="Enter old password">
            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('oldPassword')">Show</button>

            <label for="newPassword">New Password</label>
            <input type="password" id="newPassword" name="newPassword" placeholder="Enter new password">

            <label for="confirmPassword">Confirm New Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm new password">

            <!-- Submit Button -->
            <button type="submit" class="btn-submit">Update Password</button>
        </form>
    </div>
</main>



  
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            sidebar.classList.toggle('open');
            body.classList.toggle('sidebar-open');
        }

        // Close sidebar when clicking outside of it on mobile
        window.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target) && sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                document.body.classList.remove('sidebar-open');
            }
        });
        function togglePasswordVisibility(inputId, button) {
    var inputField = document.getElementById(inputId);
    if (inputField.type === "password") {
        inputField.type = "text";
        button.textContent = "Hide";  // Change button text to "Hide"
        button.classList.add('active'); // Add the active class for visibility
    } else {
        inputField.type = "password";
        button.textContent = "Show";  // Change button text to "Show"
        button.classList.remove('active'); // Remove the active class for visibility
    }
}
    </script>
    
</body>
</html>
