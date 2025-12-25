<?php
// Database connection
$conn = mysqli_connect('localhost', 'root', '', 'class_connect');
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Retrieve attendance data grouped by month and calculate the percentage of students present
$query = "
    SELECT 
        month,
        COUNT(CASE WHEN status = 'Present' THEN 1 END) AS present_count, 
        COUNT(*) AS total_count,
        ROUND(COUNT(CASE WHEN status = 'Present' THEN 1 END) / COUNT(*) * 100, 2) AS attendance_percentage
    FROM attendance
    GROUP BY month
    ORDER BY month ASC
";
$result = mysqli_query($conn, $query);

// Initialize arrays for JavaScript
$months = [];
$attendanceData = [];

while ($row = mysqli_fetch_assoc($result)) {
    $months[] = $row['month'];
    $attendanceData[] = $row['attendance_percentage'];
}

// Convert PHP arrays to JavaScript arrays
echo "<script>
    var months = " . json_encode($months) . ";
    var attendanceData = " . json_encode($attendanceData) . ";
</script>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Chart</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #333;
            color: white;
            text-align: center;
        }
        canvas {
            max-width: 80%;
            margin: 20px auto;
        }
    </style>
</head>
<body>
    <h2>Monthly Attendance Percentage</h2>
    <canvas id="attendanceChart"></canvas>

    <script>
        var ctxAttendance = document.getElementById('attendanceChart').getContext('2d');
        if (ctxAttendance) {
            var attendanceChart = new Chart(ctxAttendance, {
                type: 'bar',
                data: {
                    labels: months.map(month => new Date(0, month - 1).toLocaleString('default', { month: 'long' })), // Convert month numbers to names
                    datasets: [{
                        label: 'Attendance Percentage',
                        data: attendanceData,
                        backgroundColor: 'rgba(0, 204, 255, 0.6)', // Light Blue color for bars
                        borderColor: 'rgba(0, 204, 255, 1)', // Brighter Blue for the border
                        borderWidth: 2,
                        barThickness: 10, // Slightly thicker bars for better visibility
                        borderRadius: 8, // Rounded corners for bars
                        hoverBackgroundColor: 'rgba(0, 153, 204, 0.8)', // Darker Blue on hover
                        hoverBorderColor: 'rgba(0, 153, 204, 1)', // Darker border on hover
                    }]
                },
                options: {
                    responsive: true, // Ensures responsiveness
                    maintainAspectRatio: false, // Allows flexible height
                    scales: {
                        x: {
                            ticks: {
                                color: 'white', // White color for x-axis ticks
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                }
                            },
                            grid: {
                                color: '#444', // Darker grid lines for a sleek look
                                borderColor: '#333' // Slightly darker border color for grid
                            }
                        },
                        y: {
                            ticks: {
                                color: 'white', // White color for y-axis ticks
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                }
                            },
                            grid: {
                                color: '#444',
                                borderColor: '#333'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top', // Position the legend on top
                            labels: {
                                color: 'white', // Legend text color
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)', // Dark tooltip background
                            bodyColor: '#fff', // Tooltip text color
                            borderColor: '#333', // Tooltip border color
                            borderWidth: 1
                        }
                    },
                    elements: {
                        bar: {
                            borderSkipped: 'bottom', // Ensures bars only have a bottom border
                        }
                    },
                    layout: {
                        padding: {
                            top: 20, // Adds some space above the chart
                            bottom: 20 // Adds space at the bottom of the chart
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
