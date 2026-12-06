<?php
include "config.php";
include "report_functions.php";
include "mail_functions.php";

if (!isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

$f  = read_filters($_GET);
$qs = http_build_query($f);          // download link e filter gulo jate thake

$message = "";
$msg_type = "";

// "Email PDF" button chaple
if (isset($_POST['send_mail']))
{
    $to = trim($_POST['to_email']);

    if (!filter_var($to, FILTER_VALIDATE_EMAIL))
    {
        $message = "Please enter a valid email address.";
        $msg_type = "error";
    }
    else
    {
        $rows     = get_report_rows($conn, $f);
        $pdf_data = make_detail_pdf($rows, "Complaint Report", report_subtitle($conn, $f));

        $body  = "Hello,\r\n\r\n";
        $body .= "Please find the complaint report attached with this email.\r\n";
        $body .= report_subtitle($conn, $f) . "\r\n";
        $body .= "Total complaints: " . count($rows) . "\r\n\r\n";
        $body .= "Regards,\r\nCampus Care";

        $result = send_mail($to, "Complaint Report - Campus Care", $body, "complaint_report.pdf", $pdf_data);

        if ($result === true)
        {
            $message = "Report sent to " . htmlspecialchars($to) . " successfully.";
            $msg_type = "success";
        }
        else
        {
            $message = $result;
            $msg_type = "error";
        }
    }
}

$rows = get_report_rows($conn, $f);
$students = mysqli_query($conn, "SELECT id, name, student_id FROM students ORDER BY name");

include "header.php";
?>
<h2 class="page-title">Reports</h2>

<?php if ($message != "") echo "<p class='alert $msg_type'>" . $message . "</p>"; ?>

<form method="GET" class="search-bar">
    <select name="student">
        <option value="">All Students</option>
        <?php while ($s = mysqli_fetch_assoc($students))
        { ?>
            <option value="<?php echo $s['id']; ?>" <?php if ($f['student'] == $s['id']) echo "selected"; ?>>
                <?php echo htmlspecialchars($s['name'] . " (" . $s['student_id'] . ")"); ?>
            </option>
        <?php
        } ?>
    </select>
    <label class="date-label">From <input type="date" name="from" value="<?php echo $f['from']; ?>"></label>
    <label class="date-label">To <input type="date" name="to" value="<?php echo $f['to']; ?>"></label>
    <select name="category">
        <option value="">All Topics</option>
        <?php foreach (get_categories() as $c)
        { ?>
            <option <?php if ($f['category'] == $c) echo "selected"; ?>><?php echo $c; ?></option>
        <?php
        } ?>
    </select>
    <select name="status">
        <option value="">All Status</option>
        <?php foreach (get_statuses() as $s)
        { ?>
            <option <?php if ($f['status'] == $s) echo "selected"; ?>><?php echo $s; ?></option>
        <?php
        } ?>
    </select>
    <button type="submit" class="btn">Show Report</button>
    <a href="report.php" class="btn btn-gray">Reset</a>
</form>

<div class="report-bar">
    <span><strong><?php echo count($rows); ?></strong> complaint found</span>
    <a href="export_pdf.php?<?php echo $qs; ?>" class="btn btn-red">Download PDF</a>
    <a href="export_csv.php?<?php echo $qs; ?>" class="btn btn-green">Download Excel (CSV)</a>
</div>

<form method="POST" action="report.php?<?php echo $qs; ?>" class="search-bar">
    <input type="text" name="to_email" placeholder="Send this report as PDF to email address" value="<?php echo htmlspecialchars(ADMIN_EMAIL); ?>">
    <button type="submit" name="send_mail" class="btn">Email PDF</button>
</form>

<div class="table-wrap">
<table>
    <tr>
        <th>#</th><th>Student</th><th>Title</th><th>Category</th><th>Location</th><th>Status</th><th>Date</th><th>Deadline</th>
    </tr>
    <?php if (count($rows) == 0)
    { ?>
        <tr><td colspan="8">No complaint found.</td></tr>
    <?php
    } ?>
    <?php foreach ($rows as $row)
    { ?>
    <tr>
        <td><?php echo $row['id']; ?></td>
        <td><?php echo htmlspecialchars($row['student_name']); ?><br><small><?php echo htmlspecialchars($row['roll']); ?></small></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo htmlspecialchars($row['category']); ?></td>
        <td><?php echo htmlspecialchars($row['location']); ?></td>
        <td><span class="badge <?php echo status_class($row['status']); ?>"><?php echo $row['status']; ?></span></td>
        <td><?php echo date("d M Y", strtotime($row['created_at'])); ?><?php if ($row['is_late'] == 1) echo " <small class='overdue'>Late</small>"; ?></td>
        <td><?php echo show_deadline($row['deadline']); ?><?php if (is_overdue($row)) echo " <small class='overdue'>Overdue</small>"; ?></td>
    </tr>
    <?php
    } ?>
</table>
</div>
<?php include "footer.php"; ?>
