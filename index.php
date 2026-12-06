<?php
include "config.php";
include "notice_functions.php";

// admin login thakle shorasori dashboard e pathiye dei
if (isset($_SESSION['admin_id']))
{
    header("Location: admin_dashboard.php");
    exit();
}
include "header.php";
?>
<section class="hero">
    <div class="hero-text">
        <h1>Report Campus<br>Problems <span class="hl">Easily</span></h1>
        <p>Submit your complaint, track its progress and get a reply from the administration, all in one place.</p>
        <div class="hero-btns">
            <?php
            if (isset($_SESSION['student_id']))
            { ?>
                <a href="submit_complaint.php" class="btn btn-big"><?php echo icon("send"); ?> Submit a Complaint</a>
                <a href="my_complaints.php" class="btn btn-outline btn-big"><?php echo icon("search"); ?> Track Your Report</a>
            <?php
            }
            else
            { ?>
                <a href="register.php" class="btn btn-big"><?php echo icon("send"); ?> Get Started <?php echo icon("arrow"); ?></a>
                <a href="login.php" class="btn btn-outline btn-big"><?php echo icon("search"); ?> Track Your Report</a>
            <?php
            } ?>
        </div>
    </div>
</section>
<?php
// student login thakle latest notice dekhabo
if (isset($_SESSION['student_id']))
{
    echo "<div class='home-notice'>";
    show_notice_box(get_latest_notice($conn));
    echo "</div>";
}
?>
<div class="cards">
    <a href="register.php" class="card">
        <div class="card-icon"><?php echo icon("userplus"); ?></div>
        <h3>Register</h3>
        <p>Create your student account with Uttara University email.</p>
    </a>
    <a href="submit_complaint.php" class="card">
        <div class="card-icon"><?php echo icon("file"); ?></div>
        <h3>Submit Complaint</h3>
        <p>Report any campus issue with ease.</p>
    </a>
    <a href="my_complaints.php" class="card">
        <div class="card-icon"><?php echo icon("search"); ?></div>
        <h3>Track Status</h3>
        <p>Check the progress and view admin reply.</p>
    </a>
</div>

<section class="guidelines" id="about">
    <div class="guide-text">
        <h3><span class="shield-dot"><?php echo icon("shield"); ?></span> Our Guidelines</h3>
        <ul>
            <li>Register with your university email (@uttarauniversity.edu.bd).</li>
            <li>Write a clear title and choose the correct category.</li>
            <li>Describe the problem with the exact location (building, room number).</li>
            <li>You will get an email notification on your registered email.</li>
            <li>Download your complaint/report as PDF.</li>
        </ul>
    </div>
    <svg class="guide-art" viewBox="0 0 280 210" aria-hidden="true">
        <ellipse cx="150" cy="196" rx="110" ry="10" fill="#d4e2fb"/>
        <circle cx="62" cy="52" r="26" fill="#2563eb"/>
        <rect x="59.5" y="38" width="5" height="18" rx="2.5" fill="#fff"/>
        <circle cx="62" cy="63" r="3" fill="#fff"/>
        <path d="M30 40c-10 12-6 34 6 44" stroke="#bcd3fb" stroke-width="10" stroke-linecap="round" fill="none" opacity=".7"/>
        <path d="M200 70c20-14 40 4 38 30-2 22-14 34-30 40" stroke="#bcd3fb" stroke-width="14" stroke-linecap="round" fill="none" opacity=".7"/>
        <path d="M92 196c0-52 26-76 68-76s68 24 68 76z" fill="#2563eb"/>
        <path d="M140 124l20 26 20-26" stroke="#1d4ed8" stroke-width="5" fill="none" stroke-linecap="round"/>
        <rect x="150" y="98" width="20" height="28" rx="9" fill="#f0b090"/>
        <ellipse cx="160" cy="82" rx="27" ry="29" fill="#f7c6a6"/>
        <path d="M132 80c-4-30 28-40 46-26 10 7 10 18 8 26-8-12-30-18-54 0z" fill="#1f2937"/>
        <circle cx="150" cy="86" r="2.6" fill="#1f2937"/>
        <circle cx="171" cy="86" r="2.6" fill="#1f2937"/>
        <path d="M153 97c4 4 10 4 14 0" stroke="#9a4a2c" stroke-width="2.4" fill="none" stroke-linecap="round"/>
        <path d="M104 196l14-44h104l14 44z" fill="#475569"/>
        <path d="M118 152h104l-6 8H124z" fill="#64748b"/>
        <circle cx="170" cy="174" r="5" fill="#cbd5e1"/>
        <path d="M118 158c-10 10-6 22 8 24" stroke="#f0b090" stroke-width="9" stroke-linecap="round" fill="none"/>
    </svg>
</section>
<?php include "footer.php"; ?>
