<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";


/* =========================
   CHECK STUDENT ID
========================= */

if (
    !isset($_GET['id']) ||
    !ctype_digit((string)$_GET['id']) ||
    (int)$_GET['id'] <= 0
) {
    header("Location: students.php");
    exit();
}

$id = (int)$_GET['id'];

$message = "";
$error = "";


/* =========================
   FETCH STUDENT
========================= */

$sql = "SELECT * FROM students WHERE student_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$student = mysqli_fetch_assoc($result);


if (!$student) {
    die("Student not found!");
}


/* =========================
   FETCH COURSES
========================= */

$course_sql = "SELECT * FROM courses ORDER BY course_name ASC";

$course_result = mysqli_query($conn, $course_sql);


/* =========================
   UPDATE STUDENT
========================= */

if (isset($_POST['update_student'])) {

    $roll_no = trim($_POST['roll_no']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $date_of_birth = $_POST['date_of_birth'];
    $address = trim($_POST['address']);
    $course_id = $_POST['course_id'];

    
   // Server-side validation

if (!preg_match("/^[A-Za-z ]{2,100}$/", $full_name)) {

    $error = "Name must contain only letters and spaces.";

} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $error = "Please enter a valid email address.";

} elseif (!preg_match("/^[0-9]{10,15}$/", $phone)) {

    $error = "Phone number must contain 10 to 15 digits.";

} elseif (!in_array($gender, ["Male", "Female", "Other"], true)) {

    $error = "Please select a valid gender.";

} else {

    $dob = DateTime::createFromFormat('!Y-m-d', $date_of_birth);

    if (
        !$dob ||
        $dob->format('Y-m-d') !== $date_of_birth ||
        $date_of_birth > date('Y-m-d')
    ) {
        $error = "Please enter a valid date of birth.";
    }
}

// Validate Course ID

if ($error == "" && (!ctype_digit((string)$course_id) || (int)$course_id <= 0)) {

    $error = "Please select a valid course.";

}

if ($error == "") {

    $course_check_sql = "SELECT course_id FROM courses WHERE course_id = ?";

    $course_check_stmt = mysqli_prepare($conn, $course_check_sql);

    mysqli_stmt_bind_param($course_check_stmt, "i", $course_id);

    mysqli_stmt_execute($course_check_stmt);

    $course_check_result = mysqli_stmt_get_result($course_check_stmt);

    if (mysqli_num_rows($course_check_result) == 0) {
        $error = "Selected course does not exist.";
    }

    mysqli_stmt_close($course_check_stmt);
}


    // Check duplicate Roll Number and Email

    if ($error == "") {
        $check_sql = "SELECT student_id FROM students
                      WHERE (roll_no = ? OR email = ?)
                      AND student_id != ?";

        $check_stmt = mysqli_prepare($conn, $check_sql);

        mysqli_stmt_bind_param(
            $check_stmt,
            "ssi",
            $roll_no,
            $email,
            $id
        );

        mysqli_stmt_execute($check_stmt);

        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Roll Number or Email already exists.";
        }

        mysqli_stmt_close($check_stmt);
    }

    if ($error == "") { 

    $sql = "UPDATE students SET
            roll_no = ?,
            full_name = ?,
            email = ?,
            phone = ?,
            gender = ?,
            date_of_birth = ?,
            address = ?,
            course_id = ?
            WHERE student_id = ?";


    $stmt = mysqli_prepare($conn, $sql);


    mysqli_stmt_bind_param(
        $stmt,
        "sssssssii",
        $roll_no,
        $full_name,
        $email,
        $phone,
        $gender,
        $date_of_birth,
        $address,
        $course_id,
        $id
    );


    if (mysqli_stmt_execute($stmt)) {

        header("Location: students.php");
        exit();

    
    } else {

        $error = "Error: " . mysqli_error($conn);

    }

} // if ($error == "") ends here

} // if (isset($_POST['update_student'])) ends here

?>



<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Student | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           EDIT STUDENT PAGE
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


        .student-form {
            width: 100%;
        }


        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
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


        .student-form input,
        .student-form select,
        .student-form textarea {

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


        .student-form input:focus,
        .student-form select:focus,
        .student-form textarea:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.10);

        }


        .student-form textarea {

            min-height: 110px;

            resize: vertical;

            font-family: inherit;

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


        .message-error {

            background: #fef2f2;

            border: 1px solid #fecaca;

            color: #b91c1c;

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 20px;

            font-size: 14px;

        }


        @media (max-width: 800px) {

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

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


            <a href="students.php" class="active">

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
                    Edit Student
                </h1>

                <p>
                    Update student information and records.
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
                    Student Information
                </h2>

                <p>
                    Update the student's details carefully.
                </p>

            </div>



            <!-- ERROR MESSAGE -->

            <?php if ($error != "") { ?>

                <div class="message-error">

                    ✕
                    <?php
                    echo htmlspecialchars($error);
                    ?>

                </div>

            <?php } ?>



            <!-- EDIT FORM -->

            <form
                method="POST"
                class="student-form"
            >


                <!-- ROW 1 -->

                <div class="form-row">


                    <div class="form-group">

                        <label>
                            Roll Number
                            <span class="required">*</span>
                        </label>


                        <input
                            type="text"
                            name="roll_no"
                            value="<?php
                                echo htmlspecialchars(
                                    $student['roll_no']
                                );
                            ?>"
                            required
                        >

                    </div>



                    <div class="form-group">

                        <label>
                            Full Name
                            <span class="required">*</span>
                        </label>


                        <input
                            type="text"
                            name="full_name"
                            value="<?php
                                echo htmlspecialchars(
                                    $student['full_name']
                                );
                            ?>"
                            required
                        >

                    </div>


                </div>



                <!-- ROW 2 -->

                <div class="form-row">


                    <div class="form-group">

                        <label>
                            Email
                            <span class="required">*</span>
                        </label>


                        <input
                            type="email"
                            name="email"
                            value="<?php
                                echo htmlspecialchars(
                                    $student['email']
                                );
                            ?>"
                            required
                        >

                    </div>



                    <div class="form-group">

                        <label>
                            Phone
                            <span class="required">*</span>
                        </label>


                        <input
                            type="text"
                            name="phone"
                            value="<?php
                                echo htmlspecialchars(
                                    $student['phone']
                                );
                            ?>"
                            required
                        >

                    </div>


                </div>



                <!-- ROW 3 -->

                <div class="form-row">


                    <div class="form-group">

                        <label>
                            Gender
                            <span class="required">*</span>
                        </label>


                        <select
                            name="gender"
                            required
                        >


                            <option
                                value="Male"
                                <?php

                                if (
                                    $student['gender']
                                    == 'Male'
                                ) {
                                    echo 'selected';
                                }

                                ?>
                            >
                                Male
                            </option>


                            <option
                                value="Female"
                                <?php

                                if (
                                    $student['gender']
                                    == 'Female'
                                ) {
                                    echo 'selected';
                                }

                                ?>
                            >
                                Female
                            </option>


                            <option
                                value="Other"
                                <?php

                                if (
                                    $student['gender']
                                    == 'Other'
                                ) {
                                    echo 'selected';
                                }

                                ?>
                            >
                                Other
                            </option>


                        </select>

                    </div>



                    <div class="form-group">

                        <label>
                            Date of Birth
                            <span class="required">*</span>
                        </label>


                        <input
                            type="date"
                            name="date_of_birth"
                            value="<?php
                                echo htmlspecialchars(
                                    $student['date_of_birth']
                                );
                            ?>"
                            required
                        >

                    </div>


                </div>



                <!-- ADDRESS -->

                <div class="form-group">

                    <label>
                        Address
                        <span class="required">*</span>
                    </label>


                    <textarea
                        name="address"
                        required
                    ><?php

                        echo htmlspecialchars(
                            $student['address']
                        );

                    ?></textarea>

                </div>



                <!-- COURSE -->

                <div class="form-group">

                    <label>
                        Course
                        <span class="required">*</span>
                    </label>


                    <select
                        name="course_id"
                        required
                    >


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
                                    == $student['course_id']
                                ) {
                                    echo 'selected';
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
                        href="students.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="update_student"
                        class="update-btn"
                    >
                        ✓ Update Student
                    </button>


                </div>


            </form>


        </div>


    </main>


</div>


</body>

</html>