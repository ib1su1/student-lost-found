<?php

session_start();

include("../config/db_connect.php");

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {

        $message = "Please enter your email and password.";

    } else {

        // Find administrator account
        $sql = "SELECT * FROM Users
                WHERE email = ?
                AND role = 'admin'
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param("s", $email);

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $admin = $result->fetch_assoc();

            if ($admin["account_status"] != "active") {

                $message = "Your administrator account is disabled.";

            } elseif (
                password_verify($password, $admin["password_hash"])
            ) {

                // Generate a new session ID
                session_regenerate_id(true);

                // Store administrator details
                $_SESSION["User_ID"] = $admin["user_id"];
                $_SESSION["Full_Name"] = $admin["full_name"];
                $_SESSION["Email"] = $admin["email"];
                $_SESSION["Role"] = $admin["role"];

                // Redirect to administrator dashboard
                header("Location: dashboard.php");
                exit();

            } else {

                $message = "Incorrect email or password.";

            }

        } else {

            $message = "Incorrect email or password.";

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

    <title>Administrator Login</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f6f4;
            margin: 0;
        }

        .container {
            width: 90%;
            max-width: 420px;
            background: white;
            margin: 70px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #0b5d3b;
        }

        p {
            text-align: center;
            color: #555;
        }

        label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 12px;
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

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
            text-align: center;
        }

    </style>

</head>

<body>

    <div class="container">

        <h2>Administrator Login</h2>

        <p>Sign in to manage the system.</p>

        <?php if (!empty($message)): ?>

            <div class="error">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter administrator email"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter password"
                required
            >

            <button type="submit">
                Administrator Login
            </button>

        </form>

    </div>

</body>

</html>