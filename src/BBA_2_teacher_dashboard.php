<?php
session_start();

$servername = "localhost";
$username ="root";
$password = "";
$dbname = "class_connect";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
        
if (!isset($_SESSION['username'])) {
    header("Location: loggin_in.php");         
    exit();
}
 // Default to '1' if not set
$selected_year = $_SESSION['selected_year'] ?? '1';  // Default to '1' if not set
$department = $_SESSION['department'] ?? 'ICT';  


// Assuming you already have a database connection in $conn

 
 $teacher_username = $_SESSION['username'];
 
 // Query for attendance data (Present/Absent percentages)
 $sql = "
     SELECT 
         ac.course_code,
         COUNT(CASE WHEN a.status = 'Present' THEN 1 END) AS present_count,
         COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) AS absent_count,
         COUNT(*) AS total_count,
         (COUNT(CASE WHEN a.status = 'Present' THEN 1 END) / COUNT(*) * 100) AS present_percentage,
         (COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) / COUNT(*) * 100) AS absent_percentage
     FROM attendance a
     JOIN assigned_courses ac ON a.course_code = ac.course_code
     WHERE ac.teacher_username = '$teacher_username'  -- Filter based on teacher's username
     GROUP BY ac.course_code;
 ";
 
 $present_percentage = 0;
 $absent_percentage = 0;
 $average_percentage = 0;  // Variable to hold the average percentage
 
 // Fetch attendance data from database
 $result = $conn->query($sql);
 if ($row = $result->fetch_assoc()) {
     $present_percentage = $row['present_percentage'];
     $absent_percentage = $row['absent_percentage'];
 
     // Calculate the average of present and absent percentages
     $average_percentage = ($present_percentage + $absent_percentage) / 2;
 }
 
 // Query for grade distribution data
 $sql = "
     SELECT 
         ac.course_code,
         COUNT(CASE WHEN g.grade = 'A' THEN 1 END) AS grade_A_count,
         COUNT(CASE WHEN g.grade = 'B' THEN 1 END) AS grade_B_count,
         COUNT(CASE WHEN g.grade = 'C' THEN 1 END) AS grade_C_count,
         COUNT(CASE WHEN g.grade = 'D' THEN 1 END) AS grade_D_count,
         COUNT(CASE WHEN g.grade = 'F' THEN 1 END) AS grade_F_count,
         COUNT(*) AS total_count
     FROM grades g
     JOIN assigned_courses ac ON g.course_code = ac.course_code
     WHERE ac.teacher_username = '$teacher_username'  -- Filter based on teacher's username
     GROUP BY ac.course_code;
 ";
 
 // Fetch the grade distribution data
 $result = mysqli_query($conn, $sql);
 
 // Initialize grade distribution array
 $gradeDistribution = [
     'A' => 0,
     'B' => 0,
     'C' => 0,
     'D' => 0,
     'F' => 0
 ];
 
 // Process the result and fill the grade distribution array
 if ($row = mysqli_fetch_assoc($result)) {
     $gradeDistribution['A'] = $row['grade_A_count'];
     $gradeDistribution['B'] = $row['grade_B_count'];
     $gradeDistribution['C'] = $row['grade_C_count'];
     $gradeDistribution['D'] = $row['grade_D_count'];
     $gradeDistribution['F'] = $row['grade_F_count'];
 }
 
 // Convert the grade counts to a JavaScript-friendly format
 $gradesData = json_encode(array_values($gradeDistribution));
 
 $conn->close();  // e.g., [50, 30, 10, 5, 5]

if (isset($_GET['logout'])) { 
    session_destroy();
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

        
$username = $_SESSION['username'];

        
$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);
if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}
$stmt->close();
$limit = 3; 
        
$sql = "SELECT DISTINCT course_name, class_date, class_time, teacher_name, department, year, id 
        FROM class_schedules 
        WHERE username = ? 
        LIMIT ?";

if ($stmt = $conn->prepare($sql)) {
            
    $stmt->bind_param("si", $username, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
}
        
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

// Assuming you have a database connection already established

$teacher_username = $_SESSION['username'];  // Assuming the teacher's username is stored in session

$sql = "
SELECT 
    ac.course_code,
    COUNT(CASE WHEN a.status = 'Present' THEN 1 END) AS present_count,
    COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) AS absent_count,
    COUNT(*) AS total_count,
    (COUNT(CASE WHEN a.status = 'Present' THEN 1 END) / COUNT(*) * 100) AS present_percentage,
    (COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) / COUNT(*) * 100) AS absent_percentage
FROM attendance a
JOIN assigned_courses ac ON a.course_code = ac.course_code
WHERE ac.teacher_username = '$teacher_username'
GROUP BY ac.course_code;
";

// Execute the query and fetch the results
$result = mysqli_query($conn, $sql);

// Check if there is any result
if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);

    // Variables to hold the course code and percentages
    $course_code = $row['course_code'];
    $present_percentage = $row['present_percentage'];
    $absent_percentage = $row['absent_percentage'];
} else {
    $course_code = 'No Data Available';
    $present_percentage = 0;
    $absent_percentage = 0;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Welcome <?php echo htmlspecialchars($name); ?></title>
    
     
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
        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden;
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
        .sidebar::-webkit-scrollbar-thumb {
    background-color: black;       
    border-radius: 4px;            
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
        /* Card Styling */
        .card {
            background-color: rgba(0, 0, 0, 0.8); /* Black background with more transparency */
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
             box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3); /*Lighter shadow for visibility */
            transition: box-shadow 0.3s; /* Smooth transition for shadow */
        }

        .card:hover {
            box-shadow: 0 8px 40px rgba(255, 255, 255, 0.6); /* Stronger shadow on hover */
        }

        .card h1 {
            animation: fadeIn 1.5s ease-out;
            font-size: 2rem; /* Adjust font size as needed */
            color: #ffffff; /* Bright color for maximum contrast */
            text-align: center;
            margin-top: 20px;
        }

        .content-flex {
            display: flex;
            gap: 20px;
            flex-wrap: wrap; /* Allow items to wrap if necessary */
        }

        .flex-item {
            background: rgba(0, 0, 0, 0.7); /* Black background with transparency */
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3); /* Lighter shadow for visibility */
            padding: 15px;
            flex: 1;
            min-width: 300px;
            margin-bottom: 20px;
            transition: box-shadow 0.3s; 
        }

        .flex-item:hover {
            box-shadow: 0 4px 20px rgba(255, 255, 255, 0.6);
        }

        .flex-item h2 {
            margin-top: 0;
            border-bottom: 2px solid #4b0082; 
            padding-bottom: 10px;
            color: #8a2be2;
        }

        .timetable table {
            width: 100%;
            border-collapse: collapse;
            background: transparent; 
            animation: fadeIn 1s ease;
        }

        .timetable th,
        .timetable td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .timetable th {
            background-color: rgba(75, 0, 130, 0.8);
            color: #eaeaea;
        }

        .timetable tr:nth-child(even) {
            background-color: rgba(42, 42, 42, 0.8);
        }

        .timetable tr:hover {
            background-color: rgba(75, 0, 130, 0.2);
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .attendance-chart-section {
         background-color: rgba(0, 0, 0, 0.8);
         border-radius: 8px;
        padding: 20px;
        margin-top: 20px;
        box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
        text-align: center;
        height: 190px; /* Set the height of the chart container */
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        }

        .chart {
        width: 100%;
        height: 100%; /* Set the chart to fill the entire height of its container */
        }
        .courses-section ul {
            padding: 0;
            list-style-type: none;
        }

        .courses-section li {
            padding: 8px;
            background: #4b0082;
            margin: 5px 0;
            border-radius: 5px;
            color: #eaeaea;
        }

        /* Calendar styles */
        #calendar {
            max-width: 100%;
            margin: 20px auto;
            background-color: rgba(0, 0, 0, 0.7); 
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

      

      
        .chart {
            height: 200px; 
            margin: 20px 0;
            flex: 1;
        }

        .schedules-assignments {
            display: flex;
            gap: 20px;
            flex-wrap: wrap; 
        }

       
        @keyframes fadeIn {
            from { 
                opacity: 0; 
                transform: translateY(20px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }

        .card h1 {
            animation: fadeIn 1.5s ease-out;
        }

        .btn, .submit-button {
            display: inline-block;
            padding: 8px 16px;
            background-color: #4b0082;
            color: #eaeaea;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
            text-align: center;
            margin-top: 10px;
        }

        .btn:hover, .submit-button:hover {
            background-color: #6200ea;
        }

         #courseBarChart {
        max-width: 800px;
        width: 100%;
        padding: 20px;
        background-color: #1a1a1a; 
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
    }
    .attendance-chart-section h2 {
    font-size: 1.8rem;
    color: #8a2be2; 
    margin-bottom: 20px;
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

.flex-item.chart {
    flex: 1 1 300px;
    max-width: 450px;
    min-width: 250px;
    background-color: rgba(0, 0, 0, 0.8);
    box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
    height: 300px;
    color: white;
}

#attendanceChart {
    width: 100%;
    height: 90px;
    max-height: 250px;
}

#performanceChart {
    width: 100%;
    height: 100px;
    max-height: 250px;
}

#gradeDistributionChart {
    width: 50%;
    height: 200px;
    max-height: 250px;
    margin: 20px 0;
    position: relative;
    padding-left: 10%;
}#limitedScheduleView table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    margin-left: -4px;
    background-color: black;
    color: white;
}

#limitedScheduleView th, #limitedScheduleView td {
    padding: 10px;
    text-align: center;
    border: 1px solid #ddd;
    background-color: #333;
    color: white;
}

#limitedScheduleView th {
    background-color: #444;
    color: white;
}

#limitedScheduleView td {
    background-color: #222;
    color: white;
}

#limitedScheduleView tr:nth-child(even) {
    background-color: #1a1a1a;
}

#limitedScheduleView tr:hover {
    background-color: #444;
}

button#viewFullScheduleBtn {
    margin-top: 20px;
    padding: 10px 20px;
    background-color: #333;
    color: white;
    border: 1px solid #444;
    border-radius: 5px;
    cursor: pointer;
}

button#viewFullScheduleBtn:hover {
    background-color: #555;
}


button#viewFullScheduleBtn:hover {
    background-color: #0056b3;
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

<div class="main-content">
   
    <div class="card">
        <h1>Welcome, <?php echo htmlspecialchars($name); ?> to the Teacher <?php echo htmlspecialchars($department); ?> Department</h1>
    </div>

   
    <div class="content-flex">
       
        <div class="flex-item chart">
            <h2>Student Attendance <?php echo $course_code; ?></h2>
            <canvas id="attendanceChart"></canvas>
        </div>

       
        <div class="flex-item chart">
            <h2>Student Performance in Course</h2>
            <canvas id="gradeDistributionChart2"></canvas>
        </div>
       
    <div class="flex-item chart">
        <h2>Your Schedules</h2>
     
        <div id="limitedScheduleView">
            <table>
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Teacher</th>
                        <th>Dept</th>
                        
                    </tr>
                </thead>
                <tbody>
                    <?php
                
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['course_name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['class_date']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['class_time']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['teacher_name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['department']) . "</td>";
                      
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

 
        <button id="viewFullScheduleBtn" onclick="window.location.href='add_schedule.php'">View Schedule</button>
    </div>

       
        <div class="flex-item chart">
            <h2>Grade Distribution</h2>
            <canvas id="gradeDistributionChart"></canvas>
        </div>
    </div>

   

    
    <div class="flex-item">
        <div id="calendar"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var ctxAttendance = document.getElementById('attendanceChart');
    if (ctxAttendance) {
        var attendanceChart = new Chart(ctxAttendance.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Present', 'Absent', 'Average'],
                datasets: [
                    {
                        label: 'Attendance Percentage',
                        data: [
                            <?php echo $present_percentage; ?>,
                            <?php echo $absent_percentage; ?>,
                            <?php echo $average_percentage; ?>
                        ],
                        backgroundColor: [
                            '#4b0082',
                            'rgba(255, 99, 132, 0.8)',
                            '#4b0082'
                        ],
                        borderColor: [
                            'black',
                            'rgba(255, 99, 132, 1)',
                            '#4b0082'
                        ],
                        borderWidth: 2,
                        barThickness: 30,
                        borderRadius: 10,
                        hoverBackgroundColor: [
                            '#4b0082',
                            'rgba(255, 69, 58, 1)',
                            '#4b0082'
                        ],
                        hoverBorderColor: [
                            'rgba(75, 192, 192, 1)',
                            'rgba(255, 69, 58, 1)',
                            'rgba(75, 192, 192, 1)'
                        ]
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        ticks: {
                            color: 'white',
                            font: {
                                size: 16,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            color: '#444',
                            borderColor: '#333'
                        }
                    },
                    y: {
                        ticks: {
                            color: 'white',
                            font: {
                                size: 16,
                                weight: 'bold'
                            },
                            beginAtZero: true
                        },
                        grid: {
                            color: '#444',
                            borderColor: '#333'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.7)',
                        bodyColor: '#fff',
                        borderColor: '#333',
                        borderWidth: 1
                    }
                },
                elements: {
                    bar: {
                        borderSkipped: 'bottom',
                    }
                },
                layout: {
                    padding: {
                        top: 20,
                        bottom: 20
                    }
                },
                backgroundColor: '#000',
            }
        });
    }

    var ctx = document.getElementById('gradeDistributionChart').getContext('2d');
    var gradeDistributionData = <?php echo $gradesData; ?>;

    var gradeDistributionChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['A', 'B', 'C', 'D', 'F'],
            datasets: [{
                data: gradeDistributionData,
                backgroundColor: ['#4caf50', '#2196f3', '#ffeb3b', '#ff9800', '#f44336'],
                borderColor: '#fff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        color: '#333',
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(tooltipItem) {
                            return tooltipItem.label + ': ' + tooltipItem.raw + '%';
                        }
                    }
                }
            }
        }
    });
    var ctx2 = document.getElementById('gradeDistributionChart2').getContext('2d');
var gradeDistributionData2 = <?php echo $gradesData; ?>;

// Create a linear gradient for the line
var gradientLine = ctx2.createLinearGradient(0, 0, 0, 400);
gradientLine.addColorStop(0, '#800080');  // Start color (Purple)
gradientLine.addColorStop(1, '#ff00ff');  // End color (Magenta)

// Create a linear gradient for the fill (below the line)
var gradientFill = ctx2.createLinearGradient(0, 0, 0, 400);
gradientFill.addColorStop(0, 'rgba(128, 0, 128, 0.4)');  // Transparent purple for the fill
gradientFill.addColorStop(1, 'rgba(255, 0, 255, 0.2)');  // Transparent magenta for the fill

var gradeDistributionChart2 = new Chart(ctx2, {
    type: 'line',
    data: {
        labels: ['A', 'B', 'C', 'D', 'F'],
        datasets: [{
            data: gradeDistributionData2,
            backgroundColor: gradientFill,  // Gradient fill color
            borderColor: gradientLine,      // Gradient border color
            borderWidth: 3,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#800080',  // Purple points
            fill: true  // Fill the area under the line
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    color: 'white',
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.7)',  // Tooltip background color
                bodyColor: '#fff',  // Tooltip body text color
                borderColor: '#800080',  // Tooltip border color
                borderWidth: 1,
                titleColor: '#fff',  // Tooltip title color
                titleFont: { size: 14, weight: 'bold' },
                bodyFont: { size: 12 },
            }
        },
        scales: {
            x: {
                ticks: {
                    color: 'white',  // Tick color for x-axis
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                },
                grid: {
                    color: '#ccc',
                    borderColor: '#333',
                    borderWidth: 1
                }
            },
            y: {
                ticks: {
                    color: 'white',  // Tick color for y-axis
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                },
                grid: {
                    color: '#ccc',
                    borderColor: '#333',
                    borderWidth: 1
                }
            }
        },
        layout: {
            padding: {
                left: 20,
                right: 20,
                top: 20,
                bottom: 20
            }
        }
    }
});


    var calendarEl = document.getElementById('calendar');
    if (calendarEl) {
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            events: [
                <?php if (!empty($assignments)): ?>
                    <?php foreach ($assignments as $assignment): ?>
                        {
                            title: '<?php echo addslashes($assignment['title']); ?>',
                            start: '<?php echo $assignment['due_date']; ?>',
                            description: '<?php echo addslashes($assignment['course_name']); ?>'
                        },
                    <?php endforeach; ?>
                <?php endif; ?>
            ]
        });
        calendar.render();
    }
});
</script>


<!-- Custom Styles -->



    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
            document.body.classList.toggle('sidebar-open');
        }
    </script>
</body>
</html>
