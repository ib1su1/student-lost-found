<?php

session_start();

include("../config/db_connect.php");

// Only administrators can run matching
if (
    !isset($_SESSION["User_ID"]) ||
    !isset($_SESSION["Role"]) ||
    $_SESSION["Role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$created_matches = 0;

// Calculate similarity between two pieces of text
function similarity($text1, $text2) {

    $words1 = preg_split('/[^a-z0-9]+/i', strtolower($text1));
    $words2 = preg_split('/[^a-z0-9]+/i', strtolower($text2));

    $stop_words = [
        "the", "and", "for", "with", "this",
        "that", "was", "are", "has", "have",
        "from", "near", "item"
    ];

    $words1 = array_unique(array_filter($words1, function($word) use ($stop_words) {
        return strlen($word) > 1 && !in_array($word, $stop_words, true);
    }));

    $words2 = array_unique(array_filter($words2, function($word) use ($stop_words) {
        return strlen($word) > 1 && !in_array($word, $stop_words, true);
    }));

    if (count($words1) === 0 || count($words2) === 0) {
        return 0;
    }

    $common = array_intersect($words1, $words2);

    $total = max(count($words1), count($words2));

    return (count($common) / $total) * 100;
}


// Calculate overall match score
function calculateMatchScore($lost, $found) {

    $score = 0;

    // Category comparison: 30 points
    if (strcasecmp($lost["category"], $found["category"]) === 0) {
        $score += 30;
    }

    // Item name comparison: 50 points
    $score += similarity(
        $lost["item_name"],
        $found["item_name"]
    ) * 0.50;

    // Description comparison: 15 points
    $score += similarity(
        $lost["description"],
        $found["description"]
    ) * 0.15;

    // Location comparison: 5 points
    $score += similarity(
        $lost["location"],
        $found["location"]
    ) * 0.05;

    return round($score, 2);
}


// Run matching only when the administrator submits the form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        $message = "Invalid request. Please try again.";

    } else {

        // Get open lost reports
        $lost_result = $conn->query("
            SELECT *
            FROM Item_Reports
            WHERE report_type = 'lost'
            AND approval_status = 'not_required'
            AND report_status = 'open'
        ");

        // Get approved open found reports
        $found_result = $conn->query("
            SELECT *
            FROM Item_Reports
            WHERE report_type = 'found'
            AND approval_status = 'approved'
            AND report_status = 'open'
        ");

        if (!$lost_result || !$found_result) {

            $message = "Unable to retrieve reports for matching.";

        } else {

            $lost_reports = $lost_result->fetch_all(MYSQLI_ASSOC);
            $found_reports = $found_result->fetch_all(MYSQLI_ASSOC);

            // Prepare database statements
            $match_stmt = $conn->prepare("
                INSERT IGNORE INTO Matches
                (
                    lost_report_id,
                    found_report_id,
                    match_status,
                    match_score
                )
                VALUES (?, ?, 'pending', ?)
            ");

            $notification_stmt = $conn->prepare("
                INSERT INTO Notifications
                (
                    user_id,
                    match_id,
                    message,
                    is_read,
                    email_status
                )
                VALUES (?, ?, ?, 0, 'pending')
            ");

            if (!$match_stmt || !$notification_stmt) {

                $message = "Unable to prepare matching operations.";

            } else {

                foreach ($lost_reports as $lost) {

                    foreach ($found_reports as $found) {

                        $score = calculateMatchScore($lost, $found);

                        // Only create matches with a score of 50 or more
                        if ($score >= 50) {

                            $lost_id = (int)$lost["report_id"];
                            $found_id = (int)$found["report_id"];

                            $match_stmt->bind_param(
                                "iid",
                                $lost_id,
                                $found_id,
                                $score
                            );

                            if ($match_stmt->execute()) {

                                // Only notify when a new match is created
                                if ($match_stmt->affected_rows === 1) {

                                    $match_id = $conn->insert_id;

                                    $lost_user = (int)$lost["user_id"];
                                    $found_user = (int)$found["user_id"];

                                    $notification_message =
                                        "A possible match has been identified for your item. Please review the details and verify ownership.";

                                    // Notify owner of lost item
                                    $notification_stmt->bind_param(
                                        "iis",
                                        $lost_user,
                                        $match_id,
                                        $notification_message
                                    );

                                    $notification_stmt->execute();

                                    // Notify owner of found item if different student
                                    if ($found_user !== $lost_user) {

                                        $notification_stmt->bind_param(
                                            "iis",
                                            $found_user,
                                            $match_id,
                                            $notification_message
                                        );

                                        $notification_stmt->execute();
                                    }

                                    $created_matches++;
                                }
                            }
                        }
                    }
                }

                $match_stmt->close();
                $notification_stmt->close();

                $message = "Matching completed successfully. New potential matches created: "
                    . $created_matches;

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Automatic Item Matching</title>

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
    max-width: 750px;
    background: white;
    margin: 40px auto;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

button {
    background: #0b5d3b;
    color: white;
    padding: 13px 22px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #08452c;
}

.message {
    background: #d8f3dc;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.back {
    display: inline-block;
    background: #777;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
}

.warning {
    background: #fff3cd;
    padding: 15px;
    border-radius: 5px;
    margin: 20px 0;
}

</style>

</head>

<body>

<header>

    <h1>Automatic Item Matching</h1>

    <p>Find possible matches between lost and found reports</p>

</header>


<div class="container">

    <a href="dashboard.php" class="back">
        Back to Dashboard
    </a>

    <h2>Run Matching Process</h2>

    <p>
        Click the button below to compare open lost-item
        reports with approved found-item reports.
    </p>

    <div class="warning">

        <strong>Important:</strong>

        The system identifies possible matches only.
        Students must verify ownership before an item
        is returned.

    </div>

    <?php if ($message !== ""): ?>

        <div class="message">

            <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>

        </div>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
        >

        <button type="submit">
            Run Automatic Matching
        </button>

    </form>

</div>

</body>

</html>

<?php
$conn->close();
?>  