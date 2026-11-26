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
$user_id = (int) $_SESSION['user_id'];

$stmt = mysqli_prepare($conn,
    "SELECT name, email, created_at
     FROM users
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    die("Student profile not found.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <h2>Study Group Finder</h2>

    <div>
        <a href="dashboard.php">Home</a>
        <a href="find_groups.php">Find Groups</a>
        <a href="profile.php">My Profile</a>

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

    <h2>My Student Profile</h2>

    <div class="group-card">

        <h3>Student Information</h3>

        <p>
            <strong>Name:</strong>
            <?php echo htmlspecialchars($user['name']); ?>
        </p>

        <br>

        <p>
            <strong>Email:</strong>
            <?php echo htmlspecialchars($user['email']); ?>
        </p>

        <br>

        <p>
            <strong>Account Created:</strong>
            <?php echo htmlspecialchars($user['created_at']); ?>
        </p>

    </div>

    <br>

    <a href="edit_profile.php" class="btn">
        Edit Profile
    </a>

    <br><br>

    <a href="dashboard.php" class="btn">
        Back to Dashboard
    </a>

</div>

</body>
</html>