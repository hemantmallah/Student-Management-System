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


/* FETCH COURSES */

$query = "SELECT * FROM courses ORDER BY course_id ASC";

$result = mysqli_query($conn, $query);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Courses | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           COURSES PAGE
        ========================= */

        .course-count {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }


        .add-course-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            background: #2563eb;

            color: #ffffff !important;

            padding: 11px 18px;

            min-width: 120px;

            height: 38px;

            border-radius: 8px;

            text-decoration: none !important;

            font-size: 14px;

            font-weight: 600;

            white-space: nowrap;

        }


        .add-course-btn:hover {

            background: #1d4ed8;

        }


        .course-code {

            display: inline-block;

            padding: 5px 9px;

            border-radius: 6px;

            background: #eff6ff;

            color: #2563eb;

            font-size: 12px;

            font-weight: 700;

        }


        .course-name {

            font-weight: 600;

            color: #1e293b;

        }


        .date-text {

            color: #64748b;

            font-size: 13px;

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


        @media (max-width: 700px) {

            .panel-header {

                align-items: flex-start;

                gap: 15px;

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


            <a href="courses.php" class="active">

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
                    Courses
                </h1>

                <p>
                    Manage courses available in the system.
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
             COURSE LIST
        ========================== -->

        <div class="panel">


            <div class="panel-header">


                <div>

                    <h2>
                        Course List
                    </h2>

                    <?php if ($delete_error != "") { ?>

    <div class="alert alert-error">
        ⚠️ <?php echo htmlspecialchars($delete_error); ?>
    </div>

<?php } ?>

                    <p class="course-count">
                        All registered courses
                    </p>

                </div>


                <a
                    href="add_course.php"
                    class="add-course-btn"
                >
                    + Add Course
                </a>


            </div>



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
                                Course Name
                            </th>

                            <th>
                                Course Code
                            </th>

                            <th>
                                Created At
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

                    ?>


                        <tr>


                            <td>

                                <?php
                                echo $row['course_id'];
                                ?>

                            </td>



                            <td>

                                <span class="course-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['course_name']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <span class="course-code">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['course_code']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <span class="date-text">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['created_at']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <div class="action-buttons">


                                    <a
                                        href="edit_course.php?id=<?php echo $row['course_id']; ?>"
                                        class="action-btn edit-btn"
                                    >
                                        Edit
                                    </a>


                                    <form
    method="POST"
    action="delete_course.php"
    style="display: inline;"
    onsubmit="return confirm('Are you sure you want to delete this course?');"
>
    <input
        type="hidden"
        name="id"
        value="<?php echo (int)$row['course_id']; ?>"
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
                                colspan="5"
                                class="empty"
                            >
                                No courses found.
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