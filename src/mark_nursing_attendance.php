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
        
if (!isset($_SESSION['email'])) {  // Changed 'username' to 'email'
    header("Location: loggin_in.php");         
    exit();
} // Ensure you have your database connection in this file

// Check if the teacher is logged in
if (!isset($_SESSION['email'])) {  // Changed 'username' to 'email'
    die("Unauthorized access. Please log in first.");
}

$teacher_email = $_SESSION['email'];  // Changed 'username' to 'email'

$selected_year = $_SESSION['selected_year'] ?? '1'; 
$courses_query = "
    SELECT c.course_code, c.course_name 
    FROM nursing_courses c
    JOIN assigned_nursing_courses anc 
        ON c.course_code = anc.course_code 
    WHERE anc.teacher_email = '$teacher_email'";
    $courses_result = mysqli_query($conn, $courses_query);

$students_query = "
    SELECT s.email, s.name, s.year 
    FROM students s
    JOIN assigned_classes ac ON s.year = ac.year AND s.department = ac.department
    WHERE ac.teacher_id = (SELECT id FROM teachers WHERE email = '$teacher_email')";  // Changed 'teacher_username' to 'teacher_email'

$students_result = mysqli_query($conn, $students_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_code = $_POST['course'];
    $student_email = $_POST['student'];  // Changed 'student_username' to 'student_email'
    $status = $_POST['status'];
    $date = date('Y-m-d');
    $week_number = $_POST['week']; // Get the week number from the form

    // Ensure week number is not empty
    if (!empty($week_number)) {
        // Update the SQL query to include the week
        $insert_query = "INSERT INTO attendance (student_email, course_code, date, week, status) 
                         VALUES ('$student_email', '$course_code', '$date', '$week_number', '$status')";  // Changed 'student_username' to 'student_email'

        // Execute the query
        if (mysqli_query($conn, $insert_query)) {
            $message = "Attendance marked successfully!";
        } else {
            $message = "Error: " . mysqli_error($conn);
        }
    } else {
        $message = "Please select a week.";
    }
}

 // Default to '1' if not set
 $selected_year = $_SESSION['selected_year'] ?? '1';  // Default to '1' if not set
 $department = $_SESSION['department'] ?? 'ICT';  // Default to 'ICT' if not set

$username = $_SESSION['email'];  // Changed 'username' to 'email'

$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE email = ?");  // Changed 'username' to 'email'
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);
if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}
$stmt->close();
      
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance</title>
     
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Rubik', sans-serif;
            background-color: black;
            margin: 0;
            padding: 0px;
        }
        .form-container {
            max-width: 900px;
            height: 400px;
            width:700px;
            margin-top:20px;
            margin: 0 auto;
            background-color: rgba(0, 0, 0, 0.8); 
            border-radius: 8px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);  
            color:white;
            
            margin-left:50px;
           height:100vh;
     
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
         
        }
        h1 {
            text-align: center;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
          
        }
        .form-group select, .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color:black;
            color:white;
        }
        .form-group input[type="submit"] {
            background-color: #4b0082;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
        .form-group input[type="submit"]:hover {
            background-color: #4b0082;
        }
        .message {
            text-align: center;
            margin-top: 20px;
            color: green;
            font-weight: bold;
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
        .dashboard {
            display: flex;
            flex: 1;
            overflow: auto;   
            position:fixed;    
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
            position: relative;
            Overflow-y:auto;
            max-height:100vh;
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

              
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            transition: margin-left 0.3s ease;       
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
    
    <!-- Sidebar Toggle Button -->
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

    

    </div><div class="form-container">
    <h1>Mark Attendance</h1>
    <?php if (isset($message)) echo "<p class='message'>$message</p>"; ?>
    <form action="" method="POST">
        <div class="form-group">
            <label for="course">Select Course:</label>
            <select id="course" name="course" required>
                <option value="">-- Select Course --</option>
                <?php
                // Fetch and display courses dynamically
                if ($courses_result) {
                    while ($course = mysqli_fetch_assoc($courses_result)) {
                        echo "<option value='{$course['course_code']}'>{$course['course_name']}</option>";
                    }
                }
                ?>
            </select>
        </div>
        <div class="form-group">
            <label for="student">Select Student:</label>
            <select id="student" name="student" required>
                <option value="">-- Select Student --</option>
                <?php
    // Fetch and display students dynamically
    if ($students_result) {
        while ($student = mysqli_fetch_assoc($students_result)) {
            echo "<option value='{$student['email']}'>{$student['name']} (Year {$student['year']})</option>";
        }
    }
?>

            </select>
        </div>
        <div class="form-group">
            <label for="status">Attendance Status:</label>
            <select id="status" name="status" required>
                <option value="Present">Present</option>
                <option value="Absent">Absent</option>
            </select>
        </div>
        <div class="form-group">
            <label for="week">Week Number:</label>
            <select id="week" name="week" required>
                <option value="">-- Select Week --</option>
                <?php
                // Example of weeks: Week 1 to Week 12 (You can adjust the number of weeks)
                for ($week = 1; $week <= 12; $week++) {
                    echo "<option value='$week'>Week $week</option>";
                }
                ?>
            </select>
        </div>
        <div class="form-group">
            <input type="submit" value="Submit Attendance">
        </div>
    </form>
</div>
</div>

</body>
</html>
