<?php

session_start();

/* ADMIN SESSION CHECK */

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

/* DELETE ERROR MESSAGE */

$delete_error = $_SESSION['delete_error'] ?? "";

unset($_SESSION['delete_error']);

/* CSRF TOKEN */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include "includes/config.php";


/* SEARCH AND COURSE FILTER */

$search = "";
$course_filter = "";

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

if (isset($_GET['course_id'])) {
    $course_filter = intval($_GET['course_id']);
}


/* STUDENT QUERY */

$sql = "SELECT students.*, courses.course_name
        FROM students
        LEFT JOIN courses
        ON students.course_id = courses.course_id";

$conditions = [];

if ($search != "") {
    $search_safe = mysqli_real_escape_string($conn, $search);

    $conditions[] = "(
        students.full_name LIKE '%$search_safe%'
        OR students.roll_no LIKE '%$search_safe%'
        OR CAST(students.student_id AS CHAR) LIKE '%$search_safe%'
    )";
}

if ($course_filter > 0) {
    $conditions[] = "students.course_id = $course_filter";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY students.student_id DESC";

$result = mysqli_query($conn, $sql);


/* FETCH COURSES */

$courses_query = mysqli_query(
    $conn,
    "SELECT * FROM courses ORDER BY course_name ASC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Students | Student Management System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =========================
           STUDENTS PAGE
        ========================= */

        .page-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .course-filter {
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
    background-color: #fff;
    color: #333;
    cursor: pointer;
    min-width: 150px;
}

.course-filter:focus {
    border-color: #4e73df;
}

        .search-box input {
            width: 260px;
            padding: 11px 14px;
            border: 1px solid #dbe1ea;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            background: white;
        }

        .search-box input:focus {
            border-color: #2563eb;
        }

        .search-btn {
            border: none;
            background: #2563eb;
            color: white;
            padding: 11px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .clear-btn {
            background: #eef2f7;
            color: #334155;
            padding: 11px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
        }
.add-student-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    background: #2563eb;
    color: #ffffff !important;
    padding: 11px 18px;
    min-width: 125px;
    height: 38px;
    border-radius: 8px;
    text-decoration: none !important;
    font-weight: 600;
    font-size: 14px;
    white-space: nowrap;
}

.add-student-btn:hover {
    background: #1d4ed8;
    color: #ffffff !important;
}

        .student-count {
            color: #64748b;
            font-size: 14px;
            margin-top: 5px;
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

        .gender-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
        }

        .roll-badge {
            font-weight: 600;
            color: #2563eb;
        }

        @media (max-width: 900px) {

            .page-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                width: 100%;
            }

            .search-box input {
                width: 100%;
            }

        }

        .view {
    background: #eef2ff;
    color: #2563eb;
    text-decoration: none;
    padding: 7px 12px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    margin-right: 5px;
}

.view:hover {
    background: #dbeafe;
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
                <h2>Student MS</h2>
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
                    Students
                </h1>

                <p>
                    Manage student information and records.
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
             PAGE HEADER
        ========================== -->

        <div class="panel">

            <div class="panel-header">

                <div>

                    <h2>
                        Student List
                    </h2>

                    <?php if ($delete_error != "") { ?>

    <div class="alert alert-error">
        ⚠️ <?php echo htmlspecialchars($delete_error); ?>
    </div>

<?php } ?>

                    <p class="student-count">

                        <?php
                        if ($search != "") {
                            echo "Search results for: "
                                . htmlspecialchars($search);
                        } else {
                            echo "All registered students";
                        }
                        ?>

                    </p>

                </div>


                <div class="page-actions">

                    <!-- SEARCH -->

                    <form
                        method="GET"
                        action="students.php"
                        class="search-box"
                    >

                        <input
                            type="text"
                            name="search"
                           placeholder="Search by ID, name or roll no."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >

                        <select name="course_id" class="course-filter">
        <option value="0">All Courses</option>

        <?php while ($course = mysqli_fetch_assoc($courses_query)) { ?>
            <option value="<?php echo $course['course_id']; ?>"
                <?php if ($course_filter == $course['course_id']) echo "selected"; ?>>
                <?php echo htmlspecialchars($course['course_name']); ?>
            </option>
        <?php } ?>
    </select>

                        <button
                            type="submit"
                            class="search-btn"
                        >
                            Search
                        </button>

                        <?php if ($search != "" || $course_filter > 0) { ?>

                            <a
                                href="students.php"
                                class="clear-btn"
                            >
                                Clear
                            </a>

                        <?php } ?>

                    </form>


                    <!-- ADD STUDENT -->

                    <a
                        href="add_student.php"
                        class="add-student-btn"
                    >
                        + Add Student
                    </a>

                </div>

            </div>


            <!-- =========================
                 TABLE
            ========================== -->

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

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php

                    if (mysqli_num_rows($result) > 0) {

                        while ($student = mysqli_fetch_assoc($result)) {

                    ?>

                        <tr>

                            <td>
                                <?php
                                echo $student['student_id'];
                                ?>
                            </td>


                            <td>

                                <span class="roll-badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $student['roll_no']
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <span class="student-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $student['full_name']
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $student['email']
                                );
                                ?>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $student['phone']
                                );
                                ?>

                            </td>


                            <td>

                                <span class="gender-badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $student['gender']
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <span class="badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $student['course_name']
                                        ?? 'Not Assigned'
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <div class="action-buttons">

                               <a href="view_student.php?id=<?php echo $student['student_id']; ?>" class="action-btn view">
                                      View
                                   </a>

                                    <a
                                        href="edit_student.php?id=<?php echo $student['student_id']; ?>"
                                        class="action-btn edit-btn"
                                    >
                                        Edit
                                    </a>


                                    <form
    method="POST"
    action="delete_student.php"
    style="display: inline;"
    onsubmit="return confirm('Are you sure you want to delete this student?');"
>
    <input
        type="hidden"
        name="id"
        value="<?php echo (int)$student['student_id']; ?>"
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
                                    </a>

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

    </main>

</div>

</body>

</html>