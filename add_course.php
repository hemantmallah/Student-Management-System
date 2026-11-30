<?php

session_start();

// Admin Login Check
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

$course_name = "";
$course_code = "";

// Add Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {

    $course_name = trim($_POST['course_name'] ?? '');
    $course_code = trim($_POST['course_code'] ?? '');

    // CSRF Verification
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Security verification failed.";
    }

    // Course Name Validation
    elseif ($course_name === "") {
        $error = "Please enter course name.";
    }

    // Course Code Validation
    elseif ($course_code === "") {
        $error = "Please enter course code.";
    }

    elseif (!preg_match('/^[A-Za-z0-9_-]+$/', $course_code)) {
        $error = "Course code can contain only letters, numbers, hyphens and underscores.";
    }

    // Duplicate Course Name Check
    if ($error === "") {

        $check_name = mysqli_prepare(
            $conn,
            "SELECT course_id FROM courses WHERE course_name = ?"
        );

        mysqli_stmt_bind_param($check_name, "s", $course_name);
        mysqli_stmt_execute($check_name);

        $name_result = mysqli_stmt_get_result($check_name);

        if (mysqli_num_rows($name_result) > 0) {
            $error = "This course name already exists.";
        }

        mysqli_stmt_close($check_name);
    }

    // Duplicate Course Code Check
    if ($error === "") {

        $check_code = mysqli_prepare(
            $conn,
            "SELECT course_id FROM courses WHERE course_code = ?"
        );

        mysqli_stmt_bind_param($check_code, "s", $course_code);
        mysqli_stmt_execute($check_code);

        $code_result = mysqli_stmt_get_result($check_code);

        if (mysqli_num_rows($code_result) > 0) {
            $error = "This course code already exists.";
        }

        mysqli_stmt_close($check_code);
    }

    // Insert Course
    if ($error === "") {

        $query = "INSERT INTO courses (course_name, course_code)
                  VALUES (?, ?)";

        $stmt = mysqli_prepare($conn, $query);

        mysqli_stmt_bind_param(
            $stmt,
            "ss",
            $course_name,
            $course_code
        );

        if (mysqli_stmt_execute($stmt)) {

            $message = "Course added successfully!";

            $course_name = "";
            $course_code = "";

        } else {
            $error = "Unable to add course. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Course | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           ADD COURSE PAGE
        ========================= */

        .form-panel {
            width: 100%;
        }


        .form-header {
            padding-bottom: 20px;
            margin-bottom: 25px;
            border-bottom: 1px solid #e5e7eb;
        }


        .form-header h2 {
            font-size: 18px;
            margin-bottom: 5px;
        }


        .form-header p {
            color: #64748b;
            font-size: 13px;
        }


        .course-form {
            max-width: 700px;
        }


        .form-group {
            margin-bottom: 20px;
        }


        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
        }


        .required {
            color: #ef4444;
        }


        .course-form input {

            width: 100%;

            padding: 12px 14px;

            border: 1px solid #dbe1ea;

            border-radius: 8px;

            background: #ffffff;

            color: #1e293b;

            font-size: 14px;

            outline: none;

            transition: 0.2s;

        }


        .course-form input:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.10);

        }


        .course-form input::placeholder {
            color: #94a3b8;
        }


        .form-actions {

            display: flex;

            justify-content: flex-end;

            align-items: center;

            gap: 10px;

            padding-top: 15px;

            margin-top: 5px;

            border-top: 1px solid #e5e7eb;

        }


        .cancel-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 11px 18px;

            border-radius: 8px;

            background: #f1f5f9;

            color: #475569;

            text-decoration: none;

            font-size: 14px;

            font-weight: 600;

        }


        .cancel-btn:hover {
            background: #e2e8f0;
        }


        .save-btn {

            border: none;

            padding: 11px 20px;

            border-radius: 8px;

            background: #2563eb;

            color: white;

            font-size: 14px;

            font-weight: 600;

            cursor: pointer;

        }


        .save-btn:hover {
            background: #1d4ed8;
        }


        .message-success {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            background: #ecfdf5;

            border: 1px solid #a7f3d0;

            color: #047857;

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 20px;

            font-size: 14px;

        }


        .message-error {

            background: #fef2f2;

            border: 1px solid #fecaca;

            color: #b91c1c;

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 20px;

            font-size: 14px;

        }


        .view-courses-link {

            color: #047857;

            font-weight: 600;

            text-decoration: none;

            white-space: nowrap;

        }


        .view-courses-link:hover {
            text-decoration: underline;
        }


        @media (max-width: 600px) {

            .form-actions {

                flex-direction: column-reverse;

                align-items: stretch;

            }


            .cancel-btn,
            .save-btn {

                width: 100%;

                text-align: center;

            }

        }

    </style>

</head>


<body>


<div class="dashboard-layout">


    <!-- =========================
         SIDEBAR
    ========================== -->

    <aside class="sidebar">


        <div class="brand">

            <div class="brand-logo">
                SMS
            </div>


            <div>

                <h2>
                    Student MS
                </h2>

                <span>
                    Management System
                </span>

            </div>

        </div>


        <nav class="nav">


            <div class="nav-title">
                MAIN MENU
            </div>


            <a href="dashboard.php">

                <span class="nav-icon">
                    ▣
                </span>

                Dashboard

            </a>


            <a href="students.php">

                <span class="nav-icon">
                    👨‍🎓
                </span>

                Students

            </a>


            <a href="courses.php" class="active">

                <span class="nav-icon">
                    📚
                </span>

                Courses

            </a>


            <a href="subjects.php">

                <span class="nav-icon">
                    📖
                </span>

                Subjects

            </a>


            <a href="attendance.php">

                <span class="nav-icon">
                    ✓
                </span>

                Attendance

            </a>

            <a href="admin_profile.php">
    <span class="nav-icon">👤</span>
    Admin Profile
</a>

            <div class="nav-title">
                ACCOUNT
            </div>


            <a href="logout.php" class="logout-link">

                <span class="nav-icon">
                    ↪
                </span>

                Logout

            </a>


        </nav>

    </aside>



    <!-- =========================
         MAIN CONTENT
    ========================== -->

    <main class="main">


        <!-- TOP BAR -->

        <header class="topbar">


            <div>

                <h1 class="page-title">
                    Add Course
                </h1>

                <p>
                    Add a new course to the management system.
                </p>

            </div>


            <div class="profile">


                <div class="avatar">

                    <?php

                    echo strtoupper(
                        substr($_SESSION['full_name'], 0, 1)
                    );

                    ?>

                </div>


                <div>

                    <strong>

                        <?php

                        echo htmlspecialchars(
                            $_SESSION['full_name']
                        );

                        ?>

                    </strong>


                    <small>
                        Administrator
                    </small>

                </div>


            </div>


        </header>



        <!-- =========================
             FORM PANEL
        ========================== -->

        <div class="panel form-panel">


            <div class="form-header">

                <h2>
                    Course Information
                </h2>

                <p>
                    Enter the course details carefully.
                </p>

            </div>



            <!-- SUCCESS MESSAGE -->

            <?php if ($message != "") { ?>

                <div class="message-success">

                    <span>
                        ✓
                        <?php echo $message; ?>
                    </span>


                    <a
                        href="courses.php"
                        class="view-courses-link"
                    >
                        View Courses →
                    </a>

                </div>

            <?php } ?>



            <!-- ERROR MESSAGE -->

            <?php if ($error != "") { ?>

                <div class="message-error">

                    ✕
                    <?php
                    echo htmlspecialchars($error);
                    ?>

                </div>

            <?php } ?>



            <!-- COURSE FORM -->

            <form
                method="POST"
                class="course-form"
            >

            <input
    type="hidden"
    name="csrf_token"
    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
>

                <!-- COURSE NAME -->

                <div class="form-group">

                    <label>

                        Course Name

                        <span class="required">
                            *
                        </span>

                    </label>


                    <input
                        type="text"
                        name="course_name"
                        placeholder="Example: Master of Computer Applications"
                        value="<?php
                            echo htmlspecialchars(
                                $course_name ?? ''
                            );
                        ?>"
                        required
                    >

                </div>



                <!-- COURSE CODE -->

                <div class="form-group">

                    <label>

                        Course Code

                        <span class="required">
                            *
                        </span>

                    </label>


                    <input
                        type="text"
                        name="course_code"
                        placeholder="Example: MCA"
                        value="<?php
                            echo htmlspecialchars(
                                $course_code ?? ''
                            );
                        ?>"
                        required
                    >

                </div>



                <!-- BUTTONS -->

                <div class="form-actions">


                    <a
                        href="courses.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="add_course"
                        class="save-btn"
                    >
                        ✓ Save Course
                    </button>


                </div>


            </form>


        </div>


    </main>


</div>


</body>

</html>