<?php
include "config.php";
include "notice_functions.php";

// shudhu student ra dekhte parbe
if (!isset($_SESSION['student_id']))
{
    header("Location: login.php");
    exit();
}

$result = mysqli_query($conn, "SELECT * FROM notices ORDER BY id DESC");
include "header.php";
?>
<h2 class="page-title">Notices</h2>

<?php if (mysqli_num_rows($result) == 0)
{ ?>
    <p class="alert error">No notice has been published yet.</p>
<?php
} ?>

<?php while ($n = mysqli_fetch_assoc($result))
{
    show_notice_box($n);
    echo "<p class='small-left'>Published on " . date("d M Y", strtotime($n['created_at'])) . "</p>";
} ?>
<?php include "footer.php"; ?>
