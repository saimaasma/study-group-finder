<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf_token, $_POST['csrf_token'])
    ) {
        die("Invalid security token. Please try again.");
    }

    $group_name = trim($_POST['group_name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $created_by = (int) $_SESSION['user_id'];

    if ($group_name === "" || $subject === "") {

        $message = "Please enter group name and subject.";

    } elseif (
        strlen($group_name) > 100 ||
        strlen($subject) > 100 ||
        strlen($description) > 5000
    ) {

        $message = "Please check the maximum character limits.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO study_groups
            (group_name, subject, description, created_by)
            VALUES (?, ?, ?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssi",
                $group_name,
                $subject,
                $description,
                $created_by
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: find_groups.php?created=success");
                exit;

            } else {

                $message = "Something went wrong.";
            }

            mysqli_stmt_close($stmt);

        } else {

            $message = "Could not prepare the query.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Study Group</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <h2>Study Group Finder</h2>

    <div>
        <a href="dashboard.php">Home</a>
        <a href="find_groups.php">Find Groups</a>

        <form method="POST" action="logout.php" style="display:inline;">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($csrf_token); ?>"
            >
            <button type="submit">Logout</button>
        </form>
    </div>
</nav>

<div class="container">

    <h2>Create a Study Group</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($csrf_token); ?>"
        >

        <input
            type="text"
            name="group_name"
            placeholder="Group Name"
            maxlength="100"
            required
        >

        <br><br>

        <input
            type="text"
            name="subject"
            placeholder="Subject"
            maxlength="100"
            required
        >

        <br><br>

        <textarea
            name="description"
            placeholder="Group Description"
            maxlength="5000"
        ></textarea>

        <br><br>

        <button type="submit" name="create">
            Create Group
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>