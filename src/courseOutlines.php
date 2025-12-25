<?php
session_start();

// Ensure the user is logged in
if (!isset($_SESSION['email'])) { 
    die("Access denied. Please log in first.");
}

// Database configuration
$host = 'localhost';
$db = 'class_connect';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Logout functionality
if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");
    exit();
}


$selected_year = $_SESSION['selected_year'] ?? '1';  
$department = $_SESSION['department'] ?? 'ICT';  

// Ensure the student's year is set in the session
if (!isset($_SESSION['year'])) {
    die("Student year is not set. Please log in again.");
}

// Get email from session
$email = $_SESSION['email'];

// Fetch student details
$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

// Use the student's year from the session
$studentYear = $_SESSION['year'];

// Prepare the query to fetch course outlines
$stmt = $conn->prepare("SELECT id, course_name, course_code, file_path 
                        FROM course_outlines 
                        WHERE year = ? 
                        ORDER BY course_name ASC");
$stmt->bind_param("s", $studentYear);
$stmt->execute();
$result = $stmt->get_result();

// Function to set the active class for navigation
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Outlines</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Rubik', sans-serif;
            background: black;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            color: #eaeaea;       
        }

        h1 {
            text-align: center;
            color: white;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 auto; /* Horizontal centering */
            color: white;
            background-color: #202020; /* Dark background */
            border-radius: 10px; /* Rounded corners */
            overflow: hidden;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3); /* Shadow */
        }

        table, th, td {
            border: 1px solid #ddd;
        }

        th, td {
            padding: 10px;
            text-align: left;
            background-color: black;
        }

        th {
            background-color: #4b0082;
        }

        a {
            color: #007BFF;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        /* Sidebar and Dashboard */
        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: rgba(0, 0, 0, 0.8);       
            border-radius: 8px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3); 
            color:white;
            width:700px;
            height:100vh;
            margin-right:150px;
        
      
        }

        .sidebar {
            background-color: rgba(0, 0, 0, 0.8);
            color: #eaeaea;
            width: 250px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow-y: auto;
            max-height: 100vh;
        }

        .sidebar:hover {
            box-shadow: 4px 0 20px rgba(255, 255, 255, 0.5);
        }

        .sidebar h2 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #8a2be2;
            border-bottom: 2px solid #4b0082;
            padding-bottom: 10px;
        }

        .sidebar ul {
            list-style: none;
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
            border-radius: 10px;
        }

        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }

        .toggle-btn {
            display: none;
            background-color: #4b0082;
            color: #ffffff;
            padding: 8px 12px;
            position: fixed;
            top: 15px;
            left: 15px;
            border-radius: 50%;
            cursor: pointer;
            z-index: 20;
            font-size: 16px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s ease, opacity 0.2s ease;
        }

        /* Media Queries */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -320px;
                top: 0;
                height: 100%;
                z-index: 15;
                transform: translateX(0);
                overflow-y: auto;
                max-height: 100vh;
            }

            .sidebar.open {
                transform: translateX(320px);
                overflow-y: auto;
            }

            .toggle-btn {
                display: block;
            }

            .main-content {
                padding: 20px;
                margin-left: 0;
            }

            body.sidebar-open {
                overflow-y: auto;
            }

            .sidebar::-webkit-scrollbar-thumb {
                background-color: black;
                border-radius: 4px;
            }
        }
        *::-webkit-scrollbar {
        width: 10px;       
        }
        *::-webkit-scrollbar-track {
        background: #333;       
        border-radius: 5px;
        }

        
        *::-webkit-scrollbar-thumb {
        background-color: black;       
        border-radius: 5px;
        border: 2px solid #333;       
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color: black       
        }
    </style>
</head>
<body>

<div class="toggle-btn" onclick="toggleSidebar()">☰</div>

<div class="dashboard">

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
        <a href="courseOutlines.php" class="<?php echo isActive('courseOutlines.php'); ?>">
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
    <div class="container">

    <div class="main-content">
        <h1>Course Outlines</h1>
        
        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['course_name']) ?></td>
                            <td><a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank">View Outline</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No course outlines available.</p>
        <?php endif; ?>
    </div>
    <div>
</div>

<script>
    // You can add JavaScript for toggling sidebar and other behaviors here
    function toggleSidebar() {
        var sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('open');
        document.body.classList.toggle('sidebar-open');
    }
</script>

</body>
</html>
