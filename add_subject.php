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

$subject_name = "";
$subject_code = "";
$course_id = "";

// Fetch Courses
$course_query = "SELECT * FROM courses ORDER BY course_name ASC";
$course_result = mysqli_query($conn, $course_query);

// Add Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject'])) {

    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    $course_id = trim($_POST['course_id'] ?? '');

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

        $course_check = mysqli_prepare(
            $conn,
            "SELECT course_id FROM courses WHERE course_id = ?"
        );

        $course_id_int = (int)$course_id;

        mysqli_stmt_bind_param($course_check, "i", $course_id_int);
        mysqli_stmt_execute($course_check);

        $course_result_check = mysqli_stmt_get_result($course_check);

        if (mysqli_num_rows($course_result_check) == 0) {
            $error = "Selected course does not exist.";
        }

        mysqli_stmt_close($course_check);
    }

    // Duplicate Subject Code Check
    if ($error === "") {

        $duplicate_query = "SELECT subject_id FROM subjects WHERE subject_code = ?";

        $duplicate_stmt = mysqli_prepare($conn, $duplicate_query);

        mysqli_stmt_bind_param($duplicate_stmt, "s", $subject_code);
        mysqli_stmt_execute($duplicate_stmt);

        $duplicate_result = mysqli_stmt_get_result($duplicate_stmt);

        if (mysqli_num_rows($duplicate_result) > 0) {
            $error = "This subject code already exists.";
        }

        mysqli_stmt_close($duplicate_stmt);
    }

    // Insert Subject
    if ($error === "") {

        $query = "INSERT INTO subjects
                  (subject_name, subject_code, course_id)
                  VALUES (?, ?, ?)";

        $stmt = mysqli_prepare($conn, $query);

        mysqli_stmt_bind_param(
            $stmt,
            "ssi",
            $subject_name,
            $subject_code,
            $course_id_int
        );

        if (mysqli_stmt_execute($stmt)) {

            $message = "Subject added successfully!";

            $subject_name = "";
            $subject_code = "";
            $course_id = "";

        } else {
            $error = "Unable to add subject. Please try again.";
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

    <title>Add Subject | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           ADD SUBJECT PAGE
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


        .subject-form input::placeholder {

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
                    Add Subject
                </h1>

                <p>
                    Add a new subject to the management system.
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
                    Enter the subject details carefully.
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
                        placeholder="Example: Artificial Intelligence"
                        value="<?php

                            echo htmlspecialchars(
                                $subject_name ?? ''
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
                        placeholder="Example: AI"
                        value="<?php

                            echo htmlspecialchars(
                                $subject_code ?? ''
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

                        mysqli_data_seek(
                            $course_result,
                            0
                        );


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

                                echo (
                                    ($course_id ?? '') ==
                                    $course['course_id']
                                )
                                ? 'selected'
                                : '';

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
                        name="add_subject"
                        class="save-btn"
                    >
                        ✓ Save Subject
                    </button>


                </div>


            </form>


        </div>


    </main>


</div>


</body>

</html>