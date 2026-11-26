<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    die("Invalid security token. Please try again.");
}

if (
    !isset($_POST['id']) ||
    !filter_var($_POST['id'], FILTER_VALIDATE_INT)
) {
    die("Invalid group ID.");
}

$group_id = (int) $_POST['id'];
$user_id = (int) $_SESSION['user_id'];

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT created_by FROM study_groups WHERE id = ?"
);

if (!$check_stmt) {
    die("Could not check group.");
}

mysqli_stmt_bind_param($check_stmt, "i", $group_id);
mysqli_stmt_execute($check_stmt);

$result = mysqli_stmt_get_result($check_stmt);
$group = mysqli_fetch_assoc($result);

mysqli_stmt_close($check_stmt);

if (!$group) {
    die("Group not found.");
}

if ((int) $group['created_by'] === $user_id) {
    die("You cannot join your own group.");
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO group_members (group_id, user_id)
     VALUES (?, ?)
     ON DUPLICATE KEY UPDATE id = id"
);

if (!$stmt) {
    die("Could not prepare join request.");
}

mysqli_stmt_bind_param($stmt, "ii", $group_id, $user_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Could not join the group.");
}

mysqli_stmt_close($stmt);

header("Location: group_details.php?id=" . $group_id);
exit;
?>