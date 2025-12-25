<?php
session_start();

if (!isset($_SESSION['email'])) {  // Changed 'username' to 'email'
    header("Location: loggin_in.php");          
    exit();
}

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}
         
$host = 'localhost';
$db = 'class_connect';          
$user = 'root';          
$pass = '';       

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$email = $_SESSION['email'];  // Changed 'username' to 'email'

$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?");  // Changed 'username' to 'email'
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

// Update the query to match the new courses table
$courses_query = "SELECT course_code, course_name, department, year, credits, description FROM courses WHERE department = ? AND year = ?";
$stmt_courses = $conn->prepare($courses_query);
$stmt_courses->bind_param("si", $department, $year);
$stmt_courses->execute();
$courses_result = $stmt_courses->get_result();
$courses = $courses_result->fetch_all(MYSQLI_ASSOC); // Fetch the result as an associative array

$stmt_courses->close();
$conn->close();

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Courses</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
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

        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden; 
        }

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
            color: #8a2be2; /* Purple color for headers */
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
            color: #eaeaea; /* Light color for links */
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
            transition: margin-left 0.3s ease; 
        }

    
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
        .courses-container {
            width: 50%;
            max-width: 1200px;
            margin: 50px auto;
            padding: 40px;
            background-color: rgba(0, 0, 0, 0.8); 
            border-radius: 12px;
            box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);
        }
        .courses-container h2 {
    font-size: 2.5rem;
    color: white;
    text-align: center;
    font-weight: bold;
    margin-bottom: 30px;
    text-transform: uppercase;
    letter-spacing: 2px;
    
    /* Animation properties */
    animation: fadeSlideUp 1.5s ease-out;
}

/* Keyframes for the fade-in and slide-up effect */
@keyframes fadeSlideUp {
    0% {
        opacity: 0;
        transform: translateY(20px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

        .courses-wrapper {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        .course-card {
            background-color: rgba(0, 0, 0, 0.8); 
        
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            color: #ffffff;
            text-align: center;
            cursor: pointer;
        }
        .course-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        .course-card h3 {
            font-size: 1.2rem;
            color: white;
            margin-bottom: 15px;
            text-transform: capitalize;
        }
        .course-card p {
            font-size: 1rem;
            color: #e0e0e0;
            margin-bottom: 15px;
            font-weight: 300;
        }
        .no-courses {
            text-align: center;
            font-size: 1.2rem;
            color: #e0e0e0;
            padding: 20px;
            background-color: #555555;
            border-radius: 8px;
        }
        

        @media (max-width: 768px) {
            .courses-container {
                width: 80%; 
            }
        }

        @media (max-width: 480px) {
            .courses-container {
                width: 90%;  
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
        background-color: white;
        border-radius: 5px;
        border: 2px solid #333; 
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color: white; 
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
    


    <div class="courses-container">
    <h2>ICT Courses</h2>
    <div class="courses-wrapper">
        <?php
        if (count($courses) > 0) {
            foreach ($courses as $course) {
                echo "<div class='course-card'>";
                echo "<h3>" . htmlspecialchars($course['course_name']) . "</h3>";
                echo "<p>Course Code: " . htmlspecialchars($course['course_code']) . "</p>";
                echo "<p>Credits: " . htmlspecialchars($course['credits']) . "</p>";
                echo "<p>" . nl2br(htmlspecialchars($course['description'])) . "</p>";
                echo "</div>";
            }
        } else {
            echo "<div class='no-courses'>No courses found.</div>";
        }
        ?>
    </div>
</div>

</div>
<script>
    function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            sidebar.classList.toggle('open');
            body.classList.toggle('sidebar-open');
        }

       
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
