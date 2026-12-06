<?php
include "config.php";
include "notice_functions.php";

if (!isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

$error = "";
$success = "";

// notice delete
if (isset($_GET['delete']))
{
    $id = (int) $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM notices WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: admin_notices.php");
    exit();
}

// notun notice publish
if (isset($_POST['publish']))
{
    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $deadline    = trim($_POST['deadline']);
    $after       = $_POST['after_deadline'];

    if ($title == "" || $description == "" || $deadline == "")
    {
        $error = "Please fill in all the fields.";
    }
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline))
    {
        $error = "Please select a valid deadline date.";
    }
    elseif ($deadline < date("Y-m-d"))
    {
        $error = "Deadline cannot be a past date.";
    }
    else
    {
        if ($after != "closed")
        {
            $after = "late";
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO notices (title, description, deadline, after_deadline) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $title, $description, $deadline, $after);

        if (mysqli_stmt_execute($stmt))
        {
            $success = "Notice published. Students can see it on their dashboard.";

            // email pathanor tick deya thakle sob student ke email
            if (isset($_POST['send_email']))
            {
                $notice = get_latest_notice($conn);
                $res = send_notice_to_students($conn, $notice);
                $success .= " Email sent to " . $res['sent'] . " student(s).";
                if ($res['failed'] > 0)
                {
                    $success .= " Failed: " . $res['failed'] . " (check mail_config.php).";
                }
            }
        }
        else
        {
            $error = "Could not publish the notice.";
        }
    }
}

$result = mysqli_query($conn, "SELECT * FROM notices ORDER BY id DESC");
include "header.php";
?>
<h2 class="page-title">Notice / Announcement</h2>

<div class="form-box wide">
    <h2>Publish New Notice</h2>
    <?php if ($error != "") echo "<p class='alert error'>" . htmlspecialchars($error) . "</p>"; ?>
    <?php if ($success != "") echo "<p class='alert success'>" . htmlspecialchars($success) . "</p>"; ?>
    <form method="POST">
        <label>Title</label>
        <input type="text" name="title" placeholder="Example: Important Notice: Student Problem Reporting">

        <label>Description</label>
        <textarea name="description" rows="6" placeholder="Write the notice here"></textarea>

        <label>Report Submission Deadline</label>
        <input type="date" name="deadline" min="<?php echo date("Y-m-d"); ?>">

        <label>After the deadline</label>
        <select name="after_deadline">
            <option value="late">Accept new reports but mark them as Late</option>
            <option value="closed">Stop accepting new reports</option>
        </select>

        <p class="notice-warning small-left"><?php echo NOTICE_WARNING; ?> (this line is added to every notice automatically)</p>

        <label class="check-label"><input type="checkbox" name="send_email" value="1" checked> Also send this notice to all students by email</label>

        <button type="submit" name="publish" class="btn">Publish Notice</button>
    </form>
</div>

<h3 class="sub-title">Published Notices</h3>
<div class="table-wrap">
<table>
    <tr><th>#</th><th>Title</th><th>Deadline</th><th>After Deadline</th><th>Published</th><th>Action</th></tr>
    <?php if (mysqli_num_rows($result) == 0)
    { ?>
        <tr><td colspan="6">No notice yet.</td></tr>
    <?php
    } ?>
    <?php while ($n = mysqli_fetch_assoc($result))
    { ?>
    <tr>
        <td><?php echo $n['id']; ?></td>
        <td><?php echo htmlspecialchars($n['title']); ?></td>
        <td>
            <?php echo date("d M Y", strtotime($n['deadline'])); ?>
            <?php if ($n['deadline'] < date("Y-m-d")) echo "<br><small class='overdue'>Ended</small>"; ?>
        </td>
        <td><?php echo ($n['after_deadline'] == "closed") ? "Closed" : "Mark as Late"; ?></td>
        <td><?php echo date("d M Y", strtotime($n['created_at'])); ?></td>
        <td><a class="link-red" href="admin_notices.php?delete=<?php echo $n['id']; ?>" onclick="return confirm('Delete this notice?')">Delete</a></td>
    </tr>
    <?php
    } ?>
</table>
</div>
<?php include "footer.php"; ?>
