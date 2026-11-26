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

$search = "";

if (isset($_GET['search']) && is_string($_GET['search'])) {
    $search = trim($_GET['search']);
}

$search_term = "%" . $search . "%";

$stmt = mysqli_prepare(
    $conn,
    "SELECT study_groups.*, users.name
     FROM study_groups
     JOIN users ON study_groups.created_by = users.id
     WHERE study_groups.group_name LIKE ?
        OR study_groups.subject LIKE ?
     ORDER BY study_groups.created_at DESC"
);

if (!$stmt) {
    die("Could not load study groups.");
}

mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Could not load study groups.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    die("Could not retrieve study groups.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Find Study Groups</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <h2>Study Group Finder</h2>

    <div>
        <a href="dashboard.php">Home</a>
        <a href="create_group.php">Create Group</a>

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

    <h2>Available Study Groups</h2>

    <?php if (
        isset($_GET['created']) &&
        $_GET['created'] === 'success'
    ): ?>
        <p>Study group created successfully!</p>
    <?php endif; ?>

    <form method="GET">

        <input
            type="text"
            name="search"
            placeholder="Search by group name or subject"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <br><br>

        <button type="submit">Search</button>

        <br><br>

        <a href="find_groups.php">Show All Groups</a>

    </form>

    <br>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($group = mysqli_fetch_assoc($result)): ?>

            <div class="group-card">

                <h3>
                    <?php echo htmlspecialchars($group['group_name']); ?>
                </h3>

                <p>
                    <strong>Subject:</strong>
                    <?php echo htmlspecialchars($group['subject']); ?>
                </p>

                <br>

                <p>
                    <strong>Description:</strong>
                    <?php echo htmlspecialchars($group['description'] ?? ''); ?>
                </p>

                <br>

                <p>
                    <strong>Created By:</strong>
                    <?php echo htmlspecialchars($group['name']); ?>
                </p>

                <br>

                <a
                    class="btn"
                    href="group_details.php?id=<?php echo (int) $group['id']; ?>"
                >
                    View Details
                </a>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No study groups found.</p>

    <?php endif; ?>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>

<?php
mysqli_free_result($result);
mysqli_stmt_close($stmt);
?>