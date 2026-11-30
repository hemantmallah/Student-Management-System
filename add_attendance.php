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

// Default Form Values
$student_id = "";
$subject_id = "";
$attendance_date = "";
$status = "";
$remarks = "";

// Add Attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_attendance'])) {

    $student_id = trim($_POST['student_id'] ?? '');
    $subject_id = trim($_POST['subject_id'] ?? '');
    $attendance_date = trim($_POST['attendance_date'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    // CSRF Verification
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Security verification failed.";
    }

    // Student ID Validation
    elseif (!ctype_digit($student_id) || (int)$student_id <= 0) {
        $error = "Please select a valid student.";
    }

    // Subject ID Validation
    elseif (!ctype_digit($subject_id) || (int)$subject_id <= 0) {
        $error = "Please select a valid subject.";
    }

    // Date Validation
    elseif (
        !DateTime::createFromFormat('!Y-m-d', $attendance_date) ||
        DateTime::createFromFormat('!Y-m-d', $attendance_date)->format('Y-m-d') !== $attendance_date ||
        $attendance_date > date('Y-m-d')
    ) {
        $error = "Please enter a valid attendance date. Future dates are not allowed.";
    }

    // Status Validation
    elseif (!in_array($status, ["Present", "Absent"], true)) {
        $error = "Please select a valid attendance status.";
    }

    // Verify Student Exists
    if ($error === "") {

        $student_id_int = (int)$student_id;

        $student_check = mysqli_prepare(
            $conn,
            "SELECT student_id FROM students WHERE student_id = ?"
        );

        mysqli_stmt_bind_param($student_check, "i", $student_id_int);
        mysqli_stmt_execute($student_check);

        $student_result_check = mysqli_stmt_get_result($student_check);

        if (mysqli_num_rows($student_result_check) == 0) {
            $error = "Selected student does not exist.";
        }

        mysqli_stmt_close($student_check);
    }

    // Verify Subject Exists
    if ($error === "") {

        $subject_id_int = (int)$subject_id;

        $subject_check = mysqli_prepare(
            $conn,
            "SELECT subject_id FROM subjects WHERE subject_id = ?"
        );

        mysqli_stmt_bind_param($subject_check, "i", $subject_id_int);
        mysqli_stmt_execute($subject_check);

        $subject_result_check = mysqli_stmt_get_result($subject_check);

        if (mysqli_num_rows($subject_result_check) == 0) {
            $error = "Selected subject does not exist.";
        }

        mysqli_stmt_close($subject_check);
    }

    // Duplicate Attendance Check
    if ($error === "") {

        $check_sql = "SELECT attendance_id
                      FROM attendance
                      WHERE student_id = ?
                      AND subject_id = ?
                      AND attendance_date = ?";

        $check_stmt = mysqli_prepare($conn, $check_sql);

        mysqli_stmt_bind_param(
            $check_stmt,
            "iis",
            $student_id_int,
            $subject_id_int,
            $attendance_date
        );

        mysqli_stmt_execute($check_stmt);

        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Attendance for this student, subject and date already exists.";
        }

        mysqli_stmt_close($check_stmt);
    }

    // Insert Attendance
    if ($error === "") {

        $query = "INSERT INTO attendance
                  (student_id, subject_id, attendance_date, status, remarks)
                  VALUES (?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $query);

        mysqli_stmt_bind_param(
            $stmt,
            "iisss",
            $student_id_int,
            $subject_id_int,
            $attendance_date,
            $status,
            $remarks
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Attendance added successfully!";

            $student_id = "";
            $subject_id = "";
            $attendance_date = "";
            $status = "";
            $remarks = "";

        } else {
            $error = "Unable to add attendance. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}

// Fetch Students
$student_query = "SELECT student_id, roll_no, full_name
                  FROM students
                  ORDER BY full_name ASC";

$student_result = mysqli_query($conn, $student_query);

// Fetch Subjects
$subject_query = "SELECT subject_id, subject_name
                  FROM subjects
                  ORDER BY subject_name ASC";

$subject_result = mysqli_query($conn, $subject_query);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Attendance | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           ADD ATTENDANCE PAGE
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


        .attendance-form {

            max-width: 850px;

        }


        .form-row {

            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 20px;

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


        .attendance-form input,
        .attendance-form select,
        .attendance-form textarea {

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


        .attendance-form input:focus,
        .attendance-form select:focus,
        .attendance-form textarea:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.10);

        }


        .attendance-form textarea {

            min-height: 100px;

            resize: vertical;

        }


        .form-actions {

            display: flex;

            justify-content: flex-end;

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


        .view-attendance-link {

            color: #047857;

            font-weight: 600;

            text-decoration: none;

            white-space: nowrap;

        }


        .view-attendance-link:hover {

            text-decoration: underline;

        }


        @media (max-width: 700px) {

            .form-row {

                grid-template-columns: 1fr;

                gap: 0;

            }


            .form-actions {

                flex-direction: column-reverse;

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


            <a href="subjects.php">

                <span class="nav-icon">
                    📖
                </span>

                Subjects

            </a>


            <a href="attendance.php" class="active">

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
                    Add Attendance
                </h1>

                <p>
                    Record attendance for a student.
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
                    Attendance Information
                </h2>

                <p>
                    Enter the attendance details carefully.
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
                        href="attendance.php"
                        class="view-attendance-link"
                    >
                        View Attendance →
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



            <!-- ATTENDANCE FORM -->

            <form
                method="POST"
                class="attendance-form"
            >

            <input
    type="hidden"
    name="csrf_token"
    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
>


                <!-- STUDENT + SUBJECT -->

                <div class="form-row">


                    <div class="form-group">

                        <label>

                            Student

                            <span class="required">
                                *
                            </span>

                        </label>


                        <select
                            name="student_id"
                            required
                        >

                            <option value="">
                                Select Student
                            </option>


                            <?php

                            while (
                                $student =
                                mysqli_fetch_assoc(
                                    $student_result
                                )
                            ) {

                            ?>


                                <option
                                    value="<?php
                                        echo $student['student_id'];
                                    ?>"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $student['roll_no']
                                        . " - "
                                        . $student['full_name']
                                    );

                                    ?>

                                </option>


                            <?php

                            }

                            ?>

                        </select>

                    </div>



                    <div class="form-group">

                        <label>

                            Subject

                            <span class="required">
                                *
                            </span>

                        </label>


                        <select
                            name="subject_id"
                            required
                        >

                            <option value="">
                                Select Subject
                            </option>


                            <?php

                            while (
                                $subject =
                                mysqli_fetch_assoc(
                                    $subject_result
                                )
                            ) {

                            ?>


                                <option
                                    value="<?php
                                        echo $subject['subject_id'];
                                    ?>"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $subject['subject_name']
                                    );

                                    ?>

                                </option>


                            <?php

                            }

                            ?>

                        </select>

                    </div>


                </div>



                <!-- DATE + STATUS -->

                <div class="form-row">


                    <div class="form-group">

                        <label>

                            Attendance Date

                            <span class="required">
                                *
                            </span>

                        </label>


                        <input
                            type="date"
                            name="attendance_date"
                            required
                        >

                    </div>



                    <div class="form-group">

                        <label>

                            Status

                            <span class="required">
                                *
                            </span>

                        </label>


                        <select
                            name="status"
                            required
                        >

                            <option value="">
                                Select Status
                            </option>

                            <option value="Present">
                                Present
                            </option>

                            <option value="Absent">
                                Absent
                            </option>

                        </select>

                    </div>


                </div>



                <!-- REMARKS -->

                <div class="form-group">

                    <label>
                        Remarks
                    </label>


                    <textarea
                        name="remarks"
                        placeholder="Enter remarks (optional)"
                    ></textarea>

                </div>



                <!-- ACTION BUTTONS -->

                <div class="form-actions">


                    <a
                        href="attendance.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="add_attendance"
                        class="save-btn"
                    >
                        ✓ Save Attendance
                    </button>


                </div>


            </form>


        </div>


    </main>


</div>


</body>

</html>