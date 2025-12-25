<?php
session_start();

// Database configuration
$servername = "localhost"; 
$db_username = "root"; 
$db_password = ""; 
$dbname = "class_connect"; 

$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if email is set in session
$email = $_SESSION['email'];

if (empty($email)) {
    echo "Email is empty or not set.";
    exit();
}

// Fetch admin details using email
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

// Fetch the admin details and assign to variable
if (!$stmt->fetch()) {
    echo "No admin found with the email: " . $email;
    exit();
}

$stmt->close();

// Define the $adminDepartment variable
$adminDepartment = $department;

// Add announcement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_announcement'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $department = $_POST['department'];
    $year = $_POST['year']; // Added year input
    $posted_by = $name; // Using admin's name to record who posted it

    // Insert announcement into database
    $stmt = $conn->prepare("INSERT INTO announcements (title, content, department, year, posted_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssis", $title, $content, $department, $year, $posted_by);
    $stmt->execute();
    $stmt->close();
}

// Delete announcement
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM announcements WHERE announcement_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
}

// Update announcement
if (isset($_POST['update_announcement'])) {
    $announcement_id = $_POST['announcement_id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $department = $_POST['department'];
    $year = $_POST['year']; // Added year input

    $stmt = $conn->prepare("UPDATE announcements SET title = ?, content = ?, department = ?, year = ? WHERE announcement_id = ?");
    $stmt->bind_param("sssii", $title, $content, $department, $year, $announcement_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch announcements for the admin's department
$stmt = $conn->prepare("SELECT announcement_id, title, content, department, year, posted_by, posted_at
                        FROM announcements 
                        WHERE department = ? 
                        ORDER BY posted_at DESC");
$stmt->bind_param("s", $adminDepartment);  // Use $adminDepartment instead of $department here

$stmt->execute();
$result = $stmt->get_result(); 

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        body::-webkit-scrollbar {
    width: 10px;
}

body::-webkit-scrollbar-track {
    background: #333;
    border-radius: 5px;
}

body::-webkit-scrollbar-thumb {
    background-color: white;
    border-radius: 5px;
    border: 2px solid #333;
}

body::-webkit-scrollbar-thumb:hover {
    background-color: white;
}

.profile-content::-webkit-scrollbar {
    width: 10px;
}

.profile-content::-webkit-scrollbar-track {
    background: #333;
    border-radius: 5px;
}

.profile-content::-webkit-scrollbar-thumb {
    background-color: white;
    border-radius: 5px;
    border: 2px solid #333;
}

.profile-content::-webkit-scrollbar-thumb:hover {
    background-color: white;
}

.sidebar::-webkit-scrollbar {
    width: 10px;
}

.sidebar::-webkit-scrollbar-track {
    background: #333;
    border-radius: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background-color: white;
    border-radius: 5px;
    border: 2px solid #333;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background-color: white;
}

        body {
            font-family: 'Rubik', sans-serif;
            background: black;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            color: #eaeaea;
              
 
        }

        Main content container */
.main-content {
    display: flex;
    flex-direction: column;
    justify-content: flex-start;  /* Align the content to the top */
    align-items: center;         /* Center content horizontally */
    padding: 20px;
    margin-left: 250px;          /* Adjust this to the width of your sidebar */
    margin-top: 60px;            /* Push the content down to avoid overlap with the top bar */
    overflow-y: auto;            /* Enable vertical scrolling if needed */
    min-height: 100vh;           /* Ensure the content fills the full height of the viewport */
    width: calc(100% - 250px);   /* Full width minus the sidebar width */
}

/* Card Styling */
.card {
    background-color: rgba(0, 0, 0, 0.8);  /* Dark transparent background */
    color: #eaeaea;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);  /* Soft shadow */
    width: 100%;
    max-width: 800px;  /* Maximum width of the card */
    transition: box-shadow 0.3s;  /* Smooth transition for shadow */
}

/* Hover effect on card */
.card:hover {
    box-shadow: 0 8px 40px rgba(255, 255, 255, 0.3);  /* Darker shadow on hover */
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

#updateForm {
    display: none; /* Hidden by default */
    background-color: rgba(0, 0, 0, 0.9); /* Darker background for the update form */
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 30px rgba(255, 255, 255, 0.3); /* Lighter shadow for visibility */
    width: 100%;
    max-width: 800px;
}
.sidebar ul li a.active {
            background-color: #4b0082;
            padding-left: 20px;
        }

/* Responsive layout */
@media (max-width: 768px) {
    .main-content {
        padding: 15px; /* Reduce padding on smaller screens */
    }

    .card, .flex-item {
        max-width: 100%; /* Make the cards and flex items full width */
        padding: 15px;  /* Reduce padding for better spacing */
    }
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
            }

            .sidebar.open {
                transform: translateX(320px); /* Slide sidebar into view */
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
    <section class="card">
        <h2>Manage Announcements</h2>

        <!-- Form to add announcements -->
        <form method="POST">
            <input type="text" name="title" placeholder="Title" required>
            <textarea name="content" placeholder="Content" required></textarea>

            <!-- Department selection -->
            <select name="department" required>
                <option value="<?php echo $adminDepartment; ?>" selected><?php echo $adminDepartment; ?></option>
            </select>

            <!-- Year input -->
            <input type="number" name="year" placeholder="Year" required>

            <button type="submit" name="add_announcement" class="btn">Add Announcement</button>
        </form>

        <!-- Display announcements -->
        <ul>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <li class="flex-item">
                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p><?php echo htmlspecialchars($row['content']); ?></p>
                        <small><?php echo date('F j, Y, g:i a', strtotime($row['posted_at'])); ?> | Department: <?php echo htmlspecialchars($row['department']); ?> | Year: <?php echo htmlspecialchars($row['year']); ?> | Posted by: <?php echo htmlspecialchars($row['posted_by']); ?></small>
                        <br>
                        <button class="btn" onclick="editAnnouncement(<?php echo $row['announcement_id']; ?>, '<?php echo htmlspecialchars($row['title']); ?>', '<?php echo htmlspecialchars($row['content']); ?>', '<?php echo htmlspecialchars($row['department']); ?>', <?php echo $row['year']; ?>)">Edit</button>
                        <a href="?delete_id=<?php echo $row['announcement_id']; ?>" class="btn">Delete</a>
                    </li>
                <?php endwhile; ?>
            <?php else: ?>
                <li>No announcements available.</li>
            <?php endif; ?>
        </ul>
    </section>

    <!-- Edit Announcement Form -->
    <div id="updateForm" style="display: none;">
        <h2>Edit Announcement</h2>
        <form method="POST">
            <input type="hidden" name="announcement_id" id="announcement_id">
            <input type="text" name="title" id="update_title" placeholder="Title" required>
            <textarea name="content" id="update_content" placeholder="Content" required></textarea>

            <!-- Department and year selection -->
            <select name="department" id="update_department" required>
                <option value="ICT">ICT</option>
                <option value="Nursing">Nursing</option>
                <option value="BBA">BBA</option>
            </select>

            <input type="number" name="year" id="update_year" placeholder="Year" required>

            <button type="submit" name="update_announcement" class="btn">Update Announcement</button>
            <button type="button" class="btn" onclick="closeUpdateForm()">Cancel</button>
        </form>
    </div>
</div>

<script>
    // Edit announcement function
    function editAnnouncement(id, title, content, department, year) {
        document.getElementById('announcement_id').value = id;
        document.getElementById('update_title').value = title;
        document.getElementById('update_content').value = content;
        document.getElementById('update_department').value = department;
        document.getElementById('update_year').value = year;
        document.getElementById('updateForm').style.display = 'block'; // Show the edit form
    }

    // Close edit form
    function closeUpdateForm() {
        document.getElementById('updateForm').style.display = 'none'; // Hide the edit form
    }
</script>

</script>

</body>
</html>

<?php
$conn->close();
?>
