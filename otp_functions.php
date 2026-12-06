<?php
include_once "mail_functions.php";

// OTP er nichom gulo ekhane thik kora ache
define("OTP_VALID_MINUTES", 10);   // code koto minute valid thakbe
define("OTP_MAX_TRIES", 5);        // koto bar vul code dile code bondho hoye jabe
define("OTP_RESEND_SECONDS", 60);  // abar code chaite koto second opekkha korte hobe

// 6 digit er ekta random code banai (shurute 0 thakte pare, tai str_pad)
function make_otp()
{
    return str_pad(random_int(0, 999999), 6, "0", STR_PAD_LEFT);
}

// notun OTP banai, hash kore database e rakhi ar student er email e pathai
// success hole true dey, na hole error message (text) dey
function send_otp($conn, $id, $name, $email)
{
    $otp  = make_otp();
    $hash = password_hash($otp, PASSWORD_DEFAULT);

    // somoy gulo MySQL er NOW() diye rakhi, jate PHP ar MySQL er timezone mix na hoy
    $stmt = mysqli_prepare($conn, "UPDATE students SET otp_code = ?, otp_expires = DATE_ADD(NOW(), INTERVAL " . OTP_VALID_MINUTES . " MINUTE), otp_tries = 0, otp_sent_at = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $hash, $id);
    mysqli_stmt_execute($stmt);

    $body  = "Dear " . $name . ",\r\n\r\n";
    $body .= "Thank you for registering at Campus Care.\r\n";
    $body .= "Your email verification code (OTP) is:\r\n\r\n";
    $body .= "        " . $otp . "\r\n\r\n";
    $body .= "This code is valid for " . OTP_VALID_MINUTES . " minutes. Please do not share it with anyone.\r\n";
    $body .= "If you did not create this account, just ignore this email.\r\n\r\n";
    $body .= "Regards,\r\nCampus Care";

    return send_mail($email, "Campus Care - Your Verification Code", $body);
}

// abar code chaite hole koto second opekkha korte hobe (0 mane ekhoni pathano jabe)
function otp_wait_seconds($conn, $id)
{
    $stmt = mysqli_prepare($conn, "SELECT TIMESTAMPDIFF(SECOND, otp_sent_at, NOW()) FROM students WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row    = mysqli_fetch_row($result);

    // otp_sent_at faka hole (kokhono code pathano hoyni) opekkha lagbe na
    if (!$row || $row[0] === null)
    {
        return 0;
    }
    return max(0, OTP_RESEND_SECONDS - (int) $row[0]);
}
?>
