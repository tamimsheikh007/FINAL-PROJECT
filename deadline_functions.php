<?php
include_once "mail_functions.php";
include_once "report_functions.php";

// Deadline kache ashle (2 din er moddhe) ba deadline ses hoye gele student ke email pathai.
// Ekta complaint er jonno ekbar-i email jabe (reminder_sent / overdue_sent column e mark kore rakhi).
// Koyta email gelo seta ferot dey.
function check_deadlines($conn)
{
    $today = date("Y-m-d");
    $soon  = date("Y-m-d", strtotime("+2 days"));
    $count = 0;

    $sql = "SELECT complaints.*, students.name AS student_name, students.student_id AS roll, students.email
            FROM complaints JOIN students ON complaints.student_id = students.id
            WHERE complaints.status NOT IN ('Resolved', 'Rejected')
            AND complaints.deadline IS NOT NULL
            AND (
                (complaints.deadline >= ? AND complaints.deadline <= ? AND complaints.reminder_sent = 0)
                OR
                (complaints.deadline < ? AND complaints.overdue_sent = 0)
            )";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $today, $soon, $today);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result))
    {
        $pdf_data = make_complaint_pdf($row);
        $file     = "complaint_" . $row['id'] . ".pdf";

        if ($row['deadline'] < $today)
        {
            // deadline par hoye geche
            $body  = "Hello " . $row['student_name'] . ",\r\n\r\n";
            $body .= "The deadline of your complaint has passed and it is now marked as OVERDUE.\r\n\r\n";
            $body .= "Complaint : " . $row['title'] . "\r\n";
            $body .= "Status    : " . $row['status'] . "\r\n";
            $body .= "Deadline  : " . show_deadline($row['deadline']) . "\r\n\r\n";
            $body .= "Complaint details are attached as PDF.\r\n\r\n";
            $body .= "Regards,\r\nCampus Care";

            $sent = send_mail($row['email'], "Complaint Overdue - " . $row['title'], $body, $file, $pdf_data);
            if ($sent === true)
            {
                // reminder o ar pathate hobe na
                $up = mysqli_prepare($conn, "UPDATE complaints SET overdue_sent = 1, reminder_sent = 1 WHERE id = ?");
                mysqli_stmt_bind_param($up, "i", $row['id']);
                mysqli_stmt_execute($up);
                $count++;

                // admin ke o janiye dei
                $body2  = "Complaint #" . $row['id'] . " is overdue.\r\n\r\n";
                $body2 .= "Student  : " . $row['student_name'] . " (" . $row['roll'] . ")\r\n";
                $body2 .= "Title    : " . $row['title'] . "\r\n";
                $body2 .= "Deadline : " . show_deadline($row['deadline']);
                send_mail(ADMIN_EMAIL, "Overdue Complaint #" . $row['id'], $body2);
            }
        }
        else
        {
            // deadline kache
            $days_left = (int) ((strtotime($row['deadline']) - strtotime($today)) / 86400);
            if ($days_left == 0)
            {
                $when = "today";
            }
            elseif ($days_left == 1)
            {
                $when = "tomorrow";
            }
            else
            {
                $when = "in " . $days_left . " days";
            }

            $body  = "Hello " . $row['student_name'] . ",\r\n\r\n";
            $body .= "This is a reminder. The deadline of your complaint is " . $when . ".\r\n\r\n";
            $body .= "Complaint : " . $row['title'] . "\r\n";
            $body .= "Status    : " . $row['status'] . "\r\n";
            $body .= "Deadline  : " . show_deadline($row['deadline']) . "\r\n\r\n";
            $body .= "Complaint details are attached as PDF.\r\n\r\n";
            $body .= "Regards,\r\nCampus Care";

            $sent = send_mail($row['email'], "Deadline Reminder - " . $row['title'], $body, $file, $pdf_data);
            if ($sent === true)
            {
                $up = mysqli_prepare($conn, "UPDATE complaints SET reminder_sent = 1 WHERE id = ?");
                mysqli_stmt_bind_param($up, "i", $row['id']);
                mysqli_stmt_execute($up);
                $count++;
            }
        }
    }
    return $count;
}

// deadline 2 din er moddhe ase kina (student er page e "Due soon" dekhate)
function is_due_soon($row)
{
    if ($row['deadline'] == "" || $row['deadline'] == null || is_closed($row['status']))
    {
        return false;
    }
    return ($row['deadline'] >= date("Y-m-d") && $row['deadline'] <= date("Y-m-d", strtotime("+2 days")));
}
?>
