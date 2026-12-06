<?php
// Admin niye kaj korar function gulo

// je admin ta ekhon login kore ache, she main (super) admin kina check kore
// session er upor bhorosha na kore database theke dekhi, tahole role change hole sathe sathe kaj korbe
function is_super_admin($conn)
{
    if (!isset($_SESSION['admin_id']))
    {
        return false;
    }
    $id = (int) $_SESSION['admin_id'];
    $stmt = mysqli_prepare($conn, "SELECT role FROM admin WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($row && $row['role'] == "super")
    {
        return true;
    }
    return false;
}
?>
