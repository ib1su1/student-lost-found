<?php

session_start();

include("../config/db_connect.php");

// Only logged-in students can access this page
if (
    !isset($_SESSION["User_ID"]) ||
    !isset($_SESSION["Role"]) ||
    $_SESSION["Role"] !== "student"
) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["User_ID"];

$message = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Mark notification as read
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $notification_id = filter_input(
        INPUT_POST,
        "notification_id",
        FILTER_VALIDATE_INT
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        $message = "Invalid request. Please try again.";

    } elseif (!$notification_id) {

        $message = "Invalid notification.";

    } else {

        // Only update notifications belonging to this student
        $stmt = $conn->prepare("
            UPDATE Notifications
            SET is_read = 1
            WHERE notification_id = ?
            AND user_id = ?
        ");

        $stmt->bind_param(
            "ii",
            $notification_id,
            $user_id
        );

        if ($stmt->execute()) {
            $message = "Notification marked as read.";
        } else {
            $message = "Unable to update notification.";
        }

        $stmt->close();

        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
}

// Fetch this student's notifications
$sql = "
    SELECT
        n.notification_id,
        n.message,
        n.is_read,
        n.email_status,
        n.created_at,
        m.match_id,
        m.match_status,
        m.match_score,
        lost.item_name AS lost_item,
        found.item_name AS found_item

    FROM Notifications n

    LEFT JOIN Matches m
        ON n.match_id = m.match_id

    LEFT JOIN Item_Reports lost
        ON m.lost_report_id = lost.report_id

    LEFT JOIN Item_Reports found
        ON m.found_report_id = found.report_id

    WHERE n.user_id = ?

    ORDER BY n.created_at DESC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();

// Count unread notifications
$count_stmt = $conn->prepare("
    SELECT COUNT(*) AS unread_count
    FROM Notifications
    WHERE user_id = ? AND is_read = 0
");

$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();

$count_result = $count_stmt->get_result();

$unread_count = $count_result->fetch_assoc()["unread_count"];

$count_stmt->close();

function clean($value) {
    return htmlspecialchars(
        $value ?? "",
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Notifications</title>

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
    max-width: 1000px;
    margin: 30px auto;
}

.notification-card {
    background: white;
    padding: 20px;
    margin-bottom: 18px;
    border-radius: 7px;
    border-left: 5px solid #d4af37;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.unread {
    background: #fffbea;
}

.read {
    opacity: 0.8;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    background: #e8eee9;
    border-radius: 5px;
}

button {
    background: #0b5d3b;
    color: white;
    border: none;
    padding: 10px 16px;
    border-radius: 5px;
    cursor: pointer;
}

.back {
    display: inline-block;
    background: #777;
    color: white;
    padding: 10px 16px;
    border-radius: 5px;
    text-decoration: none;
    margin-bottom: 20px;
}

.message {
    background: #d8f3dc;
    padding: 12px;
    border-radius: 5px;
}

.empty {
    background: white;
    padding: 25px;
    text-align: center;
    border-radius: 7px;
}

</style>

</head>

<body>

<header>

    <h1>My Notifications</h1>

    <p>Stay updated about your lost and found reports</p>

</header>


<div class="container">

    <a href="dashboard.php" class="back">
        Back to Dashboard
    </a>

    <h2>
        Unread Notifications:
        <?php echo (int)$unread_count; ?>
    </h2>


    <?php if ($message !== ""): ?>

        <p class="message">
            <?php echo clean($message); ?>
        </p>

    <?php endif; ?>


    <?php if ($result->num_rows > 0): ?>

        <?php while ($notification = $result->fetch_assoc()): ?>

            <div class="notification-card
                <?php echo ((int)$notification["is_read"] === 0)
                    ? "unread"
                    : "read"; ?>">

                <h3>Notification</h3>

                <p>
                    <?php echo clean($notification["message"]); ?>
                </p>


                <?php if ($notification["match_id"] !== null): ?>

                    <hr>

                    <p>
                        <strong>Lost Item:</strong>
                        <?php echo clean($notification["lost_item"]); ?>
                    </p>

                    <p>
                        <strong>Found Item:</strong>
                        <?php echo clean($notification["found_item"]); ?>
                    </p>

                    <p>
                        <strong>Match Status:</strong>
                        <?php echo ucfirst(clean($notification["match_status"])); ?>
                    </p>

                    <?php if ($notification["match_score"] !== null): ?>

                        <p>
                            <strong>Match Score:</strong>
                            <?php echo clean($notification["match_score"]); ?>%
                        </p>

                    <?php endif; ?>

                <?php endif; ?>


                <p>
                    <strong>Date:</strong>
                    <?php echo clean($notification["created_at"]); ?>
                </p>

                <p>
                    <strong>Read Status:</strong>

                    <span class="status">

                        <?php
                        echo ((int)$notification["is_read"] === 1)
                            ? "Read"
                            : "Unread";
                        ?>

                    </span>

                </p>


                <?php if ((int)$notification["is_read"] === 0): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo clean($_SESSION["csrf_token"]); ?>"
                        >

                        <input
                            type="hidden"
                            name="notification_id"
                            value="<?php echo (int)$notification["notification_id"]; ?>"
                        >

                        <button type="submit">
                            Mark as Read
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">

            <h3>No Notifications Yet</h3>

            <p>
                When the system identifies possible matches
                for your reports, notifications will appear here.
            </p>

        </div>

    <?php endif; ?>

</div>

</body>

</html>

<?php

$stmt->close();
$conn->close();

?>