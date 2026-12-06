<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "complaint_db");
if (!$conn)
{
    die("Database connection failed: " . mysqli_connect_error());
}
?>