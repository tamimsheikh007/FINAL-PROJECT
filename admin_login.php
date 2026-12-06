<?php
include "config.php";
$error = "";
if (isset($_POST['login']))
{
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM admin WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    if ($row && password_verify($password, $row['password']))
    {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['admin_name'] = $row['username'];
        $_SESSION['admin_role'] = $row['role'];     // super = main admin, admin = normal admin
        header("Location: admin_dashboard.php");
        exit();
    }
    else
    {
        $error = "Wrong username or password.";
    }
}
include "header.php";
?>
<div class="form-box">
    <h2>Admin Login</h2>
    <p class="form-sub">Authorized staff only.</p>
    <?php if ($error != "") echo "<p class='alert error'>$error</p>"; ?>
    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" name="login" class="btn">Login</button>
    </form>
</div>
<?php include "footer.php"; ?>