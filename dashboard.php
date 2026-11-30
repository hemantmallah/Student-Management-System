<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include("includes/config.php");

/* =========================
   DASHBOARD STATISTICS
========================= */

// Total Students
$student_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM students");
$student_data = mysqli_fetch_assoc($student_query);
$total_students = $student_data['total'];

// Total Courses
$course_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM courses");
$course_data = mysqli_fetch_assoc($course_query);
$total_courses = $course_data['total'];

// Total Subjects
$subject_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM subjects");
$subject_data = mysqli_fetch_assoc($subject_query);
$total_subjects = $subject_data['total'];

// Total Attendance Records
$attendance_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM attendance");
$attendance_data = mysqli_fetch_assoc($attendance_query);
$total_attendance = $attendance_data['total'];


/* =========================
   ATTENDANCE OVERVIEW
========================= */

$present_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM attendance WHERE status='Present'"
);

$present_data = mysqli_fetch_assoc($present_query);
$present = $present_data['total'];

$absent_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM attendance WHERE status='Absent'"
);

$absent_data = mysqli_fetch_assoc($absent_query);
$absent = $absent_data['total'];

$total_attendance_status = $present + $absent;

if ($total_attendance_status > 0) {
    $present_percentage = round(
        ($present / $total_attendance_status) * 100,
        1
    );

    $absent_percentage = round(
        ($absent / $total_attendance_status) * 100,
        1
    );

    $present_angle = ($present / $total_attendance_status) * 360;
} else {
    $present_percentage = 0;
    $absent_percentage = 0;
    $present_angle = 0;
}


/* =========================
   RECENT STUDENTS
========================= */

$recent_students = mysqli_query(
    $conn,
    "SELECT 
        s.student_id,
        s.roll_no,
        s.full_name,
        s.email,
        c.course_name
     FROM students s
     LEFT JOIN courses c
        ON s.course_id = c.course_id
     ORDER BY s.student_id DESC
     LIMIT 5"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Student Management System</title>

    <link rel="stylesheet" href="css/style.css">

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
                <h2>Student MS</h2>
                <span>Management System</span>
            </div>

        </div>


        <nav class="nav">

            <div class="nav-title">
                MAIN MENU
            </div>

            <a href="dashboard.php" class="active">
                <span class="nav-icon">▣</span>
                Dashboard
            </a>

            <a href="students.php">
                <span class="nav-icon">👨‍🎓</span>
                Students
            </a>

            <a href="courses.php">
                <span class="nav-icon">📚</span>
                Courses
            </a>

            <a href="subjects.php">
                <span class="nav-icon">📖</span>
                Subjects
            </a>

            <a href="attendance.php">
                <span class="nav-icon">✓</span>
                Attendance
            </a>

            <a href="report_students.php">
               <span class="nav-icon">📊</span>
                Reports
             </a>

             <a href="admin_profile.php">
    <span class="nav-icon">👤</span>
    Admin Profile
</a>

            <div class="nav-title">
                ACCOUNT
            </div>

            <a href="logout.php" class="logout-link">
                <span class="nav-icon">↪</span>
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
                    Dashboard
                </h1>

                <p>
                    Welcome back! Here's what's happening today.
                </p>

            </div>


            <div class="profile">

                <div class="avatar">
                    <?php
                    echo strtoupper(substr($_SESSION['full_name'], 0, 1));
                    ?>
                </div>

                <div>

                    <strong>
                        <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    </strong>

                    <small>
                        Administrator
                    </small>

                </div>

            </div>

        </header>


        <!-- =========================
             STATISTICS CARDS
        ========================== -->

        <section class="stats-grid">


            <!-- STUDENTS -->

            <a href="students.php" class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-label">
                            Total Students
                        </div>

                        <div class="stat-number">
                            <?php echo $total_students; ?>
                        </div>

                    </div>

                    <div class="stat-icon icon-blue">
                        👨‍🎓
                    </div>

                </div>

            </a>


            <!-- COURSES -->

           <a href="courses.php" class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-label">
                            Total Courses
                        </div>

                        <div class="stat-number">
                            <?php echo $total_courses; ?>
                        </div>

                    </div>

                    <div class="stat-icon icon-green">
                        📚
                    </div>

                </div>

            </a>


            <!-- SUBJECTS -->

            <a href="subjects.php" class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-label">
                            Total Subjects
                        </div>

                        <div class="stat-number">
                            <?php echo $total_subjects; ?>
                        </div>

                    </div>

                    <div class="stat-icon icon-purple">
                        📖
                    </div>

                </div>

            </a>


            <!-- ATTENDANCE -->

            <a href="attendance.php" class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-label">
                            Attendance Records
                        </div>

                        <div class="stat-number">
                            <?php echo $total_attendance; ?>
                        </div>

                    </div>

                    <div class="stat-icon icon-orange">
                        ✓
                    </div>

                </div>

            </a>

        </section>


        <!-- =========================
             CONTENT GRID
        ========================== -->

        <section class="content-grid">


            <!-- RECENT STUDENTS -->

            <div class="panel">

                <div class="panel-header">

                    <div>

                        <h2>
                            Recent Students
                        </h2>

                        <p>
                            Recently added students
                        </p>

                    </div>

                    <a href="students.php">
                        View All →
                    </a>

                </div>


                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>

                                <th>Roll No.</th>

                                <th>Student Name</th>

                                <th>Course</th>

                                <th>Email</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php

                        if (mysqli_num_rows($recent_students) > 0) {

                            while ($student = mysqli_fetch_assoc($recent_students)) {

                        ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($student['roll_no']); ?>
                                </td>

                                <td>

                                    <span class="student-name">

                                        <?php
                                        echo htmlspecialchars($student['full_name']);
                                        ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="badge">

                                        <?php
                                        echo htmlspecialchars(
                                            $student['course_name'] ?? 'Not Assigned'
                                        );
                                        ?>

                                    </span>

                                </td>

                                <td>

                                    <?php
                                    echo htmlspecialchars($student['email']);
                                    ?>

                                </td>

                                <td>
    <a
        href="view_student.php?id=<?php echo $student['student_id']; ?>"
        class="action-btn view"
    >
        View
    </a>
</td>

                            </tr>

                        <?php

                            }

                        } else {

                        ?>

                            <tr>

                                <td colspan="5" class="empty">
                                    No students found.
                                </td>

                            </tr>

                        <?php

                        }

                        ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- ATTENDANCE CHART -->

            <div class="panel">

                <div class="panel-header">

                    <div>

                        <h2>
                            Attendance Overview
                        </h2>

                        <p>
                            Present vs Absent
                        </p>

                    </div>

                </div>


                <div class="chart-area">

                    <div
                        class="pie-chart"
                        style="--present-angle: <?php echo $present_angle; ?>deg;"
                    >

                        <div class="chart-center">

                            <strong>
                                <?php echo $present_percentage; ?>%
                            </strong>

                            <span>
                                Present
                            </span>

                        </div>

                    </div>


                    <div class="legend">

                        <div class="legend-item">

                            <span class="dot dot-present"></span>

                            <span>
                                Present
                            </span>

                            <strong>
                                <?php echo $present; ?>
                            </strong>

                        </div>


                        <div class="legend-item">

                            <span class="dot dot-absent"></span>

                            <span>
                                Absent
                            </span>

                            <strong>
                                <?php echo $absent; ?>
                            </strong>

                        </div>

                    </div>

                </div>

            </div>

        </section>

    </main>

</div>

</body>

</html>