<?php
session_start();

if (!isset($_SESSION['email']) || !isset($_SESSION['department']) || !isset($_SESSION['year'])) {
    header("Location: loggin_in.php"); 
    exit();
}

$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "class_connect"; 

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");
    exit();
}

$conn = new mysqli($servername, $username, $password, $dbname);
$email = $_SESSION['email'];  // Replaced 'username' with 'email'

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (empty($email)) {
    echo "Email is empty or not set.";
    exit();
}

$stmt = $conn->prepare("SELECT name, department FROM admins WHERE email = ?");  // Changed 'username' to 'email'
if ($stmt === false) {
    echo "Error preparing statement: " . $conn->error;
    exit();
}

$stmt->bind_param("s", $email);  // Bound 'email' instead of 'username'

if (!$stmt->execute()) {
    echo "Error executing query: " . $stmt->error;
    exit();
}

$stmt->bind_result($name, $department);

if (!$stmt->fetch()) {
    echo "No admin found with the email: " . $email;
    exit();
}

$stmt->close();

$department = $_SESSION['department'];

$stmt = $conn->prepare("SELECT COUNT(*) as total_students FROM students WHERE department = ?");
$stmt->bind_param("s", $department);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_students = $row['total_students'];

$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total_teachers FROM teachers WHERE department = ?");
$stmt->bind_param("s", $department);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_teachers = $row['total_teachers'];

$query = "
    SELECT 
        CAST(SUBSTRING(course_code, REGEXP_INSTR(course_code, '[0-9]'), 1) AS UNSIGNED) AS course_year,  
        COUNT(*) AS total_courses
    FROM 
        BBA_courses
    WHERE 
        REGEXP_LIKE(course_code, '^[A-Za-z]+([0-9]+)')  -- Ensure course_code starts with letters followed by numbers
    GROUP BY 
        course_year
    HAVING
        course_year IN (1, 2, 3, 4)  -- Only consider courses for Year 1 to Year 4
    ORDER BY 
        course_year;
";

$result = $conn->query($query);

// Initialize course counts array for Year 1 to Year 4
$courseCounts = [0, 0, 0, 0];

// Fetch the results and store them in the array
while ($row = $result->fetch_assoc()) {
    $course_year = $row['course_year'];
    $total_courses = $row['total_courses'];

    // Ensure that the course year is between 1 and 4
    if ($course_year >= 1 && $course_year <= 4) {
        $courseCounts[$course_year - 1] = $total_courses;
    }
}

// Ensure that if any year has no courses, it's counted as 0
foreach ($courseCounts as $index => $count) {
    if (!isset($courseCounts[$index])) {
        $courseCounts[$index] = 0;
    }
}

// Now $courseCounts contains the total count of courses for Year 1, Year 2, Year 3, and Year 4

// Assuming $department is the value passed for the specific department

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php"); 
    exit();
}

// Return the student counts as a JSON-encoded array
// Get the department from the admin's session or login details
$adminDepartment = $_SESSION['department'];  // Assuming the admin department is stored in session

// Prepare the SQL query to count students by year in the department
$stmt = $conn->prepare("SELECT year, COUNT(*) AS total_students FROM students WHERE department = ? GROUP BY year");
$stmt->bind_param("s", $adminDepartment);
$stmt->execute();
$stmt->bind_result($year, $total_students);

// Initialize an array to hold the counts for each year
$studentCounts = [0, 0, 0, 0];  // To store count for Year 1, Year 2, Year 3, Year 4

// Loop through the result and populate the student counts for each year
while ($stmt->fetch()) {
    // Since years are 1-based (Year 1, Year 2, Year 3, Year 4), subtract 1 to use as index (0 to 3)
    $studentCounts[$year - 1] = $total_students;
}

$stmt->close();
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Admin Dashboard</title>
    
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
        
            .sidebar::-webkit-scrollbar-thumb {
    background-color: black;       
    border-radius: 4px;            
}


        .dashboard {
            display: flex;
            flex: 1;
            overflow: hidden;
        }
        .sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
            border-radius:10px;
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

        .sidebar h2 {
            font-size: 24px;
            margin: 0 0 20px;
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
            padding: 10px;
            transition: background 0.3s;
            display: block;
        }

        .sidebar ul li a:hover {
            background-color: rgba(148, 0, 211, 0.2);
            border-radius: 8px;
        }

        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .main-content h2{
            font-size:25px;
            color:#4b0082;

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
        .card {
            background-color: rgba(0, 0, 0, 0.8);
            border-radius: 8px;
            padding: 20px;
            
            box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);
        }
        .card:hover {
        box-shadow: 0 8px 40px rgba(255, 255, 255, 0.6); 
    }

        .chart {
            height: 250px;
            margin-top: 20px;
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

    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

</head>
<body>
<div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <div class="dashboard">
        <aside class="sidebar">
        <div id="sidebar">
        
  
            
        <div class="user-account" style="text-align: center; margin-bottom: 20px;">
                <img src="https://www.w3schools.com/w3images/avatar2.png" alt="Profile Picture" style="width: 80px; border-radius: 50%;">
                <h4><?php echo htmlspecialchars($name); ?></h4>
                <p><?php echo htmlspecialchars($department); ?> Admin</p>
            </div>
            <ul>
    <li><a href="<?php echo "{$department}_admin_dashboard.php"; ?>" class="<?php echo isActive("{$department}_admin_dashboard.php"); ?>"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="registration_students.php" class="<?php echo isActive('registration_students.php'); ?>"><i class="fas fa-user-graduate"></i> Student Management</a></li>
    <li><a href="<?php echo "{$department}_course_management.php"; ?>" class="<?php echo isActive("{$department}_course_management.php"); ?>"><i class="fas fa-book"></i> Course Management</a></li>
    <li><a href="admin_announcements.php" class="<?php echo isActive('admin_announcements.php'); ?>"><i class="fas fa-bullhorn"></i> Announcements</a></li>
    <li><a href="registration_teachers.php" class="<?php echo isActive('registration_teachers.php'); ?>"><i class="fas fa-chalkboard-teacher"></i> Teacher Management</a></li>
    <li><a href="<?php echo "{$department}_update_timetable.php"; ?>" class="<?php echo isActive("{$department}_update_timetable.php"); ?>"><i class="fas fa-calendar-alt"></i> Update Class Timetable</a></li>
    <li><a href="<?php echo "{$department}_update_exam_timetable.php"; ?>" class="<?php echo isActive("{$department}_update_exam_timetable.php"); ?>"><i class="fas fa-calendar-alt"></i> Update Exam Timetable</a></li>
    <li><a href="admin_data.php" class="<?php echo isActive('admin_data.php'); ?>"><i class="fas fa-user-graduate"></i> Profile Settings</a></li>
    <li><a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
</ul>

           
    </div>
        </aside>

        <div class="main-content">
      <section id="class-connect" class="card">
                <h2>Class Connect</h2>
                <p>Welcome <?php echo htmlspecialchars($name);?> to the Class Connect Admin portal.</p>
                <div class="chart">
                    <h3>Class Attendance</h3>
                    <canvas id="classAttendanceChart"></canvas>
                </div>
            </section>

    
            <section id="student-management" class="card">
                <h2>Student Management</h2>
                <p>Total Students: <?php echo isset($total_students) ? $total_students : 'Not Set'; ?></p>
              
                <div class="chart">
                    <h3>Student Distribution</h3>
                    <canvas id="studentDistributionChart" style="height: 100px;"></canvas>
                </div>
            </section>

            
            <section id="course-management" class="card">
                <h2>Course Management</h2>
           
             
                <div class="chart">
                    <h3>Course Enrollment</h3>
                    <canvas id="courseEnrollmentChart"></canvas>
                </div>
           </section>
<section id="announcements" class="card">
    <h2>Announcements</h2>
    <?php
    // Ensure the department is set dynamically
    $department = isset($_SESSION['department']) ? $_SESSION['department'] : '';

    // Debug: Check department value
    // echo "Current department: " . htmlspecialchars($department);

    if (!empty($department)) {
        // Prepare the query to fetch announcements for the specific department
        $stmt = $conn->prepare("SELECT announcement_id, title, content, date_posted 
                                FROM announcements 
                                WHERE department = ? 
                                ORDER BY date_posted DESC");

        // Bind the department parameter
        $stmt->bind_param("s", $department);

        // Execute the query
        $stmt->execute();

        // Fetch results
        $result = $stmt->get_result();

        // Check if there are results
        if ($result->num_rows > 0): ?>
            <ul>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <li>
                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p><?php echo htmlspecialchars($row['content']); ?></p>
                        <small><?php echo date('F j, Y, g:i a', strtotime($row['date_posted'])); ?></small>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p>No announcements for the <?php echo htmlspecialchars($department); ?> department.</p>
        <?php endif;

        // Close the statement
        $stmt->close();
    } else {
        echo "<p>Department is not set. Unable to display announcements.</p>";
    }
    ?>
</section>

        
            <section id="teachers" class="card">
                <h2>Teachers</h2>
                <p>Total Teachers: <?php echo $total_teachers; ?></p>
              
                <div class="chart">
                    <h3>Total Teachers Over Time</h3>
                    <canvas id="teachersActivityChart"></canvas>
                </div>
            </section>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   document.addEventListener("DOMContentLoaded", function() {
// Pass the total_students PHP variable to JavaScript

var totalStudents = <?php echo $total_students; ?>;

// Create a bar chart for student distribution
var ctxStudent = document.getElementById('studentDistributionChart').getContext('2d');

new Chart(ctxStudent, {
    type: 'bar', // Bar chart to display total students
    data: {
        labels: ['<?php echo $_SESSION["department"]; ?> Department'], // Single label for the bar
        datasets: [{
            label: 'Total Students',
            data: [totalStudents], // Single data point for the total students
            backgroundColor: 'rgba(34, 193, 195, 0.8)', // Bar color
            borderColor: 'rgba(255, 255, 255, 0.3)', // Bar border color
            borderWidth: 2, // Border width for the bar
            hoverBackgroundColor: 'rgba(255, 99, 132, 0.9)', // Bar color on hover
            hoverBorderColor: 'rgba(255, 255, 255, 0.8)', // Border color on hover
            hoverBorderWidth: 4, // Border width on hover
            barThickness: 30, // Bar thickness
            maxBarThickness: 35, // Maximum bar thickness
            borderRadius: 10 // Rounded corners for bars
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false, // Adjust chart dimensions
        scales: {
            y: {
                beginAtZero: true, // Start y-axis from zero
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)' // Y-axis grid line color
                },
                ticks: {
                    color: '#fff', // Y-axis tick color
                    font: { size: 14 } // Font size for ticks
                }
            },
            x: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)' // X-axis grid line color
                },
                ticks: {
                    color: '#fff', // X-axis tick color
                    font: { size: 14 } // Font size for ticks
                }
            }
        },
        plugins: {
            legend: {
                display: true, // Show legend
                position: 'top', // Position legend at the top
                labels: {
                    color: '#fff', // Legend text color
                    font: { size: 16, weight: 'bold' } // Legend font style
                }
            },
            tooltip: {
                enabled: true,
                backgroundColor: 'rgba(0, 0, 0, 0.7)', // Tooltip background color
                titleColor: '#fff', // Tooltip title text color
                bodyColor: '#fff', // Tooltip body text color
                borderColor: 'rgba(255, 99, 132, 1)', // Tooltip border color
                borderWidth: 2, // Tooltip border width
                caretSize: 8, // Tooltip caret size
                cornerRadius: 6, // Tooltip corner radius
                padding: 15 // Tooltip padding
            }
        }
    }
});


    // Pass the PHP array to JavaScript directly
    var studentCounts = <?php echo json_encode($studentCounts); ?>;
// Create a line chart for class attendance (student counts)
var ctxAttendance = document.getElementById('classAttendanceChart').getContext('2d');
new Chart(ctxAttendance, {
    type: 'line',
    data: {
        labels: ['Year 1', 'Year 2', 'Year 3', 'Year 4'],
        datasets: [{
            label: 'Student Count',
            data: studentCounts,  // Use the PHP array data directly in JavaScript
            backgroundColor: function (context) {
                var chart = context.chart;
                var datasetIndex = context.datasetIndex;
                var index = context.dataIndex;
                var value = context.dataset.data[index];

                // Create a gradient for each data point using indigo shades (#4b0082)
                var gradient = chart.ctx.createLinearGradient(0, 0, 0, 400);
                gradient.addColorStop(0, 'rgba(148, 0, 211, 0.7)'); // Start color (indigo)
        gradient.addColorStop(1, 'rgba(75, 0, 130, 0.2)');   // Bottom color (indigo with more transparency)
        // End color (lighter indigo)

                return gradient;
            },
            borderColor: 'rgba(148, 0, 211, 1)', // Indigo border for the line
            borderWidth: 2,
            pointBackgroundColor: '#4b0082',  // Indigo for points
            pointBorderColor: '#ffffff',      // White outline for points
            pointHoverBackgroundColor: '#ffffff', // White on hover
            pointHoverBorderColor: '#4b0082',     // Indigo border on hover
            fill: true, // Enable filling under the line
            tension: 0.4, // Smooth the line curve
            hoverBackgroundColor: '#4b0082',  // Indigo color on hover
            hoverBorderColor: '#ffffff',  // White border on hover
            hoverBorderWidth: 4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)',  // Subtle grid lines for readability
                    borderColor: 'rgba(255, 255, 255, 0.2)'  // Subtle grid border
                },
                ticks: {
                    color: '#eaeaea',  // Light color for y-axis labels
                    font: { size: 14 }
                }
            },
            x: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)',  // Subtle grid lines for x-axis
                },
                ticks: {
                    color: '#eaeaea',  // Light color for x-axis labels
                    font: { size: 14 }
                }
            }
        },
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    color: '#fff',  // White text for the legend
                    font: { size: 16, weight: 'bold' }
                }
            },
            tooltip: {
                enabled: true,
                backgroundColor: 'rgba(0, 0, 0, 0.7)',  // Dark background for tooltips
                titleColor: '#fff',  // White title in tooltip
                bodyColor: '#fff',  // White body text in tooltip
                borderColor: '#4b0082',  // Border color matching the line (indigo)
                borderWidth: 2,
                caretSize: 8,  // Larger caret for better visibility
                cornerRadius: 6,  // Rounded corners for the tooltip
                padding: 15  // Increased padding inside the tooltip
            }
        }
    }
});// Ensure PHP data is correctly passed to JavaScript
var courseCounts = <?php echo json_encode($courseCounts); ?>;

// Create a line chart for course enrollment by year
var ctxCourse = document.getElementById('courseEnrollmentChart').getContext('2d');
new Chart(ctxCourse, {
    type: 'line',  // Line chart for course enrollment
    data: {
        labels: ['Year 1', 'Year 2', 'Year 3', 'Year 4'],  // Labels for years
        datasets: [{
            label: 'Total Courses',
            data: courseCounts,  // PHP array passed here as chart data
            borderColor: '#36D1DC',  // Line color
            backgroundColor: 'rgba(54, 209, 220, 0.2)',  // Line background fill color
            borderWidth: 2,
            fill: true,  // Fill area under the line
            tension: 0.4  // Smooth line
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,  // Ensure y-axis starts from zero
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)',  // Subtle grid line color (light white)
                },
                ticks: {
                    color: '#fff',  // White tick color for y-axis
                    font: {
                        size: 13,
                        weight: 'bold'
                    }
                }
            },
            x: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)',  // Subtle grid line color (light white)
                },
                ticks: {
                    color: '#fff',  // White tick color for x-axis
                    font: {
                        size: 13,
                        weight: 'bold'
                    }
                }
            }
        },
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    color: '#fff',  // White color for legend labels
                    font: {
                        size: 16,
                        weight: 'bold'
                    }
                }
            },
            tooltip: {
                enabled: true,
                backgroundColor: 'rgba(0, 0, 0, 0.7)',  // Tooltip background color
                titleColor: '#fff',  // Tooltip title color
                bodyColor: '#fff',  // Tooltip body text color
                borderColor: '#36D1DC',  // Tooltip border color
                borderWidth: 2,
                caretSize: 8,  // Caret size (small triangle)
                cornerRadius: 6,  // Rounded corners for tooltip
                padding: 15  // Padding inside tooltip
            }
        }
    }
});


});
var totalTeachers = <?php echo $total_teachers; ?>;

var ctxTeachers = document.getElementById('teachersActivityChart').getContext('2d');
new Chart(ctxTeachers, {
    type: 'bar',
    data: {
        labels: ['<?php echo $_SESSION["department"]; ?> Department'],
        datasets: [{
            label: 'Total Teachers',
            data: [totalTeachers],
            backgroundColor: 'rgba(33, 150, 243, 0.8)',
            borderColor: 'rgba(255, 255, 255, 0.3)',
            borderWidth: 2,
            hoverBackgroundColor: 'rgba(33, 150, 243, 1)',
            hoverBorderColor: 'rgba(255, 255, 255, 0.8)',
            hoverBorderWidth: 4,
            barThickness: 30,
            maxBarThickness: 35,
            borderRadius: 10,
            hoverRadius: 12
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(255, 255, 255, 0.2)' },
                ticks: { color: '#fff', font: { size: 14 } }
            },
            x: {
                grid: { color: 'rgba(255, 255, 255, 0.2)' },
                ticks: { color: '#fff', font: { size: 14 } }
            }
        },
        plugins: {
            legend: { display: true, position: 'top', labels: { color: '#fff', font: { size: 16, weight: 'bold' } } },
            tooltip: {
                enabled: true,
                backgroundColor: 'rgba(0, 0, 0, 0.7)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(33, 150, 243, 1)',
                borderWidth: 2,
                caretSize: 8,
                cornerRadius: 6,
                padding: 15
            }
        }
    }
});


</script>


    
      
    <script>
        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const body = document.querySelector('body');

            // Toggle 'open' class on the sidebar and 'sidebar-open' class on body
            sidebar.classList.toggle('open');
            body.classList.toggle('sidebar-open');
        }
    </script>


</body>
</html>
