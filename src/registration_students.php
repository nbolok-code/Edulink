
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

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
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


if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM students WHERE id=$id");
    header("Location: registration_students.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
    width: 250px; /* Fixed width */
    padding: 20px;
    box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3);
    position: relative;
    overflow-y: auto; /* Ensure scrolling if sidebar content overflows */
    max-height: 100vh;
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
        *::-webkit-scrollbar {
        width: 10px;       
        }
        *::-webkit-scrollbar-track {
        background: #333;       
        border-radius: 5px;
        }

        
        *::-webkit-scrollbar-thumb {
        background-color:black;       
        border-radius: 5px;
        border: 2px solid #333;       
        }

        *::-webkit-scrollbar-thumb:hover {
         background-color:black;       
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

        /* Main Content */
.main-content {
    display: flex;
    flex-direction: column;
    align-items: center;        /* Center content horizontally */
    justify-content: flex-start; /* Align content to the top */
    padding: 20px;
    margin-left: 250px;         /* Adjust to the width of your sidebar */
    background-color: rgba(0, 0, 0, 0.8);
    box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3); /*
    min-height: 100vh;          /* Ensure content takes full height */
    width: calc(100% - 250px);  /* Fill the remaining width */
    max-width: 1000px;          /* Limit the width for large screens */
    margin-right: auto;         /* Center the content */
    margin-left: auto;          /* Center the content */
}

/* Card Styling */
.card {
    background-color: rgba(0, 0, 0, 1); /* Solid black background */
    color: #eaeaea; /* Light text color for contrast */
    border-radius: 10px; /* Rounded corners */
  /* Slightly darker shadow */
    width: 100%;
    box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3); 
    max-width: 800px; /* Maximum width of the card */
    margin: 20px auto; /* Center the card horizontally */
    padding: 20px; /* Add padding inside the card */
}
/* Card Header */
.card h2 {
    color:  #8a2be2;
    text-align: center;
    font-size: 1.4em;
    margin-bottom: 20px;
    font-weight: bold;
}

/* Form Styling */
form {
    display: flex;
    flex-direction: column;
    gap: 15px;
    width: 100%;
}

.form-group {
    display: flex;
    flex-direction: column;
}

label {
    font-size: 1em;
    color: white;
    margin-bottom: 5px;
}

input[type="text"],
input[type="password"],
select {
    padding: 10px;
    border: 1px solid #333;
    border-radius: 5px;
    background-color: #0d1117; 
    color: #eaeaea;
    font-size: 1em;
}

button[type="submit"] {
    background-color:#4b0082;
    color: #fff;
    padding: 10px;
    border: none;
    border-radius: 5px;
    font-size: 1.1em;
    cursor: pointer;
}

button[type="submit"]:active {
    background-color:#4b0082;
}

/* Table Styling */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background-color: rgba(0, 0, 0, 0.8); 
    color: #eaeaea;
    border-radius: 8px;
    overflow: hidden;
}

table th,
table td {
    padding: 12px;
    border-bottom: 1px solid #333;
    text-align: left;
}

table th {
    background-color: #3e2371;
    color: #eaeaea;
    text-transform: uppercase;
    font-weight: bold;
}

table tr:nth-child(even) {
    background-color: rgba(30, 30, 30, 0.8);
}

table button {
    background-color:#4b0082;
    color: #fff;
    padding: 8px 12px;
    cursor: pointer;
    font-size: 0.9em;
    border-radius: 3px;
}

/* Buttons */
button {
    background-color: #4b0082;
    border: none;
    border-radius: 8px;
    padding: 10px 16px;
    cursor: pointer;
    color: #fff;
    font-size: 1em;
}

button:active {
    background-color: #805ad5;
}

/* Mobile View: Make content fully responsive without horizontal scrolling */
@media (max-width: 768px) {
    .main-content {
        margin-left: 0;
        padding: 10px;
        width: 100%;
    }

    .card {
        width: 100%;
        max-width: 100%;
        padding: 15px; /* Smaller padding for mobile */
    }

    .card h2 {
        font-size: 1.2em; /* Smaller heading for mobile */
    }

    /* Form Styling */
    form {
        width: 100%;
        background-color: #0d1117; 
    }
    input{
        background-color: #0d1117; 
    }

    .form-group {
        width: 100%;
    }

    label,
    input,
    select {
        background-color: #0d1117; 
        font-size: 0.9em; 
        /* Smaller input and label font for mobile */
    }

    /* Table Styling: Stack rows instead of horizontal scroll */
    table {
        display: block;
        width: 100%;
        overflow-x: hidden;
        white-space: normal;
    }

    table th,
    table td {
        white-space: normal; /* Allow wrapping text */
        word-wrap: break-word; /* Ensure text wraps properly */
        text-align: left; /* Align text left on mobile */
    }

    table tr {
        display: block;
        margin-bottom: 10px;
        padding: 15px;
        background-color: rgba(30, 30, 30, 0.9);
        border-radius: 8px;
    }

    /* Ensure buttons are easy to click on mobile */
    button {
        width: 100%;
        padding: 12px 16px;
        margin-top: 10px;
    }

    /* Make the table responsive */
    table th,
    table td {
        font-size: 0.9em; /* Smaller text for mobile */
        padding: 10px;
    }

    /* For better button accessibility */
    button[type="submit"] {
        font-size: 1em;
        padding: 12px;
    }

    /* Table cell changes */
    table td::before {
        content: attr(data-label);
        position: absolute;
        left: 10px;
        font-weight: bold;
        text-transform: uppercase;
        color: #9f7aea;
    }
}
.sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
            border-radius:10px;
        }
        .sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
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
   <div class="card">
    <h2>STUDENT MANAGEMENT</h2>
    <form method="post" action="manage_students.php">
        <input type="hidden" name="id" id="studentId">
        
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required>
        </div>

        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
    <label for="department">Department:</label>
    <select id="department" name="department">
        <?php
        // Check if the department is set in the session
        if (isset($_SESSION['department'])) {
            $department = $_SESSION['department'];
            echo "<option value='$department' selected>$department</option>";  // Show session department
        } else {
            // Optionally, you can add a default or error handling if the department isn't set in session
            echo "<option value=''>No department set in session</option>";
        }
        ?>
    </select>
</div>


        <div class="form-group">
            <label for="year">Year:</label>
            <select id="year" name="year">
                <option value="1">Year 1</option>
                <option value="2">Year 2</option>
                <option value="3">Year 3</option>
                <option value="4">Year 4</option>
            </select>
        </div>

        <div class="form-group">
            <label for="role">Role:</label>
            <select id="role" name="role">
                <option value="Student">Student</option>
            </select>
        </div>

        <button type="submit" id="formSubmitButton">Add Student</button>
    </form>
</div><div class="card">
    <h2>Student List</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Email</th>
                <th>Name</th>
                <th>Department</th>
                <th>Year</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Assuming the admin's department is stored in the session
            $department = $_SESSION['department'];

            // Use a prepared statement for the query
            $stmt = $conn->prepare("SELECT * FROM students WHERE department = ?");
            $stmt->bind_param("s", $department); // Bind the parameter as a string

            // Execute the statement
            $stmt->execute();
            $result = $stmt->get_result(); // Get the result set

            // Display the table rows
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['email'] . "</td>";
                echo "<td>" . $row['name'] . "</td>";
                echo "<td>" . $row['department'] . "</td>";
                echo "<td>" . $row['year'] . "</td>";
                echo "<td>
                        <button onclick='editStudent(" . json_encode($row) . ")'>Edit</button>
                        <a href='?delete=" . $row['id'] . "'><button>Delete</button></a>
                      </td>";
                echo "</tr>";
            }

            // Close the statement
            $stmt->close();
            ?>
        </tbody>
    </table>
</div>

<script>
    function editStudent(student) {
        // Fill the form with the student data
        document.getElementById('studentId').value = student.id;
        document.getElementById('email').value = student.email;  // Using email from table
        document.getElementById('name').value = student.name;
        document.getElementById('password').value = student.password;  // Storing password
        document.getElementById('department').value = student.department;
        document.getElementById('year').value = student.year;

        // Change the form submit button text
        document.getElementById('formSubmitButton').innerText = 'Update Student';
        
        // Scroll to the form to make it visible
        window.scrollTo(0, 0);
    }
</script>

    </script>
</div>

</body>
</html>
