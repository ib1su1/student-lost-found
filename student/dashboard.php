<?php

session_start();

include("../config/db_connect.php");

// Check whether the student is logged in
if (
    !isset($_SESSION["User_ID"]) ||
    !isset($_SESSION["Role"]) ||
    $_SESSION["Role"] !== "student"
) {
    header("Location: ../auth/login.php");
    exit();
}

// Get logged-in student's ID
$user_id = (int) $_SESSION["User_ID"];

// Count student's lost reports
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM Item_Reports
    WHERE user_id = ? AND report_type = 'lost'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$lost_result = $stmt->get_result();
$lost_count = $lost_result->fetch_assoc()["total"];

$stmt->close();


// Count student's found reports
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM Item_Reports
    WHERE user_id = ? AND report_type = 'found'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$found_result = $stmt->get_result();
$found_count = $found_result->fetch_assoc()["total"];

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f7f3e8;
            color: #263b2f;
        }

        header {
            background: #0b5d3b;
            color: white;
            padding: 25px;
            text-align: center;
        }

        header h1 {
            margin-bottom: 8px;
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
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .cards {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            flex: 1;
            min-width: 200px;
            border-left: 5px solid #d4af37;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .card h2 {
            color: #0b5d3b;
            font-size: 30px;
        }

        .actions {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .actions h2 {
            margin-bottom: 20px;
        }

        .actions a {
            display: inline-block;
            background: #0b5d3b;
            color: white;
            padding: 13px 20px;
            margin: 8px;
            text-decoration: none;
            border-radius: 5px;
            transition: 0.3s;
        }

        .actions a:hover {
            background: #08452c;
        }

        .actions .logout {
            background: #b83232;
        }

        .actions .logout:hover {
            background: #8f2020;
        }

        footer {
            background: #0b5d3b;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 40px;
        }

        @media (max-width: 600px) {

            .container {
                width: 95%;
            }

            .actions a {
                display: block;
                text-align: center;
                margin: 10px 0;
            }

        }

    </style>

</head>

<body>

    <!-- HEADER -->

    <header>

        <h1>Student Dashboard</h1>

        <p>Student Lost-and-Found Management System</p>

    </header>


    <div class="container">

        <!-- WELCOME SECTION -->

        <div class="welcome">

            <h2>
                Welcome,
                <?php echo htmlspecialchars($_SESSION["Full_Name"]); ?>!
            </h2>

            <p>
                Welcome to your student dashboard.
                You can report lost items, report found items,
                and search for missing belongings.
            </p>

        </div>


        <!-- REPORT SUMMARY CARDS -->

        <div class="cards">

            <div class="card">

                <h2><?php echo $lost_count; ?></h2>

                <p>My Lost Reports</p>

            </div>


            <div class="card">

                <h2><?php echo $found_count; ?></h2>

                <p>My Found Reports</p>

            </div>

        </div>


        <!-- STUDENT SERVICES -->

        <div class="actions">

            <h2>Student Services</h2>

            <a href="../reports/lost.php">
                Report Lost Item
            </a>

            <a href="../reports/found.php">
                Report Found Item
            </a>

            <a href="../reports/search.php">
                Search Items
            </a>

            <a href="../reports/my_reports.php">
                My Reports
            </a>

            <a href="notifications.php">
                Notifications
            </a>

            <!-- CORRECTED LOGOUT LINK -->

            <a href="../logout.php" class="logout">
                Logout
            </a>

        </div>

    </div>


    <!-- FOOTER -->

    <footer>

        <p>
            Student Lost-and-Found Management System
        </p>

    </footer>

</body>

</html>

<?php

$conn->close();

?> 