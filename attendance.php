<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";


// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Delete Success and Error Messages
$delete_success = $_SESSION['delete_success'] ?? "";
$delete_error = $_SESSION['delete_error'] ?? "";

// Clear messages after reading
unset($_SESSION['delete_success']);
unset($_SESSION['delete_error']);

/* =========================
   SEARCH AND FILTER
========================= */

$search = "";
$subject_filter = "";
$status_filter = "";

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

if (isset($_GET['subject_id'])) {
    $subject_filter = intval($_GET['subject_id']);
}

if (isset($_GET['status'])) {
    $status_filter = trim($_GET['status']);
}


/* =========================
   FETCH ATTENDANCE - SECURE
========================= */

$query = "SELECT
            a.attendance_id,
            s.roll_no,
            s.full_name,
            sub.subject_name,
            a.attendance_date,
            a.status,
            a.remarks
          FROM attendance a
          JOIN students s ON a.student_id = s.student_id
          JOIN subjects sub ON a.subject_id = sub.subject_id";

$conditions = [];
$params = [];
$types = "";

// Search Validation
if ($search !== "") {
    $conditions[] = "(s.full_name LIKE ? OR s.roll_no LIKE ?)";
    $search_value = "%" . $search . "%";
    $params[] = $search_value;
    $params[] = $search_value;
    $types .= "ss";
}

// Subject Filter
if ($subject_filter > 0) {
    $conditions[] = "a.subject_id = ?";
    $params[] = $subject_filter;
    $types .= "i";
}

// Status Filter
if ($status_filter !== "") {
    if (in_array($status_filter, ["Present", "Absent"], true)) {
        $conditions[] = "a.status = ?";
        $params[] = $status_filter;
        $types .= "s";
    } else {
        $status_filter = "";
    }
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY a.attendance_date DESC";

// Execute Prepared Statement
$stmt = mysqli_prepare($conn, $query);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Fetch Subjects
$subjects_query = mysqli_query(
    $conn,
    "SELECT * FROM subjects ORDER BY subject_name ASC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Attendance | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           ATTENDANCE PAGE
        ========================= */

        .attendance-count {

            color: #64748b;

            font-size: 13px;

            margin-top: 5px;

        }

        .search-box {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin: 20px 0;
}

.search-box input {
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    width: 240px;
}

.course-filter {
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    background: #fff;
    color: #333;
    min-width: 150px;
    cursor: pointer;
} 

.search-btn {
    background: #2563eb;
    color: #ffffff;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    height: 40px;
}

.search-btn:hover {
    background: #1d4ed8;
}


        .add-attendance-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            background: #2563eb;

            color: #ffffff !important;

            padding: 11px 18px;

            min-width: 145px;

            height: 38px;

            border-radius: 8px;

            text-decoration: none !important;

            font-size: 14px;

            font-weight: 600;

            white-space: nowrap;

        }


        .add-attendance-btn:hover {

            background: #1d4ed8;

        }


        .student-roll {

            color: #2563eb;

            font-weight: 600;

        }


        .student-name {

            color: #1e293b;

            font-weight: 600;

        }


        .subject-name {

            color: #475569;

        }


        .attendance-date {

            color: #64748b;

            font-size: 13px;

        }


        .remarks {

            color: #64748b;

            font-size: 13px;

            max-width: 220px;

        }


        .status-badge {

            display: inline-block;

            padding: 5px 10px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 700;

        }


        .status-present {

            background: #dcfce7;

            color: #15803d;

        }


        .status-absent {

            background: #fee2e2;

            color: #dc2626;

        }


        .status-other {

            background: #f1f5f9;

            color: #475569;

        }


        .action-buttons {

            display: flex;

            gap: 8px;

        }


        .action-btn {

            text-decoration: none;

            padding: 7px 11px;

            border-radius: 6px;

            font-size: 13px;

            font-weight: 600;

        }


        .edit-btn {

            background: #eff6ff;

            color: #2563eb;

        }


        .delete-btn {

            background: #fef2f2;

            color: #dc2626;

        }


        .edit-btn:hover {

            background: #dbeafe;

        }


        .delete-btn:hover {

            background: #fee2e2;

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

            <a href="report_students.php">
    <span class="nav-icon">📊</span>
    Student Report
</a>

<a href="report_attendance.php">
    <span class="nav-icon">✓</span>
    Attendance Report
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
                    Attendance
                </h1>

                <p>
                    Manage student attendance records.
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
             ATTENDANCE LIST
        ========================== -->

        <div class="panel">


            <div class="panel-header">


                <div>

                    <h2>
                        Attendance List
                    </h2>


                    <p class="attendance-count">
                        All attendance records
                    </p>

                </div>


                <a
                    href="add_attendance.php"
                    class="add-attendance-btn"
                >
                    + Add Attendance
                </a>

            </div>


<?php if ($delete_success != "") { ?>
    <div class="alert-success">
        <?php echo htmlspecialchars($delete_success); ?>
    </div>
<?php } ?>

<?php if ($delete_error != "") { ?>
    <div class="alert-error">
        <?php echo htmlspecialchars($delete_error); ?>
    </div>
<?php } ?>


<form method="GET" action="attendance.php" class="search-box">

    <input
        type="text"
        name="search"
        placeholder="Search name or roll no."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <select name="subject_id" class="course-filter">
        <option value="0">All Subjects</option>

        <?php while ($subject = mysqli_fetch_assoc($subjects_query)) { ?>
            <option value="<?php echo $subject['subject_id']; ?>"
                <?php if ($subject_filter == $subject['subject_id']) echo "selected"; ?>>
                <?php echo htmlspecialchars($subject['subject_name']); ?>
            </option>
        <?php } ?>
    </select>

    <select name="status" class="course-filter">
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

    <?php if ($search != "" || $subject_filter > 0 || $status_filter != "") { ?>
        <a href="attendance.php" class="clear-btn">
            Clear
        </a>
    <?php } ?>

</form>


            <!-- =========================
                 TABLE
            ========================== -->

            <div class="table-wrap">


                <table>


                    <thead>

                        <tr>

                            <th>
                                ID
                            </th>

                            <th>
                                Roll No.
                            </th>

                            <th>
                                Student Name
                            </th>

                            <th>
                                Subject
                            </th>

                            <th>
                                Date
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Remarks
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>



                    <tbody>


                    <?php

                    if (mysqli_num_rows($result) > 0) {

                        while (
                            $row =
                            mysqli_fetch_assoc($result)
                        ) {

                            $status =
                                strtolower(
                                    trim($row['status'])
                                );

                    ?>


                        <tr>


                            <td>

                                <?php
                                echo $row['attendance_id'];
                                ?>

                            </td>



                            <td>

                                <span class="student-roll">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['roll_no']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <span class="student-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['full_name']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <span class="subject-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['subject_name']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <span class="attendance-date">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['attendance_date']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>


                                <?php

                                if ($status == "present") {

                                ?>

                                    <span
                                        class="status-badge status-present"
                                    >
                                        Present
                                    </span>

                                <?php

                                } elseif ($status == "absent") {

                                ?>

                                    <span
                                        class="status-badge status-absent"
                                    >
                                        Absent
                                    </span>

                                <?php

                                } else {

                                ?>

                                    <span
                                        class="status-badge status-other"
                                    >

                                        <?php

                                        echo htmlspecialchars(
                                            $row['status']
                                        );

                                        ?>

                                    </span>

                                <?php

                                }

                                ?>


                            </td>



                            <td>

                                <span class="remarks">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['remarks']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                               
<div class="action-buttons">

    <a
        href="edit_attendance.php?id=<?php echo $row['attendance_id']; ?>"
        class="action-btn edit-btn"
    >
        Edit
    </a>

    <form
        method="POST"
        action="delete_attendance.php"
        onsubmit="return confirm('Are you sure you want to delete this attendance record?');"
        style="display: inline;"
    >
        <input
            type="hidden"
            name="id"
            value="<?php echo (int)$row['attendance_id']; ?>"
        >

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
        >

        <button
            type="submit"
            class="action-btn delete-btn"
        >
            Delete
        </button>
    </form>

</div>


                            </td>


                        </tr>


                    <?php

                        }

                    } else {

                    ?>


                        <tr>

                            <td
                                colspan="8"
                                class="empty"
                            >
                                No attendance records found.
                            </td>

                        </tr>


                    <?php

                    }

                    ?>


                    </tbody>


                </table>


            </div>


        </div>


    </main>


</div>


</body>

</html>