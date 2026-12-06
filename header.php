<?php
// ekhon kon page e achi seta ber kori, jate menu te active page ta highlight kora jay
$current_page = basename($_SERVER['PHP_SELF']);

// admin login kora thakle sidebar wala alada layout dekhabo, nahole normal navbar
$is_admin = isset($_SESSION['admin_id']);

function menu_class($file, $current_page)
{
    if ($file == $current_page)
    {
        return "active";
    }
    return "";
}

// icon gulo ekta function e rakhlam, jate bar bar svg likhte na hoy
function icon($name)
{
    $paths = array(
        "home"     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        "file"     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        "users"    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        "chart"    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        "message"  => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        "mail"     => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        "logout"   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        "search"   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        "bell"     => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        "menu"     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        "send"     => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        "userplus" => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        "user"     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        "check"    => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        "clock"    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        "calendar" => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        "x"        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        "arrow"    => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        "megaphone"=> '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>',
        "shield"   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        "down"     => '<polyline points="6 9 12 15 18 9"/>',
        "cap"      => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        "alert"    => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        "list"     => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>'
    );
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

// Uttara University er logo (images/logo.png)
function logo_img()
{
    return '<img src="images/logo.png" alt="Uttara University" class="logo-img">';
}

// admin er sidebar e jotogula pending complaint ache seta bell icon e dekhabo
$pending_count = 0;
if ($is_admin)
{
    $pending_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE status = 'Pending'"))[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CampusCare - Uttara University</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?php echo $is_admin ? 'admin-body' : 'public-body'; ?>">
<?php
// ================= ADMIN LAYOUT (sidebar + topbar) =================
if ($is_admin)
{
    $admin_name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : "Admin";
    ?>
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <a href="admin_dashboard.php" class="side-logo">
            <span class="side-logo-box"><?php echo logo_img(); ?></span>
            <span class="side-logo-text">Campus<span>Care</span></span>
            <small>Admin Panel</small>
        </a>
        <nav class="side-menu">
            <a href="admin_dashboard.php" class="<?php echo menu_class('admin_dashboard.php', $current_page); ?>"><?php echo icon("home"); ?> Dashboard</a>
            <a href="admin_dashboard.php#complaints"><?php echo icon("file"); ?> Complaints</a>
            <a href="report.php" class="<?php echo menu_class('report.php', $current_page); ?>"><?php echo icon("chart"); ?> Reports</a>
            <a href="admin_notices.php" class="<?php echo menu_class('admin_notices.php', $current_page); ?>"><?php echo icon("megaphone"); ?> Notices</a>
            <a href="inbox.php" class="<?php echo menu_class('inbox.php', $current_page); ?>"><?php echo icon("message"); ?> Reply Center</a>
            <?php
            // shudhu main admin ei "Admins" menu dekhbe
            if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == "super")
            { ?>
                <a href="manage_admins.php" class="<?php echo menu_class('manage_admins.php', $current_page); ?>"><?php echo icon("users"); ?> Admins</a>
            <?php
            } ?>
            <a href="logout.php"><?php echo icon("logout"); ?> Logout</a>
        </nav>
        <div class="side-foot">
            <?php echo icon("cap"); ?>
            <p>Uttara<br>University</p>
        </div>
    </aside>
    <div class="side-overlay" onclick="toggleSidebar()"></div>

    <div class="admin-main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-toggle" onclick="toggleSidebar()" aria-label="Open menu"><?php echo icon("menu"); ?></button>
            <form action="admin_dashboard.php#complaints" method="GET" class="top-search">
                <?php echo icon("search"); ?>
                <input type="text" name="search" placeholder="Search reports, students...">
            </form>
            <div class="top-right">
                <a href="admin_dashboard.php?filter=Pending#complaints" class="icon-btn bell" title="Pending complaints">
                    <?php echo icon("bell"); ?>
                    <?php if ($pending_count > 0) echo "<span class='bell-count'>" . $pending_count . "</span>"; ?>
                </a>
                <div class="admin-chip">
                    <span class="avatar"><?php echo strtoupper(substr($admin_name, 0, 1)); ?></span>
                    <span class="admin-chip-name"><?php echo htmlspecialchars($admin_name); ?></span>
                </div>
            </div>
        </header>
        <main class="admin-content">
<?php
}
// ================= PUBLIC LAYOUT (student / guest) =================
else
{
    ?>
<nav class="navbar">
    <a href="index.php" class="logo">
        <?php echo logo_img(); ?>
        <span class="logo-text">Campus<span>Care</span></span>
    </a>
    <button type="button" class="icon-btn nav-toggle" onclick="toggleMenu()" aria-label="Open menu"><?php echo icon("menu"); ?></button>
    <div class="menu" id="menu">
        <a href="index.php" class="<?php echo menu_class('index.php', $current_page); ?>">Home</a>
        <?php
        if (isset($_SESSION['student_id']))
        { ?>
            <a href="notices.php" class="<?php echo menu_class('notices.php', $current_page); ?>">Notices</a>
            <a href="submit_complaint.php" class="<?php echo menu_class('submit_complaint.php', $current_page); ?>">Submit Complaint</a>
            <a href="my_complaints.php" class="<?php echo menu_class('my_complaints.php', $current_page); ?>">My Complaints</a>
            <a href="logout.php" class="menu-btn"><?php echo icon("user"); ?> Logout (<?php echo htmlspecialchars($_SESSION['student_name']); ?>)</a>
        <?php
        }
        else
        { ?>
            <a href="login.php">Track</a>
            <a href="index.php#about">About</a>
            <a href="index.php#contact">Contact</a>
            <a href="admin_login.php" class="menu-btn menu-btn-outline"><?php echo icon("shield"); ?> Admin Login</a>
            <a href="login.php" class="menu-btn"><?php echo icon("user"); ?> Login</a>
        <?php
        } ?>
    </div>
</nav>
<main class="container">
<?php
}
?>
