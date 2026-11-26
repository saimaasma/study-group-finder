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

$name = $_SESSION['user_name'] ?? 'Student';
$user_id = (int) $_SESSION['user_id'];
$csrf_token = $_SESSION['csrf_token'];

// Count groups created by this student
$created_stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total FROM study_groups WHERE created_by = ?"
);
mysqli_stmt_bind_param($created_stmt, "i", $user_id);
mysqli_stmt_execute($created_stmt);
$created_result = mysqli_stmt_get_result($created_stmt);
$created_groups = mysqli_fetch_assoc($created_result)['total'];
mysqli_stmt_close($created_stmt);

// Count groups joined by this student
$joined_stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total FROM group_members WHERE user_id = ?"
);
mysqli_stmt_bind_param($joined_stmt, "i", $user_id);
mysqli_stmt_execute($joined_stmt);
$joined_result = mysqli_stmt_get_result($joined_stmt);
$joined_groups = mysqli_fetch_assoc($joined_result)['total'];
mysqli_stmt_close($joined_stmt);

// Count all study groups
$total_result = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM study_groups"
);
$total_groups = mysqli_fetch_assoc($total_result)['total'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <h2>Study Group Finder</h2>

    <div>
        <a href="dashboard.php">Home</a>
        <a href="create_group.php">Create Group</a>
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

    <h2>Welcome, <?php echo htmlspecialchars($name); ?>!</h2>

    <p>Welcome to your Study Group Finder Dashboard.</p>

    <br>

    <h3>Your Dashboard Statistics</h3>

    <div class="group-card">
        <h3>Groups Created</h3>
        <h2><?php echo $created_groups; ?></h2>
    </div>

    <div class="group-card">
        <h3>Groups Joined</h3>
        <h2><?php echo $joined_groups; ?></h2>
    </div>

    <div class="group-card">
        <h3>Total Study Groups</h3>
        <h2><?php echo $total_groups; ?></h2>
    </div>

    <br>

    <h3>What would you like to do?</h3>

    <br>

    <p>
        <a href="create_group.php" class="btn">
            Create a Study Group
        </a>
    </p>

    <br>

    <p>
        <a href="find_groups.php" class="btn">
            Find Study Groups
        </a>
    </p>

    <br>

    <p>
        <a href="profile.php" class="btn">
            View My Profile
        </a>
    </p>

</div>

</body>
</html>