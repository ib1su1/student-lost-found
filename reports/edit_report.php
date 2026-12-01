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

// Get report ID
$report_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$report_id) {
    die("Invalid report ID.");
}

// Fetch only this student's report
$stmt = $conn->prepare("
    SELECT *
    FROM Item_Reports
    WHERE report_id = ? AND user_id = ?
");

$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Report not found or you are not allowed to edit it.");
}

$report = $result->fetch_assoc();
$stmt->close();

// Allowed categories
$categories = [
    "Electronics",
    "Documents",
    "Bags",
    "Clothing",
    "Accessories",
    "Books",
    "Other"
];

$message = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $message = "Invalid form submission. Please try again.";
    } else {

        $item_name = trim($_POST["item_name"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $incident_date = trim($_POST["incident_date"] ?? "");

        if (
            $item_name === "" ||
            $category === "" ||
            $description === "" ||
            $location === "" ||
            $incident_date === ""
        ) {
            $message = "Please complete all fields.";

        } elseif (!in_array($category, $categories, true)) {

            $message = "Please select a valid category.";

        } else {

            $date = DateTime::createFromFormat("!Y-m-d", $incident_date);

            if (
                !$date ||
                $date->format("Y-m-d") !== $incident_date ||
                $incident_date > date("Y-m-d")
            ) {

                $message = "Please enter a valid date that is not in the future.";

            } else {

                // Found reports must be reviewed again after editing
                if ($report["report_type"] === "found") {
                    $approval_status = "pending";
                } else {
                    $approval_status = "not_required";
                }

                $update = $conn->prepare("
                    UPDATE Item_Reports
                    SET
                        item_name = ?,
                        category = ?,
                        description = ?,
                        location = ?,
                        incident_date = ?,
                        approval_status = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE report_id = ? AND user_id = ?
                ");

                $update->bind_param(
                    "ssssssii",
                    $item_name,
                    $category,
                    $description,
                    $location,
                    $incident_date,
                    $approval_status,
                    $report_id,
                    $user_id
                );

                if ($update->execute()) {

                    $update->close();

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    header("Location: my_reports.php");
                    exit();

                } else {

                    $message = "Unable to update the report. Please try again.";
                    $update->close();

                }

            }
        }

        // Keep submitted values in the form if validation fails
        $report["item_name"] = $item_name;
        $report["category"] = $category;
        $report["description"] = $description;
        $report["location"] = $location;
        $report["incident_date"] = $incident_date;
    }
}

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Report</title>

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
    text-align: center;
    padding: 20px;
}

.container {
    width: 90%;
    max-width: 650px;
    background: white;
    margin: 30px auto;
    padding: 25px;
    border-radius: 8px;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 5px;
}

textarea {
    min-height: 100px;
}

button {
    background: #0b5d3b;
    color: white;
    border: none;
    padding: 13px 22px;
    margin-top: 20px;
    border-radius: 5px;
    cursor: pointer;
}

.back {
    display: inline-block;
    margin-top: 20px;
    color: #0b5d3b;
}

.message {
    color: #b83232;
    font-weight: bold;
}

</style>

</head>

<body>

<header>

    <h1>Edit Your Report</h1>

</header>


<div class="container">

    <?php if ($message !== ""): ?>

        <p class="message"><?php echo clean($message); ?></p>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo clean($_SESSION["csrf_token"]); ?>"
        >

        <label>Item Name</label>

        <input
            type="text"
            name="item_name"
            value="<?php echo clean($report["item_name"]); ?>"
            required
        >


        <label>Category</label>

        <select name="category" required>

            <?php foreach ($categories as $cat): ?>

                <option
                    value="<?php echo clean($cat); ?>"
                    <?php echo ($report["category"] === $cat) ? "selected" : ""; ?>
                >
                    <?php echo clean($cat); ?>
                </option>

            <?php endforeach; ?>

        </select>


        <label>Description</label>

        <textarea name="description" required><?php echo clean($report["description"]); ?></textarea>


        <label>Location</label>

        <input
            type="text"
            name="location"
            value="<?php echo clean($report["location"]); ?>"
            required
        >


        <label>Incident Date</label>

        <input
            type="date"
            name="incident_date"
            value="<?php echo clean($report["incident_date"]); ?>"
            max="<?php echo date("Y-m-d"); ?>"
            required
        >


        <button type="submit">Update Report</button>

    </form>

    <a href="my_reports.php" class="back">
        Back to My Reports
    </a>

</div>

</body>
</html>

<?php
$conn->close();
?>