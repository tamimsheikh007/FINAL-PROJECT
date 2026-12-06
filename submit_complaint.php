<?php
include "config.php";
include "mail_functions.php";
include "report_functions.php";
include "notice_functions.php";
if (!isset($_SESSION['student_id'])) 
{
    header("Location: login.php");
    exit();
}
$success = "";
$error = "";

// student er email (register er somoy jeta diyechilo) ei report er sathe jukto hobe
$stmt0 = mysqli_prepare($conn, "SELECT name, email FROM students WHERE id = ?");
mysqli_stmt_bind_param($stmt0, "i", $_SESSION['student_id']);
mysqli_stmt_execute($stmt0);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt0));

// notice er deadline check
$notice = get_latest_notice($conn);
$state  = notice_state($notice);

if (isset($_POST['submit']) && $state == "closed")
{
    $error = "Report submission is closed. The deadline was " . date("d M Y", strtotime($notice['deadline'])) . ".";
}
elseif (isset($_POST['submit'])) 
{
    $title       = trim($_POST['title']);
    $category    = $_POST['category'];
    $location    = trim($_POST['location']);
    $description = trim($_POST['description']);
    $student_id  = $_SESSION['student_id'];

    // deadline er pore hole late hishebe save hobe
    $is_late = ($state == "late") ? 1 : 0;

    $stmt = mysqli_prepare($conn, "INSERT INTO complaints (student_id, title, category, location, description, is_late) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "issssi", $student_id, $title, $category, $location, $description, $is_late);

    if (mysqli_stmt_execute($stmt)) 
    {
        $success = "Your complaint has been submitted.";
        if ($is_late == 1)
        {
            $success .= " It is marked as a late submission.";
        }

        // student er name ar email ber kori
        $stmt2 = mysqli_prepare($conn, "SELECT name, email FROM students WHERE id = ?");
        mysqli_stmt_bind_param($stmt2, "i", $student_id);
        mysqli_stmt_execute($stmt2);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));

        if ($student)
        {
            // student ke confirmation email
            $body  = "Hello " . $student['name'] . ",\r\n\r\n";
            $body .= "We have received your complaint.\r\n\r\n";
            $body .= "Title    : " . $title . "\r\n";
            $body .= "Category : " . $category . "\r\n";
            $body .= "Location : " . $location . "\r\n";
            $body .= "Status   : Pending\r\n\r\n";
            $body .= "We will update you when the status changes.\r\n\r\n";
            $body .= "Regards,\r\nCampus Care";
            send_mail($student['email'], "Complaint Received - " . $title, $body);

            // admin ke notification email
            $body2  = "A new complaint has been submitted.\r\n\r\n";
            $body2 .= "Student  : " . $student['name'] . "\r\n";
            $body2 .= "Title    : " . $title . "\r\n";
            $body2 .= "Category : " . $category . "\r\n";
            $body2 .= "Location : " . $location . "\r\n";
            if ($is_late == 1)
            {
                $body2 .= "Note     : LATE SUBMISSION\r\n";
            }
            $body2 .= "\r\n";
            $body2 .= "Description:\r\n" . $description;
            send_mail(ADMIN_EMAIL, "New Complaint: " . $title, $body2);
        }
    } 
    else
    {
        $error = "Could not submit complaint.";
    }
}
include "header.php";
?>
<div class="form-box">
    <h2>Submit New Complaint</h2>
    <?php show_notice_box($notice); ?>
    <?php if ($error != "") echo "<p class='alert error'>$error</p>"; ?>
    <?php if ($success != "") echo "<p class='alert success'>$success</p>"; ?>
    <?php if ($state == "closed")
    { ?>
        <p class="alert error">New reports are not accepted now.</p>
    <?php
    }
    else
    { ?>
    <form method="POST" onsubmit="return validateComplaint()">
        <label>Your Email (linked with this report)</label>
        <input type="text" value="<?php echo htmlspecialchars($me['email']); ?>" readonly>
        <label>Title</label>
        <input type="text" name="title" id="title" placeholder="Example: Fan not working">
        <label>Category</label>
        <select name="category">
            <?php foreach (get_categories() as $c)
            { ?>
                <option><?php echo $c; ?></option>
            <?php
            } ?>
        </select>
        <label>Location</label>
        <input type="text" name="location" id="location" placeholder="Example: Building 1, Room 612">
        <label>Description</label>
        <textarea name="description" id="description" rows="5"></textarea>
        <p id="js-error" class="alert error" style="display:none;"></p>
        <button type="submit" name="submit" class="btn">Submit</button>
    </form>
    <?php
    } ?>
</div>
<?php include "footer.php"; ?>
