
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

$admin_id = $_SESSION['admin_id'];
$success = "";
$error = "";

// Fetch current admin details
$stmt = mysqli_prepare(
    $conn,
    "SELECT admin_id, username, full_name, email, password
     FROM admin WHERE admin_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);

if (!$admin) {
    die("Admin account not found.");
}

// Update profile
if (isset($_POST['update_profile'])) {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);

    if ($full_name === "" || $email === "") {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Check duplicate email
        $check = mysqli_prepare(
            $conn,
            "SELECT admin_id FROM admin
             WHERE email = ? AND admin_id != ?"
        );

        mysqli_stmt_bind_param($check, "si", $email, $admin_id);
        mysqli_stmt_execute($check);

        $check_result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "This email is already in use.";
        } else {

            $update = mysqli_prepare(
                $conn,
                "UPDATE admin SET full_name = ?, email = ?
                 WHERE admin_id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ssi",
                $full_name,
                $email,
                $admin_id
            );

            if (mysqli_stmt_execute($update)) {

                $_SESSION['full_name'] = $full_name;

                $admin['full_name'] = $full_name;
                $admin['email'] = $email;

                $success = "Profile updated successfully.";

            } else {
                $error = "Unable to update profile.";
            }
        }
    }
}

// Change password
if (isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (
        $current_password === "" ||
        $new_password === "" ||
        $confirm_password === ""
    ) {
        $error = "Please fill all password fields.";
    } elseif (!password_verify($current_password, $admin['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } else {

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $update_password = mysqli_prepare(
            $conn,
            "UPDATE admin SET password = ? WHERE admin_id = ?"
        );

        mysqli_stmt_bind_param(
            $update_password,
            "si",
            $new_hash,
            $admin_id
        );

        if (mysqli_stmt_execute($update_password)) {
            $admin['password'] = $new_hash;
            $success = "Password changed successfully.";
        } else {
            $error = "Unable to change password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Profile - Student Management System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        .profile-form {
            padding: 22px;
        }

        .profile-form label {
            display: block;
            margin: 15px 0 7px;
            font-weight: 600;
            font-size: 14px;
        }

        .profile-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d7dee8;
            border-radius: 8px;
            font-size: 14px;
        }

        .profile-form input:focus {
            outline: none;
            border-color: #2563eb;
        }

        .save-btn {
            margin-top: 20px;
            padding: 12px 18px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .save-btn:hover {
            background: #1d4ed8;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 8px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
        }

        @media (max-width: 850px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="brand">
            <div class="brand-logo">SMS</div>
            <div>
                <strong>Student MS</strong>
                <span>Management System</span>
            </div>
        </div>

        <nav class="nav">

            <div class="nav-title">MAIN MENU</div>

            <a href="dashboard.php">▣ Dashboard</a>
            <a href="students.php">👨‍🎓 Students</a>
            <a href="courses.php">📚 Courses</a>
            <a href="subjects.php">📖 Subjects</a>
            <a href="attendance.php">✓ Attendance</a>
            <a href="report_students.php">📊 Student Report</a>
            <a href="report_attendance.php">✓ Attendance Report</a>

            <div class="nav-title">ACCOUNT</div>

            <a href="admin_profile.php" class="active">
                👤 Admin Profile
            </a>

            <a href="logout.php" class="logout-link">
                ↪ Logout
            </a>

        </nav>
    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <h1 class="page-title">Admin Profile</h1>
                <p>Manage your account details and password.</p>
            </div>

            <div class="profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?>
                </div>

                <div>
                    <strong><?php echo htmlspecialchars($admin['full_name']); ?></strong>
                    <span>Administrator</span>
                </div>
            </div>
        </header>

        <?php if ($success != "") { ?>
            <div class="message success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php } ?>

        <?php if ($error != "") { ?>
            <div class="message error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <div class="profile-grid">

            <div class="panel">
                <div class="panel-header">
                    <h2>Personal Information</h2>
                </div>

                <form method="POST" class="profile-form">

                    <label>Username</label>
                    <input type="text"
                           value="<?php echo htmlspecialchars($admin['username']); ?>"
                           disabled>

                    <label>Full Name</label>
                    <input type="text"
                           name="full_name"
                           value="<?php echo htmlspecialchars($admin['full_name']); ?>"
                           required>

                    <label>Email Address</label>
                    <input type="email"
                           name="email"
                           value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>"
                           required>

                    <button type="submit"
                            name="update_profile"
                            class="save-btn">
                        Update Profile
                    </button>

                </form>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h2>Change Password</h2>
                </div>

                <form method="POST" class="profile-form">

                    <label>Current Password</label>
                    <input type="password"
                           name="current_password"
                           required>

                    <label>New Password</label>
                    <input type="password"
                           name="new_password"
                           minlength="8"
                           required>

                    <label>Confirm New Password</label>
                    <input type="password"
                           name="confirm_password"
                           minlength="8"
                           required>

                    <button type="submit"
                            name="change_password"
                            class="save-btn">
                        Change Password
                    </button>

                </form>
            </div>

        </div>

    </main>

</div>

</body>
</html>
