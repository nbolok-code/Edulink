<?php
session_start();

if (!isset($_SESSION['email'])) {
    die("Access denied. Please log in first.");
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

// Default values for selected year and department
$selected_year = $_SESSION['selected_year'] ?? '1';
$department = $_SESSION['department'] ?? 'ICT';
if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseName = $_POST['course_name'];
    $email = $_SESSION['email']; // Use email instead of username
    $year = $_POST['year']; // Get the year from the form
    $file = $_FILES['course_outline'];
    $targetDir = "uploads/course_outlines/";
    $targetFile = $targetDir . basename($file["name"]);

    // Create directory if it doesn't exist
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    if ($fileType !== "pdf") {
        echo "<script>alert('Only PDF files are allowed.');</script>";
    } else {
        if (move_uploaded_file($file["tmp_name"], $targetFile)) {
            if (isset($_POST['outline_id']) && !empty($_POST['outline_id'])) {
                $outlineId = $_POST['outline_id'];
                $stmt = $conn->prepare(
                    "UPDATE course_outlines 
                     SET course_name = ?, file_path = ?, year = ? 
                     WHERE id = ? AND email = ?"
                );
                $stmt->bind_param("ssiss", $courseName, $targetFile, $year, $outlineId, $email);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO course_outlines (course_name, file_path, email, year) 
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("ssss", $courseName, $targetFile, $email, $year);
            }

            if ($stmt->execute()) {
                echo "<script>alert('Course outline saved successfully.');</script>";
            } else {
                echo "<script>alert('Error saving course outline to the database.');</script>";
            }
            $stmt->close();
        } else {
            echo "<script>alert('Error uploading file.');</script>";
        }
    }
}
// Function to set active class for menu items
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

// Handle delete request
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $outlineId = $_GET['delete'];
    $email = $_SESSION['email'];  // Use email instead of username

    $stmt = $conn->prepare("DELETE FROM course_outlines WHERE id = ? AND uploaded_by = ?");
    $stmt->bind_param("is", $outlineId, $email);

    if ($stmt->execute()) {
        echo "<script>alert('Course outline deleted successfully.');</script>";
    } else {
        echo "<script>alert('Error deleting course outline.');</script>";
    }
    $stmt->close();
}

// Fetch course outlines uploaded by the logged-in user
$email = $_SESSION['email'];  // Use email instead of username
$result = $conn->prepare("SELECT id, course_name, file_path, uploaded_at FROM course_outlines WHERE uploaded_by = ? ORDER BY uploaded_at DESC");
$result->bind_param("s", $email);
$result->execute();
$outlines = $result->get_result();

$email = $_SESSION['email'];  // Use email instead of username

// Fetch the teacher's department
$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE email = ?");  // Query uses email instead of username
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);
if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}

$stmt->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Course Outlines</title>
     <!-- External Styles and Fonts -->
     <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css" rel="stylesheet">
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
        .container {
         background-color: rgba(0, 0, 0, 0.8);
        max-width: 900px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
    border-radius: 10px;
    width: 100%;               /* Ensure the container takes up full width up to max-width */
        }
        h1, h2 {
            text-align: center;
        }
        form {
    margin-bottom: 30px;
    border: 2px solid black; /* Adjust the color and thickness as needed */
    padding: 20px; /* Add padding inside the form to prevent text from touching the border */
    border-radius: 8px; /* Optional: Adds rounded corners */
    background-color: rgba(0, 0, 0, 0.8);
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
}

        label {
            display: block;
            margin: 10px 0 5px;
        }
        input{
            background-color: #0d1117; 
            border: 1px solid #6f42c1; 
            color:white;
            border-color: #4b0082;
            
        }
        input, button, select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            
            border-radius: 5px;
        }
        button {
            background-color: #4b0082;
            color: #fff;
            cursor: pointer;
        }
        button:hover {
            background-color: #4b0082;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: rgba(0, 0, 0, 0.8); 
            color: white;
        }
        table, th, td {
            border: 1px solid #ccc;
        }
        th, td {
            padding: 10px;
            text-align: center;
        }
        th {
            background-color:#4b0082;
        }
        a {
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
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

    <div class="container">
        <h1>Manage Course Outlines</h1>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="outline_id" id="outline_id">
            <label for="course_name">Course Name:</label>
            <input type="text" name="course_name" id="course_name" required>
            <label for="course_outline">Select PDF File:</label>
            <input type="file" name="course_outline" id="course_outline" accept=".pdf" required>
            <button type="submit">Save</button>
        </form>

        <h2>Your Uploaded Course Outlines</h2>
        <table>
            <thead>
                <tr>
                    <th>Course Name</th>
                    <th>Download</th>
                    <th>Uploaded At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($outlines->num_rows > 0): ?>
                    <?php while ($row = $outlines->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                            <td><a href="<?php echo htmlspecialchars($row['file_path']); ?>" target="_blank">Download</a></td>
                            <td><?php echo htmlspecialchars($row['uploaded_at']); ?></td>
                            <td>
                                <a href="javascript:void(0);" onclick="editOutline(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['course_name']); ?>')">Edit</a> |
                                <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this outline?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No course outlines available.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function editOutline(id, courseName) {
            document.getElementById('outline_id').value = id;
            document.getElementById('course_name').value = courseName;
            document.getElementById('course_outline').required = false;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>
</body>
</html>
