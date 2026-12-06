<?php
include "config.php";
include "otp_functions.php";
$error = "";
$success = "";
if (isset($_POST['register'])) 
{
    $name       = trim($_POST['name']);
    $student_id = trim($_POST['student_id']);
    $email      = strtolower(trim($_POST['email']));
    $password   = $_POST['password'];

    // JS bondho thakleo PHP te abar check kori
    $domain = "@uttarauniversity.edu.bd";
    $is_uni_email = (filter_var($email, FILTER_VALIDATE_EMAIL) && substr($email, -strlen($domain)) == $domain);

    $stmt = mysqli_prepare($conn, "SELECT id, is_verified FROM students WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $old = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$is_uni_email)
    {
        $error = "Only university email (@uttarauniversity.edu.bd) is allowed.";
    }
    elseif (strlen($password) < 6)
    {
        $error = "Password must be at least 6 characters.";
    }
    elseif ($old && $old['is_verified'] == 1) 
    {
        $error = "This email is already registered.";
    } 
    else 
    {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        if ($old)
        {
            // ei email diye age register hoyechilo kintu verify hoyni, tai notun data diye update kori
            $stmt2 = mysqli_prepare($conn, "UPDATE students SET name = ?, student_id = ?, password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "sssi", $name, $student_id, $hashed, $old['id']);
            $saved = mysqli_stmt_execute($stmt2);
            $new_id = $old['id'];
        }
        else
        {
            // is_verified default 0 thake, OTP diye verify na kora porjonto login kora jabe na
            $stmt2 = mysqli_prepare($conn, "INSERT INTO students (name, student_id, email, password) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, "ssss", $name, $student_id, $email, $hashed);
            $saved = mysqli_stmt_execute($stmt2);
            $new_id = mysqli_insert_id($conn);
        }

        if ($saved) 
        {
            // email e OTP pathai, tarpor verify page e niye jai
            // 60 second er moddhe code pathano thakle abar pathai na (onno keu email diye bar bar try korle jate OTP reset na hoy)
            if (otp_wait_seconds($conn, $new_id) == 0)
            {
                $result = send_otp($conn, $new_id, $name, $email);
                if ($result !== true)
                {
                    $_SESSION['otp_error'] = "Account created, but the code could not be sent: " . $result . " You can try again with Resend Code.";
                }
            }
            $_SESSION['pending_email'] = $email;
            header("Location: verify_email.php");
            exit();
        } 
        else 
        {
            $error = "Something went wrong. Try again.";
        }
    }
}
include "header.php";
?>
<div class="form-box">
    <h2>Student Registration</h2>
    <p class="form-sub">Use your university email to create an account. We will send a verification code to it.</p>
    <?php if ($error != "") echo "<p class='alert error'>$error</p>"; ?>
    <?php if ($success != "") echo "<p class='alert success'>$success</p>"; ?>
    <form method="POST" onsubmit="return validateRegister()">
        <label>Full Name</label>
        <input type="text" name="name" id="name">
        <label>Student ID</label>
        <input type="text" name="student_id" id="student_id">
        <label>Email</label>
        <input type="text" name="email" id="email" placeholder="name@uttarauniversity.edu.bd">
        <label>Password</label>
        <input type="password" name="password" id="password">
        <label>Confirm Password</label>
        <input type="password" id="confirm_password">
        <p id="js-error" class="alert error" style="display:none;"></p>
        <button type="submit" name="register" class="btn">Register</button>
    </form>
    <p class="small">Already have an account? <a href="login.php">Login</a></p>
</div>
<?php include "footer.php"; ?>