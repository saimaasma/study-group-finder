<?php
include 'db.php';

$message = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($name === "" || $email === "" || $password === "") {
        $message = "Please fill all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email.";

    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";

    } else {

        // Check whether email already exists
        $check_stmt = mysqli_prepare($conn,
            "SELECT id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);

        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {

            $message = "This email is already registered. Please login or use another email.";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $name,
                $email,
                $hashed_password
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Registration successful! You can now login.";
            } else {
                $message = "Registration failed. Please try again.";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($check_stmt);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="container">

    <h2>Create Your Account</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <br>

    <form method="POST">

        <input type="text" name="name"
            placeholder="Full Name" required>

        <br><br>

        <input type="email" name="email"
            placeholder="Email Address" required>

        <br><br>

        <input type="password" name="password"
            placeholder="Password (minimum 8 characters)" required>

        <br><br>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <br>

    <p>Already have an account?
        <a href="login.php">Login</a>
    </p>

</div>

</body>
</html>