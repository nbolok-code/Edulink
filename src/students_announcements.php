<?php
session_start();

// Database connection details
$servername = "localhost"; 
$dbusername = "root"; 
$dbpassword = ""; 
$dbname = "class_connect"; 

// Create connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Logout functionality
if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}

// Ensure a valid department variable is set from session or default to 'General'
$department = $_SESSION['department'] ?? 'General';

// Fetch announcements for the department
$sql = "SELECT title, content, date_posted FROM announcements WHERE department = ? ORDER BY date_posted DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $department);
$stmt->execute();
$result = $stmt->get_result();

// Fetch user details using email
$email = $_SESSION['email'];
$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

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
    <title>Announcements - Class Connect</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Basic styling */
        body {
            font-family: 'Rubik', sans-serif;
            background: black;
            margin: 0;
            padding: 0;
            color: #eaeaea;
            display: flex;
            flex-direction: column;
            height: 100vh;


        }
        .announcements-container {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: flex-start; /* Align content to the top */
        padding: 20px;
        overflow-y: auto;
        min-height: 100vh; /* Ensure it fills the viewport */
        background:black;
   
}

.card {
    width: 90%; /* Adaptive width for smaller screens */
    max-width: 900px;
    background-color: rgba(0, 0, 0, 0.8); /* Darker background for contrast */
    border-radius: 15px; /* Smooth, more noticeable rounded edges */
    padding: 25px;
    box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);/* Deeper shadow for depth */
    margin: 0 auto;
    color: white; /* Light text for readability */
}

h2 {
    text-align: center;
    color: white; /* Elegant accent color */
    border-bottom: 3px solid #4b0082 ; /* Thicker and richer border */
    padding-bottom: 15px;
    margin-bottom: 25px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; /* Professional font */
}

.announcement-item {
    margin-bottom: 25px; /* Increased spacing for better separation */
    border-bottom: 1px solid white; 
    padding-bottom: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease; /* Smooth hover effect */
}

.announcement-item:hover {
    transform: translateY(-5px); /* Lift effect on hover */
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.4); /* Highlight hover with shadow */
}

.announcement-item:last-child {
    border-bottom: none;
}

.announcement-item h3 {
    margin: 0;
    color: #4b0082; /* Vibrant headline color */
    font-size: 1.4em;
    font-weight: bold;
}

.announcement-item small {
    display: block;
    color: #cfcfcf; /* Softer text color */
    font-size: 0.85em;
    margin-bottom: 15px;
}

.announcement-item p {
    font-size: 1em;
    line-height: 1.6;
    color: #e0e0e0; /* Neutral text color */
    margin-top: 10px;
    font-family: 'Arial', sans-serif; /* Clean and simple font */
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
            border-bottom: 2px solid white;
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
        
/* Media Query for Smaller Screens */
@media (max-width: 768px) {
    /* Sidebar adjustments */
    .sidebar {
        position: fixed;
        left: -320px;       
        top: 0;
        height: 100%;
        z-index: 15;
        transform: translateX(0);
        overflow-y: auto;
        max-height: 100vh;
    }

    .sidebar.open {
        transform: translateX(320px);
        overflow-y: auto;       
    }

    .toggle-btn {
        display: block;       
    }

    /* Adjust main content padding and left margin for sidebar */
    .main-content {
        padding: 20px;
        margin-left: 0;       
    }

    body.sidebar-open {
        overflow-y: auto;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background-color: black;       
        border-radius: 4px;            
    }

  
    .announcements-container {
        padding: 10px; 
    }

    .card {
        width: 100%; 
        padding: 30px; 
        margin: 0; 
        position: absolute; 
        left: 0;
        top: 10%;
        box-sizing: border-box;
    }

    h2 {
        font-size: 2rem;
    }

    .announcement-item h3 {
        font-size: 1.5rem; 
    }

    .announcement-item p {
        font-size: 1.2rem; 
    }

    .announcement-item small {
        font-size: 1rem; 
    }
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
            .container {
    width: calc(100% - 40px); 
    max-width: 800px;
    margin: 20px auto; 
    background-color: rgba(0, 0, 0, 0.8);
    border-radius: 8px;
    padding: 20px;
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
    color: white;
    overflow: hidden;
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
        <div class="announcements-container">
    <div class="card">
        <h2>Announcements</h2>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="announcement-item">
                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                    <small>
                        <?php echo date('F j, Y, g:i a', strtotime($row['date_posted'])); ?>
                    </small>
                    <p><?php echo nl2br(htmlspecialchars($row['content'])); ?></p> <!-- nl2br for line breaks -->
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No announcements available for your department.</p>
        <?php endif; ?>
    </div>
</div>


</body>
</html>

<?php
$conn->close();
?>
