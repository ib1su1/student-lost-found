<?php

include("../config/db_connect.php");

// Get search information from the form
$keyword = trim($_GET["keyword"] ?? "");
$category = trim($_GET["category"] ?? "");
$report_type = trim($_GET["report_type"] ?? "");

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

// Validate category
if (!in_array($category, $categories, true)) {
    $category = "";
}

// Validate report type
if (!in_array($report_type, ["lost", "found"], true)) {
    $report_type = "";
}

// Prepare keyword search
$search_pattern = "%" . $keyword . "%";

// SQL query
$sql = "
    SELECT
        report_id,
        report_type,
        item_name,
        category,
        description,
        location,
        incident_date,
        created_at

    FROM Item_Reports

    WHERE
        (
            (report_type = 'lost' AND approval_status = 'not_required')
            OR
            (report_type = 'found' AND approval_status = 'approved')
        )

        AND report_status = 'open'

        AND (? = '' OR report_type = ?)

        AND (? = '' OR category = ?)

        AND (
            ? = ''
            OR item_name LIKE ?
            OR description LIKE ?
            OR location LIKE ?
            OR category LIKE ?
        )

    ORDER BY created_at DESC
";

// Prepare statement
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Search preparation failed.");
}

// Bind parameters
$stmt->bind_param(
    "sssssssss",
    $report_type,
    $report_type,
    $category,
    $category,
    $keyword,
    $search_pattern,
    $search_pattern,
    $search_pattern,
    $search_pattern
);

// Execute query
$stmt->execute();

$result = $stmt->get_result();

// Function to safely display text
function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Search Lost and Found Items</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f7f4;
            margin: 0;
            padding: 0;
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

        .search-box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin: 8px 0 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        button {
            background: #0b5d3b;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #08452c;
        }

        .reset {
            display: inline-block;
            background: #777;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-left: 8px;
        }

        .item-card {
            background: white;
            padding: 20px;
            margin-bottom: 18px;
            border-left: 5px solid #d4af37;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .lost {
            color: #c0392b;
            font-weight: bold;
        }

        .found {
            color: #0b5d3b;
            font-weight: bold;
        }

        .no-results {
            background: white;
            padding: 25px;
            text-align: center;
            border-radius: 6px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #0b5d3b;
            text-decoration: none;
            font-weight: bold;
        }

        footer {
            background: #0b5d3b;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 40px;
        }

    </style>

</head>

<body>

<header>

    <h1>Student Lost-and-Found Management System</h1>

    <p>Search for lost and found items</p>

</header>


<div class="container">

    <a href="../index.php" class="back-link">
        Back to Home
    </a>

    <div class="search-box">

        <h2>Search for an Item</h2>

        <form method="GET" action="search.php">

            <label>Keyword</label>

            <input
                type="text"
                name="keyword"
                placeholder="Enter item name or description"
                value="<?php echo clean($keyword); ?>"
            >

            <label>Item Category</label>

            <select name="category">

                <option value="">All Categories</option>

                <?php foreach ($categories as $cat): ?>

                    <option
                        value="<?php echo clean($cat); ?>"
                        <?php echo ($category === $cat) ? "selected" : ""; ?>
                    >
                        <?php echo clean($cat); ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <label>Report Type</label>

            <select name="report_type">

                <option value="">All Items</option>

                <option value="lost"
                    <?php echo ($report_type === "lost") ? "selected" : ""; ?>>
                    Lost Items
                </option>

                <option value="found"
                    <?php echo ($report_type === "found") ? "selected" : ""; ?>>
                    Found Items
                </option>

            </select>


            <button type="submit">Search Items</button>

            <a href="search.php" class="reset">Reset</a>

        </form>

    </div>


    <h2>Available Search Results</h2>


    <?php if ($result->num_rows > 0): ?>

        <?php while ($item = $result->fetch_assoc()): ?>

            <div class="item-card">

                <h3>
                    <?php echo clean($item["item_name"]); ?>
                </h3>

                <p>
                    Report Type:

                    <span class="<?php echo clean($item["report_type"]); ?>">

                        <?php echo strtoupper(clean($item["report_type"])); ?>

                    </span>
                </p>

                <p>
                    <strong>Category:</strong>

                    <?php echo clean($item["category"]); ?>
                </p>

                <p>
                    <strong>Description:</strong>

                    <?php echo clean($item["description"]); ?>
                </p>

                <p>
                    <strong>Location:</strong>

                    <?php echo clean($item["location"]); ?>
                </p>

                <p>
                    <strong>Date:</strong>

                    <?php echo clean($item["incident_date"]); ?>
                </p>

                <p>
                    <strong>Report Submitted:</strong>

                    <?php echo clean($item["created_at"]); ?>
                </p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="no-results">

            <h3>No Items Found</h3>

            <p>
                No matching lost or found items were found.
                Try using another keyword or category.
            </p>

        </div>

    <?php endif; ?>

</div>


<footer>

    <p>
        &copy; <?php echo date("Y"); ?>
        Student Lost-and-Found Management System
    </p>

</footer>

</body>

</html>

<?php

$stmt->close();
$conn->close();

?>