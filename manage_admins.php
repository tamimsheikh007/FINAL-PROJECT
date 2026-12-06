<?php
include "config.php";
include "admin_functions.php";

if (!isset($_SESSION['admin_id']))
{
    header("Location: admin_login.php");
    exit();
}

// shudhu main admin ei page e dhukte parbe. Onno admin ra dashboard e fire jabe
if (!is_super_admin($conn))
{
    header("Location: admin_dashboard.php");
    exit();
}

$error = "";
$success = "";

// notun admin add
if (isset($_POST['add_admin']))
{
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($username == "" || $password == "" || $confirm == "")
    {
        $error = "Please fill in all the fields.";
    }
    elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username))
    {
        $error = "Username must be 3 to 30 characters. Only letters, numbers, dot and underscore are allowed.";
    }
    elseif (strlen($password) < 6)
    {
        $error = "Password must be at least 6 characters.";
    }
    elseif ($password != $confirm)
    {
        $error = "Passwords do not match.";
    }
    else
    {
        // ei username age theke ache kina
        $check = mysqli_prepare($conn, "SELECT id FROM admin WHERE username = ?");
        mysqli_stmt_bind_param($check, "s", $username);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0)
        {
            $error = "This username is already taken.";
        }
        else
        {
            // notun admin er role hobe 'admin', tai she ar kaoke admin banate parbe na
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO admin (username, password, role) VALUES (?, ?, 'admin')");
            mysqli_stmt_bind_param($stmt, "ss", $username, $hashed);

            if (mysqli_stmt_execute($stmt))
            {
                $success = "Admin \"" . $username . "\" has been added.";
            }
            else
            {
                $error = "Could not add the admin. Try again.";
            }
        }
    }
}

// admin remove (main admin ke remove kora jabe na, tai role = 'admin' dewa hoyeche)
if (isset($_POST['remove_admin']))
{
    $id = (int) $_POST['id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM admin WHERE id = ? AND role = 'admin'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0)
    {
        $success = "Admin has been removed.";
    }
    else
    {
        $error = "Could not remove this admin.";
    }
}

$admins = mysqli_query($conn, "SELECT id, username, role FROM admin ORDER BY (role = 'super') DESC, id ASC");
include "header.php";
?>
<h2 class="page-title">Manage Admins</h2>

<div class="admin-grid">
    <div class="form-box">
        <h2>Add New Admin</h2>
        <p class="form-sub">Only you (the main admin) can add other admins.</p>
        <?php if ($error != "") echo "<p class='alert error'>" . htmlspecialchars($error) . "</p>"; ?>
        <?php if ($success != "") echo "<p class='alert success'>" . htmlspecialchars($success) . "</p>"; ?>
        <form method="POST" onsubmit="return validateAdmin()">
            <label>Username</label>
            <input type="text" name="username" id="username" autocomplete="off">
            <label>Password</label>
            <input type="password" name="password" id="password" autocomplete="new-password">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password">
            <p id="js-error" class="alert error" style="display:none;"></p>
            <button type="submit" name="add_admin" class="btn">Add Admin</button>
        </form>
    </div>

    <div>
        <div class="table-wrap">
        <table>
            <tr><th>#</th><th>Username</th><th>Role</th><th>Action</th></tr>
            <?php while ($a = mysqli_fetch_assoc($admins))
            { ?>
            <tr>
                <td><?php echo $a['id']; ?></td>
                <td><?php echo htmlspecialchars($a['username']); ?></td>
                <td>
                    <?php if ($a['role'] == "super")
                    { ?>
                        <span class="badge role-main">Main Admin</span>
                    <?php
                    }
                    else
                    { ?>
                        <span class="badge role-admin">Admin</span>
                    <?php
                    } ?>
                </td>
                <td>
                    <?php if ($a['role'] == "super")
                    { ?>
                        <small>You</small>
                    <?php
                    }
                    else
                    { ?>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Remove this admin?')">
                            <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                            <button type="submit" name="remove_admin" class="btn-small-red">Remove</button>
                        </form>
                    <?php
                    } ?>
                </td>
            </tr>
            <?php
            } ?>
        </table>
        </div>
    </div>
</div>
<?php include "footer.php"; ?>
