<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$stmt = mysqli_prepare($conn,
    "SELECT name, email FROM users WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    die("Student not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf_token, $_POST['csrf_token'])
    ) {
        die("Invalid security token. Please try again.");
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === "" || $email === "") {

        $message = "Please fill all fields.";

    } elseif (strlen($name) > 100 || strlen($email) > 100) {

        $message = "Name and email must not exceed 100 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } else {

        $check_stmt = mysqli_prepare($conn,
            "SELECT id FROM users
             WHERE email = ? AND id != ?"
        );

        mysqli_stmt_bind_param(
            $check_stmt,
            "si",
            $email,
            $user_id
        );

        mysqli_stmt_execute($check_stmt);

        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {

            $message = "This email is already used by another student.";

        } else {

            $update_stmt = mysqli_prepare($conn,
                "UPDATE users
                 SET name = ?, email = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update_stmt,
                "ssi",
                $name,
                $email,
                $user_id
            );

            if (mysqli_stmt_execute($update_stmt)) {

                $_SESSION['user_name'] = $name;

                mysqli_stmt_close($update_stmt);
                mysqli_stmt_close($check_stmt);

                header("Location: profile.php");
                exit;

            } else {

                $message = "Profile update failed. Please try again.";
            }

            mysqli_stmt_close($update_stmt);
        }

        mysqli_stmt_close($check_stmt);
    }

    $user['name'] = $name;
    $user['email'] = $email;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Student Profile</title>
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

    <h2>Edit Student Profile</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <br>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($csrf_token); ?>"
        >

        <label>Student Name</label>

        <br><br>

        <input
            type="text"
            name="name"
            value="<?php echo htmlspecialchars($user['name']); ?>"
            maxlength="100"
            required
        >

        <br><br>

        <label>Email Address</label>

        <br><br>

        <input
            type="email"
            name="email"
            value="<?php echo htmlspecialchars($user['email']); ?>"
            maxlength="100"
            required
        >

        <br><br>

        <button type="submit" name="update">
            Update Profile
        </button>

    </form>

    <br>

    <a href="profile.php" class="btn">
        Cancel
    </a>

</div>

</body>
</html>