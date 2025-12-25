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
// Default values for selected year and department
$selected_year = $_SESSION['selected_year'] ?? '1';
$department = $_SESSION['department'] ?? 'ICT';

// Use email instead of username
$email = $_SESSION['email']; // Changed from 'username' to 'email'

$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE email = ?"); // Changed 'username' to 'email'
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);
if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}

$stmt->close();

$sql = "
    SELECT 
        `nursing_exam_timetable`.`day` AS `Day`,
        TIME_FORMAT(`nursing_exam_timetable`.`start_time`, '%H:%i') AS `Start_Time`,
        TIME_FORMAT(`nursing_exam_timetable`.`end_time`, '%H:%i') AS `End_Time`,
        `nursing_exam_timetable`.`course_code` AS `Course_Code`,
        `courses`.`course_name` AS `Course_Name`,
        `courses`.`lecturer_name` AS `Lecturer_Name`,
        IFNULL(`nursing_exam_timetable`.`invigilator`, 'TBA') AS `invigilator`
    FROM 
        `nursing_exam_timetable`
    JOIN 
        `courses`
    ON 
        `Nursing_exam_timetable`.`course_code` = `courses`.`course_code`
    ORDER BY 
        FIELD(`nursing_exam_timetable`.`day`, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
        `nursing_exam_timetable`.`start_time`
";

$result = $conn->query($sql);

// Function to set the active class
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timetable</title>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
   
    <style>
         body {
            font-family: 'Rubik', sans-serif;
            background: black;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
             /* Set full viewport height */
            overflow-y: auto;
            color: #eaeaea; /* Light color for text */
        }

        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden; /* Prevent overflow */
        }

        .sidebar {
            background-color: rgba(0, 0, 0, 0.8);       
            color: #eaeaea;
            width: 250px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);       
            transition: transform 0.3s ease, box-shadow 0.3s ease;       
            position: relative;
            Overflow-y:auto;
            max-height:100vh;
        }

        .sidebar:hover {
            box-shadow: 4px 0 20px rgba(255, 255, 255, 0.5); /* Stronger shadow on hover */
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
            background-color: rgba(148, 0, 211, 0.2); /* Purple hover effect */
            padding-left: 20px; /* Indent on hover */
        }

        .sidebar ul li a i {
            margin-right: 10px; /* Space between icon and text */
        }
        .sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
            border-radius:10px;
        }

        /* Main Content Styling */
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            transition: margin-left 0.3s ease; /* Smooth transition for content reposition */
        }

        /* Toggle Button Styling */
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
                overflow-y:auto;
                max-height:100vh;
            }

            .sidebar.open {
                transform: translateX(320px);
                overflow-y:auto;       
            }

            .toggle-btn {
                display: block;       
            }

            .main-content {
                padding: 20px;
                margin-left: 0;       
            }

                  
            body.sidebar-open {
                overflow-y:auto;
            }
            
        .sidebar::-webkit-scrollbar-thumb {
         background-color: black;       
        border-radius: 4px;            
}
        }
/* Wrapper for outer background */
.timetable-wrapper {
    background-color: rgba(0, 0, 0, 0.8);
 /* Solid color for the outer background */
    padding: 20px; /* Padding around the timetable */
    border-radius: 10px; /* Optional: rounds the corners */
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);/* Optional: adds a subtle shadow around the outer background */
}

/* Timetable container for content */
.timetable-container {
    display: flex;
    flex-direction: column;
    align-items: center; /* Center the contents (heading and table) */
    margin-top: 20px;
}

.animated-heading {
    font-size: 1.8em;
    color: white;
    margin: 10px 0;
    animation: fadeInSlideDown 1.5s ease-out;
    text-align: center;
    font-weight: bold; /* Makes the heading bold */
}

/* Timetable styles */
.timetable {
    width: 90%;
    margin-left: 20px;
    margin: auto;
    border-collapse: collapse;
    font-size: 0.85em;
    background-color: rgba(0, 0, 0, 0.8); /* Timetable background */
    color: #f0f0f0;
    box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);
    border: 1px solid #444;
    margin-bottom: 60px;
}

.timetable th, .timetable td {
    padding: 5px 10px;
    border: 1px solid #555;
    text-align: center;
    vertical-align: top;
}

.timetable th {
    background-color: #4b0082;
    color: #ddd;
    font-weight: bold;
}

.timetable td {
    line-height: 1.2em;
}

.timetable tr:hover {
    background-color: #555;
}


    /* Responsive adjustments */
    @media (max-width: 768px) {
        .timetable {
            font-size: 0.8em;
        }
        .timetable th, .timetable td {
            padding: 4px 8px;
        }
    }

    @media (max-width: 480px) {
        .timetable {
            width: 100%;
            font-size: 0.75em;
        }
        .timetable th, .timetable td {
            padding: 3px 5px;
        }
    }
  
    

    /* Animation Keyframes */
    @keyframes fadeInSlideDown {
        0% {
            opacity: 0;
            transform: translateY(-20px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }
    ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-thumb {
            background-color: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background-color: #555;
        }  ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-thumb {
            background-color: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background-color: #555;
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
        border: 2px solid #333; /* Adds padding around the thumb */
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color: white; /* Color of the thumb on hover */
        }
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
    
    
        /* Container for timetable */
/* Container for timetable */

       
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
   
    <body>

    <div class="timetable-wrapper">
    <div class="timetable-container">
    <h2 class="animated-heading"><?php echo htmlspecialchars($department); ?> EXAM Timetable</h2>
    <table class="timetable">
        <thead>
            <tr>
                <th>Day</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Lecturer Name</th>
                <th>Invigilator</th>
            </tr>
        </thead>
        <tbody>
        <tbody>
        <?php
        // Initialize an array for each day of the week
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        $groupedClasses = [
            'Monday' => [],
            'Tuesday' => [],
            'Wednesday' => [],
            'Thursday' => [],
            'Friday' => [],
        ];

        // Fetch the timetable data and group by days
        if ($result->num_rows > 0):
            while ($row = $result->fetch_assoc()):
                $day = $row['Day'];
                if (in_array($day, $days)) {
                    // Group classes by day
                    $groupedClasses[$day][] = $row;
                }
            endwhile;

            // Output each day’s classes
            foreach ($days as $day):
                // Check if there are any classes for the current day
                if (count($groupedClasses[$day]) > 0):
                    // Combine all the class data for the current day
                    $startTimes = [];
                    $endTimes = [];
                    $courseCodes = [];
                    $courseNames = [];
                    $lecturerNames = [];
                    $invigilator = [];

                    foreach ($groupedClasses[$day] as $class) {
                        $startTimes[] = htmlspecialchars($class['Start_Time']);
                        $endTimes[] = htmlspecialchars($class['End_Time']);
                        $courseCodes[] = htmlspecialchars($class['Course_Code']);
                        $courseNames[] = htmlspecialchars($class['Course_Name']);
                        $lecturerNames[] = htmlspecialchars($class['Lecturer_Name']);
                        $invigilator[] = htmlspecialchars($class['invigilator']);
                    }

                    // Output the row for the current day
                    echo "<tr>";
                    echo "<td>$day</td>";  // Day name
                    echo "<td>" . implode("<br>", $startTimes) . "</td>";  // Display Start Times in separate lines
                    echo "<td>" . implode("<br>", $endTimes) . "</td>";  // Display End Times in separate lines
                    echo "<td>" . implode("<br>", $courseCodes) . "</td>";  // Display Course Codes in separate lines
                    echo "<td>" . implode("<br>", $courseNames) . "</td>";  // Display Course Names in separate lines
                    echo "<td>" . implode("<br>", $lecturerNames) . "</td>";  // Display Lecturer Names in separate lines
                    echo "<td>" . implode("<br>", $invigilator) . "</td>";  // Display Rooms in separate lines
                    echo "</tr>";
                endif;
            endforeach;
        else:
            echo "<tr><td colspan='7'>No timetable data found.</td></tr>";
        endif;
        ?>
    
    </tbody>
       
   
</div>
</div>
    
</table>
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