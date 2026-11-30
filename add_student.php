<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

$message = "";
$error = "";


/* =========================
   COURSES FETCH
========================= */

$course_sql = "SELECT * FROM courses ORDER BY course_name ASC";
$course_result = mysqli_query($conn, $course_sql);


/* =========================
   FORM SUBMIT
========================= */

if (isset($_POST['add_student'])) {

    $roll_no = trim($_POST['roll_no']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $date_of_birth = $_POST['date_of_birth'];
    $address = trim($_POST['address']);
    $course_id = $_POST['course_id'];


    // Server-side validation

    // Check duplicate Roll Number
$check_sql = "SELECT student_id FROM students
              WHERE roll_no = ? OR email = ?";

$check_stmt = mysqli_prepare($conn, $check_sql);

mysqli_stmt_bind_param(
    $check_stmt,
    "ss",
    $roll_no,
    $email
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    $error = "Roll Number or Email already exists.";
}

mysqli_stmt_close($check_stmt);

if ($error == "" && !preg_match("/^[A-Za-z ]{2,100}$/", $full_name)) {

    $error = "Name must contain only letters and spaces.";

} elseif ($error == "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $error = "Please enter a valid email address.";

} elseif ($error == "" && !preg_match("/^[0-9]{10,15}$/", $phone)) {

    $error = "Phone number must contain 10 to 15 digits.";

} elseif ($error == "" && !in_array($gender, ["Male", "Female", "Other"], true)) {

    $error = "Please select a valid gender.";

} elseif ($error == "" && (
    !DateTime::createFromFormat('!Y-m-d', $date_of_birth) ||
    DateTime::createFromFormat('!Y-m-d', $date_of_birth)->format('Y-m-d') != $date_of_birth ||
    $date_of_birth > date('Y-m-d')
)) {

    $error = "Please enter a valid date of birth.";
}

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

if ($error == "") {

    /* =========================
       INSERT STUDENT
    ========================= */

    $sql = "INSERT INTO students
            (roll_no, full_name, email, phone, gender, date_of_birth, address, course_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sssssssi",
        $roll_no,
        $full_name,
        $email,
        $phone,
        $gender,
        $date_of_birth,
        $address,
        $course_id
    );


    if (mysqli_stmt_execute($stmt)) {

        $message = "Student added successfully!";

        /* Clear form values */

        $roll_no = "";
        $full_name = "";
        $email = "";
        $phone = "";
        $gender = "";
        $date_of_birth = "";
        $address = "";
        $course_id = "";

    } else {

        $error = "Error: " . mysqli_error($conn);

    }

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

    <title>Add Student | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           ADD STUDENT PAGE
        ========================= */

        .form-panel {
            max-width: 100%;
        }


        .form-header {
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 25px;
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


        .form-group.full-width {
            grid-column: 1 / -1;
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

            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.10);

        }


        .student-form textarea {

            min-height: 110px;

            resize: vertical;

            font-family: inherit;

        }


        .student-form input::placeholder,
        .student-form textarea::placeholder {

            color: #94a3b8;

        }


        .form-actions {

            display: flex;

            justify-content: flex-end;

            align-items: center;

            gap: 10px;

            padding-top: 10px;

            border-top: 1px solid #e5e7eb;

            margin-top: 5px;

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


        .view-students-link {

            color: #047857;

            font-weight: 600;

            text-decoration: none;

            white-space: nowrap;

        }


        .view-students-link:hover {

            text-decoration: underline;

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
                    Add Student
                </h1>

                <p>
                    Add a new student to the management system.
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
                    Enter the student's details carefully.
                </p>

            </div>



            <!-- SUCCESS MESSAGE -->

            <?php if ($message != "") { ?>

                <div class="message-success">

                    <span>
                        ✓ <?php echo $message; ?>
                    </span>


                    <a
                        href="students.php"
                        class="view-students-link"
                    >
                        View Students →
                    </a>

                </div>

            <?php } ?>



            <!-- ERROR MESSAGE -->

            <?php if ($error != "") { ?>

                <div class="message-error">

                    ✕ <?php echo htmlspecialchars($error); ?>

                </div>

            <?php } ?>



            <!-- STUDENT FORM -->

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
                            placeholder="Example: MCA002"
                            value="<?php echo htmlspecialchars($roll_no ?? ''); ?>"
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
    placeholder="Enter full name"
    value="<?php echo htmlspecialchars($full_name ?? ''); ?>"
    pattern="[A-Za-z ]{2,100}"
    minlength="2"
    maxlength="100"
    title="Name should contain only letters and spaces."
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
    placeholder="example@gmail.com"
    value="<?php echo htmlspecialchars($email ?? ''); ?>"
    maxlength="100"
    title="Please enter a valid email address."
    required
>

                    </div>



                    <div class="form-group">

                        <label>
                            Phone
                            <span class="required">*</span>
                        </label>

<input
    type="tel"
    name="phone"
    placeholder="Enter phone number"
    value="<?php echo htmlspecialchars($phone ?? ''); ?>"
    pattern="[0-9]{10,15}"
    minlength="10"
    maxlength="15"
    title="Enter a phone number containing 10 to 15 digits."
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

                            <option value="">
                                Select Gender
                            </option>


                            <option
                                value="Male"
                                <?php
                                echo (($gender ?? '') == 'Male')
                                    ? 'selected'
                                    : '';
                                ?>
                            >
                                Male
                            </option>


                            <option
                                value="Female"
                                <?php
                                echo (($gender ?? '') == 'Female')
                                    ? 'selected'
                                    : '';
                                ?>
                            >
                                Female
                            </option>


                            <option
                                value="Other"
                                <?php
                                echo (($gender ?? '') == 'Other')
                                    ? 'selected'
                                    : '';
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
                            value="<?php echo htmlspecialchars($date_of_birth ?? ''); ?>"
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
                        placeholder="Enter student's complete address"
                        required
                    ><?php echo htmlspecialchars($address ?? ''); ?></textarea>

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

                        <option value="">
                            Select Course
                        </option>


                        <?php

                        mysqli_data_seek($course_result, 0);

                        while (
                            $course =
                            mysqli_fetch_assoc($course_result)
                        ) {

                        ?>

                            <option
                                value="<?php echo $course['course_id']; ?>"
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

                        <?php } ?>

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
                        name="add_student"
                        class="save-btn"
                    >
                        ✓ Save Student
                    </button>


                </div>


            </form>


        </div>


    </main>


</div>


</body>

</html>