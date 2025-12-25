<?php
// Include database connection
include 'db_connection.php';

// Check if `id` is provided in the GET request (to display the update form)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = intval($_GET['id']); // Sanitize input

    // Fetch the schedule details by ID
    $sql = "SELECT * FROM class_schedules WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $schedule = $result->fetch_assoc();

    // Check if the schedule exists
    if (!$schedule) {
        die("Schedule not found.");
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle the form submission to update the schedule
    $id = intval($_POST['id']); // Sanitize input
    $course_name = $_POST['course_name'];
    $class_date = $_POST['class_date'];
    $class_time = $_POST['class_time'];
    $teacher_name = $_POST['teacher_name'];
    $department = $_POST['department'];
    $year = intval($_POST['year']); // Ensure `year` is an integer

    // Update the schedule in the database
    $sql = "UPDATE class_schedules SET course_name = ?, class_date = ?, class_time = ?, teacher_name = ?, department = ?, year = ? WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssssssi", $course_name, $class_date, $class_time, $teacher_name, $department, $year, $id);

    if ($stmt->execute()) {
        // Redirect to the main schedules page after successful update
        header("Location: schedules.php");
        exit();
    } else {
        echo "Error updating schedule.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Schedule</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            text-align: center;
            padding: 20px;
        }
        form {
            display: inline-block;
            text-align: left;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        form label {
            display: block;
            margin: 10px 0 5px;
        }
        form input, form select {
            width: 100%;
            padding: 8px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        form button {
            padding: 10px 20px;
            background-color: #007bff;
            border: none;
            color: #fff;
            border-radius: 5px;
            cursor: pointer;
        }
        form button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <h1>Update Schedule</h1>

    <!-- Display the update form with the schedule data -->
    <form action="update_schedule.php" method="POST">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($schedule['id']); ?>">

        <label>Course Name:</label>
        <input type="text" name="course_name" value="<?php echo htmlspecialchars($schedule['course_name']); ?>" required>

        <label>Date:</label>
        <input type="date" name="class_date" value="<?php echo htmlspecialchars($schedule['class_date']); ?>" required>

        <label>Time:</label>
        <input type="time" name="class_time" value="<?php echo htmlspecialchars($schedule['class_time']); ?>" required>

        <label>Teacher Name:</label>
        <input type="text" name="teacher_name" value="<?php echo htmlspecialchars($schedule['teacher_name']); ?>" required>

        <label>Department:</label>
        <input type="text" name="department" value="<?php echo htmlspecialchars($schedule['department']); ?>" required>

        <label>Year:</label>
        <input type="number" name="year" value="<?php echo htmlspecialchars($schedule['year']); ?>" required>

        <button type="submit">Update Schedule</button>
    </form>
</body>
</html>
