<?php
include "config.php";
include "mail_functions.php";
include "report_functions.php";
include "deadline_functions.php";
if (!isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

// deadline reminder / overdue email auto check (session e 30 minute e ekbar)
$reminder_msg = "";
if (isset($_GET['reminders']))
{
    $reminder_msg = (int) $_GET['reminders'] . " deadline email sent.";
}
elseif (!isset($_SESSION['last_deadline_check']) || time() - $_SESSION['last_deadline_check'] > 1800)
{
    $_SESSION['last_deadline_check'] = time();
    $n = check_deadlines($conn);
    if ($n > 0)
    {
        $reminder_msg = $n . " deadline email sent automatically.";
    }
}

if (isset($_POST['update'])) 
{
    $id = (int) $_POST['id'];
    $status = $_POST['status'];
    if (in_array($status, get_statuses()))
    {
        $stmt = mysqli_prepare($conn, "UPDATE complaints SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        mysqli_stmt_execute($stmt);

        // student ke status change er email pathai
        $stmt2 = mysqli_prepare($conn, "SELECT students.name, students.email, complaints.title
                                        FROM complaints JOIN students ON complaints.student_id = students.id
                                        WHERE complaints.id = ?");
        mysqli_stmt_bind_param($stmt2, "i", $id);
        mysqli_stmt_execute($stmt2);
        $info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));

        if ($info)
        {
            $body  = "Hello " . $info['name'] . ",\r\n\r\n";
            $body .= "The status of your complaint has been updated.\r\n\r\n";
            $body .= "Complaint : " . $info['title'] . "\r\n";
            $body .= "New Status: " . $status . "\r\n\r\n";
            $body .= "Dashboard : " . SITE_URL . "/my_complaints.php\r\n\r\n";
            $body .= "Regards,\r\nCampus Care";
            send_mail($info['email'], "Complaint Status Updated - " . $info['title'], $body);
        }
    }
    header("Location: admin_dashboard.php");
    exit();
}
if (isset($_GET['delete']))
{
    $id = (int) $_GET['delete'];
    mysqli_query($conn, "DELETE FROM complaints WHERE id = $id");
    header("Location: admin_dashboard.php");
    exit();
}

// ---- upore stat box er number ----
$total_students = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM students"))[0];
$total      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints"))[0];
$students_reported = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(DISTINCT student_id) FROM complaints"))[0];
$pending    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE status='Pending'"))[0];
$review     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE status='Under Review'"))[0];
$resolved   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE status='Resolved'"))[0];
$rejected   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE status='Rejected'"))[0];
$overdue    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE deadline IS NOT NULL AND deadline < CURDATE() AND status NOT IN ('Resolved', 'Rejected')"))[0];
$late       = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE is_late = 1"))[0];

// ---- topic wise count (kon topic e koyta report, koyjon student) ----
$topics = mysqli_query($conn, "SELECT category, COUNT(*) AS total, COUNT(DISTINCT student_id) AS students
                               FROM complaints GROUP BY category ORDER BY total DESC");

// ---- search + filter ----
$search   = isset($_GET['search']) ? trim($_GET['search']) : "";
$filter   = isset($_GET['filter']) ? $_GET['filter'] : "";
$category = isset($_GET['category']) ? $_GET['category'] : "";
if (!in_array($category, get_categories()))
{
    $category = "";
}
$from = isset($_GET['from']) ? clean_date($_GET['from']) : "";
$to   = isset($_GET['to']) ? clean_date($_GET['to']) : "";

$like   = "%" . $search . "%";
$sql    = "SELECT complaints.*, students.name AS student_name, students.student_id AS roll, students.email
           FROM complaints JOIN students ON complaints.student_id = students.id
           WHERE (complaints.title LIKE ? OR complaints.location LIKE ? OR students.name LIKE ?)";
$types  = "sss";
$params = array($like, $like, $like);

if ($category != "")
{
    $sql .= " AND complaints.category = ?";
    $types .= "s";
    $params[] = $category;
}
if ($from != "")
{
    $sql .= " AND DATE(complaints.created_at) >= ?";
    $types .= "s";
    $params[] = $from;
}
if ($to != "")
{
    $sql .= " AND DATE(complaints.created_at) <= ?";
    $types .= "s";
    $params[] = $to;
}
if ($filter == "Overdue")
{
    // deadline ses hoye geche kintu complaint ekhono close hoy ni
    $sql .= " AND complaints.deadline IS NOT NULL AND complaints.deadline < CURDATE() AND complaints.status NOT IN ('Resolved', 'Rejected')";
}
elseif ($filter == "Late")
{
    $sql .= " AND complaints.is_late = 1";
}
elseif ($filter != "")
{
    $sql .= " AND complaints.status = ?";
    $types .= "s";
    $params[] = $filter;
}
$sql .= " ORDER BY complaints.id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// ---- ager mash er sathe tulona kore % bair korbo (stat card er niche choto arrow er jonno) ----
// $where ta amar nijer lekha tai direct query te boshaisi
function count_month($conn, $table, $where, $months_ago)
{
    $sql = "SELECT COUNT(*) FROM $table WHERE $where
            AND YEAR(created_at) = YEAR(CURDATE() - INTERVAL $months_ago MONTH)
            AND MONTH(created_at) = MONTH(CURDATE() - INTERVAL $months_ago MONTH)";
    return mysqli_fetch_row(mysqli_query($conn, $sql))[0];
}

function percent_change($now, $before)
{
    if ($before == 0)
    {
        return ($now > 0) ? 100 : 0;
    }
    return round((($now - $before) / $before) * 100);
}

// arrow soho % dekhanor html. $bad_up = true hole barle lal dekhabe (jemon pending barle valo na)
function trend_html($percent, $bad_up = false)
{
    $up = ($percent >= 0);
    $good = $bad_up ? !$up : $up;
    $class = $good ? "trend-good" : "trend-bad";
    $arrow = $up ? "&uarr;" : "&darr;";
    return "<span class='trend $class'>" . $arrow . " " . abs($percent) . "%</span>";
}

$report_change   = percent_change(count_month($conn, "complaints", "1=1", 0), count_month($conn, "complaints", "1=1", 1));
$student_change  = percent_change(count_month($conn, "students", "1=1", 0), count_month($conn, "students", "1=1", 1));
$resolved_change = percent_change(count_month($conn, "complaints", "status='Resolved'", 0), count_month($conn, "complaints", "status='Resolved'", 1));
$pending_change  = percent_change(count_month($conn, "complaints", "status='Pending'", 0), count_month($conn, "complaints", "status='Pending'", 1));

// ---- Reports Overview chart: ei shoptaho vs ager shoptaho (Mon theke Sun) ----
$monday      = strtotime("monday this week");
$last_monday = strtotime("-7 days", $monday);
$per_day     = array();
$res = mysqli_query($conn, "SELECT DATE(created_at) AS d, COUNT(*) AS c FROM complaints
                            WHERE created_at >= '" . date("Y-m-d", $last_monday) . "' GROUP BY DATE(created_at)");
while ($r = mysqli_fetch_assoc($res))
{
    $per_day[$r['d']] = (int) $r['c'];
}
$week_labels = array("Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun");
$this_week   = array();
$last_week   = array();
for ($i = 0; $i < 7; $i++)
{
    $d1 = date("Y-m-d", strtotime("+$i day", $monday));
    $d2 = date("Y-m-d", strtotime("+$i day", $last_monday));
    // ajker pore er din gulo faka rakhbo (null dile chart e line ta ekhanei theme jabe)
    if ($d1 > date("Y-m-d"))
    {
        $this_week[] = null;
    }
    else
    {
        $this_week[] = isset($per_day[$d1]) ? $per_day[$d1] : 0;
    }
    $last_week[] = isset($per_day[$d2]) ? $per_day[$d2] : 0;
}

// ---- Reports by Topic (donut chart er data) ----
$topic_rows   = array();
$topic_names  = array();
$topic_counts = array();
while ($t = mysqli_fetch_assoc($topics))
{
    $topic_rows[]   = $t;
    $topic_names[]  = $t['category'];
    $topic_counts[] = (int) $t['total'];
}
$topic_colors = array("#2563eb", "#f97316", "#facc15", "#22c55e", "#8b5cf6", "#06b6d4", "#94a3b8");
$slice_colors = array();
foreach ($topic_names as $i => $name)
{
    $slice_colors[] = $topic_colors[$i % count($topic_colors)];
}

// ---- Recent Reports (shesh 5 ta) ----
$recent = mysqli_query($conn, "SELECT complaints.id, complaints.title, complaints.category, complaints.status, students.name AS student_name
                               FROM complaints JOIN students ON complaints.student_id = students.id
                               ORDER BY complaints.id DESC LIMIT 5");

include "header.php";
?>
<div class="dash-head">
    <div>
        <h2 class="page-title">Dashboard</h2>
        <p class="page-sub">Welcome back, <?php echo htmlspecialchars(isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : "Admin"); ?>! Here's what's happening today.</p>
    </div>
    <div class="date-pill"><?php echo icon("calendar"); ?> <?php echo date("M j, Y"); ?></div>
</div>

<?php if ($reminder_msg != "") echo "<p class='alert success'>" . htmlspecialchars($reminder_msg) . "</p>"; ?>

<div class="stat-cards">
    <div class="stat-card blue">
        <div class="stat-icon"><?php echo icon("file"); ?></div>
        <p>Total Reports</p>
        <h3><?php echo $total; ?> <?php echo trend_html($report_change); ?></h3>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><?php echo icon("users"); ?></div>
        <p>Total Students</p>
        <h3><?php echo $total_students; ?> <?php echo trend_html($student_change); ?></h3>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon"><?php echo icon("check"); ?></div>
        <p>Resolved</p>
        <h3><?php echo $resolved; ?> <?php echo trend_html($resolved_change); ?></h3>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><?php echo icon("clock"); ?></div>
        <p>Pending</p>
        <h3><?php echo $pending; ?> <?php echo trend_html($pending_change, true); ?></h3>
    </div>
</div>

<div class="stats">
    <div class="stat under-review"><h3><?php echo $review; ?></h3><p>Under Review</p></div>
    <div class="stat rejected"><h3><?php echo $rejected; ?></h3><p>Rejected</p></div>
    <div class="stat overdue-box"><h3><?php echo $overdue; ?></h3><p>Overdue</p></div>
    <div class="stat overdue-box"><h3><?php echo $late; ?></h3><p>Late Reports</p></div>
    <div class="stat"><h3><?php echo $students_reported; ?></h3><p>Students Reported</p></div>
</div>

<div class="chart-row">
    <div class="panel">
        <div class="panel-head">
            <h3>Reports Overview</h3>
            <div class="legend-inline">
                <span><i style="background:#2563eb"></i> This Week</span>
                <span><i style="background:#cbd5e1"></i> Last Week</span>
            </div>
        </div>
        <div class="chart-box"><canvas id="weekChart"></canvas></div>
    </div>

    <div class="panel">
        <div class="panel-head"><h3>Reports by Topic</h3></div>
        <?php if (count($topic_rows) == 0)
        { ?>
            <p class="empty-text">No report yet.</p>
        <?php
        }
        else
        { ?>
        <div class="donut-wrap">
            <div class="donut-box">
                <canvas id="topicChart"></canvas>
                <div class="donut-center"><strong><?php echo $total; ?></strong><span>Total</span></div>
            </div>
            <ul class="topic-list">
                <?php foreach ($topic_rows as $i => $t)
                { ?>
                <li>
                    <i style="background:<?php echo $topic_colors[$i % count($topic_colors)]; ?>"></i>
                    <a href="admin_dashboard.php?category=<?php echo urlencode($t['category']); ?>#complaints"><?php echo htmlspecialchars($t['category']); ?></a>
                    <b><?php echo round(($t['total'] / $total) * 100); ?>%</b>
                    <a class="pdf-link" href="export_pdf.php?category=<?php echo urlencode($t['category']); ?>">PDF</a>
                </li>
                <?php
                } ?>
            </ul>
        </div>
        <?php
        } ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h3>Recent Reports</h3>
        <a href="admin_dashboard.php#complaints" class="btn-view-all">View All <?php echo icon("arrow"); ?></a>
    </div>
    <div class="table-wrap plain">
    <table>
        <tr><th>#</th><th>Student</th><th>Title</th><th>Category</th><th>Status</th><th>Action</th></tr>
        <?php if (mysqli_num_rows($recent) == 0)
        { ?>
            <tr><td colspan="6">No report yet.</td></tr>
        <?php
        } ?>
        <?php while ($r = mysqli_fetch_assoc($recent))
        { ?>
        <tr>
            <td><?php echo $r['id']; ?></td>
            <td><?php echo htmlspecialchars($r['student_name']); ?></td>
            <td><?php echo htmlspecialchars($r['title']); ?></td>
            <td><?php echo htmlspecialchars($r['category']); ?></td>
            <td><span class="badge <?php echo status_class($r['status']); ?>"><?php echo $r['status']; ?></span></td>
            <td><a href="reply.php?id=<?php echo $r['id']; ?>" class="btn-view">View</a></td>
        </tr>
        <?php
        } ?>
    </table>
    </div>
</div>

<div class="update-banner" id="update-banner">
    <?php echo icon("megaphone"); ?>
    <p><strong>New Update:</strong> You can now download your complaint reports as PDF.</p>
    <button type="button" class="banner-close" onclick="closeBanner()" aria-label="Close"><?php echo icon("x"); ?></button>
</div>

<!-- ============ All complaints (search, status update, reply, delete) ============ -->
<h3 class="sub-title" id="complaints">All Reports<?php if ($category != "") echo " - " . htmlspecialchars($category); ?></h3>
<form method="GET" action="admin_dashboard.php#complaints" class="search-bar">
    <input type="text" name="search" placeholder="Search by title, location or student name" value="<?php echo htmlspecialchars($search); ?>">
    <select name="category">
        <option value="">All Topics</option>
        <?php foreach (get_categories() as $c)
        { ?>
            <option <?php if ($category == $c) echo "selected"; ?>><?php echo $c; ?></option>
        <?php
        } ?>
    </select>
    <select name="filter">
        <option value="">All Status</option>
        <?php foreach (get_statuses() as $s)
        { ?>
            <option <?php if ($filter == $s) echo "selected"; ?>><?php echo $s; ?></option>
        <?php
        } ?>
        <option <?php if ($filter == "Overdue") echo "selected"; ?>>Overdue</option>
        <option <?php if ($filter == "Late") echo "selected"; ?>>Late</option>
    </select>
    <label class="date-label">From <input type="date" name="from" value="<?php echo $from; ?>"></label>
    <label class="date-label">To <input type="date" name="to" value="<?php echo $to; ?>"></label>
    <button type="submit" class="btn">Search</button>
    <a href="admin_dashboard.php#complaints" class="btn btn-gray">Reset</a>
    <a href="report.php" class="btn btn-green">Reports</a>
    <a href="send_reminders.php" class="btn btn-gray" onclick="return confirm('Send deadline reminder emails now?')">Send Reminders</a>
</form>
<div class="table-wrap">
<table>
    <tr>
        <th>#</th><th>Student</th><th>Title</th><th>Category</th><th>Location</th><th>Details</th><th>Deadline</th><th>Status</th><th>Action</th>
    </tr>
    <?php if (mysqli_num_rows($result) == 0)
    { ?>
        <tr><td colspan="9">No complaint found.</td></tr>
    <?php
    } ?>
    <?php while ($row = mysqli_fetch_assoc($result))
    { ?>
    <tr>
        <td><?php echo $row['id']; ?></td>
        <td>
            <?php echo htmlspecialchars($row['student_name']); ?><br>
            <small><?php echo htmlspecialchars($row['roll']); ?></small><br>
            <small><?php echo htmlspecialchars($row['email']); ?></small><br>
            <small><a href="report.php?student=<?php echo $row['student_id']; ?>">History</a></small>
        </td>
        <td>
            <?php echo htmlspecialchars($row['title']); ?>
            <?php if ($row['is_late'] == 1) echo "<br><small class='overdue'>Late submission</small>"; ?>
        </td>
        <td><?php echo $row['category']; ?></td>
        <td><?php echo htmlspecialchars($row['location']); ?></td>
        <td><?php echo nl2br(htmlspecialchars($row['description'])); ?></td>
        <td>
            <?php echo show_deadline($row['deadline']); ?>
            <?php if (is_overdue($row)) echo "<br><small class='overdue'>Overdue</small>"; ?>
        </td>
        <td>
            <form method="POST" class="inline-form">
                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                <select name="status">
                    <?php foreach (get_statuses() as $s)
                    { ?>
                        <option <?php if ($row['status'] == $s) echo "selected"; ?>><?php echo $s; ?></option>
                    <?php
                    } ?>
                </select>
                <button type="submit" name="update" class="btn-small">Update</button>
            </form>
        </td>
        <td>
            <a href="reply.php?id=<?php echo $row['id']; ?>"><?php echo ($row['admin_reply'] == "") ? "Reply" : "Edit Reply"; ?></a><br>
            <a href="export_complaint_pdf.php?id=<?php echo $row['id']; ?>">PDF</a><br>
            <a class="link-red" href="admin_dashboard.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this complaint?')">Delete</a>
        </td>
    </tr>
    <?php
    } ?>
</table>
</div>

<!-- chart gulo Chart.js diye banalam -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
var weekChart = document.getElementById("weekChart");
if (weekChart && window.Chart)
{
    new Chart(weekChart, {
        type: "line",
        data: {
            labels: <?php echo json_encode($week_labels); ?>,
            datasets: [
                {
                    label: "This Week",
                    data: <?php echo json_encode($this_week); ?>,
                    borderColor: "#2563eb",
                    backgroundColor: "rgba(37, 99, 235, 0.12)",
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: "#ffffff",
                    pointBorderColor: "#2563eb",
                    pointBorderWidth: 2,
                    pointRadius: 4
                },
                {
                    label: "Last Week",
                    data: <?php echo json_encode($last_week); ?>,
                    borderColor: "#cbd5e1",
                    borderDash: [5, 5],
                    fill: false,
                    tension: 0.4,
                    pointRadius: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "#eef2f7" } },
                x: { grid: { display: false } }
            }
        }
    });
}

var topicChart = document.getElementById("topicChart");
if (topicChart && window.Chart)
{
    new Chart(topicChart, {
        type: "doughnut",
        data: {
            labels: <?php echo json_encode($topic_names); ?>,
            datasets: [{
                data: <?php echo json_encode($topic_counts); ?>,
                backgroundColor: <?php echo json_encode($slice_colors); ?>,
                borderWidth: 3,
                borderColor: "#ffffff"
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "68%",
            plugins: { legend: { display: false } }
        }
    });
}
</script>
<?php include "footer.php"; ?>
