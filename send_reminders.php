<?php
// Deadline reminder / overdue email pathanor file.
// Browser theke khulle admin login lagbe.
// Roj ekbar auto chalate chaile Windows Task Scheduler e eta add korbo:
//     C:\xampp\php\php.exe C:\xampp\htdocs\campus_complaint\send_reminders.php
include "config.php";
include "deadline_functions.php";

$is_cli = (php_sapi_name() == "cli");

if (!$is_cli && !isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

$sent = check_deadlines($conn);

if ($is_cli)
{
    echo $sent . " email sent.\n";
}
else
{
    header("Location: admin_dashboard.php?reminders=" . $sent);
}
exit();
?>
