<?php
include "config.php";
include "mail_functions.php";

if (!isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

$error = "";
$list = array();
$mail = null;
$total = 0;

$notice = "";

// delete button chaple
if (isset($_POST['delete_mail']))
{
    $res = pop3_delete((int) $_POST['no']);
    if ($res === true)
    {
        $notice = "Email deleted.";
    }
    else
    {
        $error = $res;
    }
}

// ekta email khulle
if (isset($_GET['view']))
{
    $data = pop3_get_message((int) $_GET['view']);
    if (is_string($data))
    {
        $error = $data;
    }
    else
    {
        $mail = $data;
    }
}
else
{
    // nahole inbox list
    $data = pop3_get_list(10);
    if (is_string($data))
    {
        $error = $data;
    }
    else
    {
        $list = $data['mails'];
        $total = $data['total'];
    }
}

include "header.php";
?>
<h2 class="page-title">Email Inbox</h2>

<?php if ($error != "") echo "<p class='alert error'>" . htmlspecialchars($error) . "</p>"; ?>

<?php if ($notice != "") echo "<p class='alert success'>" . htmlspecialchars($notice) . "</p>"; ?>

<?php if ($mail != null)
{ ?>
    <div class="mail-box">
        <h3><?php echo htmlspecialchars($mail['subject']); ?></h3>
        <p class="mail-info"><strong>From:</strong> <?php echo htmlspecialchars($mail['from']); ?></p>
        <p class="mail-info"><strong>Date:</strong> <?php echo htmlspecialchars($mail['date']); ?></p>
        <hr>
        <p><?php echo nl2br(htmlspecialchars($mail['text'] != "" ? $mail['text'] : "(No readable text in this email)")); ?></p>
        <br>
        <form method="POST" class="inline-form" onsubmit="return confirm('Delete this email?')">
            <input type="hidden" name="no" value="<?php echo (int) $_GET['view']; ?>">
            <a href="inbox.php" class="btn">Back to Inbox</a>
            <button type="submit" name="delete_mail" class="btn-small-red">Delete</button>
        </form>
    </div>
<?php
}
elseif ($error == "")
{ ?>
    <p class="small-left">Total <?php echo $total; ?> email in inbox. Showing latest <?php echo count($list); ?>.</p>
    <div class="table-wrap">
    <table>
        <tr><th>#</th><th>From</th><th>Subject</th><th>Date</th><th>Action</th></tr>
        <?php if (count($list) == 0)
        { ?>
            <tr><td colspan="5">Inbox is empty.</td></tr>
        <?php
        } ?>
        <?php foreach ($list as $m)
        { ?>
        <tr>
            <td><?php echo $m['no']; ?></td>
            <td><?php echo htmlspecialchars($m['from']); ?></td>
            <td><?php echo htmlspecialchars($m['subject']); ?></td>
            <td><?php echo htmlspecialchars($m['date']); ?></td>
            <td><a href="inbox.php?view=<?php echo $m['no']; ?>">Read</a></td>
        </tr>
        <?php
        } ?>
    </table>
    </div>
<?php
} ?>
<?php include "footer.php"; ?>
