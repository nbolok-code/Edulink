<?php
// Database connection
session_start();
$servername = "localhost";
$username = "root"; // Replace with your DB username
$password = ""; // Replace with your DB password
$dbname = "class_connect"; // Replace with your database name

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$email = $_SESSION['email']; // Changed from 'username' to 'email'

if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");
    exit();
}

$stmt = $conn->prepare("SELECT name, department FROM admins WHERE email = ?"); // Changed 'username' to 'email'
if ($stmt === false) {
    echo "Error preparing statement: " . $conn->error;
    exit();
}

$stmt->bind_param("s", $email); // Changed from 'username' to 'email'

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

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

// Fetch timetable records
$sql = "SELECT * FROM timetable";
$result = $conn->query($sql);
$timetable = $result->fetch_all(MYSQLI_ASSOC);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['update'])) {
        $id = $_POST['id'];
        $course_code = $_POST['course_code'];
        $day = $_POST['day'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $room = $_POST['room'];

        $update_sql = "UPDATE bba_timetable 
                       SET course_code = ?, day = ?, start_time = ?, end_time = ?, room = ? 
                       WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssssi", $course_code, $day, $start_time, $end_time, $room, $id);
        $stmt->execute();
        echo "<script>alert('Record updated successfully!'); window.location.href='timetable.php';</script>";
    } elseif (isset($_POST['delete'])) {
        $id = $_POST['id'];
        $delete_sql = "DELETE FROM bba_timetable WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo "<script>alert('Record deleted successfully!'); window.location.href='timetable.php';</script>";
    }
}

// Handle form submission for adding timetable entry
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add'])) {
    // Retrieve the values from the form
    $course_code = $_POST['course_code'];
    $day = $_POST['day'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room = $_POST['room'];

    // SQL query to insert the new timetable entry
    $add_sql = "INSERT INTO bba_timetable (course_code, day, start_time, end_time, room) 
                VALUES (?, ?, ?, ?, ?)";
    
    // Prepare the SQL statement
    $stmt = $conn->prepare($add_sql);
    $stmt->bind_param("sssss", $course_code, $day, $start_time, $end_time, $room);
    
    // Execute the query
    if ($stmt->execute()) {
        echo "<script>alert('New timetable entry added successfully!'); window.location.href='timetable.php';</script>";
    } else {
        echo "<script>alert('Error adding timetable entry. Please try again.');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Timetable</title>
     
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
    min-height: 100vh; /* Use min-height to ensure it spans at least the viewport height */
    color: #eaeaea;
    overflow-y: auto; /* Enables vertical scrolling */
}


        /* Table styling */
        .table-wrapper {
            max-height: 300px; /* Restrict height for large tables */
            overflow-y: auto; /* Add vertical scrolling */
            margin-bottom: 20px;
            border: 1px solid #ddd; /* Add border to the wrapper */
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px; /* Prevents table collapse */
        }

        table, th, td {
            border: 1px solid #ddd;
        }

        th, td {
            padding: 8px;
            text-align: center;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            background-color:black;
        }
        th{
         background-color:#4b0082;
        }

        input, select, button {
            padding: 10px;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color:black;
            color:white;
        }

        button {
            background-color: #007BFF;
            color: #fff;
            cursor: pointer;
        }

        button:hover {
            background-color: #0056b3;
        }

        button.delete {
            background-color: #dc3545;
        }

        button.delete:hover {
            background-color: #b21f2d;
        }

        /* Responsiveness for small devices */
        @media (max-width: 600px) {
            table {
                font-size: 12px;
            }

            th, td {
                padding: 6px;
            }

            input, select, button {
                font-size: 12px;
            }

            .container {
                width: 95%;
            }
        }
              
.sidebar::-webkit-scrollbar-thumb {
    background-color: black;       
    border-radius: 4px;            
}

.dashboard {
    display: flex;
    flex-direction: row; /* Align sidebar and container horizontally */
    height: 100vh;
    overflow: hidden;
}

.sidebar {
    background-color: rgba(0, 0, 0, 0.8);
    color: #eaeaea;
    width: 250px; /* Fixed width */
    padding: 20px;
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
    position: relative;
    overflow-y: auto; /* Ensure scrolling if sidebar content overflows */
    max-height: 100vh;
}

.container {
    flex-grow: 1; /* Take up the remaining width */
    background: black;
    color: white;
    padding: 20px;
    margin-left: 20px; /* Move container to the right of the sidebar */
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    overflow-y: auto;
}
.form h2{
    color:white;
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
        
        *::-webkit-scrollbar-thumb:hover {
         background-color: white;       
        }

.sidebar::-webkit-scrollbar-thumb {
         background-color: black;       
        border-radius: 4px;            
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
    </style>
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

    <div class="container">
        <h2 style="text-align: center;">Manage Timetable</h2>

        <!-- Table Wrapper for Scrollable Timetable -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Course Code</th>
                        <th>Day</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Room</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($timetable as $row): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= $row['course_code'] ?></td>
                            <td><?= $row['day'] ?></td>
                            <td><?= $row['start_time'] ?></td>
                            <td><?= $row['end_time'] ?></td>
                            <td><?= $row['room'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
<!-- Add to Timetable Form -->
<form method="POST">
    <h3>Add to Timetable</h3>
    <input type="text" name="course_code" placeholder="Course Code" required>
    <select name="day" required>
        <option value="">Select Day</option>
        <option value="Monday">Monday</option>
        <option value="Tuesday">Tuesday</option>
        <option value="Wednesday">Wednesday</option>
        <option value="Thursday">Thursday</option>
        <option value="Friday">Friday</option>
    </select>
    <input type="time" name="start_time" placeholder="Start Time" required>
    <input type="time" name="end_time" placeholder="End Time" required>
    <input type="text" name="room" placeholder="Room" required>
    <button type="submit" name="add">Add</button>
</form>

<!-- Update/Delete Form -->
<form method="POST">
    <h3>Update/Delete Timetable</h3>
    <input type="number" name="id" placeholder="Record ID (Required)" required>
    <input type="text" name="course_code" placeholder="Course Code">
    <select name="day">
        <option value="">Select Day</option>
        <option value="Monday">Monday</option>
        <option value="Tuesday">Tuesday</option>
        <option value="Wednesday">Wednesday</option>
        <option value="Thursday">Thursday</option>
        <option value="Friday">Friday</option>
    </select>
    <input type="time" name="start_time" placeholder="Start Time">
    <input type="time" name="end_time" placeholder="End Time">
    <input type="text" name="room" placeholder="Room">
    <button type="submit" name="update">Update</button>
    <button type="submit" name="delete" class="delete">Delete</button>
</form>

      
    </div>
</body>
</html>
