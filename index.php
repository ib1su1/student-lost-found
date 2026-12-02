<?php
include("config/db_connect.php");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Lost-and-Found Management System</title>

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
            padding: 20px;
            text-align: center;
        }

        header h1 {
            margin: 0;
            font-size: 28px;
        }

        nav {
            background: #08452c;
            padding: 15px;
            text-align: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin: 10px 15px;
            font-weight: bold;
        }

        nav a:hover {
            color: #d4af37;
        }

        .hero {
            text-align: center;
            padding: 75px 20px;
            background: white;
            margin: 30px auto;
            width: 90%;
            max-width: 1000px;
            border-radius: 10px;
            border-top: 5px solid #d4af37;
        }

        .hero h2 {
            color: #0b5d3b;
            font-size: 32px;
        }

        .hero p {
            font-size: 17px;
            line-height: 1.7;
            max-width: 700px;
            margin: 15px auto;
        }

        .buttons {
            margin-top: 30px;
        }

        .buttons a {
            display: inline-block;
            background: #0b5d3b;
            color: white;
            padding: 14px 25px;
            margin: 10px;
            text-decoration: none;
            border-radius: 5px;
        }

        .buttons a:hover {
            background: #08452c;
        }

        .admin-button {
            background: #b58a16 !important;
        }

        .admin-button:hover {
            background: #8d6b10 !important;
        }

        .features {
            width: 90%;
            max-width: 1000px;
            margin: 30px auto;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .feature {
            background: white;
            padding: 25px;
            flex: 1;
            min-width: 220px;
            text-align: center;
            border-radius: 8px;
            border-bottom: 4px solid #d4af37;
        }

        .feature h3 {
            color: #0b5d3b;
        }

        footer {
            background: #0b5d3b;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 50px;
        }

        @media (max-width: 600px) {

            header h1 {
                font-size: 22px;
            }

            nav a {
                display: inline-block;
                margin: 8px;
            }

            .hero h2 {
                font-size: 25px;
            }

            .buttons a {
                display: block;
            }

        }

    </style>

</head>

<body>

    <header>

        <h1>Student Lost-and-Found Management System</h1>

        <p>Helping students recover their lost belongings</p>

    </header>


    <nav>

        <a href="index.php">Home</a>

        <a href="reports/search.php">Search Items</a>

        <a href="auth/login.php">Student Login</a>

        <a href="auth/register.php">Register</a>

    </nav>


    <section class="hero">

        <h2>Welcome to Our Lost-and-Found System</h2>

        <p>
            Have you lost something on campus?
            Or have you found an item that belongs to someone else?
            Our system helps students report, search and recover
            lost belongings easily.
        </p>

        <p>
            Join our platform and help make it easier
            for lost items to find their rightful owners.
        </p>

        <div class="buttons">

            <a href="auth/register.php">
                Create Student Account
            </a>

            <a href="auth/login.php">
                Student Login
            </a>

            <a href="reports/search.php">
                Search Lost and Found Items
            </a>

            <a href="admin/login.php" class="admin-button">
                Administrator Login
            </a>

        </div>

    </section>


    <section class="features">

        <div class="feature">

            <h3>Report Lost Items</h3>

            <p>
                Report belongings you have lost on campus.
            </p>

        </div>


        <div class="feature">

            <h3>Report Found Items</h3>

            <p>
                Help others recover their belongings
                by reporting items you have found.
            </p>

        </div>


        <div class="feature">

            <h3>Find Your Belongings</h3>

            <p>
                Search reported items and receive
                notifications about possible matches.
            </p>

        </div>

    </section>


    <footer>

        <p>
            Student Lost-and-Found Management System
        </p>

        <p>
            Helping students find what matters.
        </p>

    </footer>

</body>

</html>

<?php
$conn->close();
?>