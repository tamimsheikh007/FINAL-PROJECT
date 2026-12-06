HOW TO RUN
1. Install XAMPP and start Apache + MySQL.
2. Copy the folder "campus_complaint" into C:\xampp\htdocs\
3. Open http://localhost/phpmyadmin -> Import -> choose database.sql -> Go
4. Open http://localhost/campus_complaint/

Admin login : username = admin , password = admin123

IF YOU IMPORTED THE OLD database.sql BEFORE: run update_database.sql once in phpMyAdmin
(it adds the new columns, the notices table and renames the old status
to the new ones: Reviewed -> Under Review, Replied -> Resolved).

EMAIL SETUP (SMTP / POP3)
1. Use a Gmail account. Turn on 2-Step Verification.
2. Google Account -> Security -> App passwords -> create one (16 letters).
3. Gmail -> Settings -> See all settings -> Forwarding and POP/IMAP -> Enable POP.
4. Open mail_config.php and put your Gmail + App Password in
   MAIL_USER, MAIL_PASS and ADMIN_EMAIL.
5. In C:\xampp\php\php.ini make sure   extension=openssl   is not commented (no ; before it).
   Restart Apache after changing php.ini.
Set MAIL_ENABLED to false in mail_config.php if you do not want to send email.

NEW FEATURES
- PDF report download            (export_pdf.php)
- CSV / Excel report download    (export_csv.php)
- SMTP email notification        (mail_functions.php -> send_mail)
- MIME email with PDF attachment (mail_functions.php -> build_mime_message)
- POP3 inbox for admin           (inbox.php)
- Student wise report            (report.php, select a student)
- Date wise report               (report.php, From / To date)
- Admin reply + deadline         (reply.php) - student gets email with complaint PDF
- Student can download PDF       (my_complaints.php) - full history or single complaint
- Deadline reminder + overdue email (deadline_functions.php, send_reminders.php)
  Admin dashboard open korle auto check hoy (30 minute e ekbar), "Send Reminders" button diyeo hoy.
  Roj auto chalate chaile Task Scheduler e: php.exe send_reminders.php
- Overdue filter + count in admin dashboard
- POP3 inbox e email delete kora jay (inbox.php)

NOTICE / REPORT MANAGEMENT (notun)
- Status ekhon: Pending, Under Review, Resolved, Rejected
  Admin complaint khulle Pending -> Under Review hoy. Reply dewar somoy admin nijei status select kore (Under Review / Resolved / Rejected).
- Admin Notice (admin_notices.php): title, description, report submission deadline
  Deadline er por "Late hishebe nibo" ba "Report nibo na" - ei duita theke ekta select kora jay.
  Publish korar somoy tick dile sob student ke email jay.
- Student notice (notices.php + home page + submit page): notice ar deadline dekhay.
  Notice er niche sorboda special note thake (deadline er pore report authority ke dekhano nao jete pare).
- Admin dashboard: total report, koyjon student report korechhe, status wise count,
  topic wise count (View all / PDF button), topic filter, Late filter.
- Admin PDF (export_pdf.php): student name, email, topic, description, date, admin reply sob thake.
  Sob report ba shudhu ekta topic er PDF download kora jay.

NOTUN CHANGE (requirement onujayi)
- Register shudhu @uttarauniversity.edu.bd email diye hobe (register.php + script.js, duita jaygay check)
- Admin reply dile student er registered email e auto email jay: complaint title, admin reply, status ar dashboard er link soho
  (reply.php).  mail_config.php te SITE_URL thik kore nite hobe.
- Admin dashboard e Registered Students, Total Complaints ar status wise count (Pending / Under Review / Resolved / Rejected)
- Admin dashboard e category, status ar date (From / To) diye filter kora jay
- Home page e Complaint Guidelines section

ADMIN MANAGEMENT (notun)
- Default admin (admin / admin123) holo "Main Admin" (role = super).
- Shudhu Main Admin ee notun admin add korte pare (menu te "Admins" -> manage_admins.php).
  Je admin Main Admin add korbe, tar role hobe normal admin. Normal admin ar kaoke admin banate parbe na,
  "Admins" menu o dekhbe na (URL e dhukleo dashboard e fire pathabe).
- Main Admin chaile kono normal admin ke remove korte pare. Main Admin ke remove kora jay na.
- Age theke database import kora thakle update_database.sql ekbar run koro (admin table e role column add hobe,
  sobcheye purono admin ta Main Admin hoye jabe). Tarpor ekbar logout kore abar login koro.

EMAIL VERIFICATION (OTP) (notun)
- Register korar por student er university email e 6 digit OTP jay (otp_functions.php -> send_otp).
- Thik OTP diye verify (verify_email.php) na korle account complete hoy na ar login kora jay na.
- OTP 10 minute valid thake, 5 bar vul dile code bondho hoy, abar code nite hole 60 second opekkha korte hoy.
- Verify na kora student login korte gele notun OTP pathiye verify page e niye jay.
- Er fole admin reply sorasori student er verified email e jay (reply.php).
- Age theke database import kora thakle update_database.sql ekbar run koro (students table e notun column add hobe).
- OTP email pathate mail_config.php te MAIL_ENABLED = true ar Gmail App Password thik thakte hobe.
