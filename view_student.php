<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

if (!isset($_GET['id'])) {
    header("Location: students.php");
    exit();
}

$id = $_GET['id'];

$sql = "SELECT 
            s.*,
            c.course_name,
            c.course_code
        FROM students s
        LEFT JOIN courses c
            ON s.course_id = c.course_id
        WHERE s.student_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$student = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$student) {
    die("Student not found.");
}

// Attendance Summary

$attendance_sql = "SELECT
                    COUNT(*) AS total_classes,
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent
                   FROM attendance
                   WHERE student_id = ?";

$attendance_stmt = mysqli_prepare($conn, $attendance_sql);

mysqli_stmt_bind_param($attendance_stmt, "i", $id);

mysqli_stmt_execute($attendance_stmt);

$attendance_result = mysqli_stmt_get_result($attendance_stmt);

$attendance = mysqli_fetch_assoc($attendance_result);

mysqli_stmt_close($attendance_stmt);

$total_classes = $attendance['total_classes'] ?? 0;
$present = $attendance['present'] ?? 0;
$absent = $attendance['absent'] ?? 0;

$attendance_percentage = 0;

if ($total_classes > 0) {
    $attendance_percentage = round(($present / $total_classes) * 100, 2);
}

// Subject-wise Attendance

$subject_attendance_sql = "SELECT
                            sub.subject_name,
                            COUNT(a.attendance_id) AS total_classes,
                            SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present,
                            SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS absent
                           FROM attendance a
                           INNER JOIN subjects sub
                               ON a.subject_id = sub.subject_id
                           WHERE a.student_id = ?
                           GROUP BY sub.subject_id, sub.subject_name
                           ORDER BY sub.subject_name";

$subject_stmt = mysqli_prepare($conn, $subject_attendance_sql);

mysqli_stmt_bind_param($subject_stmt, "i", $id);

mysqli_stmt_execute($subject_stmt);

$subject_result = mysqli_stmt_get_result($subject_stmt);

$subject_attendance = [];

while ($row = mysqli_fetch_assoc($subject_result)) {

    $subject_percentage = 0;

    if ($row['total_classes'] > 0) {
        $subject_percentage = round(
            ($row['present'] / $row['total_classes']) * 100,
            2
        );
    }

    $row['percentage'] = $subject_percentage;

    $subject_attendance[] = $row;
}

mysqli_stmt_close($subject_stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Student - Student Management System</title>
    <link rel="stylesheet" href="css/style.css">

    <style>

        .student-profile {
            max-width: 1000px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 25px;
            border-bottom: 1px solid #e5e7eb;
        }

        .profile-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: #dbeafe;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: bold;
        }

        .profile-header h2 {
            margin: 0 0 5px;
        }

        .profile-header p {
            margin: 0;
            color: #64748b;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 25px;
        }

        .detail-box {
            background: #f8fafc;
            padding: 18px;
            border-radius: 10px;
        }

        .detail-label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 6px;
        }

        .detail-value {
            font-size: 15px;
            font-weight: 600;
            color: #172554;
        }

        .actions {
            padding: 20px 25px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 10px;
        }

        .btn {
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 7px;
            font-weight: 600;
        }

        .btn-edit {
            background: #2563eb;
            color: white;
        }

        .btn-back {
            background: #f1f5f9;
            color: #334155;
        }

                .attendance-section {
            padding: 25px;
            border-top: 1px solid #e5e7eb;
        }

        .attendance-title {
            margin-bottom: 18px;
        }

        .attendance-title h3 {
            margin: 0 0 5px;
            color: #172554;
        }

        .attendance-title p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }

        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .attendance-card {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .attendance-card .attendance-number {
            font-size: 25px;
            font-weight: 700;
            color: #172554;
            margin-bottom: 5px;
        }

        .attendance-card .attendance-label {
            font-size: 13px;
            color: #64748b;
        }

        .attendance-percentage {
            color: #2563eb !important;
        }

        @media (max-width: 700px) {

            .attendance-grid {
                grid-template-columns: 1fr 1fr;
            }

        }

        @media (max-width: 700px) {

            .details-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="dashboard-layout">

    <!-- Sidebar -->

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

            <a href="dashboard.php">
                <span class="nav-icon">▣</span>
                Dashboard
            </a>

            <a href="students.php" class="active">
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

            <a href="admin_profile.php">
    <span class="nav-icon">👤</span>
    Admin Profile
</a>

            <div class="nav-title">ACCOUNT</div>

            <a href="logout.php" class="logout-link">
                ↪ Logout
            </a>

        </nav>

    </aside>


    <!-- Main -->

    <main class="main">

        <div class="topbar">

            <div>

                <h1 class="page-title">Student Profile</h1>

                <p>View complete student information.</p>

            </div>

            <div class="profile">

                <div class="avatar">A</div>

                <div>
                    <strong>
                        <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    </strong>

                    <span>Administrator</span>
                </div>

            </div>

        </div>


        <!-- Student Profile Card -->

        <div class="panel student-profile">

            <div class="profile-header">

                <div class="profile-avatar">

                    <?php
                    echo strtoupper(
                        substr($student['full_name'], 0, 1)
                    );
                    ?>

                </div>

                <div>

                    <h2>
                        <?php echo htmlspecialchars($student['full_name']); ?>
                    </h2>

                    <p>
                        Roll No:
                        <?php echo htmlspecialchars($student['roll_no']); ?>
                    </p>

                </div>

            </div>


            <div class="details-grid">

                <div class="detail-box">

                    <div class="detail-label">
                        Student ID
                    </div>

                    <div class="detail-value">
                        <?php echo $student['student_id']; ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Roll Number
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['roll_no']); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Full Name
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['full_name']); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Email
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['email']); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Phone
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['phone']); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Gender
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['gender']); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Date of Birth
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['date_of_birth']); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Course
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['course_name'] ?? 'Not Assigned'); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Course Code
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['course_code'] ?? 'N/A'); ?>
                    </div>

                </div>


                <div class="detail-box">

                    <div class="detail-label">
                        Address
                    </div>

                    <div class="detail-value">
                        <?php echo htmlspecialchars($student['address']); ?>
                    </div>

                </div>

            </div>

                        <!-- Attendance Summary -->

            <div class="attendance-section">

                <div class="attendance-title">

                    <h3>Attendance Summary</h3>

                    <p>Overall attendance of this student.</p>

                </div>

                <div class="attendance-grid">

                    <div class="attendance-card">

                        <div class="attendance-number">
                            <?php echo $total_classes; ?>
                        </div>

                        <div class="attendance-label">
                            Total Classes
                        </div>

                    </div>


                    <div class="attendance-card">

                        <div class="attendance-number">
                            <?php echo $present; ?>
                        </div>

                        <div class="attendance-label">
                            Present
                        </div>

                    </div>


                    <div class="attendance-card">

                        <div class="attendance-number">
                            <?php echo $absent; ?>
                        </div>

                        <div class="attendance-label">
                            Absent
                        </div>

                    </div>


                    <div class="attendance-card">

                        <div class="attendance-number attendance-percentage">
                            <?php echo $attendance_percentage; ?>%
                        </div>

                        <div class="attendance-label">
                            Attendance
                        </div>

                    </div>

                </div>

            </div>

                         <!-- Subject-wise Attendance -->

            <div class="attendance-section">

                <div class="attendance-title">

                    <h3>Subject-wise Attendance</h3>

                    <p>Attendance details for each subject.</p>

                </div>

                <?php if (count($subject_attendance) > 0) { ?>

                    <div class="table-wrap">

                        <table>

                            <thead>

                                <tr>
                                    <th>Subject</th>
                                    <th>Total Classes</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Attendance</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($subject_attendance as $subject) { ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?php echo htmlspecialchars($subject['subject_name']); ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?php echo $subject['total_classes']; ?>
                                        </td>

                                        <td>
                                            <?php echo $subject['present']; ?>
                                        </td>

                                        <td>
                                            <?php echo $subject['absent']; ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?php echo $subject['percentage']; ?>%
                                            </strong>
                                        </td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                <?php } else { ?>

                    <div class="empty">
                        No attendance records available.
                    </div>

                <?php } ?>

            </div>

            <div class="actions">

                <a
                    href="students.php"
                    class="btn btn-back"
                >
                    ← Back to Students
                </a>

                <a
                    href="edit_student.php?id=<?php echo $student['student_id']; ?>"
                    class="btn btn-edit"
                >
                    Edit Student
                </a>

            </div>

        </div>

    </main>

</div>

</body>

</html>