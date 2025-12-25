
<?php
session_start();
//
if (!isset($_SESSION['email']) || !isset($_SESSION['department']) || !isset($_SESSION['year'])) {
    header("Location: loggin_in.php"); 
    exit();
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


// Use email from session
$email = $_SESSION['email'];  // Changed to email

$year = $_SESSION['year']; 

try {
    $sqlTotalAssignments = "SELECT COUNT(*) AS total_assignments FROM assignments WHERE year = ?";
    $stmtTotal = $conn->prepare($sqlTotalAssignments);

    if ($stmtTotal === false) {
        throw new Exception("Error preparing the SQL statement: " . $conn->error);
    }

    if (!$stmtTotal->bind_param("i", $year)) {
        throw new Exception("Error binding parameters: " . $stmtTotal->error);
    }

    if (!$stmtTotal->execute()) {
        throw new Exception("Error executing the query: " . $stmtTotal->error);
    }

    $resultTotal = $stmtTotal->get_result();
    if ($resultTotal === false) {
        throw new Exception("Error getting the result: " . $stmtTotal->error);
    }

    $rowTotal = $resultTotal->fetch_assoc();
    $totalAssignments = $rowTotal['total_assignments'] ?? 0;

    $stmtTotal->free_result();
    $stmtTotal->close();

} catch (Exception $e) {
    error_log($e->getMessage());
    $totalAssignments = 0; 
}

$sqlSubmittedAssignments = "SELECT COUNT(*) AS submitted_assignments 
                            FROM submitted_assignments 
                            WHERE status = 'submitted' 
                            AND student_email = ?"; // Changed to student_email
$stmtSubmitted = $conn->prepare($sqlSubmittedAssignments);
$stmtSubmitted->bind_param("s", $_SESSION['email']); // Changed to email
$stmtSubmitted->execute();
$resultSubmitted = $stmtSubmitted->get_result();
$rowSubmitted = $resultSubmitted->fetch_assoc();
$submittedAssignments = $rowSubmitted['submitted_assignments'];

$sql = "
    SELECT 
        COUNT(CASE WHEN status = 'Present' THEN 1 END) AS classes_attended,
        COUNT(CASE WHEN status = 'Absent' THEN 1 END) AS classes_missed
    FROM 
        attendance
    WHERE 
        student_email = '$email'"; // Changed to student_email

$result = mysqli_query($conn, $sql);

$attendedData = 0;
$missedData = 0;

if ($row = mysqli_fetch_assoc($result)) {
    $attendedData = $row['classes_attended'];
    $missedData = $row['classes_missed'];
}

echo "<script>
    const classesAttended = [$attendedData]; // Number of classes attended
    const classesMissed = [$missedData]; // Number of classes missed
</script>";

$email = $_SESSION['email'];  // Changed to email

// Fetch user details
$stmt = $conn->prepare("SELECT name, department, year FROM students WHERE email = ?"); // Changed to email
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($name, $department, $year);

if (!$stmt->fetch()) {
    echo "Error fetching user details.";
    exit();
}
$stmt->close();

$department = $_SESSION['department'];
$year = $_SESSION['year'];

$schedules_query = "SELECT * FROM class_schedules WHERE department = ? AND year = ?";
$stmt = $conn->prepare($schedules_query);

$stmt->bind_param("si", $department, $year);

$stmt->execute();

$schedules_result = $stmt->get_result();

$schedules = $schedules_result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
  
$assignments_query = "SELECT * FROM assignments WHERE  year = ?";
$stmt = $conn->prepare($assignments_query);
$stmt->bind_param("i",  $year);
$stmt->execute();
$assignments_result = $stmt->get_result();
$assignments = $assignments_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$courses_query = "SELECT * FROM courses";   
$stmt = $conn->prepare($courses_query);

$stmt->execute();
$courses_result = $stmt->get_result();
$courses = $courses_result->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$conn->close();

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>
