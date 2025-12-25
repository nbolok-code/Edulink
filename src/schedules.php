<?php
session_start();

// Connect to the database
$conn = new mysqli("localhost", "root", "", "class_connect");

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}

$email = $_SESSION['email']; // Changed 'username' to 'email'

// Prepare statement to fetch student details
$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?"); // Changed 'username' to 'email'
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

// Check if department and year are stored in the session
if (!isset($_SESSION['department']) || !isset($_SESSION['year'])) {
    die("Department or year not found in session. Please log in again.");
}

// Retrieve department and year from session
$department = $_SESSION['department'];
$year = $_SESSION['year'];

// Updated SQL query to fetch class schedules based on department, year, and new table structure
$sql = "SELECT cs.schedule_id, cs.course_id, c.course_name, cs.day_of_week, cs.start_time, cs.end_time, cs.classroom, cs.professor
        FROM class_schedules cs
        JOIN courses c ON cs.course_id = c.course_id
        WHERE cs.department = ? AND cs.year = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $department, $year); // 's' for string (department), 'i' for integer (year)
$stmt->execute();
$result = $stmt->get_result();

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
    <title>Class Schedules Calendar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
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
}   body {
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
        .container {
    max-width: 600%;
    margin: 50px 0 50px 50px;
    padding: 50px;
    background-color: black;
        border-radius: 10px;
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
    position: absolute;
    left: 370px;
}



        h1 {
    text-align: center;
    opacity: 0;
    transform: translateX(-30px);
    animation: fadeInMove 1s forwards;
    font-weight:bold;
    color:white;
}

@keyframes fadeInMove {
    to {
        opacity: 1;
        transform: translateX(0);
    }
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
            overflow-y:auto;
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

            .main-content {
                padding: 20px;
                margin-left: 0; /* Remove margin when sidebar is hidden */
            }

            /* When sidebar is open, prevent body scrolling */
            body.sidebar-open {
                overflow: hidden;
            }
        }

        /* Table container styling */
        .table-container {
            width: 80%; /* Adjust the container width */
            margin: 30px auto; /* Center the container horizontally with some top and bottom margin */
            padding: 20px; /* Add some padding inside the container */
            background-color: #000000; /* Solid black background for the container */
            border-radius: 16px; /* Rounded corners for the container */
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
            text-align: center; /* Center the content */
        }

        /* Heading style */
        h2 {
            color: white; /* White text for the heading */
            font-size: 1.5em; /* Increase font size for better readability */
            margin-bottom: 20px; /* Add some space below the heading */
        }

        /* Table styling */
        table {
            width: 100%; /* Table should take the full width of its container */
            margin: 0; /* Remove any margin */
            border-collapse: collapse; /* Merge table cell borders */
            background-color: #000000; /* Solid black background */
            border-radius: 16px; /* Rounded corners for the table */
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3); /* Light shadow for depth */
            border: none; /* Remove default border */
        }

        /* Table header styling */
        th {
            background-color:#4b0082 ; /* Black background for the header */
            color: white; /* White text color */
            padding: 10px; /* Padding for spacing */
            font-size: 1em; /* Adjust font size */
            text-align: center; /* Center header text */
            text-transform: uppercase; /* Uppercase text for headers */
        }

        /* Table rows styling */
        td {
            padding: 10px; /* Padding for table cells */
            font-size: 0.9em; /* Slightly larger font size */
            color: #f0f0f0; /* Light color for text to contrast with the black background */
            text-align: center; /* Center align text */
            border-bottom: 1px solid #333; /* Dark border between rows */
        }

        /* Hover effect for table rows */
        tr:hover {
            background-color: #333333; /* Darker background on row hover */
        }

        /* Striped rows for better readability */
        tr:nth-child(odd) {
            background-color: #111111; /* Even darker gray for odd rows */
        }

        tr:nth-child(even) {
            background-color: #000000; /* Black for even rows */
        }

        /* Media query for small screens (responsive design) */
        @media (max-width: 768px) {
            .table-container {
                width: 110%; /* Increase the container width on small screens */
                padding: 15px; /* Reduce padding inside the container */
            }

            table {
                font-size: 0.8em; /* Decrease the font size for smaller screens */
            }

            th, td {
                padding: 8px; /* Reduce padding for smaller screens */
            }

            h2 {
                font-size: 1.2em; /* Reduce the heading font size on small screens */
            }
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

        <div class="main-content">
    <button class="toggle-btn" onclick="toggleSidebar()">☰</button>
    <div class="container">
        <h1>Class Schedules for Department: <?php echo htmlspecialchars($department); ?> Year: <?php echo htmlspecialchars($year); ?></h1>
        <div class="table-container">
            <h2>Class Schedule</h2>
            <table>
                <thead>
                    <tr>
                        <th>Class Name</th>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Classroom</th>
                        <th>Professor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['day_of_week']); ?></td> <!-- Updated column name -->
                            <td><?php echo htmlspecialchars($row['start_time']) . ' - ' . htmlspecialchars($row['end_time']); ?></td>
                            <td><?php echo htmlspecialchars($row['classroom']); ?></td> <!-- Added classroom column -->
                            <td><?php echo htmlspecialchars($row['professor']); ?></td> <!-- Added professor column -->
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


    <script>
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            const body = document.querySelector('body');

            sidebar.classList.toggle('open');
            mainContent.classList.toggle('sidebar-open');
            body.classList.toggle('sidebar-open');
        }
    </script>
</body>
</html>
