<?php
include "config.php";
include "otp_functions.php";

// register ba login page theke ashle ei session ta set thake
if (!isset($_SESSION['pending_email']))
{
    header("Location: register.php");
    exit();
}
$email = $_SESSION['pending_email'];

$stmt = mysqli_prepare($conn, "SELECT id, name, is_verified, otp_code, otp_tries, (otp_expires < NOW()) AS expired FROM students WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// account nai ba age thekei verified, tahole ekhane kaj nai
if (!$student || $student['is_verified'] == 1)
{
    unset($_SESSION['pending_email']);
    header("Location: login.php");
    exit();
}

$error   = "";
$success = "";
$done    = false;

// register / login page e email pathate somossa hole seta ekhane dekhai
if (isset($_SESSION['otp_error']))
{
    $error = $_SESSION['otp_error'];
    unset($_SESSION['otp_error']);
}

// ---------- code check kori ----------
if (isset($_POST['verify']))
{
    $code = trim($_POST['otp']);

    if (!preg_match('/^[0-9]{6}$/', $code))
    {
        $error = "Please enter the 6 digit code.";
    }
    elseif ($student['otp_tries'] >= OTP_MAX_TRIES)
    {
        $error = "Too many wrong attempts. Please request a new code.";
    }
    elseif ($student['otp_code'] == null)
    {
        $error = "No code found. Please request a new code.";
    }
    elseif ($student['expired'])
    {
        $error = "This code has expired. Please request a new code.";
    }
    elseif (password_verify($code, $student['otp_code']))
    {
        // code thik, email verified. code ta mushe dei
        $ok = mysqli_prepare($conn, "UPDATE students SET is_verified = 1, otp_code = NULL, otp_expires = NULL, otp_tries = 0 WHERE id = ?");
        mysqli_stmt_bind_param($ok, "i", $student['id']);
        mysqli_stmt_execute($ok);

        unset($_SESSION['pending_email']);
        $success = "Your email is verified. You can login now.";
        $done = true;
    }
    else
    {
        $bad = mysqli_prepare($conn, "UPDATE students SET otp_tries = otp_tries + 1 WHERE id = ?");
        mysqli_stmt_bind_param($bad, "i", $student['id']);
        mysqli_stmt_execute($bad);

        $left = OTP_MAX_TRIES - ($student['otp_tries'] + 1);
        if ($left > 0)
        {
            $error = "Wrong code. You have " . $left . " more attempt(s).";
        }
        else
        {
            $error = "Wrong code. Too many attempts, please request a new code.";
        }
    }
}

// ---------- notun code pathai ----------
if (isset($_POST['resend']))
{
    $wait = otp_wait_seconds($conn, $student['id']);
    if ($wait > 0)
    {
        $error = "Please wait " . $wait . " seconds before asking for a new code.";
    }
    else
    {
        $result = send_otp($conn, $student['id'], $student['name'], $email);
        if ($result === true)
        {
            $success = "A new code has been sent to " . $email . ".";
        }
        else
        {
            $error = "Could not send the email: " . $result;
        }
    }
}

include "header.php";
?>
<div class="form-box">
    <h2>Verify Your Email</h2>
    <?php if (!$done) { ?>
        <p class="form-sub">We sent a 6 digit code to <strong><?php echo htmlspecialchars($email); ?></strong>. The code is valid for <?php echo OTP_VALID_MINUTES; ?> minutes.</p>
    <?php } ?>
    <?php if ($error != "") echo "<p class='alert error'>" . htmlspecialchars($error) . "</p>"; ?>
    <?php if ($success != "") echo "<p class='alert success'>" . htmlspecialchars($success) . "</p>"; ?>

    <?php if ($done) { ?>
        <a href="login.php" class="btn">Go to Login</a>
    <?php } else { ?>
        <form method="POST">
            <label>Verification Code</label>
            <input type="text" name="otp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" required>
            <button type="submit" name="verify" class="btn">Verify Email</button>
        </form>
        <form method="POST">
            <button type="submit" name="resend" class="btn btn-gray">Resend Code</button>
        </form>
        <p class="small">Wrong email? <a href="register.php">Register again</a></p>
    <?php } ?>
</div>
<?php include "footer.php"; ?>
