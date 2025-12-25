<?php
session_start();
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
$username = $_SESSION['username'];


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (empty($username)) {
    echo "Username is empty or not set.";
    exit();
}
$yearlyCourseCounts = array();

// Query to fetch course counts by year
$query = "
    SELECT 
        SUBSTRING(course_code, LENGTH(course_code) - 1, 1) AS course_year,  -- Extract the last digit of the course code
        COUNT(*) AS total_courses
    FROM 
        courses
    WHERE 
        SUBSTRING(course_code, LENGTH(course_code) - 1, 1) IN ('1', '2', '3', '4')  -- Only consider course codes ending with 1, 2, 3, or 4
    GROUP BY 
        course_year
    ORDER BY 
        course_year;
";

// Execute the query and handle errors
$result = $conn->query($query);
if (!$result) {
    die("Query failed: " . $conn->error);
}

$courseCounts = [0, 0, 0, 0];  // Initialize course count array for Year 1 to Year 4

// Fetch results and populate the array
while ($row = $result->fetch_assoc()) {
    $course_year = $row['course_year'];
    $total_courses = $row['total_courses'];

    // Map the course year to the correct index (0 for Year 1, 1 for Year 2, etc.)
    if ($course_year >= 1 && $course_year <= 4) {
        $courseCounts[$course_year - 1] = $total_courses;
    }
}

// Ensure all years have a value, even if no courses exist for a year
foreach ($courseCounts as $index => $count) {
    if (!isset($courseCounts[$index])) {
        $courseCounts[$index] = 0;
    }
}
?>

<!-- Debugging: Check if $courseCounts is populated correctly -->
<pre>
<?php print_r($courseCounts); ?>
</pre>

<script>
// Ensure PHP data is correctly passed to JavaScript
var courseCounts = <?php echo json_encode($courseCounts); ?>;

// Create a line chart for course enrollment by year
var ctxCourse = document.getElementById('courseEnrollmentChart').getContext('2d');
new Chart(ctxCourse, {
    type: 'line',  // Line chart for course enrollment
    data: {
        labels: ['Year 1', 'Year 2', 'Year 3', 'Year 4'],  // Labels for years
        datasets: [{
            label: 'Total Courses',
            data: courseCounts,  // PHP array passed here as chart data
            borderColor: '#36D1DC',  // Line color
            backgroundColor: 'rgba(54, 209, 220, 0.2)',  // Line background fill color
            borderWidth: 2,
            fill: true,  // Fill area under the line
            tension: 0.4  // Smooth line
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,  // Ensure y-axis starts from zero
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)',  // Grid line color
                },
                ticks: {
                    color: '#333',  // Tick color
                    font: {
                        size: 13,
                        weight: 'bold'
                    }
                }
            },
            x: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.2)',  // Subtle grid line color
                },
                ticks: {
                    color: '#333',  // Tick color for x-axis
                    font: {
                        size: 13,
                        weight: 'bold'
                    }
                }
            }
        },
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    color: '#333',  // Color for legend labels
                    font: {
                        size: 16
                    }
                }
            },
            tooltip: {
                enabled: true,
                backgroundColor: 'rgba(0, 0, 0, 0.7)',  // Tooltip background color
                titleColor: '#fff',  // Tooltip title color
                bodyColor: '#fff',  // Tooltip body text color
                borderColor: '#36D1DC',  // Tooltip border color
                borderWidth: 2,
                caretSize: 8,  // Caret size (small triangle)
                cornerRadius: 6,  // Rounded corners for tooltip
                padding: 15  // Padding inside tooltip
            }
        }
    }
});
</script>
