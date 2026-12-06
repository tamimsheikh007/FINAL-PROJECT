<?php
include_once "mail_functions.php";

// notice er shesh e ei lekha ta sob jaygay dekhabo
define("NOTICE_WARNING", "Special Note: Reports submitted after the deadline may not be presented to the higher authority.");

// shesh publish kora notice ta ber kori (nai hole null)
function get_latest_notice($conn)
{
    $result = mysqli_query($conn, "SELECT * FROM notices ORDER BY id DESC LIMIT 1");
    $row = mysqli_fetch_assoc($result);
    if ($row)
    {
        return $row;
    }
    return null;
}

// notice er obostha: none / open / late / closed
// open   = deadline er moddhe, report deya jabe
// late   = deadline sesh, kintu late hishebe report nibo
// closed = deadline sesh, ar report nibo na
function notice_state($notice)
{
    if ($notice == null)
    {
        return "none";
    }
    if ($notice['deadline'] >= date("Y-m-d"))
    {
        return "open";
    }
    if ($notice['after_deadline'] == "closed")
    {
        return "closed";
    }
    return "late";
}

// notice ta box e dekhai (student der home page, submit page, notice page e)
function show_notice_box($notice)
{
    if ($notice == null)
    {
        return;
    }
    $state = notice_state($notice);
    ?>
    <div class="notice-box <?php echo ($state == "open") ? "" : "notice-ended"; ?>">
        <h3>&#128226; <?php echo htmlspecialchars($notice['title']); ?></h3>
        <p><?php echo nl2br(htmlspecialchars($notice['description'])); ?></p>
        <p class="notice-deadline">
            <strong>Report Submission Deadline:</strong> <?php echo date("d M Y", strtotime($notice['deadline'])); ?>
            <?php
            if ($state == "late")
            {
                echo " <span class='overdue'>(Deadline is over. New reports will be marked as late.)</span>";
            }
            elseif ($state == "closed")
            {
                echo " <span class='overdue'>(Deadline is over. Report submission is closed.)</span>";
            }
            ?>
        </p>
        <p class="notice-warning"><?php echo NOTICE_WARNING; ?></p>
    </div>
    <?php
}

// sob student ke notice email pathai. Koyta gelo ar koyta gelo na seta ferot dey
function send_notice_to_students($conn, $notice)
{
    set_time_limit(0);               // onek student hole somoy lagte pare

    $sent   = 0;
    $failed = 0;
    $result = mysqli_query($conn, "SELECT name, email FROM students");

    while ($s = mysqli_fetch_assoc($result))
    {
        $body  = "Hello " . $s['name'] . ",\r\n\r\n";
        $body .= "A new notice has been published.\r\n\r\n";
        $body .= $notice['title'] . "\r\n";
        $body .= str_repeat("-", 40) . "\r\n";
        $body .= $notice['description'] . "\r\n\r\n";
        $body .= "Report Submission Deadline: " . date("d M Y", strtotime($notice['deadline'])) . "\r\n\r\n";
        $body .= NOTICE_WARNING . "\r\n\r\n";
        $body .= "Regards,\r\nCampus Care";

        $r = send_mail($s['email'], "Notice: " . $notice['title'], $body);
        if ($r === true)
        {
            $sent++;
        }
        else
        {
            $failed++;
        }
    }
    return array("sent" => $sent, "failed" => $failed);
}
?>
