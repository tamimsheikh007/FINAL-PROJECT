<?php
include "config.php";
include "report_functions.php";

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (isset($_SESSION['admin_id']))
{
    $row = get_complaint($conn, $id);                          // admin sob dekhte pare
}
elseif (isset($_SESSION['student_id']))
{
    $row = get_complaint($conn, $id, $_SESSION['student_id']); // student shudhu nijer
}
else
{
    header("Location: login.php");
    exit();
}

if (!$row)
{
    header("Location: index.php");
    exit();
}

$pdf_data = make_complaint_pdf($row);

header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=\"complaint_" . $row['id'] . ".pdf\"");
header("Content-Length: " . strlen($pdf_data));
echo $pdf_data;
exit();
?>
