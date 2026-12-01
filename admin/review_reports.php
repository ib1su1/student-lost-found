<?php

session_start();

include("../config/db_connect.php");

// Protect administrator page
if (
    !isset($_SESSION["User_ID"]) ||
    $_SESSION["Role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Process approval or rejection
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $report_id = filter_input(
        INPUT_POST,
        "report_id",
        FILTER_VALIDATE_INT
    );

    $decision = $_POST["decision"] ?? "";

    $review_note = trim($_POST["review_note"] ?? "");

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {

        $message = "Invalid request. Please refresh the page.";
        $message_type = "error";

    } elseif (
        !$report_id ||
        !in_array($decision, ["approved", "rejected"], true)
    ) {

        $message = "Invalid report or decision.";
        $message_type = "error";

    } else {

        try {

            $conn->begin_transaction();

            // Check that the report is a pending found report
            $check_sql = "SELECT report_id
                          FROM Item_Reports
                          WHERE report_id = ?
                          AND report_type = 'found'
                          AND approval_status = 'pending'
                          FOR UPDATE";

            $check_stmt = $conn->prepare($check_sql);

            $check_stmt->bind_param("i", $report_id);

            $check_stmt->execute();

            $result = $check_stmt->get_result();

            if ($result->num_rows !== 1) {

                throw new Exception(
                    "This report is no longer pending or does not exist."
                );

            }

            $check_stmt->close();

            // Update report approval status
            $update_sql = "UPDATE Item_Reports
                           SET approval_status = ?
                           WHERE report_id = ?";

            $update_stmt = $conn->prepare($update_sql);

            $update_stmt->bind_param(
                "si",
                $decision,
                $report_id
            );

            if (!$update_stmt->execute()) {

                throw new Exception("Could not update report.");

            }

            $update_stmt->close();

            // Record administrator decision
            $admin_id = $_SESSION["User_ID"];

            $review_sql = "INSERT INTO Admin_Reviews
                           (report_id, admin_id, decision, review_note)
                           VALUES (?, ?, ?, ?)";

            $review_stmt = $conn->prepare($review_sql);

            $review_stmt->bind_param(
                "iiss",
                $report_id,
                $admin_id,
                $decision,
                $review_note
            );

            if (!$review_stmt->execute()) {

                throw new Exception("Could not save review record.");

            }

            $review_stmt->close();

            // Save all database changes
            $conn->commit();

            $message = "Report successfully " . $decision . ".";
            $message_type = "success";

            // Generate a new token after processing
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        } catch (Exception $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $message_type = "error";

        }
    }
}

// Retrieve pending found reports
$sql = "SELECT
            Item_Reports.*,
            Users.full_name
        FROM Item_Reports
        INNER JOIN Users
            ON Item_Reports.user_id = Users.user_id
        WHERE Item_Reports.report_type = 'found'
        AND Item_Reports.approval_status = 'pending'
        ORDER BY Item_Reports.created_at DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Review Found Reports</title>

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
            width: 92%;
            max-width: 1000px;
            margin: 30px auto;
        }

        .report {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .report h3 {
            color: #0b5d3b;
        }

        .pending {
            background: #fff3cd;
            color: #856404;
            padding: 8px 12px;
            border-radius: 5px;
            display: inline-block;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        textarea {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
            min-height: 70px;
        }

        button {
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            margin-top: 15px;
        }

        .approve {
            background: #0b5d3b;
        }

        .reject {
            background: #a83232;
            margin-left: 8px;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #0b5d3b;
            text-decoration: none;
        }

        .empty {
            background: white;
            padding: 25px;
            text-align: center;
            border-radius: 8px;
        }

    </style>

</head>

<body>

<header>

    <h1>Found-Item Report Approval</h1>

    <p>Administrator Management Panel</p>

</header>

<div class="container">

    <a class="back" href="dashboard.php">
        &larr; Back to Dashboard
    </a>

    <h2>Pending Found-Item Reports</h2>

    <?php if (!empty($message)): ?>

        <div class="message <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($report = $result->fetch_assoc()): ?>

            <div class="report">

                <h3>
                    <?php echo htmlspecialchars($report["item_name"]); ?>
                </h3>

                <span class="pending">Pending Approval</span>

                <p>
                    <strong>Submitted by:</strong>
                    <?php echo htmlspecialchars($report["full_name"]); ?>
                </p>

                <p>
                    <strong>Category:</strong>
                    <?php echo htmlspecialchars($report["category"]); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo nl2br(htmlspecialchars($report["description"])); ?>
                </p>

                <p>
                    <strong>Location:</strong>
                    <?php echo htmlspecialchars($report["location"]); ?>
                </p>

                <p>
                    <strong>Date Found:</strong>
                    <?php echo htmlspecialchars($report["incident_date"]); ?>
                </p>

                <form method="POST" action="">

                    <input
                        type="hidden"
                        name="report_id"
                        value="<?php echo $report["report_id"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                    >

                    <label>Review Note</label>

                    <textarea
                        name="review_note"
                        placeholder="Enter reason for approval or rejection (optional)"
                    ></textarea>

                    <button
                        type="submit"
                        name="decision"
                        value="approved"
                        class="approve"
                    >
                        Approve Report
                    </button>

                    <button
                        type="submit"
                        name="decision"
                        value="rejected"
                        class="reject"
                    >
                        Reject Report
                    </button>

                </form>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">

            <h3>No Pending Reports</h3>

            <p>There are currently no found-item reports awaiting approval.</p>

        </div>

    <?php endif; ?>

</div>

</body>

</html>