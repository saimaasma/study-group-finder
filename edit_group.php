<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Invalid group ID.");
}

$id = (int) $_GET['id'];
$user_id = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$stmt = mysqli_prepare($conn,
    "SELECT * FROM study_groups
     WHERE id = ? AND created_by = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$group = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$group) {
    die("You are not allowed to edit this group.");
}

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

    if ($group_name === "" || $subject === "") {

        $message = "Group name and subject are required.";

    } elseif (
        strlen($group_name) > 100 ||
        strlen($subject) > 100 ||
        strlen($description) > 5000
    ) {

        $message = "Please check the maximum character limits.";

    } else {

        $update_stmt = mysqli_prepare($conn,
            "UPDATE study_groups
             SET group_name = ?, subject = ?, description = ?
             WHERE id = ? AND created_by = ?"
        );

        mysqli_stmt_bind_param(
            $update_stmt,
            "sssii",
            $group_name,
            $subject,
            $description,
            $id,
            $user_id
        );

        if (mysqli_stmt_execute($update_stmt)) {

            mysqli_stmt_close($update_stmt);

            header("Location: group_details.php?id=" . $id);
            exit;

        } else {

            $message = "Could not update the group.";
        }

        mysqli_stmt_close($update_stmt);
    }

    $group['group_name'] = $group_name;
    $group['subject'] = $subject;
    $group['description'] = $description;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Study Group</title>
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

    <h2>Edit Study Group</h2>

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
            value="<?php echo htmlspecialchars($group['group_name']); ?>"
            placeholder="Group Name"
            maxlength="100"
            required
        >

        <br><br>

        <input
            type="text"
            name="subject"
            value="<?php echo htmlspecialchars($group['subject']); ?>"
            placeholder="Subject"
            maxlength="100"
            required
        >

        <br><br>

        <textarea
            name="description"
            placeholder="Description"
            maxlength="5000"
        ><?php echo htmlspecialchars($group['description'] ?? ''); ?></textarea>

        <br><br>

        <button type="submit">
            Update Group
        </button>

    </form>

    <br>

    <a href="group_details.php?id=<?php echo $id; ?>">
        Back to Group Details
    </a>

</div>

</body>
</html>