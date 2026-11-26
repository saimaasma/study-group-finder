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

$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM study_groups
     WHERE id = ? AND created_by = ?"
);

if (!$stmt) {
    die("Could not prepare delete request.");
}

mysqli_stmt_bind_param($stmt, "ii", $group_id, $user_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Could not delete the group.");
}

$deleted = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

if ($deleted === 0) {
    die("Group not found or you are not allowed to delete it.");
}

header("Location: find_groups.php?deleted=success");
exit;
?>