<?php
session_start();
if (!isset($_SESSION['email'])) {  // Changed from 'username' to 'email'
    echo "You need to be logged in to access this page.";
    exit;
}

$email = $_SESSION['email'];  // Changed from 'username' to 'email'

$mysqli = new mysqli("localhost", "root", "", "class_connect");
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $course_name = $_POST['course_name'];
    $class_date = $_POST['class_date'];
    $class_time = $_POST['class_time'];
    $department = $_POST['department'];
    $year = $_POST['year'];
    $teacher_name = $_SESSION['email'];  // Changed from 'username' to 'email'

    $stmt = $mysqli->prepare("INSERT INTO class_schedules (course_name, class_date, class_time, teacher_name, department, year, created_at, email) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
    $stmt->bind_param("sssssss", $course_name, $class_date, $class_time, $teacher_name, $department, $year, $email);  // Changed 'username' to 'email'
    $stmt->execute();
    $stmt->close();
}

$selected_year = $_SESSION['selected_year'] ?? '1';  // Default to '1' if not set
$department = $_SESSION['department'] ?? 'ICT';  

$sql = "SELECT DISTINCT course_name, class_date, class_time, teacher_name, department, year, id 
        FROM class_schedules 
        WHERE email = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $email);  
$stmt->execute();
$result = $stmt->get_result();

$email = $_SESSION['email'];  // Changed from 'username' to 'email'

$stmt = $mysqli->prepare("SELECT id, name, department FROM teachers WHERE email = ?");  // Changed 'username' to 'email'
$stmt->bind_param("s", $email);  // Changed 'username' to 'email'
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
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <title>Class Schedules</title>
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
    max-width: 800px;
    margin: 20px auto;
    padding: 20px; 
    background-color: rgba(0, 0, 0, 0.8); 
    color: #fff; /* White text for contrast */
    border-radius: 10px; 
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); /* Shadow for depth */
    border: 1px solid rgba(255, 255, 255, 0.2); /* Optional border for clarity */
}


        h2 {
            text-align: center;
            color: white;
            margin-bottom: 15px;
        }

        .form-container form {
            display: flex;
            flex-wrap: wrap;
            background-color:black;
            gap: 10px;
            color:white;
        }

        .form-container input, .form-container select, .form-container button {
            flex: 1 1 calc(50% - 10px);
            min-width: 100px;
            padding: 10px;
            border: 1px solid #ccc;
        color:white;
            border-radius: 5px;
            background-color:black;
            font-size: 14px;
        }

        .form-container button {
            flex: 1 1 100%;
    background-color:  #4b0082;
 
            color: white;
            cursor: pointer;
            border: none;
        }

        .form-container button:hover {
            background-color:  #4b0082;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table, th, td {
            border: 1px solid #ddd;
        }

        th, td {
            text-align: left;
            padding: 8px;
            font-size: 12px;
        }

        th {
    background-color: #4b0082;
  
        }

        .action-buttons button {
            padding: 5px;
            margin-right: 5px;
            font-size: 12px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }

        .action-buttons .update {
            background-color: #4CAF50;
            color: white;
        }

        .action-buttons .delete {
            background-color: #f44336;
            color: white;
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
       
        input[type="date"]::-webkit-calendar-picker-indicator{
            apperance:none;
            -webkit-appearance:none;
            background-color:white;
        }
        input[type="time"]::-webkit-calendar-picker-indicator{
            apperance:none;
            -webkit-appearance:none;
            background-color:white;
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
    </div>

<div class="container">
    <h2>Class Schedules</h2>

    <div class="form-container">
        <form method="POST">
            <input type="text" name="course_name" placeholder="Course Name" required>
            <input type="date" style="color:white;" name="class_date" required>
            <input type="time" name="class_time" required>
        
            <select name="department" required>
            <option value="<?php echo $department; ?>">Department <?php echo $department; ?></option>
            </select>
            
<select name="year" required>
    <option value="<?php echo $selected_year; ?>">Year <?php echo $selected_year; ?></option>
</select>
            <button type="submit">Add Schedule</button>
        </form>
    </div>
<h2>YOUR SCHEDULES</h2>
    <table>
        <thead>
            <tr>
                <th>Course Name</th>
                <th>Date</th>
                <th>Time</th>
                <th>Teacher</th>
                <th>Dept</th>
                <th>Year</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['course_name']); ?></td>
            <td><?php echo htmlspecialchars($row['class_date']); ?></td>
            <td><?php echo htmlspecialchars($row['class_time']); ?></td>
            <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td><?php echo htmlspecialchars($row['year']); ?></td>
            <td class="action-buttons">
                <button class="update" onclick="window.location.href='update_schedule.php?id=<?php echo $row['id']; ?>'">Update</button>
                <button class="delete" onclick="deleteSchedule(<?php echo $row['id']; ?>)">Delete</button>
            </td>
        </tr>
    <?php endwhile; ?>
</tbody>

    </table>
</div>
<div id="updateScheduleForm" style="display: none;">
    <h2>Edit Class Schedule</h2>
    <form method="POST">
        <input type="hidden" name="schedule_id" id="schedule_id">
        <input type="text" name="course_name" id="update_course_name" placeholder="Course Name" required>
        <input type="date" name="class_date" id="update_class_date" required>
        <input type="time" name="class_time" id="update_class_time" required>
        <select name="department" id="update_department" required>
            <option value="ICT">ICT</option>
            <option value="Nursing">Nursing</option>
            <option value="BBA">BBA</option>
        </select>
        <input type="number" name="year" id="update_year" placeholder="Year" min="1" max="4" required>
        <button type="submit" name="update_schedule" class="btn">Update Schedule</button>
        <button type="button" class="btn" onclick="closeUpdateScheduleForm()">Cancel</button>
    </form>
</div>

<script>
    function deleteSchedule(id) {
        if (confirm("Are you sure you want to delete this schedule?")) {
            window.location.href = "delete_schedule.php?id=" + id;
        }
    }
</script>

</body>
</html>

<?php $mysqli->close(); ?>
