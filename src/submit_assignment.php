<?php
session_start();
include 'db_connection.php'; 


if (!isset($_SESSION['email'])) {
    die("Unauthorized access. Please log in first.");
}


if (isset($_GET['logout'])) { 
    session_destroy();
    header("Location: loggin_in.php");   
    exit();
}

$email = $_SESSION['email'];
$year = $_SESSION['year']; 


$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();


$query = "SELECT a.id, a.title, a.description, a.due_date, a.uploaded_by, sa.status
          FROM assignments a
          LEFT JOIN submitted_assignments sa ON a.id = sa.assignment_id AND sa.student_email = ?
          WHERE a.year = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $email, $year);
$stmt->execute();
$result = $stmt->get_result();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignment_id = intval($_POST['submit_assignment']);
    $file = $_FILES['file_path'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $fileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

       
        if (!in_array($fileType, ['pdf', 'docx'])) {
            echo "<script>alert('Only PDF and DOCX files are allowed.');</script>";
        } else {
      
            $targetDir = "uploads/submitted/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $safeFileName = preg_replace("/[^a-zA-Z0-9_\-\.]/", "_", basename($file["name"]));
            $targetFile = $targetDir . uniqid("assignment_") . '_' . $safeFileName;

            if (move_uploaded_file($file["tmp_name"], $targetFile)) {
                
                $stmt = $conn->prepare("INSERT INTO submitted_assignments (assignment_id, student_email, uploaded_by, file_path, status) VALUES (?, ?, ?, ?, 'submitted')");
                $stmt->bind_param("isss", $assignment_id, $email, $email, $targetFile);

                if ($stmt->execute()) {
                    echo "<script>alert('Assignment submitted successfully.');</script>";
                } else {
                    echo "<script>alert('Error submitting the assignment.');</script>";
                }

                $stmt->close();
            } else {
                echo "<script>alert('Error uploading the file.');</script>";
            }
        }
    } else {
        echo "<script>alert('Error with the file upload.');</script>";
    }
}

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
     
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">
    <title>Submit Assignment</title>
    <style>
        body {
            font-family: 'rubik', sans-serif;
            background-color: black;
            margin: 0;
            padding:0;
        }
        .container {
            max-width: 50%;
            margin: auto;
            background-color:black; 
            padding: 20px;
            border-radius: 10px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3); 
            width:50%;
            margin-right:150px;
        }
        h1 {
            text-align: center;
            margin-bottom: 20px;
            color:white;
        }
        .assignment {
            margin-bottom: 20px;
            padding: 15px;
            background-color: black;
            border-radius: 10px;
            box-shadow: 2px 0 10px rgba(255, 255, 255, 0.3); 
            color:white;
        }
        label {
            display: block;
            margin: 10px 0 5px;
        }
        input, button {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            background-color: #4b0082;
            color: white;
            cursor: pointer;
        }
        button:hover {
            background-color: black;
        }
        .status {
            font-size: 18px;
            color: #d9534f;
        }
        .status-submitted {
            color: #4b0082;
            font-weight:bold;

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
            position: fixed;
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
        background-color:black;       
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

<div class="container">
    <h1>Submit Assignment</h1>
    <?php
    while ($row = $result->fetch_assoc()) {
        echo '<div class="assignment">';
        echo '<h2>' . htmlspecialchars($row['title']) . '</h2>';
        echo '<p>' . htmlspecialchars($row['description']) . '</p>';
        echo '<p><strong>Due Date:</strong> ' . htmlspecialchars($row['due_date']) . '</p>';

        if ($row['status'] == 'submitted') {
            echo '<p class="status status-submitted">You have already submitted this assignment.</p>';
        } else {
            echo '<form method="POST" enctype="multipart/form-data">
                    <label for="file_path">Upload Your Assignment (PDF/DOCX):</label>
                    <input type="file" name="file_path" required>
                    <button type="submit" name="submit_assignment" value="' . $row['id'] . '">Submit Assignment</button>
                  </form>';
        }
        echo '</div>';
    }
    ?>
</div>
 
 <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            sidebar.classList.toggle('open');
            body.classList.toggle('sidebar-open');
        }

        
        window.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target) && sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                document.body.classList.remove('sidebar-open');
            }
        });
        </script>
</body>

</html>
