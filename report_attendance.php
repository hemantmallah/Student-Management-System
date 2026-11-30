

<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

// Search and Filter Values
$from_date = trim($_GET['from_date'] ?? '');
$to_date = trim($_GET['to_date'] ?? '');
$subject_filter = trim($_GET['subject_id'] ?? '0');
$status_filter = trim($_GET['status'] ?? '');
$student_search = trim($_GET['student_search'] ?? '');

$error = "";
$conditions = [];
$params = [];
$types = "";

// Validate Subject ID
if (!ctype_digit($subject_filter)) {
    $subject_filter = "0";
}

// Validate Dates
$from_obj = $from_date !== ''
    ? DateTime::createFromFormat('!Y-m-d', $from_date)
    : null;

$to_obj = $to_date !== ''
    ? DateTime::createFromFormat('!Y-m-d', $to_date)
    : null;

if (
    ($from_date !== '' &&
    (!$from_obj || $from_obj->format('Y-m-d') !== $from_date)) ||

    ($to_date !== '' &&
    (!$to_obj || $to_obj->format('Y-m-d') !== $to_date))
) {
    $error = "Please select valid dates.";
} elseif (
    $from_date !== '' &&
    $to_date !== '' &&
    $from_date > $to_date
) {
    $error = "From Date cannot be greater than To Date.";
}

// Validate Status
if (
    $status_filter !== '' &&
    !in_array($status_filter, ["Present", "Absent"], true)
) {
    $error = "Please select a valid attendance status.";
}

// Student Search
if ($student_search !== '') {
    $conditions[] = "(
        s.full_name LIKE ?
        OR s.roll_no LIKE ?
        OR CAST(s.student_id AS CHAR) LIKE ?
    )";

    $search_value = "%" . $student_search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $types .= "sss";
}

// From Date
if ($from_date !== '' && $error === '') {
    $conditions[] = "a.attendance_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}

// To Date
if ($to_date !== '' && $error === '') {
    $conditions[] = "a.attendance_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

// Subject
if ((int)$subject_filter > 0) {
    $conditions[] = "a.subject_id = ?";
    $params[] = (int)$subject_filter;
    $types .= "i";
}

// Status
if ($status_filter !== '' && $error === '') {
    $conditions[] = "a.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

// Common WHERE Clause
$where_sql = !empty($conditions)
    ? " WHERE " . implode(" AND ", $conditions)
    : "";

// Attendance Records Query
$sql = "SELECT
            a.attendance_id,
            s.student_id,
            s.roll_no,
            s.full_name,
            sub.subject_name,
            a.attendance_date,
            a.status,
            a.remarks
        FROM attendance a
        JOIN students s ON a.student_id = s.student_id
        JOIN subjects sub ON a.subject_id = sub.subject_id"
        . $where_sql .
        " ORDER BY a.attendance_date DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

if ($error === '') {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = false;
}

// Attendance Summary
$total_records = 0;
$present_count = 0;
$absent_count = 0;

if ($result) {
    $summary_result = mysqli_query(
        $conn,
        "SELECT 1"
    );

    while ($record = mysqli_fetch_assoc($result)) {
        $total_records++;

        if (strtolower(trim($record['status'])) === "present") {
            $present_count++;
        } elseif (strtolower(trim($record['status'])) === "absent") {
            $absent_count++;
        }
    }

    mysqli_data_seek($result, 0);
}

$attendance_percentage = $total_records > 0
    ? round(($present_count / $total_records) * 100, 2)
    : 0;

// Fetch Subjects
$subjects_query = mysqli_query(
    $conn,
    "SELECT * FROM subjects ORDER BY subject_name ASC"
);

// Student-wise Attendance Summary
$student_attendance_sql = "
    SELECT
        s.student_id,
        s.roll_no,
        s.full_name,
        COUNT(a.attendance_id) AS total_classes,
        SUM(
            CASE WHEN LOWER(TRIM(a.status)) = 'present'
            THEN 1 ELSE 0 END
        ) AS present_classes,
        SUM(
            CASE WHEN LOWER(TRIM(a.status)) = 'absent'
            THEN 1 ELSE 0 END
        ) AS absent_classes
    FROM students s
    LEFT JOIN attendance a
        ON s.student_id = a.student_id";

if (!empty($conditions)) {
    // Student summary filters need attendance table alias a
    $student_attendance_sql .= $where_sql;
}

$student_attendance_sql .= "
    GROUP BY s.student_id, s.roll_no, s.full_name
    ORDER BY s.student_id DESC";

$student_stmt = mysqli_prepare($conn, $student_attendance_sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($student_stmt, $types, ...$params);
}

if ($error === '') {
    mysqli_stmt_execute($student_stmt);
    $student_attendance_result = mysqli_stmt_get_result($student_stmt);
} else {
    $student_attendance_result = false;
}
?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attendance Report - Student Management System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .report-actions {
            display: flex;
            gap: 10px;
        }

        .print-btn,
        .search-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .print-btn:hover,
        .search-btn:hover {
            background: #1d4ed8;
        }

        .back-btn,
        .clear-btn {
            background: #f1f5f9;
            color: #334155;
            padding: 10px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
        }

        .filter-form {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 18px 20px;
        }

        .filter-form input,
        .filter-form select {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .summary-card {
            background: #ffffff;
            padding: 18px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .summary-card h3 {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .summary-card p {
            font-size: 25px;
            font-weight: 700;
            color: #1e293b;
        }

        .report-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        @media(max-width: 768px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media print {

            .sidebar,
            .topbar,
            .report-actions,
            .filter-form {
                display: none !important;
            }

            .main {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .panel,
            .summary-card {
                box-shadow: none !important;
            }

            body {
                background: white !important;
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

<a href="report_students.php">
    <span class="nav-icon">📊</span>
    Student Report
</a>

<a href="report_attendance.php" class="active">
    <span class="nav-icon">✓</span>
    Attendance Report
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

    <main class="main">

        <header class="topbar">

            <div>
                <h1 class="page-title">Attendance Report</h1>
                <p>View and print attendance records.</p>
            </div>

            <div class="profile">

                <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>

                <div>
                    <strong>
                        <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    </strong>
                    <span>Administrator</span>
                </div>

            </div>

        </header>

        <div class="summary-grid">

            <div class="summary-card">
                <h3>Total Records</h3>
                <p><?php echo $total_records; ?></p>
            </div>

            <div class="summary-card">
                <h3>Present</h3>
                <p><?php echo $present_count; ?></p>
            </div>

            <div class="summary-card">
                <h3>Absent</h3>
                <p><?php echo $absent_count; ?></p>
            </div>

            <div class="summary-card">
                <h3>Attendance Percentage</h3>
                <p><?php echo $attendance_percentage; ?>%</p>
            </div>

        </div>


<!-- STUDENT-WISE ATTENDANCE SUMMARY -->

<div class="panel" style="margin-bottom: 20px;">

    <div class="panel-header">
        <div>
            <h2>Student-wise Attendance Summary</h2>
            <p>Individual student attendance performance</p>
        </div>
    </div>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Roll No.</th>
                    <th>Student Name</th>
                    <th>Total Classes</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Attendance %</th>
                </tr>
            </thead>

            <tbody>

            <?php if (
                mysqli_num_rows($student_attendance_result) > 0
            ) { ?>

                <?php while (
                    $student = mysqli_fetch_assoc($student_attendance_result)
                ) { ?>

                    <?php
                    $student_percentage = $student['total_classes'] > 0
                        ? round(
                            ($student['present_classes'] /
                            $student['total_classes']) * 100,
                            2
                        )
                        : 0;
                    ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($student['roll_no']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($student['full_name']); ?>
                        </td>

                        <td>
                            <?php echo $student['total_classes']; ?>
                        </td>

                        <td>
                            <?php echo $student['present_classes']; ?>
                        </td>

                        <td>
                            <?php echo $student['absent_classes']; ?>
                        </td>

                        <td>
                            <strong>
                                <?php echo $student_percentage; ?>%
                            </strong>
                        </td>

                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="6" class="empty">
                        No student attendance data found.
                    </td>
                </tr>

            <?php } ?>

            </tbody>

        </table>

    </div>

</div>


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h2>Attendance Records</h2>
                    <p>Filtered attendance report</p>
                </div>

                <div class="report-actions">

                    <a href="attendance.php" class="back-btn">
                        ← Attendance
                    </a>

                    <button class="print-btn" onclick="window.print()">
                        🖨 Print Report
                    </button>

                </div>

            </div>

            <form method="GET" action="report_attendance.php" class="filter-form">


                <input type="text"
       name="student_search"
       placeholder="Search student ID, name or roll no."
       value="<?php echo htmlspecialchars($student_search); ?>"
       aria-label="Search student">

                <input
                    type="date"
                    name="from_date"
                    value="<?php echo htmlspecialchars($from_date); ?>"
                    aria-label="From date"
                >

                <input
                    type="date"
                    name="to_date"
                    value="<?php echo htmlspecialchars($to_date); ?>"
                    aria-label="To date"
                >

                <select name="subject_id">
                    <option value="0">All Subjects</option>

                    <?php while ($subject = mysqli_fetch_assoc($subjects_query)) { ?>
                        <option
                            value="<?php echo $subject['subject_id']; ?>"
                            <?php if ($subject_filter == $subject['subject_id']) echo "selected"; ?>
                        >
                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                        </option>
                    <?php } ?>

                </select>

                <select name="status">
                    <option value="">All Status</option>
                    <option value="Present" <?php if ($status_filter == "Present") echo "selected"; ?>>
                        Present
                    </option>
                    <option value="Absent" <?php if ($status_filter == "Absent") echo "selected"; ?>>
                        Absent
                    </option>
                </select>

                <button type="submit" class="search-btn">
                    Search
                </button>

                <a href="report_attendance.php" class="clear-btn">
                    Clear
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Roll No.</th>
                            <th>Student Name</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                            <tr>

                                <td><?php echo $row['attendance_id']; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($row['roll_no']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['full_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['subject_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['attendance_date']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['remarks']); ?>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="7" class="empty">
                                No attendance records found.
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
