<?php
session_start();
if (!isset($_SESSION['email'])) {  // Changed from 'username' to 'email'
    die("Please log in first.");
}

$conn = new mysqli('localhost', 'root', '', 'class_connect');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
 
if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}

$email = $_SESSION['email'];  // Changed from 'username' to 'email'

$selected_year = $_SESSION['selected_year'] ?? '1';  // Default to '1' if not set
$department = $_SESSION['department'] ?? 'ICT';  

// Fetch teacher details using email instead of username
$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE email = ?");  // Changed 'username' to 'email'
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);
if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}
$stmt->close(); 

// Fetch submitted assignments for assignments uploaded by the teacher
$query = "SELECT sa.id, sa.assignment_id, sa.student_email, sa.file_path, sa.status, a.title, a.description 
          FROM submitted_assignments sa
          INNER JOIN assignments a ON sa.assignment_id = a.id
          WHERE a.uploaded_by = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);  // Changed 'username' to 'email'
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
      <!-- External Styles and Fonts -->
      <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <title>View Submissions</title>
    <style>
        body {
            font-family: 'Rubik', sans-serif;
            background-color: black;
            margin: 0;
            padding: 0;
        }
      
.container {
    max-width: 900px;
    margin-top: 50px; /* Space from the top of the page */
    background-color: black;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
    color: white;
    height: 100vh;
    text-align: center;
    margin-left: 90px; /* Automatically align left margin */
    /* Automatically align right margin */
}
h1 {
    text-align: center;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 12px;
            text-align: left;
        }
        th {
            background-color:#4b0082;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        a {
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .status {
            padding: 5px 10px;
            border-radius: 5px;
            color: white;
        }
        .status-submitted {
            background-color: #5bc0de;
        }
        .status-pending {
            background-color: #d9534f;
        }
        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden;
            
        }
        
        .sidebar::-webkit-scrollbar-thumb {
        background-color: black;       
         border-radius: 4px;            
        }

              
        .sidebar {
            background-color: rgba(0, 0, 0, 0.8);       
            color: #eaeaea;
            width: 250px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);       
            transition: transform 0.3s ease, box-shadow 0.3s ease;       
            position: fixed;
            Overflow-y:auto;
            max-height:100vh;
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
            border-radius:10px;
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
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -320px;
                top: 0;
                height: 100%;
                z-index: 15;
                transform: translateX(0);
            }
            .sidebar.open {
                transform: translateX(320px);
            }
            .toggle-btn {
                display: block;
            }
            .main-content {
                padding: 20px;
                margin-left: 0;
            }
            body.sidebar-open {
                overflow: hidden;
            }
        }
        .top-container {
         background-color: rgba(0, 0, 0, 0.8);
        max-width: 800px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
    border-radius: 10px;
    width: 70%;          
    margin-left:300px;     /* Ensure the container takes up full width up to max-width */
        }
          
/* Sidebar Scrollbar Styles */
.sidebar::-webkit-scrollbar {
    width: 10px;
}

.sidebar::-webkit-scrollbar-track {
    background: #333;
    border-radius: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background-color: black;
    border-radius: 5px;
    border: 2px solid #333;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background-color: black;
}   
    </style>
</head>
<body>
    
<div class="toggle-btn" onclick="toggleSidebar()">☰</div>

<div class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="user-account" style="text-align: center; margin-bottom: 20px;">
            <img src="https://www.w3schools.com/w3images/avatar2.png" alt="Profile Picture" style="width: 80px; border-radius: 50%;">
            <h4><?php echo htmlspecialchars($name); ?></h4>
            <p><?php echo htmlspecialchars($department); ?></p>
        </div>
        <ul>
    <li>
        <a href="<?php echo "{$department}_{$selected_year}_teacher_dashboard.php"; ?>" 
           class="<?php echo isActive("{$department}_{$selected_year}_teacher_dashboard.php"); ?>">
           <i class="fas fa-home"></i> Dashboard
        </a>
    </li>

    <li>
        <a href="<?php echo "{$department}_{$selected_year}_coursesOutlines.php"; ?>" 
           class="<?php echo isActive("{$department}_{$selected_year}_coursesOutlines.php"); ?>">
           <i class="fas fa-book"></i> Courses Outlines
        </a>
    </li>

    <li>
        <a href="<?php echo "{$department}_{$selected_year}_teacher_timetable.php"; ?>" 
           class="<?php echo isActive("{$department}_{$selected_year}_teacher_timetable.php"); ?>">
           <i class="fas fa-calendar-alt"></i> Class Timetable
        </a>
    </li>

    <li>
        <a href="<?php echo "{$department}_{$selected_year}_teacher_exam_timetable.php"; ?>" 
           class="<?php echo isActive("{$department}_{$selected_year}_teacher_exam_timetable.php"); ?>">
           <i class="fas fa-calendar-alt"></i> View Exam Timetable
        </a>
    </li>

    <li>
        <a href="add_schedule.php" 
           class="<?php echo isActive('add_schedule.php'); ?>">
           <i class="fas fa-clock"></i> Add Class Schedules
        </a>
    </li>

    <li>
        <a href="teacher_assignments.php" 
           class="<?php echo isActive('teacher_assignments.php'); ?>">
           <i class="fas fa-tasks"></i> Add Assignments
        </a>
    </li>

    <li>
        <a href="teacher_profile.php" 
           class="<?php echo isActive('teacher_profile.php'); ?>">
           <i class="fas fa-user"></i> Profile
        </a>
    </li>

    <li>
        <a href="teacher_view_assignment.php" 
           class="<?php echo isActive('teacher_view_assignment.php'); ?>">
           <i class="fas fa-envelope"></i> View Assignments
        </a>
    </li>

    <li>
        <a href="mark_attendance.php" 
           class="<?php echo isActive('mark_attendance.php'); ?>">
           <i class="fas fa-check-square"></i> Mark Attendance
        </a>
    </li>

    <li>
        <a href="add_grades.php" 
           class="<?php echo isActive('add_grades.php'); ?>">
           <i class="fas fa-graduation-cap"></i> Add Grades
        </a>
    </li>

    <li>
        <a href="?logout=true">
           <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </li>
</ul>

    </div>
    <div class="top-container">
    <div class="container">
        <h1>Student Submissions</h1>
        <table>
            <thead>
                <tr>
                    <th>Assignment Title</th>
                    <th>Description</th>
                    <th>Student</th>
                    <th>Status</th>
                    <th>File</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Display submitted assignments
                while ($row = $result->fetch_assoc()) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($row['title']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['description']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['student_username']) . '</td>';
                    echo '<td><span class="status ' . ($row['status'] === 'submitted' ? 'status-submitted' : 'status-pending') . '">' . htmlspecialchars($row['status']) . '</span></td>';
                    echo '<td><a href="' . htmlspecialchars($row['file_path']) . '" download>Download</a></td>';
                    echo '</tr>';
                }
                $stmt->close();
                $conn->close();
                ?>
            </tbody>
        </table>
    </div>
            </div>
</body>
</html>
