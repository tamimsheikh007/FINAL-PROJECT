<?php
include "config.php";
include "report_functions.php";
include "mail_functions.php";
include "deadline_functions.php";
if (!isset($_SESSION['student_id'])) 
{
    header("Location: login.php");
    exit();
}
$sid = $_SESSION['student_id'];
$message = "";
$msg_type = "";

if (isset($_GET['delete'])) 
{
    $id = (int) $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM complaints WHERE id = ? AND student_id = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "ii", $id, $sid);
    mysqli_stmt_execute($stmt);
    header("Location: my_complaints.php");
    exit();
}

// "Email me my report" button chaple
if (isset($_POST['email_report']))
{
    $stmt = mysqli_prepare($conn, "SELECT name, email FROM students WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $sid);
    mysqli_stmt_execute($stmt);
    $me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $f        = read_filters(array());          // student hishebe shudhu nijer complaint
    $rows     = get_report_rows($conn, $f);
    $pdf_data = make_report_pdf($rows, "My Complaint History", "Student: " . $me['name']);

    $body  = "Hello " . $me['name'] . ",\r\n\r\n";
    $body .= "Your complaint history report is attached with this email.\r\n";
    $body .= "Total complaints: " . count($rows) . "\r\n\r\n";
    $body .= "Regards,\r\nCampus Care";

    $result = send_mail($me['email'], "Your Complaint Report - Campus Care", $body, "my_complaints.pdf", $pdf_data);

    if ($result === true)
    {
        $message = "Report has been sent to " . htmlspecialchars($me['email']) . ".";
        $msg_type = "success";
    }
    else
    {
        $message = $result;
        $msg_type = "error";
    }
}

$stmt = mysqli_prepare($conn, "SELECT * FROM complaints WHERE student_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $sid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
include "header.php";
?>
<h2 class="page-title">My Complaints</h2>

<?php if ($message != "") echo "<p class='alert $msg_type'>" . $message . "</p>"; ?>

<div class="report-bar">
    <a href="export_pdf.php" class="btn btn-red">Download PDF</a>
    <a href="export_csv.php" class="btn btn-green">Download Excel (CSV)</a>
    <form method="POST" class="inline-form">
        <button type="submit" name="email_report" class="btn">Email Me My Report</button>
    </form>
</div>

<div class="table-wrap">
<table>
    <tr>
        <th>#</th><th>Title</th><th>Category</th><th>Location</th><th>Date</th><th>Deadline</th><th>Status</th><th>Admin Reply</th><th>Action</th>
    </tr>
    <?php if (mysqli_num_rows($result) == 0) 
    { ?>
        <tr><td colspan="9">You have not submitted any complaint yet.</td></tr>
    <?php 
    } ?>
    <?php while ($row = mysqli_fetch_assoc($result)) 
    { ?>
    <tr>
        <td><?php echo $row['id']; ?></td>
        <td>
            <?php echo htmlspecialchars($row['title']); ?>
            <?php if ($row['is_late'] == 1) echo "<br><small class='overdue'>Late submission</small>"; ?>
        </td>
        <td><?php echo $row['category']; ?></td>
        <td><?php echo htmlspecialchars($row['location']); ?></td>
        <td><?php echo date("d M Y", strtotime($row['created_at'])); ?></td>
        <td>
            <?php echo show_deadline($row['deadline']); ?>
            <?php if (is_overdue($row)) echo "<br><small class='overdue'>Overdue</small>"; elseif (is_due_soon($row)) echo "<br><small class='due-soon'>Due soon</small>"; ?>
        </td>
        <td><span class="badge <?php echo status_class($row['status']); ?>"><?php echo $row['status']; ?></span></td>
        <td>
            <?php if ($row['admin_reply'] == "") { echo "<small>No reply yet</small>"; } else { ?>
                <?php echo nl2br(htmlspecialchars($row['admin_reply'])); ?>
                <br><small><?php echo date("d M Y", strtotime($row['reply_at'])); ?></small>
            <?php } ?>
        </td>
        <td>
            <a href="export_complaint_pdf.php?id=<?php echo $row['id']; ?>">PDF</a><br>
            <?php if ($row['status'] == 'Pending') { ?>
                <a class="link-red" href="my_complaints.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this complaint?')">Delete</a>
            <?php } ?>
        </td>
    </tr>
    <?php 
    } ?>
</table>
</div>
<?php include "footer.php"; ?>
