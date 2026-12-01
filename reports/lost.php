<?php

session_start();

include("../config/db_connect.php");

// Check whether the student is logged in
if (
    !isset($_SESSION["User_ID"]) ||
    $_SESSION["Role"] !== "student"
) {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$message_type = "";

// Process the form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Collect form information
    $item_name = trim($_POST["item_name"]);
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $location = trim($_POST["location"]);
    $incident_date = $_POST["incident_date"];

    // Check empty fields
    if (
        empty($item_name) ||
        empty($category) ||
        empty($description) ||
        empty($location) ||
        empty($incident_date)
    ) {

        $message = "Please complete all fields.";
        $message_type = "error";

    } elseif (strtotime($incident_date) === false ||
              $incident_date > date("Y-m-d")) {

        $message = "Please enter a valid date that is not in the future.";
        $message_type = "error";

    } else {

        // Get the logged-in student's ID
        $user_id = $_SESSION["User_ID"];

        // Insert lost-item report
        $sql = "INSERT INTO Item_Reports
                (user_id, report_type, item_name, category,
                 description, location, incident_date,
                 approval_status, report_status)
                VALUES (?, 'lost', ?, ?, ?, ?, ?,
                        'not_required', 'open')";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "isssss",
            $user_id,
            $item_name,
            $category,
            $description,
            $location,
            $incident_date
        );

        if ($stmt->execute()) {

            $message = "Your lost-item report has been submitted successfully!";
            $message_type = "success";

        } else {

            $message = "Something went wrong. Please try again.";
            $message_type = "error";

        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Report Lost Item</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f6f4;
            margin: 0;
            padding: 0;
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
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.1);
        }

        h2 {
            color: #0b5d3b;
            text-align: center;
        }

        label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
            min-height: 110px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 25px;
            background: #0b5d3b;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #08472d;
        }

        .message {
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
            text-align: center;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #0b5d3b;
            text-decoration: none;
        }

    </style>

</head>

<body>

    <header>

        <h1>Student Lost-and-Found System</h1>

    </header>

    <div class="container">

        <h2>Report a Lost Item</h2>

        <p>
            Please provide accurate information about the item you lost.
        </p>

        <?php if (!empty($message)): ?>

            <div class="message <?php echo $message_type; ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <label>Item Name</label>

            <input
                type="text"
                name="item_name"
                placeholder="Example: Samsung mobile phone"
                maxlength="100"
                required
            >

            <label>Item Category</label>

            <select name="category" required>

                <option value="">Select Category</option>

                <option value="Electronics">Electronics</option>

                <option value="Documents">Documents</option>

                <option value="Bags">Bags</option>

                <option value="Clothing">Clothing</option>

                <option value="Accessories">Accessories</option>

                <option value="Books">Books</option>

                <option value="Other">Other</option>

            </select>

            <label>Description</label>

            <textarea
                name="description"
                placeholder="Describe the item, including its colour, brand or other identifying features."
                required
            ></textarea>

            <label>Location Where You Lost It</label>

            <input
                type="text"
                name="location"
                placeholder="Example: Near the school library"
                maxlength="150"
                required
            >

            <label>Date You Lost the Item</label>

            <input
                type="date"
                name="incident_date"
                max="<?php echo date('Y-m-d'); ?>"
                required
            >

            <button type="submit">
                Submit Lost Item Report
            </button>

        </form>

        <a class="back-link" href="../student/dashboard.php">
            &larr; Back to Dashboard
        </a>

    </div>

</body>

</html>