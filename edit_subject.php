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

// Validate Subject ID
if (
    !isset($_GET['id']) ||
    !ctype_digit((string)$_GET['id']) ||
    (int)$_GET['id'] <= 0
) {
    header("Location: subjects.php");
    exit();
}

$id = (int)$_GET['id'];

$message = "";
$error = "";

// Fetch Subject
$query = "SELECT * FROM subjects WHERE subject_id = ?";
$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$subject = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$subject) {
    header("Location: subjects.php");
    exit();
}

// Update Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_subject'])) {

    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    $course_id = trim($_POST['course_id'] ?? '');

    // Preserve entered values
    $subject['subject_name'] = $subject_name;
    $subject['subject_code'] = $subject_code;
    $subject['course_id'] = $course_id;

    // CSRF Verification
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Security verification failed.";
    }

    // Subject Name Validation
    elseif ($subject_name === "") {
        $error = "Please enter subject name.";
    }

    // Subject Code Validation
    elseif ($subject_code === "") {
        $error = "Please enter subject code.";
    }

    elseif (!preg_match('/^[A-Za-z0-9_-]+$/', $subject_code)) {
        $error = "Subject code can contain only letters, numbers, hyphens and underscores.";
    }

    // Course ID Validation
    elseif (!ctype_digit($course_id) || (int)$course_id <= 0) {
        $error = "Please select a valid course.";
    }

    // Verify Course Exists
    if ($error === "") {

        $course_id_int = (int)$course_id;

        $course_check = mysqli_prepare(
            $conn,
            "SELECT course_id FROM courses WHERE course_id = ?"
        );

        mysqli_stmt_bind_param($course_check, "i", $course_id_int);
        mysqli_stmt_execute($course_check);

        $course_result = mysqli_stmt_get_result($course_check);

        if (mysqli_num_rows($course_result) == 0) {
            $error = "Selected course does not exist.";
        }

        mysqli_stmt_close($course_check);
    }

    // Duplicate Subject Code Check
    if ($error === "") {

        $duplicate_query = "SELECT subject_id FROM subjects
                            WHERE subject_code = ?
                            AND subject_id != ?";

        $duplicate_stmt = mysqli_prepare($conn, $duplicate_query);

        mysqli_stmt_bind_param(
            $duplicate_stmt,
            "si",
            $subject_code,
            $id
        );

        mysqli_stmt_execute($duplicate_stmt);

        $duplicate_result = mysqli_stmt_get_result($duplicate_stmt);

        if (mysqli_num_rows($duplicate_result) > 0) {
            $error = "This subject code already exists.";
        }

        mysqli_stmt_close($duplicate_stmt);
    }

    // Update Subject
    if ($error === "") {

        $update_query = "UPDATE subjects
                         SET subject_name = ?,
                             subject_code = ?,
                             course_id = ?
                         WHERE subject_id = ?";

        $update_stmt = mysqli_prepare($conn, $update_query);

        mysqli_stmt_bind_param(
            $update_stmt,
            "ssii",
            $subject_name,
            $subject_code,
            $course_id_int,
            $id
        );

        if (mysqli_stmt_execute($update_stmt)) {
            $message = "Subject updated successfully!";
        } else {
            $error = "Unable to update subject. Please try again.";
        }

        mysqli_stmt_close($update_stmt);
    }
}

// Fetch Courses
$course_query = "SELECT * FROM courses ORDER BY course_name ASC";
$course_result = mysqli_query($conn, $course_query);

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Subject | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           EDIT SUBJECT PAGE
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


        .subject-form {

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


        .subject-form input,
        .subject-form select {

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


        .subject-form input:focus,
        .subject-form select:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.10);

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


        .update-btn {

            border: none;

            padding: 11px 20px;

            border-radius: 8px;

            background: #2563eb;

            color: white;

            font-size: 14px;

            font-weight: 600;

            cursor: pointer;

        }


        .update-btn:hover {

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


        .view-subjects-link {

            color: #047857;

            font-weight: 600;

            text-decoration: none;

            white-space: nowrap;

        }


        .view-subjects-link:hover {

            text-decoration: underline;

        }


        @media (max-width: 600px) {

            .form-actions {

                flex-direction: column-reverse;

                align-items: stretch;

            }


            .cancel-btn,
            .update-btn {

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


            <a href="courses.php">

                <span class="nav-icon">
                    📚
                </span>

                Courses

            </a>


            <a href="subjects.php" class="active">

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
                    Edit Subject
                </h1>

                <p>
                    Update subject information and course details.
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
                    Subject Information
                </h2>

                <p>
                    Update the subject details carefully.
                </p>

            </div>



            <!-- SUCCESS MESSAGE -->

            <?php if ($message != "") { ?>

                <div class="message-success">

                    <span>

                        ✓
                        <?php
                        echo $message;
                        ?>

                    </span>


                    <a
                        href="subjects.php"
                        class="view-subjects-link"
                    >
                        View Subjects →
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



            <!-- SUBJECT FORM -->

            <form
                method="POST"
                class="subject-form"
            >

            <input
    type="hidden"
    name="csrf_token"
    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
>


                <!-- SUBJECT NAME -->

                <div class="form-group">

                    <label>

                        Subject Name

                        <span class="required">
                            *
                        </span>

                    </label>


                    <input
                        type="text"
                        name="subject_name"
                        value="<?php

                            echo htmlspecialchars(
                                $subject['subject_name']
                            );

                        ?>"
                        required
                    >

                </div>



                <!-- SUBJECT CODE -->

                <div class="form-group">

                    <label>

                        Subject Code

                        <span class="required">
                            *
                        </span>

                    </label>


                    <input
                        type="text"
                        name="subject_code"
                        value="<?php

                            echo htmlspecialchars(
                                $subject['subject_code']
                            );

                        ?>"
                        required
                    >

                </div>



                <!-- COURSE -->

                <div class="form-group">

                    <label>

                        Course

                        <span class="required">
                            *
                        </span>

                    </label>


                    <select
                        name="course_id"
                        required
                    >


                        <option value="">
                            Select Course
                        </option>


                        <?php

                        while (
                            $course =
                            mysqli_fetch_assoc(
                                $course_result
                            )
                        ) {

                        ?>


                            <option
                                value="<?php
                                    echo $course['course_id'];
                                ?>"
                                <?php

                                if (
                                    $course['course_id']
                                    ==
                                    $subject['course_id']
                                ) {

                                    echo "selected";

                                }

                                ?>
                            >

                                <?php

                                echo htmlspecialchars(
                                    $course['course_name']
                                );

                                ?>

                            </option>


                        <?php

                        }

                        ?>


                    </select>

                </div>



                <!-- ACTION BUTTONS -->

                <div class="form-actions">


                    <a
                        href="subjects.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="update_subject"
                        class="update-btn"
                    >
                        ✓ Update Subject
                    </button>


                </div>


            </form>


        </div>


    </main>


</div>


</body>

</html>