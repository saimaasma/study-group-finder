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
$my_id = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT study_groups.*, users.name
     FROM study_groups
     JOIN users ON study_groups.created_by = users.id
     WHERE study_groups.id = ?"
);

if (!$stmt) {
    die("Could not load group details.");
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$group = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

$members = [];
$is_member = false;

if ($group) {

    $member_stmt = mysqli_prepare(
        $conn,
        "SELECT users.name, group_members.joined_at
         FROM group_members
         JOIN users ON group_members.user_id = users.id
         WHERE group_members.group_id = ?
         ORDER BY group_members.joined_at ASC"
    );

    if (!$member_stmt) {
        die("Could not load group members.");
    }

    mysqli_stmt_bind_param($member_stmt, "i", $id);
    mysqli_stmt_execute($member_stmt);

    $member_result = mysqli_stmt_get_result($member_stmt);

    while ($member = mysqli_fetch_assoc($member_result)) {
        $members[] = $member;
    }

    mysqli_stmt_close($member_stmt);

    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM group_members
         WHERE group_id = ? AND user_id = ?"
    );

    if (!$check_stmt) {
        die("Could not check membership.");
    }

    mysqli_stmt_bind_param($check_stmt, "ii", $id, $my_id);
    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);
    $is_member = mysqli_num_rows($check_result) > 0;

    mysqli_stmt_close($check_stmt);
}

$is_creator = $group && ((int) $group['created_by'] === $my_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Group Details</title>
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

    <?php if ($group): ?>

        <h2><?php echo htmlspecialchars($group['group_name']); ?></h2>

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

        <p>
            <strong>Created At:</strong>
            <?php echo htmlspecialchars($group['created_at']); ?>
        </p>

        <br>

        <h3>Members Joined: <?php echo count($members); ?></h3>

        <br>

        <h3>Group Members</h3>

        <?php if (count($members) > 0): ?>

            <?php foreach ($members as $member): ?>

                <div class="group-card">

                    <p>
                        <strong>Name:</strong>
                        <?php echo htmlspecialchars($member['name']); ?>
                    </p>

                    <p>
                        <strong>Joined At:</strong>
                        <?php echo htmlspecialchars($member['joined_at']); ?>
                    </p>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No students have joined this group yet.</p>

        <?php endif; ?>

        <br>

        <?php if ($is_creator): ?>

            <a href="edit_group.php?id=<?php echo $id; ?>" class="btn">
                Edit Group
            </a>

            <br><br>

            <form
                method="POST"
                action="delete_group.php"
                onsubmit="return confirm('Are you sure you want to delete this group?');"
            >

                <input type="hidden" name="id" value="<?php echo $id; ?>">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($csrf_token); ?>"
                >

                <button type="submit">Delete Group</button>

            </form>

            <br><br>

        <?php endif; ?>

        <?php if (!$is_creator): ?>

            <?php if ($is_member): ?>

                <form
                    method="POST"
                    action="leave_group.php"
                    onsubmit="return confirm('Are you sure you want to leave this group?');"
                >

                    <input type="hidden" name="id" value="<?php echo $id; ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($csrf_token); ?>"
                    >

                    <button type="submit">Leave This Group</button>

                </form>

            <?php else: ?>

                <form method="POST" action="join_group.php">

                    <input type="hidden" name="id" value="<?php echo $id; ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($csrf_token); ?>"
                    >

                    <button type="submit">Join This Group</button>

                </form>

            <?php endif; ?>

        <?php endif; ?>

    <?php else: ?>

        <h2>Group Not Found</h2>

    <?php endif; ?>

    <br><br>

    <a href="find_groups.php" class="btn">Back to Groups</a>

</div>

</body>
</html>