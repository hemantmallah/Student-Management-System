<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

$sql = "SELECT
            s.student_id,
            s.roll_no,
            s.full_name,
            s.email,
            s.phone,
            s.gender,
            c.course_name
        FROM students s
        LEFT JOIN courses c
            ON s.course_id = c.course_id
        ORDER BY s.student_id DESC";

$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Report - Student Management System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .report-actions {
            display: flex;
            gap: 10px;
        }

        .print-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .print-btn:hover {
            background: #1d4ed8;
        }

        .back-btn {
            background: #f1f5f9;
            color: #334155;
            padding: 10px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
        }

        .report-title {
            margin-bottom: 5px;
        }

        .report-subtitle {
            color: #64748b;
            margin-bottom: 20px;
        }

        @media print {

            .sidebar,
            .topbar,
            .report-actions {
                display: none !important;
            }

            .main {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .panel {
                box-shadow: none !important;
                border: none !important;
            }

            body {
                background: white !important;
            }

        }

    </style>

</head>

<body>

<div class="dashboard-layout">

    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-logo">
                SMS
            </div>

            <div>
                <strong>Student MS</strong>
                <span>Management System</span>
            </div>

        </div>

        <nav class="nav">

            <div class="nav-title">
                MAIN MENU
            </div>

            <a href="dashboard.php">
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

            <a href="report_students.php" class="active">
    <span class="nav-icon">📊</span>
    Student Report
</a>

<a href="report_attendance.php">
    <span class="nav-icon">✓</span>
    Attendance Report
</a>
         
<a href="admin_profile.php">
    <span class="nav-icon">👤</span>
    Admin Profile
</a>

            <div class="nav-title">
                ACCOUNT
            </div>

            <a href="logout.php" class="logout-link">
                ↪ Logout
            </a>

        </nav>

    </aside>


    <!-- Main -->

    <main class="main">

        <header class="topbar">

            <div>

                <h1 class="page-title">
                    Student Report
                </h1>

                <p>
                    Complete list of registered students.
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
                        echo htmlspecialchars($_SESSION['full_name']);
                        ?>
                    </strong>

                    <span>
                        Administrator
                    </span>

                </div>

            </div>

        </header>


        <!-- Report -->

        <div class="panel">

            <div class="panel-header">

                <div>

                    <h2 class="report-title">
                        Student List
                    </h2>

                    <p class="report-subtitle">
                        All registered students
                    </p>

                </div>

                <div class="report-actions">

                    <a
                        href="students.php"
                        class="back-btn"
                    >
                        ← Students
                    </a>

                    <button
                        class="print-btn"
                        onclick="window.print()"
                    >
                        🖨 Print Report
                    </button>

                </div>

            </div>


            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Roll No.</th>

                            <th>Student Name</th>

                            <th>Email</th>

                            <th>Phone</th>

                            <th>Gender</th>

                            <th>Course</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php

                    if (mysqli_num_rows($result) > 0) {

                        while ($row = mysqli_fetch_assoc($result)) {

                    ?>

                        <tr>

                            <td>
                                <?php echo $row['student_id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['roll_no']); ?>
                            </td>

                            <td class="student-name">
                                <?php echo htmlspecialchars($row['full_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['email']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['phone']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['gender']); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $row['course_name'] ?? 'Not Assigned'
                                );
                                ?>
                            </td>

                        </tr>

                    <?php

                        }

                    } else {

                    ?>

                        <tr>

                            <td colspan="7" class="empty">
                                No students found.
                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>

</html>