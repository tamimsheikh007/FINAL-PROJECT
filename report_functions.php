<?php
include_once "pdf_class.php";

// complaint category gulo (form, filter sob jaygay eta use hobe)
function get_categories()
{
    return array("Classroom", "Washroom", "Wi-Fi", "Computer Lab", "Electricity", "Bus Service", "Other");
}

// complaint er status gulo (dashboard, filter, form sob jaygay eta use hobe)
function get_statuses()
{
    return array("Pending", "Under Review", "Resolved", "Rejected");
}

// status er naam theke css class banai ("Under Review" -> "under-review")
function status_class($status)
{
    return strtolower(str_replace(" ", "-", $status));
}

// Resolved ba Rejected hole complaint ta bondho (close) hoye gese
function is_closed($status)
{
    return ($status == "Resolved" || $status == "Rejected");
}

// date ta thik format e (YYYY-MM-DD) na hole faka kore dei
function clean_date($date)
{
    $date = trim($date);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date))
    {
        return $date;
    }
    return "";
}

// URL / form theke filter gulo pori
// Admin hole kono student select korte pare, student hole shudhu nijer complaint dekhbe
function read_filters($src)
{
    $student = "";

    if (isset($_SESSION['admin_id']))
    {
        if (isset($src['student']))
        {
            $student = (int) $src['student'];
            if ($student <= 0)
            {
                $student = "";
            }
        }
    }
    elseif (isset($_SESSION['student_id']))
    {
        $student = $_SESSION['student_id'];
    }

    $from   = isset($src['from']) ? clean_date($src['from']) : "";
    $to     = isset($src['to']) ? clean_date($src['to']) : "";
    $status = isset($src['status']) ? $src['status'] : "";

    $category = isset($src['category']) ? $src['category'] : "";
    if (!in_array($category, get_categories()))
    {
        $category = "";
    }

    if (!in_array($status, get_statuses()))
    {
        $status = "";
    }

    return array("student" => $student, "from" => $from, "to" => $to, "status" => $status, "category" => $category);
}

// filter onujayi complaint gulo database theke ani
function get_report_rows($conn, $f)
{
    $sql = "SELECT complaints.*, students.name AS student_name, students.student_id AS roll, students.email
            FROM complaints JOIN students ON complaints.student_id = students.id
            WHERE 1=1";
    $types  = "";
    $params = array();

    if ($f['student'] != "")
    {
        $sql .= " AND complaints.student_id = ?";
        $types .= "i";
        $params[] = $f['student'];
    }
    if ($f['from'] != "")
    {
        $sql .= " AND DATE(complaints.created_at) >= ?";
        $types .= "s";
        $params[] = $f['from'];
    }
    if ($f['to'] != "")
    {
        $sql .= " AND DATE(complaints.created_at) <= ?";
        $types .= "s";
        $params[] = $f['to'];
    }
    if ($f['status'] != "")
    {
        $sql .= " AND complaints.status = ?";
        $types .= "s";
        $params[] = $f['status'];
    }
    if ($f['category'] != "")
    {
        $sql .= " AND complaints.category = ?";
        $types .= "s";
        $params[] = $f['category'];
    }
    $sql .= " ORDER BY complaints.id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    if ($types != "")
    {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = array();
    while ($row = mysqli_fetch_assoc($result))
    {
        $rows[] = $row;
    }
    return $rows;
}

// report er upore ki filter lagano ache seta likhe dey
function report_subtitle($conn, $f)
{
    $parts = array();

    if ($f['student'] != "")
    {
        $stmt = mysqli_prepare($conn, "SELECT name, student_id FROM students WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $f['student']);
        mysqli_stmt_execute($stmt);
        $s = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($s)
        {
            $parts[] = "Student: " . $s['name'] . " (" . $s['student_id'] . ")";
        }
    }
    if ($f['from'] != "")
    {
        $parts[] = "From: " . date("d M Y", strtotime($f['from']));
    }
    if ($f['to'] != "")
    {
        $parts[] = "To: " . date("d M Y", strtotime($f['to']));
    }
    if ($f['status'] != "")
    {
        $parts[] = "Status: " . $f['status'];
    }
    if ($f['category'] != "")
    {
        $parts[] = "Topic: " . $f['category'];
    }

    if (count($parts) == 0)
    {
        return "All complaints";
    }
    return implode("   |   ", $parts);
}

// table er header row (nil rong)
function pdf_table_header($pdf, $cols, $y)
{
    $pdf->rect(40, $y, 505, 18, array(0.12, 0.23, 0.54));
    $x = 40;
    foreach ($cols as $col)
    {
        $pdf->text($x + 3, $y + 12, $col[0], 8, true, array(1, 1, 1));
        $x += $col[1];
    }
}

// complaint report er PDF banai, string hishebe ferot dey
function make_report_pdf($rows, $title, $subtitle)
{
    $pdf = new SimplePDF();
    $pdf->addPage();

    // column name ar width
    $cols = array(
        array("#", 22), array("Student", 88), array("Title", 105), array("Category", 58),
        array("Location", 75), array("Status", 50), array("Date", 52), array("Deadline", 55)
    );

    // heading
    $pdf->text(40, 55, "Campus Care", 22, true, array(0.12, 0.23, 0.54));
    $pdf->text(40, 78, $title, 13, true);
    $pdf->text(40, 94, $subtitle, 9);
    $pdf->text(40, 106, "Generated on: " . date("d M Y, h:i A"), 9, false, array(0.4, 0.4, 0.4));

    // koyta pending / under review / resolved / rejected ta gunte hobe
    $pending = 0;
    $review = 0;
    $resolved = 0;
    $rejected = 0;
    foreach ($rows as $row)
    {
        if ($row['status'] == "Pending")      { $pending++; }
        if ($row['status'] == "Under Review") { $review++; }
        if ($row['status'] == "Resolved")     { $resolved++; }
        if ($row['status'] == "Rejected")     { $rejected++; }
    }
    $pdf->text(40, 124, "Total: " . count($rows) . "   Pending: " . $pending . "   Under Review: " . $review . "   Resolved: " . $resolved . "   Rejected: " . $rejected, 10, true);

    $y = 138;
    pdf_table_header($pdf, $cols, $y);
    $y += 18;

    if (count($rows) == 0)
    {
        $pdf->text(43, $y + 16, "No complaint found.", 9);
    }

    foreach ($rows as $row)
    {
        $cells = array(
            $row['id'],
            $row['student_name'] . " (" . $row['roll'] . ")",
            $row['title'],
            $row['category'],
            $row['location'],
            $row['status'],
            date("d M y", strtotime($row['created_at'])),
            show_deadline($row['deadline'])
        );

        // lomba text ke kete kete line e vagh kori
        $wrapped   = array();
        $max_lines = 1;
        foreach ($cells as $i => $cell)
        {
            $chars = floor(($cols[$i][1] - 6) / 4.4);
            $lines = explode("\n", wordwrap($cell, $chars, "\n", true));
            $lines = array_slice($lines, 0, 4);              // sorbocho 4 line
            $wrapped[$i] = $lines;
            if (count($lines) > $max_lines)
            {
                $max_lines = count($lines);
            }
        }
        $row_h = $max_lines * 11 + 6;

        // page sesh hole notun page
        if ($y + $row_h > 800)
        {
            $pdf->addPage();
            $y = 50;
            pdf_table_header($pdf, $cols, $y);
            $y += 18;
        }

        $x = 40;
        foreach ($wrapped as $i => $lines)
        {
            foreach ($lines as $n => $line)
            {
                $pdf->text($x + 3, $y + 11 + $n * 11, $line, 8);
            }
            $x += $cols[$i][1];
        }
        $pdf->line(40, $y + $row_h, 545, $y + $row_h);
        $y += $row_h;
    }

    // proti page er niche page number
    $total_pages = count($pdf->pages);
    for ($i = 0; $i < $total_pages; $i++)
    {
        $pdf->current = $i;
        $pdf->text(255, 825, "Page " . ($i + 1) . " of " . $total_pages, 8, false, array(0.4, 0.4, 0.4));
    }

    return $pdf->getString();
}

// deadline ta sundor kore dekhai, na thakle "-"
function show_deadline($deadline)
{
    if ($deadline == "" || $deadline == null)
    {
        return "-";
    }
    return date("d M y", strtotime($deadline));
}

// deadline ses hoye geche kintu complaint ekhono close hoy ni?
function is_overdue($row)
{
    if ($row['deadline'] == "" || $row['deadline'] == null)
    {
        return false;
    }
    return ($row['deadline'] < date("Y-m-d") && !is_closed($row['status']));
}

// ekta complaint ber kori (student_id dile shudhu oi student er complaint pabe)
function get_complaint($conn, $id, $student_id = "")
{
    $sql = "SELECT complaints.*, students.name AS student_name, students.student_id AS roll, students.email
            FROM complaints JOIN students ON complaints.student_id = students.id
            WHERE complaints.id = ?";

    if ($student_id != "")
    {
        $sql .= " AND complaints.student_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
    }
    else
    {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// lomba paragraph PDF e likhi, $y ta niche namte thake
function pdf_paragraph($pdf, &$y, $text)
{
    $lines = array();
    foreach (explode("\n", str_replace("\r", "", $text)) as $part)
    {
        foreach (explode("\n", wordwrap($part, 95, "\n", true)) as $line)
        {
            $lines[] = $line;
        }
    }
    foreach ($lines as $line)
    {
        if ($y > 790)
        {
            $pdf->addPage();
            $y = 50;
        }
        $pdf->text(40, $y, $line, 10);
        $y += 13;
    }
}

// ekta complaint er details PDF (admin reply ar deadline soho)
function make_complaint_pdf($row)
{
    $pdf = new SimplePDF();
    $pdf->addPage();

    $pdf->text(40, 55, "Campus Care", 22, true, array(0.12, 0.23, 0.54));
    $pdf->text(40, 78, "Complaint Details", 13, true);
    $pdf->text(40, 92, "Generated on: " . date("d M Y, h:i A"), 9, false, array(0.4, 0.4, 0.4));
    $pdf->line(40, 102, 555, 102);

    $fields = array(
        "Complaint No" => "#" . $row['id'],
        "Student"      => $row['student_name'] . " (" . $row['roll'] . ")",
        "Email"        => $row['email'],
        "Title"        => $row['title'],
        "Category"     => $row['category'],
        "Location"     => $row['location'],
        "Submitted on" => date("d M Y", strtotime($row['created_at'])),
        "Status"       => $row['status'],
        "Deadline"     => show_deadline($row['deadline'])
    );
    if ($row['is_late'] == 1)
    {
        $fields["Note"] = "Submitted after the notice deadline (late)";
    }

    $y = 124;
    foreach ($fields as $label => $value)
    {
        $pdf->text(40, $y, $label . ":", 10, true);
        $pdf->text(140, $y, $value, 10);
        $y += 18;
    }
    if (is_overdue($row))
    {
        $pdf->text(140, $y, "This complaint is OVERDUE", 10, true, array(0.86, 0.15, 0.15));
        $y += 18;
    }

    $y += 10;
    $pdf->text(40, $y, "Description", 11, true, array(0.12, 0.23, 0.54));
    $y += 16;
    pdf_paragraph($pdf, $y, $row['description']);

    $y += 14;
    if ($y > 770)
    {
        $pdf->addPage();
        $y = 50;
    }
    $pdf->text(40, $y, "Admin Reply", 11, true, array(0.12, 0.23, 0.54));
    $y += 16;
    if ($row['admin_reply'] == "")
    {
        pdf_paragraph($pdf, $y, "No reply yet.");
    }
    else
    {
        if ($row['reply_at'] != "")
        {
            $pdf->text(40, $y, "Replied on " . date("d M Y, h:i A", strtotime($row['reply_at'])), 8, false, array(0.4, 0.4, 0.4));
            $y += 14;
        }
        pdf_paragraph($pdf, $y, $row['admin_reply']);
    }

    $total_pages = count($pdf->pages);
    for ($i = 0; $i < $total_pages; $i++)
    {
        $pdf->current = $i;
        $pdf->text(255, 825, "Page " . ($i + 1) . " of " . $total_pages, 8, false, array(0.4, 0.4, 0.4));
    }
    return $pdf->getString();
}

// Admin er jonno details PDF: proti report e student name, email, topic, description, date ar admin reply thake
function make_detail_pdf($rows, $title, $subtitle)
{
    $pdf = new SimplePDF();
    $pdf->addPage();

    $pdf->text(40, 55, "Campus Care", 22, true, array(0.12, 0.23, 0.54));
    $pdf->text(40, 78, $title, 13, true);
    $pdf->text(40, 94, $subtitle, 9);
    $pdf->text(40, 106, "Generated on: " . date("d M Y, h:i A"), 9, false, array(0.4, 0.4, 0.4));
    $pdf->text(40, 122, "Total reports: " . count($rows), 10, true);
    $pdf->line(40, 130, 555, 130);

    $y = 152;

    if (count($rows) == 0)
    {
        $pdf->text(40, $y, "No report found.", 10);
    }

    foreach ($rows as $row)
    {
        // page er shesh er dike hole notun page
        if ($y > 650)
        {
            $pdf->addPage();
            $y = 50;
        }

        $pdf->rect(40, $y - 12, 515, 18, array(0.12, 0.23, 0.54));
        $head = "#" . $row['id'] . "  " . $row['title'];
        $pdf->text(45, $y, substr($head, 0, 80), 10, true, array(1, 1, 1));
        $y += 20;

        $late = ($row['is_late'] == 1) ? "   (LATE SUBMISSION)" : "";

        $fields = array(
            "Student Name" => $row['student_name'] . " (" . $row['roll'] . ")",
            "Email"        => $row['email'],
            "Topic"        => $row['category'],
            "Location"     => $row['location'],
            "Submitted on" => date("d M Y", strtotime($row['created_at'])) . $late,
            "Status"       => $row['status']
        );
        foreach ($fields as $label => $value)
        {
            $pdf->text(45, $y, $label . ":", 9, true);
            $pdf->text(135, $y, $value, 9);
            $y += 13;
        }

        $y += 4;
        $pdf->text(45, $y, "Description:", 9, true);
        $y += 13;
        pdf_paragraph($pdf, $y, $row['description']);

        $y += 4;
        if ($y > 780)
        {
            $pdf->addPage();
            $y = 50;
        }
        $pdf->text(45, $y, "Admin Reply:", 9, true);
        $y += 13;
        if ($row['admin_reply'] == "")
        {
            pdf_paragraph($pdf, $y, "No reply yet.");
        }
        else
        {
            pdf_paragraph($pdf, $y, $row['admin_reply']);
        }

        $y += 6;
        $pdf->line(40, $y, 555, $y);
        $y += 24;
    }

    $total_pages = count($pdf->pages);
    for ($i = 0; $i < $total_pages; $i++)
    {
        $pdf->current = $i;
        $pdf->text(255, 825, "Page " . ($i + 1) . " of " . $total_pages, 8, false, array(0.4, 0.4, 0.4));
    }
    return $pdf->getString();
}
?>
