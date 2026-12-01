<?php

session_start();

include("../config/db_connect.php");

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Collect login details
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // Check empty fields
    if (empty($email) || empty($password)) {

        $message = "Please enter your email and password.";

    } else {

        // Find the student account
        $sql = "SELECT * FROM Users
                WHERE email = ?
                AND role = 'student'
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param("s", $email);

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            // Check account status
            if ($user["account_status"] != "active") {

                $message = "Your account is disabled. Please contact the administrator.";

            } 
            // Verify password
            elseif (password_verify($password, $user["password_hash"])) {

                // Create a new secure session ID
                session_regenerate_id(true);

                // Store student information in session
                $_SESSION["User_ID"] = $user["user_id"];
                $_SESSION["Full_Name"] = $user["full_name"];
                $_SESSION["Email"] = $user["email"];
                $_SESSION["Role"] = $user["role"];

                // Redirect to student dashboard
                header("Location: ../student/dashboard.php");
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

    <title>Student Login</title>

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

        .register-link {
            text-align: center;
            margin-top: 20px;
        }

        a {
            color: #0b5d3b;
            text-decoration: none;
        }

    </style>

</head>

<body>

    <div class="container">

        <h2>Student Login</h2>

        <p>Log in to access your account.</p>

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
                placeholder="Enter your email"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">
                Login
            </button>

        </form>

        <div class="register-link">

            Don't have an account?

            <a href="register.php">Register here</a>

        </div>

    </div>

</body>

</html>