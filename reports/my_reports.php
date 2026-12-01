<?php

session_start();

include("../config/db_connect.php");

// Check student login
if (
    !isset($_SESSION["User_ID"]) ||
    $_SESSION["Role"] !== "student"
) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["User_ID"];

// Fetch reports belonging to the logged-in student
$sql = "
    SELECT *
    FROM Item_Reports
    WHERE user_id = ?
    ORDER BY created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Reports</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f7f3e8;
    margin: 0;
    color: #263b2f;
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

.report-card {
    background: white;
    padding: 20px;
    margin-bottom: 20px;
    border-left: 5px solid #d4af37;
    border-radius: 7px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.report-card h3 {
    color: #0b5d3b;
}

.type {
    font-weight: bold;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 4px;
    background: #eee;
}

.edit-btn {
    display: inline-block;
    background: #0b5d3b;
    color: white;
    padding: 10px 18px;
    text-decoration: none;
    border-radius: 5px;
}

.back-btn {
    display: inline-block;
    background: #777;
    color: white;
    padding: 10px 18px;
    text-decoration: none;
    border-radius: 5px;
    margin-bottom: 20px;
}

.no-reports {
    background: white;
    padding: 25px;
    text-align: center;
    border-radius: 7px;
}

</style>

</head>

<body>

<header>

    <h1>My Reports</h1>

    <p>Manage your lost and found item reports</p>

</header>


<div class="container">

    <a href="../student/dashboard.php" class="back-btn">
        Back to Dashboard
    </a>

    <h2>My Submitted Reports</h2>


    <?php if ($result->num_rows > 0): ?>

        <?php while ($report = $result->fetch_assoc()): ?>

            <div class="report-card">

                <h3>
                    <?php echo clean($report["item_name"]); ?>
                </h3>

                <p>
                    <strong>Report Type:</strong>

                    <span class="type">
                        <?php echo strtoupper(clean($report["report_type"])); ?>
                    </span>
                </p>

                <p>
                    <strong>Category:</strong>
                    <?php echo clean($report["category"]); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo clean($report["description"]); ?>
                </p>

                <p>
                    <strong>Location:</strong>
                    <?php echo clean($report["location"]); ?>
                </p>

                <p>
                    <strong>Incident Date:</strong>
                    <?php echo clean($report["incident_date"]); ?>
                </p>

                <p>
                    <strong>Approval Status:</strong>

                    <span class="status">
                        <?php echo ucfirst(clean($report["approval_status"])); ?>
                    </span>

                </p>

                <p>
                    <strong>Report Status:</strong>
                    <?php echo ucfirst(clean($report["report_status"])); ?>
                </p>

                <p>
                    <strong>Date Submitted:</strong>
                    <?php echo clean($report["created_at"]); ?>
                </p>

                <a
                    href="edit_report.php?id=<?php echo (int)$report["report_id"]; ?>"
                    class="edit-btn"
                >
                    Edit Report
                </a>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="no-reports">

            <h3>You Have Not Submitted Any Reports</h3>

            <p>Your lost and found reports will appear here.</p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php

$stmt->close();
$conn->close();

?>