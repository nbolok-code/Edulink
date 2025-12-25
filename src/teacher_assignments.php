<?php
session_start();

if (!isset($_SESSION['email'])) {  // Changed from 'username' to 'email'
    die("Access denied. Please log in first.");
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login_in.php");
    exit();
}

$selected_year = isset($_GET['year']) ? $_GET['year'] : '1'; // Default to '1' if not set

$host = 'localhost';
$db = 'class_connect';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

 // Default to '1' if not set
$selected_year = $_SESSION['selected_year'] ?? '1';  // Default to '1' if not set
$department = $_SESSION['department'] ?? 'ICT';  

$email = $_SESSION['email'];  // Changed from 'username' to 'email'

$stmt = $conn->prepare("SELECT id, name, department FROM teachers WHERE email = ?");  // Changed 'username' to 'email'
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($teacher_id, $name, $department);
if (!$stmt->fetch()) {
    echo "Error fetching teacher details.";
    exit();
}
$stmt->close();

$query = "SELECT DISTINCT year FROM assigned_classes WHERE teacher_id = ? AND department = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $teacher_id, $department);
$stmt->execute();
$result = $stmt->get_result();

$assigned_years = [];
while ($row = $result->fetch_assoc()) {
    $assigned_years[] = $row['year'];
}
$stmt->close();

$year = $assigned_years[0] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['title'], $_POST['description'], $_POST['due_date'], $_FILES['file_path'])) {
        $assignmentTitle = $_POST['title'];
        $description = $_POST['description'];
        $dueDate = $_POST['due_date'];
        $email = $_SESSION['email'];  // Changed from 'username' to 'email'
        $file = $_FILES['file_path'];
        $targetDir = "uploads/assignments/";
        $targetFile = $targetDir . basename($file["name"]);

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        if (($fileType !== "pdf" && $fileType !== "docx") || $file["size"] > 5000000) {
            echo "<script>alert('Invalid file. Only PDF/DOCX under 5MB are allowed.');</script>";
        } else {
            if (move_uploaded_file($file["tmp_name"], $targetFile)) {
                $stmt = $conn->prepare("INSERT INTO assignments (title, description, file_path, due_date, uploaded_by) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $assignmentTitle, $description, $targetFile, $dueDate, $email);  // Changed 'username' to 'email'

                if ($stmt->execute()) {
                    echo "<script>alert('Assignment uploaded successfully.');</script>";
                } else {
                    echo "<script>alert('Error saving assignment to the database.');</script>";
                }
                $stmt->close();
            } else {
                echo "<script>alert('Error uploading file.');</script>";
            }
        }
    } else {
        echo "<script>alert('Please fill all fields and upload a file.');</script>";
    }
}

$email = $_SESSION['email'];  // Changed from 'username' to 'email'
$query = "SELECT id, title, description, file_path, due_date, uploaded_at FROM assignments WHERE uploaded_by = ? ORDER BY uploaded_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);  // Changed 'username' to 'email'
$stmt->execute();
$assignments = $stmt->get_result();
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
    <title>Manage Assignments</title>
   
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
    padding:0;
    
    flex-direction: column;
    align-items: center;
    min-height: 100vh; 
    color: #eaeaea;
    overflow-y: auto; 
}
       
        .container {
    width:800px;
    margin-left:380px ;
    padding: 20px; 
    background-color: rgba(0, 0, 0, 0.8); 
    color: #fff; 
    border-radius: 10px; 
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); 
    border: 1px solid rgba(255, 255, 255, 0.2);
   
}
        h1, h2 {
            text-align: center;
        }
        form {
            margin-bottom: 30px;
            padding: 15px;
            background-color: black;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }
        label {
            display: block;
            margin: 10px 0 5px;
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
            position:fixed;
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

        input, textarea, button {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: none;
            border-color: #58a6ff;
            background-color: black; 
            border: 1px solid white;
            border-radius: 5px;
            border-color: white;
            color:white;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
        }
        input[type="file"] {
            padding: 5px;
        }
        button {
            background-color: #4b0082;
            color: white;
            cursor: pointer;
        }
        button:hover {
            background-color: #6a0dad;
        }
        table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid #333;
            color:white;
        }
        th, td {
            padding: 10px;
            text-align: center;
            color:white;
        }
        th {
            background-color: #4b0082;
        }
        a {
            color: #4b0082;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        *::-webkit-scrollbar {
        width: 10px;       
        }
        *::-webkit-scrollbar-track {
        background: #333;       
        border-radius: 5px;
        }

        
        *::-webkit-scrollbar-thumb {
        background-color: black;       
        border-radius: 5px;
        border: 2px solid #333;       
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color: black;       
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
    <h1>Manage Assignments</h1>
    <form method="POST" enctype="multipart/form-data">
        <label for="title">Assignment Title:</label>
        <input type="text" name="title" id="title" required>
        <label for="description">Description:</label>
        <textarea name="description" id="description" rows="4" required></textarea>
        <label for="due_date">Due Date:</label>
        <input type="date" name="due_date" id="due_date" required>
        <label for="file_path">Upload File (PDF/DOCX):</label>
        <input type="file" name="file_path" id="file_path" accept=".pdf,.docx" required>
        <button type="submit">Upload Assignment</button>
    </form>

    <h2>Your Uploaded Assignments</h2>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Description</th>
                <th>Due Date</th>
                <th>File</th>
                <th>Uploaded At</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $assignments->fetch_assoc()) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                <td><a href="<?php echo htmlspecialchars($row['file_path']); ?>" target="_blank">Download</a></td>
                <td><?php echo htmlspecialchars($row['uploaded_at']); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>
</body>
</html>
