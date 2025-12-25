<?php
session_start();

// Check if the session variables are set for email, department, and year
if (!isset($_SESSION['email']) || !isset($_SESSION['department']) || !isset($_SESSION['year'])) {
    header("Location: loggin_in.php"); // Redirect to login if not logged in
    exit();
}

// Database configuration
$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "class_connect"; 

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Use email instead of username from session
$email = $_SESSION['email'];

if (empty($email)) {
    echo "Email is empty or not set.";
    exit();
}

// Debugging line to check email
// echo $email;

// Prepare the SQL query to fetch admin details using email
$stmt = $conn->prepare("SELECT name, department FROM admins WHERE email = ?");
if ($stmt === false) {
    echo "Error preparing statement: " . $conn->error;
    exit();
}

$stmt->bind_param("s", $email);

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

// Handle course update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_course'])) {
    $course_code = $conn->real_escape_string($_POST['course_code']);
    $course_name = $conn->real_escape_string($_POST['course_name']);
    $lecturer_name = $conn->real_escape_string($_POST['lecturer_name']);
    
    // Update course in the database
    $sql = "UPDATE Nursing_courses SET course_name = '$course_name', lecturer_name = '$lecturer_name' WHERE course_code = '$course_code'";
    
    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Course updated successfully!');</script>";
    } else {
        echo "<script>alert('Error updating course: " . $conn->error . "');</script>";
    }
}

// Handle course addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $course_code = $conn->real_escape_string($_POST['course_code']);
    $course_name = $conn->real_escape_string($_POST['course_name']);
    $lecturer_name = $conn->real_escape_string($_POST['lecturer_name']);
    
    // Insert the course into the courses table
    $sql = "INSERT INTO Nursing_courses (course_code, course_name, lecturer_name) VALUES ('$course_code', '$course_name', '$lecturer_name')";
    
    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Course added successfully!');</script>";
    } else {
        echo "<script>alert('Error adding course: " . $conn->error . "');</script>";
    }
}

// Handle course deletion
if (isset($_GET['delete'])) {
    $course_code = $conn->real_escape_string($_GET['delete']);
    
    // Delete course from the database
    $sql = "DELETE FROM Nursing_courses WHERE course_code = '$course_code'";
    
    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Course deleted successfully!');</script>";
    } else {
        echo "<script>alert('Error deleting course: " . $conn->error . "');</script>";
    }
}

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

// Fetch existing courses from the Nursing_courses table
$courses = [];
$result = $conn->query("SELECT course_code, course_name, lecturer_name FROM Nursing_courses");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
}

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management</title>
    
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
            color: #eaeaea; /* Light color for text */
        }

        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        .sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
        }

        .card {
            background-color: rgba(0, 0, 0, 0.8); /* Black background with more transparency */
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3); /* Lighter shadow for visibility */
            transition: box-shadow 0.3s; /* Smooth transition for shadow */
        }

        .card:hover {
            box-shadow: 0 8px 40px rgba(255, 255, 255, 0.6); /* Stronger shadow on hover */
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
        }

        .btn {
            background-color: #8a2be2;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px; /* Add some space between buttons */
        }
        
        .btn:hover {
            background-color: #6a1b9a;
        }     
.sidebar::-webkit-scrollbar-thumb {
    background-color: black;       
    border-radius: 4px;            
}
        
        #updateForm {
            display: none; /* Hidden by default */
            background-color: rgba(0, 0, 0, 0.9); /* Darker background for the update form */
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3); /* Lighter shadow for visibility */
        }

        .form-container {
            background-color: rgba(0, 0, 0, 0.8);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3);
        }

        .form-container input, .form-container select, .form-container textarea {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .form-container button {
            padding: 10px 20px;
            background-color: #4b0082;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .form-container button:hover {
            background-color: darkviolet;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: rgba(148, 0, 211, 0.2);
        }
        
.dashboard {
            display: flex;
            flex: 1;
            overflow: hidden; /* Prevent overflow */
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
        
      
        .toggle-btn {
            display: none;
            background-color: #4b0082;
            color: #eaeaea;
            padding: 10px;
            position: fixed;
            top: 20px;
            left: 20px;
            border-radius: 5px;
            cursor: pointer;
            z-index: 20;
            font-size: 20px;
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
/* General Button Styling */
button {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    transition: all 0.3s ease;
}

/* Edit Button */
button.edit-btn {
    background-color: #4CAF50; /* Green background */
    color: white;
}

button.edit-btn:hover {
    background-color: #45a049; /* Darker green on hover */
    box-shadow: 0 4px 10px rgba(0, 128, 0, 0.2); /* Green shadow on hover */
}

/* Delete Button */
button.delete-btn {
    background-color: #f44336; /* Red background */
    color: white;
}

button.delete-btn:hover {
    background-color: #e53935; /* Darker red on hover */
    box-shadow: 0 4px 10px rgba(255, 0, 0, 0.2); /* Red shadow on hover */
}

/* Button Group */
button + button {
    margin-left: 10px; /* Space between buttons */
}

/* Container for the buttons */
td button {
    margin-right: 10px; 
}



table button {
    padding: 8px 15px;
    font-size: 13px;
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
    <h1>Course Management</h1>

    <!-- Add Course Form -->
    <div class="form-container">
        <h2>Add New Course</h2>
        <form method="POST" action="">
            <input type="text" name="course_code" placeholder="Course Code" required>
            <input type="text" name="course_name" placeholder="Course Name" required>
            <input type="text" name="lecturer_name" placeholder="Lecturer Name" required>
            <button type="submit" name="add_course">Add Course</button>
        </form>
    </div>

    <!-- Existing Courses Table -->
    <div class="flex-item">
        <h2>Existing Courses</h2>
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Lecturer Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($courses)): ?>
                    <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['lecturer_name']); ?></td>
                            <td>
                                <!-- Edit Button with JavaScript -->
                                <button onclick='editCourse(<?php echo json_encode($course); ?>)'>Edit</button>
                                
                                <!-- Delete Button with PHP -->
                                <a href="?delete=<?php echo urlencode($course['course_code']); ?>">
                                    <button>Delete</button>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No courses found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="updateCourseForm" class="form-container" style="display: none;">
    <h2>Edit Course</h2>
    <form method="POST" action="">
        <input type="hidden" id="courseCode" name="course_code">
        <input type="text" id="course_code" name="course_code" placeholder="Course Code" required>
        <input type="text" id="course_name" name="course_name" placeholder="Course Name" required>
        <input type="text" id="lecturer_name" name="lecturer_name" placeholder="Lecturer Name" required>
        <button type="submit" id="formSubmitButton" name="update_course">Update Course</button>
        <button type="button" onclick="closeUpdateForm()">Cancel</button>
    </form>
</div>

<script>

function editCourse(course) {
    // Set the values of the course data in the form inputs
    document.getElementById('courseCode').value = course.course_code;
    document.getElementById('course_code').value = course.course_code;
    document.getElementById('course_name').value = course.course_name;
    document.getElementById('lecturer_name').value = course.lecturer_name;

    // Change the form submit button text
    document.getElementById('formSubmitButton').innerText = 'Update Course';
    
    // Display the update course form
    document.getElementById('updateCourseForm').style.display = 'block';
    
    // Scroll to the form
    window.scrollTo(0, document.body.scrollHeight);
}

function closeUpdateForm() {
    document.getElementById('updateCourseForm').style.display = 'none';
}
</script>



</body>
</html>
