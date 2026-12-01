<?php

session_start();

include("../config/db_connect.php");

// Protect administrator dashboard
if (
    !isset($_SESSION["User_ID"]) ||
    $_SESSION["Role"] !== "admin"
) {

    header("Location: login.php");
    exit();

}

// Count registered students
$student_sql = "SELECT COUNT(*) AS total
                FROM Users
                WHERE role = 'student'";

$student_result = mysqli_query($conn, $student_sql);

$student_data = mysqli_fetch_assoc($student_result);

$total_students = $student_data["total"];


// Count lost reports
$lost_sql = "SELECT COUNT(*) AS total
             FROM Item_Reports
             WHERE report_type = 'lost'";

$lost_result = mysqli_query($conn, $lost_sql);

$lost_data = mysqli_fetch_assoc($lost_result);

$total_lost = $lost_data["total"];


// Count found reports
$found_sql = "SELECT COUNT(*) AS total
              FROM Item_Reports
              WHERE report_type = 'found'";

$found_result = mysqli_query($conn, $found_sql);

$found_data = mysqli_fetch_assoc($found_result);

$total_found = $found_data["total"];


// Count pending found reports
$pending_sql = "SELECT COUNT(*) AS total
                FROM Item_Reports
                WHERE report_type = 'found'
                AND approval_status = 'pending'";

$pending_result = mysqli_query($conn, $pending_sql);

$pending_data = mysqli_fetch_assoc($pending_result);

$total_pending = $pending_data["total"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Dashboard</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f6f4;
            margin: 0;
        }

        header {
            background: #0b5d3b;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 30px auto;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .statistics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .card h3 {
            color: #555;
        }

        .card h2 {
            color: #0b5d3b;
            font-size: 30px;
        }

        .menu {
            background: white;
            padding: 25px;
            margin-top: 25px;
            border-radius: 8px;
        }

        .menu a {
            display: inline-block;
            padding: 12px 18px;
            margin: 8px;
            background: #0b5d3b;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .menu a:hover {
            background: #08472d;
        }

        .logout {
            background: #a83232 !important;
        }

    </style>

</head>

<body>

    <header>

        <h1>Administrator Dashboard</h1>

        <p>Student Lost-and-Found Management System</p>

    </header>

    <div class="container">

        <div class="welcome">

            <h2>
                Welcome,
                <?php echo htmlspecialchars($_SESSION["Full_Name"]); ?>!
            </h2>

            <p>You are logged in as an administrator.</p>

        </div>

        <div class="statistics">

            <div class="card">

                <h3>Total Students</h3>

                <h2><?php echo $total_students; ?></h2>

            </div>

            <div class="card">

                <h3>Lost Reports</h3>

                <h2><?php echo $total_lost; ?></h2>

            </div>

            <div class="card">

                <h3>Found Reports</h3>

                <h2><?php echo $total_found; ?></h2>

            </div>

            <div class="card">

                <h3>Pending Approvals</h3>

                <h2><?php echo $total_pending; ?></h2>

            </div>

        </div>

        <div class="menu">

            <h2>Administrator Functions</h2>

            <a href="review_reports.php">
                Review Found Reports
            </a>

            <a href="manage_students.php">
                Manage Students
            </a>

            <a href="dashboard.php">
                Refresh Dashboard
            </a>

            <a href="logout.php" class="logout">
                Logout
            </a>

            <a href="run_matching.php">Run Automatic Item Matching</a>

        </div>

    </div>

</body>

</html>