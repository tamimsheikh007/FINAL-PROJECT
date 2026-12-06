<?php
include "config.php";
include "otp_functions.php";
$error = "";
if (isset($_POST['login']))
    {
    $email    = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $stmt = mysqli_prepare($conn, "SELECT id, name, password, is_verified FROM students WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    if ($row && password_verify($password, $row['password'])) 
    {
        // email verify na korle login hobe na, notun OTP pathiye verify page e pathai
        if ($row['is_verified'] == 0)
        {
            $_SESSION['pending_email'] = $email;
            if (otp_wait_seconds($conn, $row['id']) == 0)
            {
                $result = send_otp($conn, $row['id'], $row['name'], $email);
                if ($result !== true)
                {
                    $_SESSION['otp_error'] = "Could not send the code: " . $result;
                }
            }
            header("Location: verify_email.php");
            exit();
        }
        $_SESSION['student_id'] = $row['id'];
        $_SESSION['student_name'] = $row['name'];
        header("Location: my_complaints.php");
        exit();
    } 
    else 
    {
        $error = "Wrong email or password.";
    }
}
include "header.php";
?>
<div class="form-box">
    <h2>Student Login</h2>
    <p class="form-sub">Welcome back. Login to track your complaints.</p>
    <?php if ($error != "") echo "<p class='alert error'>$error</p>"; ?>
    <form method="POST">
        <label>Email</label>
        <input type="text" name="email" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" name="login" class="btn">Login</button>
    </form>
    <p class="small">No account? <a href="register.php">Register here</a></p>
</div>
<?php include "footer.php"; ?>