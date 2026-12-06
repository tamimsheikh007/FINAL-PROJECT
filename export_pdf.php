<?php
include "config.php";
include "report_functions.php";

// login na thakle ashte dibo na
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['student_id']))
{
    header("Location: login.php");
    exit();
}

$f    = read_filters($_GET);
$rows = get_report_rows($conn, $f);

if (isset($_SESSION['admin_id']))
{
    $title = "Complaint Report";
}
else
{
    $title = "My Complaint History";
}

if (isset($_SESSION['admin_id']))
{
    // admin er PDF e email, description, reply sob thakbe
    $pdf_data = make_detail_pdf($rows, $title, report_subtitle($conn, $f));
}
else
{
    $pdf_data = make_report_pdf($rows, $title, report_subtitle($conn, $f));
}

header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=\"complaint_report_" . date("Y-m-d") . ".pdf\"");
header("Content-Length: " . strlen($pdf_data));
echo $pdf_data;
exit();
?>
