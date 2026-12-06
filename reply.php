<?php
include "config.php";
include "report_functions.php";
include "mail_functions.php";

if (!isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

$id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = get_complaint($conn, $id);

// complaint na pele dashboard e pathai
if (!$row)
{
    header("Location: admin_dashboard.php");
    exit();
}

// admin complaint ta khulle Pending theke Under Review hoye jabe
if ($row['status'] == "Pending")
{
    $mark = mysqli_prepare($conn, "UPDATE complaints SET status = 'Under Review' WHERE id = ?");
    mysqli_stmt_bind_param($mark, "i", $id);
    mysqli_stmt_execute($mark);
    $row['status'] = "Under Review";
}

$error = "";
$success = "";

if (isset($_POST['send_reply']))
{
    $reply    = trim($_POST['reply']);
    $status   = $_POST['status'];          // admin dropdown theke status select kore
    $deadline = clean_date($_POST['deadline']);

    if (!in_array($status, get_statuses()))
    {
        $status = "Under Review";
    }

    if ($reply == "")
    {
        $error = "Please write a reply.";
    }
    elseif ($deadline != "" && $deadline < date("Y-m-d") && $deadline != $row['deadline'])
    {
        $error = "Deadline cannot be a past date.";
    }
    else
    {
        // deadline faka hole database e NULL jabe
        $dl = ($deadline == "") ? null : $deadline;

        $stmt = mysqli_prepare($conn, "UPDATE complaints SET admin_reply = ?, status = ?, deadline = ?, reply_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $reply, $status, $dl, $id);
        mysqli_stmt_execute($stmt);

        // deadline change hole reminder abar pathano jabe
        if ($dl != $row['deadline'])
        {
            $reset = mysqli_prepare($conn, "UPDATE complaints SET reminder_sent = 0, overdue_sent = 0 WHERE id = ?");
            mysqli_stmt_bind_param($reset, "i", $id);
            mysqli_stmt_execute($reset);
        }

        // notun data ta abar ani (PDF e reply thakbe)
        $row = get_complaint($conn, $id);

        // student ke email (jei email diye register korechilo shei email e jabe)
        // email e complaint title, admin reply, dashboard link ar PDF attachment thake
        $body  = "Dear " . $row['student_name'] . ",\r\n\r\n";
        $body .= "The administration has responded to your complaint.\r\n\r\n";
        $body .= "Complaint   : " . $row['title'] . "\r\n";
        $body .= "Status      : " . $row['status'] . "\r\n";
        $body .= "Deadline    : " . show_deadline($row['deadline']) . "\r\n\r\n";
        $body .= "Admin Reply :\r\n" . $row['admin_reply'] . "\r\n\r\n";
        $body .= "Please log in to your account to view the full response and track your complaint status.\r\n";
        $body .= "Dashboard   : " . SITE_URL . "/my_complaints.php\r\n\r\n";
        $body .= "Complaint details are attached as PDF.\r\n\r\n";
        $body .= "Regards,\r\nCampus Care";

        $pdf_data = make_complaint_pdf($row);
        $result   = send_mail($row['email'], "Admin Replied to Your Complaint - " . $row['title'], $body, "complaint_" . $id . ".pdf", $pdf_data);

        if ($result === true)
        {
            $success = "Reply saved and email sent to " . $row['email'] . ".";
        }
        else
        {
            $success = "Reply saved. But email was not sent: " . $result;
        }
    }
}
include "header.php";
?>
<h2 class="page-title">Reply to Complaint #<?php echo $row['id']; ?></h2>

<div class="form-box wide">
    <div class="complaint-info">
        <p><strong>Student:</strong> <?php echo htmlspecialchars($row['student_name'] . " (" . $row['roll'] . ")"); ?></p>
        <p><strong>Title:</strong> <?php echo htmlspecialchars($row['title']); ?></p>
        <p><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?> &nbsp; | &nbsp; <strong>Location:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
        <p><strong>Date:</strong> <?php echo date("d M Y", strtotime($row['created_at'])); ?>
        <?php if ($row['is_late'] == 1) echo " <span class='overdue'>(Late submission)</span>"; ?></p>
        <p><strong>Status:</strong> <?php echo $row['status']; ?></p>
        <p><strong>Details:</strong><br><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>
    </div>

    <?php if ($error != "") echo "<p class='alert error'>" . htmlspecialchars($error) . "</p>"; ?>
    <?php if ($success != "") echo "<p class='alert success'>" . htmlspecialchars($success) . "</p>"; ?>

    <form method="POST">
        <label>Your Reply</label>
        <textarea name="reply" rows="5"><?php echo htmlspecialchars($row['admin_reply']); ?></textarea>

        <label>Status</label>
        <select name="status">
            <?php foreach (get_statuses() as $s)
            { ?>
                <option <?php if ($row['status'] == $s) echo "selected"; ?>><?php echo $s; ?></option>
            <?php
            } ?>
        </select>

        <label>Resolution Deadline (optional)</label>
        <input type="date" name="deadline" min="<?php echo date("Y-m-d"); ?>" value="<?php echo $row['deadline']; ?>">

        <button type="submit" name="send_reply" class="btn">Send Reply</button>
    </form>
    <p class="small"><a href="admin_dashboard.php">&larr; Back to Dashboard</a></p>
</div>
<?php include "footer.php"; ?>
