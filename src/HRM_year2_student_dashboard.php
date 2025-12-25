<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['username']) || !isset($_SESSION['department']) || !isset($_SESSION['year'])) {
    header("Location: loggin_in.php"); // Redirect to login if not logged in
    exit();
}

// Handle logout request
if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php"); // Redirect to login after logout
    exit();
}

// Database connection parameters
$host = 'localhost';
$db = 'class_connect'; // Your database name
$user = 'root'; // Your database username
$pass = ''; // Your database password

// Create a database connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php"); // Redirect to login after logout
    exit();
} 

// Get username from session
$username = $_SESSION['username'];

// Prepare and bind for user details
$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

// F// Fetch class schedules specific to the "ICT" department and "Year 1"
$schedules_query = "SELECT * FROM class_schedules WHERE department = 'ICT' AND year = 1";
$stmt = $conn->prepare($schedules_query);
$stmt->execute();
$schedules_result = $stmt->get_result();
$schedules = $schedules_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch assignments specific to the user's department and year
$assignments_query = "SELECT * FROM assignments WHERE  year = ?";
$stmt = $conn->prepare($assignments_query);
$stmt->bind_param("i",  $year);
$stmt->execute();
$assignments_result = $stmt->get_result();
$assignments = $assignments_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch courses (assuming you have a `courses` table)
$courses_query = "SELECT * FROM courses"; // Adjust the query as needed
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
        /* Basic Styling */
        body {
            font-family: 'Rubik', sans-serif;
            background: black;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            color: #eaeaea; /* Light color for text */
        }

        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden; /* Prevent overflow */
        }


.sidebar::-webkit-scrollbar-thumb {
    background-color: black; /* Color of the scrollbar thumb */
    border-radius: 4px;      /* Round the corners of the scrollbar thumb */
}

        /* Sidebar Styling */
        .sidebar {
            background-color: rgba(0, 0, 0, 0.8); /* Darker sidebar with transparency */
            color: #eaeaea;
            width: 250px;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3); /* Light shadow for visibility */
            transition: transform 0.3s ease, box-shadow 0.3s ease; /* Smooth transition for toggling */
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
                overflow-y:auto;
                max-height:100vh;
            }

            .sidebar.open {
                transform: translateX(320px);
                overflow-y:auto; /* Slide sidebar into view */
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
                overflow-y:auto;
            }
            
.sidebar::-webkit-scrollbar-thumb {
    background-color: black; /* Color of the scrollbar thumb */
    border-radius: 4px;      /* Round the corners of the scrollbar thumb */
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
            transition: box-shadow 0.3s; /* Smooth transition for shadow */
        }

        .flex-item:hover {
            box-shadow: 0 4px 20px rgba(255, 255, 255, 0.6); /* Stronger shadow on hover */
        }

        .flex-item h2 {
            margin-top: 0;
            border-bottom: 2px solid #4b0082; /* Purple border for titles */
            padding-bottom: 10px;
            color: #8a2be2;
        }

        .timetable table {
            width: 100%;
            border-collapse: collapse;
            background: transparent; /* Make table background transparent */
            animation: fadeIn 1s ease;
        }

        .timetable th,
        .timetable td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .timetable th {
            background-color: rgba(75, 0, 130, 0.8); /* Dark purple header for the table */
            color: #eaeaea;
        }

        .timetable tr:nth-child(even) {
            background-color: rgba(42, 42, 42, 0.8);
        }

        .timetable tr:hover {
            background-color: rgba(75, 0, 130, 0.2); /* Change background on hover */
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .attendance-chart-section {
         background-color: rgba(0, 0, 0, 0.8); /* Dark background for chart section */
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
            background: #4b0082; /* Purple for course items */
            margin: 5px 0;
            border-radius: 5px;
            color: #eaeaea;
        }

        /* Calendar styles */
        #calendar {
            max-width: 100%;
            margin: 20px auto;
            background-color: rgba(0, 0, 0, 0.7); /* Dark calendar background with transparency */
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        /* Footer Styling */
      

        /* Graph styles */
        .chart {
            height: 200px; /* Reduced height for the graph */
            margin: 20px 0;
            flex: 1;
        }

        /* New styles for the flex container holding schedules and assignments */
        .schedules-assignments {
            display: flex;
            gap: 20px;
            flex-wrap: wrap; /* Allow wrapping */
        }

        /* Keyframe animation for fade-in effect */
        @keyframes fadeIn {
            from { 
                opacity: 0; /* Start completely invisible */
                transform: translateY(20px); 
            }
            to { 
                opacity: 1; /* End fully visible */
                transform: translateY(0); 
            }
        }

        /* Apply the fade-in animation to the h1 inside the card */
        .card h1 {
            animation: fadeIn 1.5s ease-out;
        }

        /* Button Styling */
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
        background-color: #1a1a1a; /* Dark chart container */
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
    }
        .attendance-chart-section h2 {
         font-size: 1.8rem;
         color: #8a2be2; /* Purple color for the title */
         margin-bottom: 20px;
}
        *::-webkit-scrollbar {
        width: 10px; /* Width of the scrollbar */
        }
        *::-webkit-scrollbar-track {
        background: #333; /* Background color of the scrollbar track */
        border-radius: 5px;
        }

        
        *::-webkit-scrollbar-thumb {
        background-color: white; /* Color of the scrollbar thumb */
        border-radius: 5px;
        border: 2px solid #333; /* Adds padding around the thumb */
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color: white; /* Color of the thumb on hover */
        }




    </style>

</head>
<body>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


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
        <li><a href="ict_year1_student_dashboard.php" class="<?php echo isActive('ict_year1_student_dashboard.php'); ?>"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="ict_year1_student_courses.php" class="<?php echo isActive('ict_year1_student_courses.php'); ?>"><i class="fas fa-book"></i> Courses</a></li>
            <li><a href="_timetable.php" class="<?php echo isActive('timetable.php'); ?>"><i class="fas fa-calendar-alt"></i> Class Timetable</a></li>
            <li><a href="BBA_exam_timetable.php" class="<?php echo isActive('BBA_exam_timetable.php'); ?>"><i class="fas fa-calendar-alt"></i> Exam Timetable</a></li>
            <li><a href="schedules.php" class="<?php echo isActive('add_schedules.php'); ?>"><i class="fas fa-clock"></i> Class Schedules</a></li>
            <li><a href="submit_assignment.php" class="<?php echo isActive('student_assignments.php'); ?>"><i class="fas fa-tasks"></i> Assignments</a></li>
            <li><a href="profile_data.php" class="<?php echo isActive('profile_data.php'); ?>"><i class="fas fa-user"></i> Profile</a></li>
            <li>
  <a href="submit_assignment.php" class="<?php echo isActive('submit_assignment.php'); ?>">
    <i class="fas fa-envelope"></i> Submit Assignment
  </a>
</li>

            <li><a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Welcome Card -->
            <div class="card">
                <h1>Welcome, <?php echo htmlspecialchars($name);?> to the <?php echo htmlspecialchars($department);?> Year <?php echo htmlspecialchars($year);?></h1>
            </div> 

            <!-- Content Flex -->
            <div class="content-flex">
                <!-- Chart Section -->
                <div class="flex-item chart">
                    <canvas id="myChart"></canvas>
                </div>

                <!-- Courses Offered Section -->


<!-- Attendance Chart Section -->
<div class="flex-item attendance-chart-section">
    <h2>Student Attendance Chart</h2>
    <div class="chart-container">
        <canvas id="attendanceChart" class="chart"></canvas>
      

    </div>
</div>

            <!-- Schedules and Assignments -->
            <div class="schedules-assignments">
                <!-- Class Timetable -->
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

                <!-- Assignments Section -->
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

            <!-- Calendar Section -->
            <div class="flex-item">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    
  <!-- FullCalendar and Chart.js Scripts -->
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
    <!-- Chart.js Script -->
    <script>
        var ctx = document.getElementById('myChart').getContext('2d');
        var gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(148, 0, 211, 0.7)'); // Top color (purple with transparency)
        gradient.addColorStop(1, 'rgba(75, 0, 130, 0.2)');   // Bottom color (indigo with more transparency)
        
        var myChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['January', 'February', 'March', 'April', 'May', 'June', 'July'],
                datasets: [{
                    label: 'Assignments Over Time',
                    data: [12, 19, 3, 5, 2, 3, 7],
                    backgroundColor: gradient,
                    borderColor: 'rgba(148, 0, 211, 1)', // Purple border for line
                    pointBackgroundColor: '#4b0082',      // Indigo for points
                    pointBorderColor: '#ffffff',          // White outline for points
                    pointHoverBackgroundColor: '#ffffff', // White on hover
                    pointHoverBorderColor: '#4b0082',     // Indigo border on hover
                    fill: true, // Enable filling under the line
                    tension: 0.4 // Smooth the line curve
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: '#eaeaea' // Light text color for the legend
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.7)', // Dark background for tooltips
                        titleColor: '#eaeaea', // Light color for title in tooltip
                        bodyColor: '#eaeaea'   // Light color for body text in tooltip
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.2)' // Light grid lines for x-axis
                        },
                        ticks: {
                            color: '#eaeaea' // Light color for x-axis labels
                        }
                    },
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.2)' // Light grid lines for y-axis
                        },
                        ticks: {
                            color: '#eaeaea' // Light color for y-axis labels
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
            labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'], // Weeks or Classes
            datasets: [{
                label: 'Classes Attended',
                data: [3, 4, 2, 4], // Data: Number of classes attended by the student (example values)
                backgroundColor: 'rgba(0, 123, 255, 0.7)', // Blue for attended
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 2,
                barPercentage: 0.4, // Adjusts the width of the bars
                categoryPercentage: 0.5, // Adjusts the space between bars
            }, {
                label: 'Classes Missed',
                data: [1, 0, 2, 0], // Data: Number of classes missed (example values)
                backgroundColor: 'rgba(255, 99, 132, 0.7)', // Red for missed
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 2,
                barPercentage: 0.4,
                categoryPercentage: 0.5,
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
