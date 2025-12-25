<?php
session_start();

// Ensure the user is logged in as a student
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

// Logout logic
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: loggin_in.php");
    exit();
}

// Ensure session year and email are available
if (!isset($_SESSION['year']) || !isset($_SESSION['email'])) {
    die("Student session data is missing. Please log in again.");
}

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

// Save to session for later use if needed
$_SESSION['department'] = $department;
$_SESSION['year'] = $year;

// Fetch assignments based on year and department
$stmt = $conn->prepare("
    SELECT a.assignment_id, a.title, a.description, a.file_path, a.due_date, a.created_at, c.course_name
    FROM assignments a
    JOIN courses c ON a.course_id = c.course_id
    WHERE a.year = ? AND a.department = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("is", $year, $department);
$stmt->execute();
$result = $stmt->get_result();

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">


    <title>Assignments</title>
    <style>
    /* Body Styling */
body {
    font-family: 'Rubik', sans-serif;
    background-color: black;
    margin: 0;
    padding: 0;
    overflow-x: hidden; /* Prevent horizontal scroll */
}

/* Container Styling */
.container {
    max-width: 800px;
    margin: 0 auto;
    height:400px;
    background-color: rgba(0, 0, 0, 0.9); /* Slightly darker for better contrast */
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
    padding: 25px;
    border-radius: 15px;
    overflow: auto;
    margin-right: 75px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    animation: fadeIn 1s ease-in-out; /* Fade-in animation */
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.container:hover {
    box-shadow: 4px 0 20px rgba(255, 255, 255, 0.5); /* Enhanced hover effect */
}

/* Heading Animation */
h1 {
    text-align: center;
    opacity: 0;
    transform: translateX(-30px);
    animation: fadeInMove 1s forwards;
    color: #8a2be2; /* Purple heading */
    font-size: 2.5rem;
    margin-bottom: 20px;
}

@keyframes fadeInMove {
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Table Styling */
table {
    width: 100%;
    margin-top: 20px;
    border-collapse: separate;
    border-spacing: 0;
    background-color: #000; /* Fully black table */
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 8px rgba(255, 255, 255, 0.1);
    animation: slideIn 1s ease-in-out; /* Slide-in animation */
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

table, th, td {
    border: 1px solid #333;
}

th, td {
    padding: 15px;
    text-align: center;
    color: #fff;
}

th {
    background-color: #4b0082; /* Purple header */
    font-weight: bold;
    font-size: 1.1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

td {
    background-color: #000; /* Fully black rows */
    transition: background-color 0.3s ease;
}

td:hover {
    background-color: #1a1a1a; /* Hover effect for rows */
}

/* Link Styling */
.container a {
    color: #8a2be2; /* Purple links */
    text-decoration: none;
    font-weight: bold;
    transition: color 0.3s ease;
}

.container a:hover {
    color: #ba55d3; /* Lighter purple on hover */
    text-decoration: underline;
}

/* Professional Skills Section */
.skills-section {
    margin-top: 40px;
    animation: fadeIn 1.5s ease-in-out; /* Fade-in animation */
}

.skills-section h2 {
    color: #8a2be2;
    font-size: 2rem;
    margin-bottom: 20px;
    text-align: center;
}

.skills-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
}

.skill-card {
    background-color: #1a1a1a;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 4px 8px rgba(255, 255, 255, 0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.skill-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 8px 16px rgba(255, 255, 255, 0.2);
}

.skill-card h3 {
    color: #8a2be2;
    font-size: 1.2rem;
    margin-bottom: 10px;
}

.skill-card p {
    color: #fff;
    font-size: 0.9rem;
}

/* Sidebar Styling (Unchanged) */
.sidebar {
    background-color: rgba(0, 0, 0, 0.8);
    color: #eaeaea;
    width: 250px;
    padding: 20px;
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: fixed;
    overflow-y: auto;
    max-height: 100vh;
    height: 100%;
    z-index: 10;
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
    border-radius: 10px;
}

/* Main Content Styling */
.main-content {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    transition: margin-left 0.3s ease;
    margin-left: 250px; /* Adjusted for sidebar width */
}

/* Toggle Button for Mobile */
.toggle-btn {
    display: none;
    background-color: #4b0082;
    color: #ffffff;
    padding: 10px;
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

.toggle-btn:hover {
    transform: scale(1.1);
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        width: calc(100% - 40px);
        max-width: 100%;
        margin: 20px auto;
        padding: 15px;
    }

    .main-content {
        margin-left: 0;
        padding: 20px;
    }

    .sidebar {
        left: -320px;
        transform: translateX(0);
    }

    .sidebar.open {
        transform: translateX(320px);
    }

    .toggle-btn {
        display: block;
    }

    body.sidebar-open {
        overflow-y: auto;
    }

    table, th, td {
        font-size: 14px;
    }

    h1 {
        font-size: 2rem;
    }
}

/* Scrollbar Styling */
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
    background-color:black;
}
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
 

            <div class="content-flex">
             
                <div class="flex-item chart">
                    <canvas id="myChart"></canvas>
                </div>

              
        </div>
        <div class="container">
    <h1>Assignments for Department: <?php echo htmlspecialchars($department); ?> | Year: <?php echo htmlspecialchars($year); ?></h1>
    <table>
        <thead>
            <tr>
                <th>Course</th>
                <th>Title</th>
                <th>Description</th>
                <th>Due Date</th>
                <th>File</th>
                <th>Uploaded At</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo htmlspecialchars(date("d M Y H:i", strtotime($row['due_date']))); ?></td>
                <td>
                    <?php if (!empty($row['file_path'])): ?>
                        <a href="<?php echo htmlspecialchars($row['file_path']); ?>" target="_blank">Download</a>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars(date("d M Y H:i", strtotime($row['created_at']))); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>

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
        </script>
</body>
</html>
