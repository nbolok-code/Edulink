
<?php
session_start();

if (!isset($_SESSION['email']) || !isset($_SESSION['department']) || !isset($_SESSION['year'])) {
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

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}

// Use email from session
$email = $_SESSION['email'];  // Changed to email

$year = $_SESSION['year']; 

try {
    $sqlTotalAssignments = "SELECT COUNT(*) AS total_assignments FROM nursing_assignments WHERE year = ?";
    $stmtTotal = $conn->prepare($sqlTotalAssignments);

    if ($stmtTotal === false) {
        throw new Exception("Error preparing the SQL statement: " . $conn->error);
    }

    if (!$stmtTotal->bind_param("i", $year)) {
        throw new Exception("Error binding parameters: " . $stmtTotal->error);
    }

    if (!$stmtTotal->execute()) {
        throw new Exception("Error executing the query: " . $stmtTotal->error);
    }

    $resultTotal = $stmtTotal->get_result();
    if ($resultTotal === false) {
        throw new Exception("Error getting the result: " . $stmtTotal->error);
    }

    $rowTotal = $resultTotal->fetch_assoc();
    $totalAssignments = $rowTotal['total_assignments'] ?? 0;

    $stmtTotal->free_result();
    $stmtTotal->close();

} catch (Exception $e) {
    error_log($e->getMessage());
    $totalAssignments = 0; 
}

$sqlSubmittedAssignments = "SELECT COUNT(*) AS submitted_assignments 
                            FROM submitted_assignments 
                            WHERE status = 'submitted' 
                            AND student_email = ?"; // Changed to student_email
$stmtSubmitted = $conn->prepare($sqlSubmittedAssignments);
$stmtSubmitted->bind_param("s", $_SESSION['email']); // Changed to email
$stmtSubmitted->execute();
$resultSubmitted = $stmtSubmitted->get_result();
$rowSubmitted = $resultSubmitted->fetch_assoc();
$submittedAssignments = $rowSubmitted['submitted_assignments'];

$sql = "
    SELECT 
        COUNT(CASE WHEN status = 'Present' THEN 1 END) AS classes_attended,
        COUNT(CASE WHEN status = 'Absent' THEN 1 END) AS classes_missed
    FROM 
        attendance
    WHERE 
        student_email = '$email'"; // Changed to student_email

$result = mysqli_query($conn, $sql);

$attendedData = 0;
$missedData = 0;

if ($row = mysqli_fetch_assoc($result)) {
    $attendedData = $row['classes_attended'];
    $missedData = $row['classes_missed'];
}

echo "<script>
    const classesAttended = [$attendedData]; // Number of classes attended
    const classesMissed = [$missedData]; // Number of classes missed
</script>";

$email = $_SESSION['email'];  // Changed to email

// Fetch user details
$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?"); // Changed to email
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

$department = $_SESSION['department'];
$year = $_SESSION['year'];

$schedules_query = "SELECT * FROM class_schedules WHERE department = ? AND year = ?";
$stmt = $conn->prepare($schedules_query);

$stmt->bind_param("si", $department, $year);

$stmt->execute();

$schedules_result = $stmt->get_result();

$schedules = $schedules_result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
  
$assignments_query = "SELECT * FROM assignments WHERE  year = ?";
$stmt = $conn->prepare($assignments_query);
$stmt->bind_param("i",  $year);
$stmt->execute();
$assignments_result = $stmt->get_result();
$assignments = $assignments_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$courses_query = "SELECT * FROM courses";   
$stmt = $conn->prepare($courses_query);

$stmt->execute();
$courses_result = $stmt->get_result();
$courses = $courses_result->fetch_all(MYSQLI_ASSOC);

$stmt->close();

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

              
        .card {
            background-color: rgba(0, 0, 0, 0.8);       
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
             box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);       
            transition: box-shadow 0.3s;       
        }

        .card:hover {
            box-shadow: 0 8px 40px rgba(255, 255, 255, 0.6);       
        }

        .card h1 {
            animation: fadeIn 1.5s ease-out;
            font-size: 2rem;       
            color: #ffffff;       
            text-align: center;
            margin-top: 20px;
        }

        .content-flex {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;       
        }

        .flex-item {
            background: rgba(0, 0, 0, 0.7);       
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);       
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
        height: 190px;       
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        width: 250%;
        
        }

        .chart {
                 width: 150%;
             height: 100%;       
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
        border: 2px solid #333;       
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color: white;       
        }




    </style>

</head>
<body>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


 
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

        <div class="main-content">
          
            <div class="card">
                <h1>Welcome, <?php echo htmlspecialchars($name);?> to the <?php echo htmlspecialchars($department);?> Year <?php echo htmlspecialchars($year);?></h1>
            </div> 

            <div class="content-flex">
             
                <div class="flex-item chart">
                    <canvas id="myChart"></canvas>
                </div>

              



<div class="flex-item attendance-chart-section">
    <h2>Student Attendance Chart</h2>
    <div class="chart-container">
        <canvas id="attendanceChart" class="chart"></canvas>
      

    </div>
</div>

            
            <div class="schedules-assignments">
            
                <div class="flex-item timetable">
                    <h2>Class Schedules</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Course Name</th>
                                <th>Date</th>
                                <th>Class Time</th>
                                <th>Teacher</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($schedules) > 0): ?>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($schedule['course_name']); ?></td>
                                        <td><?php echo htmlspecialchars($schedule['class_date']); ?></td>
                                        <td><?php echo htmlspecialchars($schedule['class_time']); ?></td>
                                        <td><?php echo htmlspecialchars($schedule['teacher_name']); ?></td>
                                        <td><a href="schedules.php" class="btn">View</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No schedules available for your department and year.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

              
                <div class="flex-item assignments">
                    <h2>Assignments</h2>
                    <ul>
                        <?php if (count($assignments) > 0): ?>
                            <?php foreach ($assignments as $assignment): ?>
                                <li>
                                    <strong><?php echo htmlspecialchars($assignment['title']); ?></strong> - Due: <?php echo htmlspecialchars($assignment['due_date']); ?>
                                    <a href="student_assignments.php" class="btn">View</a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li>No assignments available for your department and year.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

       
            <div class="flex-item">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    

  <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                events: [
                    <?php foreach ($assignments as $assignment): ?>
                    {
                        title: '<?php echo addslashes($assignment['title']); ?>',
                        start: '<?php echo $assignment['due_date']; ?>',
                    },
                    <?php endforeach; ?>
                ]
            });
            calendar.render();
        });
    </script>
   <script>
var ctx = document.getElementById('myChart').getContext('2d');
var gradient = ctx.createLinearGradient(0, 0, 0, 400);
gradient.addColorStop(0, 'rgba(148, 0, 211, 0.7)');
gradient.addColorStop(1, 'rgba(75, 0, 130, 0.2)');

var gradient2 = ctx.createLinearGradient(0, 0, 0, 400);
gradient2.addColorStop(0, 'rgba(0, 255, 0, 0.7)');
gradient2.addColorStop(1, 'rgba(0, 255, 0, 0.2)');

var myChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Total Assignments', 'Submitted Assignments'],
        datasets: [
            {
                label: 'Total Assignments',
                data: [0, <?php echo $totalAssignments; ?>],
                backgroundColor: gradient,
                borderColor: 'rgba(148, 0, 211, 1)',
                borderWidth: 4,
                pointBackgroundColor: '#4b0082',
                pointBorderColor: '#ffffff',
                pointRadius: 6,
                pointHoverBackgroundColor: '#ffffff',
                pointHoverBorderColor: '#4b0082',
                fill: true,
                tension: 0.4
            },
            {
                label: 'Submitted Assignments',
                data: [0, <?php echo $submittedAssignments; ?>],
                backgroundColor: gradient2,
                borderColor: 'rgba(0, 255, 0, 1)',
                borderWidth: 4,
                pointBackgroundColor: '#32cd32',
                pointBorderColor: '#ffffff',
                pointRadius: 6,
                pointHoverBackgroundColor: '#ffffff',
                pointHoverBorderColor: '#32cd32',
                fill: true,
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: true,
                labels: {
                    color: '#eaeaea',
                    font: {
                        size: 14
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.7)',
                titleColor: '#eaeaea',
                bodyColor: '#eaeaea'
            }
        },
        scales: {
            x: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.3)',
                    borderDash: [5, 5],
                    drawBorder: false,
                    drawOnChartArea: true,
                    drawTicks: true,
                },
                ticks: {
                    color: '#eaeaea',
                    font: {
                        size: 14
                    }
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(255, 255, 255, 0.3)',
                    borderDash: [5, 5],
                },
                ticks: {
                    color: '#eaeaea',
                    font: {
                        size: 14
                    }
                }
            }
        }
    }
});
</script>


    <!-- JavaScript for Sidebar Toggle -->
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
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('attendanceChart').getContext('2d');

const attendanceChart = new Chart(ctx, {
    type: 'bar', // Set to bar chart
    data: {
        labels: ['Classes Attended', 'Classes Missed'], // Labels for the bars
        datasets: [{
            label: 'Attendance',
            data: [classesAttended, classesMissed], // Dynamic data from PHP
            backgroundColor: [
                'rgba(128, 0, 128, 0.7)', // Purple for attended
                'rgba(238, 130, 238, 0.7)' // Light Purple for missed
            ], // Bar colors
            borderColor: [
                'rgba(128, 0, 128, 1)', // Purple for attended
                'rgba(238, 130, 238, 1)' // Light Purple for missed
            ],
            borderWidth: 2,
            borderRadius: 15, // Rounded corners for the bars
            barThickness: 40, // Adjust the thickness of the bars
            hoverBackgroundColor: [
                'rgba(128, 0, 128, 1)', // Purple for hover effect on attended
                'rgba(238, 130, 238, 1)' // Light Purple for hover effect on missed
            ],
            hoverBorderColor: [
                'rgba(128, 0, 128, 1)', // Purple border on hover for attended
                'rgba(238, 130, 238, 1)' // Light Purple border on hover for missed
            ],
            hoverBorderWidth: 3, // Thicker border on hover
            categoryPercentage: 0.5, // Adjusts the space between bars
            barPercentage: 0.5, // Adjusts the width of the bars
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: {
                ticks: {
                    color: '#fff', // White ticks
                },
                grid: {
                    color: 'rgba(255, 255, 255, 0.3)' // Subtle grid lines
                }
            },
            y: {
                ticks: {
                    color: '#fff', // White ticks
                },
                grid: {
                    color: 'rgba(255, 255, 255, 0.3)' // Subtle grid lines
                }
            }
        },
        plugins: {
            legend: {
                labels: {
                    color: '#fff' // White legend labels
                }
            }
        }
    }
});
});
  
    
    </script>
</body>
</html>
