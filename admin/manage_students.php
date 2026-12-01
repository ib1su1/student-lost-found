<?php

session_start();

include("../config/db_connect.php");

// Protect the page: only administrators can access it
if (
    !isset($_SESSION["User_ID"]) ||
    !isset($_SESSION["Role"]) ||
    $_SESSION["Role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";

// Process account status changes
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $student_id = filter_input(
        INPUT_POST,
        "student_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } elseif (!$student_id || !in_array($action, ["disable", "activate"], true)) {

        $message = "Invalid student account information.";
        $message_type = "error";

    } else {

        // Only update accounts belonging to students
        $new_status = ($action === "disable") ? "disabled" : "active";

        $stmt = $conn->prepare("
            UPDATE Users
            SET account_status = ?
            WHERE user_id = ?
            AND role = 'student'
        ");

        $stmt->bind_param("si", $new_status, $student_id);

        if ($stmt->execute()) {

            if ($stmt->affected_rows > 0) {
                $message = "Student account updated successfully.";
                $message_type = "success";
            } else {
                $message = "No account was changed. It may already have that status or may not exist.";
                $message_type = "error";
            }

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        } else {

            $message = "Unable to update the student account.";
            $message_type = "error";

        }

        $stmt->close();
    }
}

// Fetch all student accounts
$sql = "
    SELECT user_id, full_name, email, account_status, created_at
    FROM Users
    WHERE role = 'student'
    ORDER BY created_at DESC
";

$result = $conn->query($sql);

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Students</title>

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
    width: 94%;
    max-width: 1100px;
    margin: 30px auto;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 7px rgba(0,0,0,0.08);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #0b5d3b;
    color: white;
}

tr:hover {
    background: #f5f5f5;
}

.active {
    color: #0b5d3b;
    font-weight: bold;
}

.disabled {
    color: #b83232;
    font-weight: bold;
}

button {
    border: none;
    padding: 9px 14px;
    border-radius: 5px;
    color: white;
    cursor: pointer;
}

.disable-btn {
    background: #b83232;
}

.activate-btn {
    background: #0b5d3b;
}

.message {
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.success {
    background: #d8f3dc;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

.back-btn {
    display: inline-block;
    background: #777;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.empty {
    text-align: center;
    padding: 20px;
}

@media(max-width: 700px) {

    .panel {
        overflow-x: auto;
    }

    table {
        min-width: 750px;
    }

}

</style>

</head>

<body>

<header>

    <h1>Manage Student Accounts</h1>

    <p>Administrator Control Panel</p>

</header>


<div class="container">

    <a href="dashboard.php" class="back-btn">
        Back to Admin Dashboard
    </a>


    <div class="panel">

        <h2>Registered Students</h2>

        <p>
            View student accounts and manage their account status.
        </p>


        <?php if ($message !== ""): ?>

            <div class="message <?php echo clean($message_type); ?>">

                <?php echo clean($message); ?>

            </div>

        <?php endif; ?>


        <?php if ($result && $result->num_rows > 0): ?>

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Account Status</th>
                        <th>Date Registered</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php while ($student = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo (int)$student["user_id"]; ?>
                            </td>

                            <td>
                                <?php echo clean($student["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo clean($student["email"]); ?>
                            </td>

                            <td>

                                <span class="<?php echo clean($student["account_status"]); ?>">

                                    <?php echo ucfirst(clean($student["account_status"])); ?>

                                </span>

                            </td>

                            <td>
                                <?php echo clean($student["created_at"]); ?>
                            </td>

                            <td>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo clean($_SESSION["csrf_token"]); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="student_id"
                                        value="<?php echo (int)$student["user_id"]; ?>"
                                    >

                                    <?php if ($student["account_status"] === "active"): ?>

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="disable"
                                        >

                                        <button
                                            type="submit"
                                            class="disable-btn"
                                            onclick="return confirm('Are you sure you want to disable this student account?');"
                                        >
                                            Disable Account
                                        </button>

                                    <?php else: ?>

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="activate"
                                        >

                                        <button
                                            type="submit"
                                            class="activate-btn"
                                        >
                                            Activate Account
                                        </button>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">

                <h3>No Students Registered</h3>

                <p>Registered student accounts will appear here.</p>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>

</html>

<?php

$conn->close();

?>