<?php
// ---------------------------------------------------
// Email settings (SMTP + POP3)
// Nijer Gmail diye ei value gulo change korte hobe
// ---------------------------------------------------

// true = email pathabe, false = email bondho (test korar somoy kaje lagbe)
define("MAIL_ENABLED", true);

// SMTP (email pathanor jonno)
define("SMTP_HOST", "ssl://smtp.gmail.com");
define("SMTP_PORT", 465);

// POP3 (inbox theke email porar jonno)
define("POP_HOST", "ssl://pop.gmail.com");
define("POP_PORT", 995);

// Gmail address and App Password
// Normal password kaj korbe na. Google Account > Security > 2-Step Verification > App passwords
define("MAIL_USER", "mdtamimsk12@gmail.com");
define("MAIL_PASS", "ocwd fgps weti dmxy");

define("MAIL_FROM_NAME", "Campus Care");

// Email er moddhe student dashboard er link jabe. Website er address ekhane likhbo
define("SITE_URL", "http://localhost/campus_complaint");

// Admin er email (notun complaint hole ekhane notification jabe)
define("ADMIN_EMAIL", "mdtamimsk12@gmail.com");
?>
