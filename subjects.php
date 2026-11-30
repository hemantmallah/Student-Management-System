<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Delete error message
$delete_error = $_SESSION['delete_error'] ?? "";
unset($_SESSION['delete_error']);

// CSRF Security Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include "includes/config.php";


/* =========================
   FETCH SUBJECTS
========================= */

$query = "SELECT
            subjects.subject_id,
            subjects.subject_name,
            subjects.subject_code,
            courses.course_name
          FROM subjects
          LEFT JOIN courses
          ON subjects.course_id = courses.course_id
          ORDER BY subjects.subject_id ASC";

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

    <title>Subjects | Student Management System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =========================
           SUBJECTS PAGE
        ========================= */

        .subject-count {

            color: #64748b;

            font-size: 13px;

            margin-top: 5px;

        }


        .add-subject-btn {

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

            font-size: 14px;

            font-weight: 600;

            white-space: nowrap;

        }


        .add-subject-btn:hover {

            background: #1d4ed8;

        }


        .subject-name {

            font-weight: 600;

            color: #1e293b;

        }


        .subject-code {

            display: inline-block;

            padding: 5px 9px;

            border-radius: 6px;

            background: #f3e8ff;

            color: #7e22ce;

            font-size: 12px;

            font-weight: 700;

        }


        .course-badge {

            display: inline-block;

            padding: 5px 9px;

            border-radius: 20px;

            background: #eff6ff;

            color: #2563eb;

            font-size: 12px;

            font-weight: 600;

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


            <a href="subjects.php" class="active">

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
                    Subjects
                </h1>

                <p>
                    Manage subjects assigned to different courses.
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
             SUBJECT LIST
        ========================== -->

        <div class="panel">


            <div class="panel-header">


                <div>

                    <h2>
                        Subject List
                    </h2>

                    <?php if ($delete_error != "") { ?>
    <div class="alert alert-error">
        ⚠️ <?php echo htmlspecialchars($delete_error); ?>
    </div>
<?php } ?>

                    <p class="subject-count">
                        All registered subjects
                    </p>

                </div>


                <a
                    href="add_subject.php"
                    class="add-subject-btn"
                >
                    + Add Subject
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
                                Subject Name
                            </th>

                            <th>
                                Subject Code
                            </th>

                            <th>
                                Course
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
                                echo $row['subject_id'];
                                ?>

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

                                <span class="subject-code">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['subject_code']
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <span class="course-badge">

                                    <?php

                                    echo htmlspecialchars(
                                        $row['course_name']
                                        ?? 'Not Assigned'
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                <div class="action-buttons">


                                    <a
                                        href="edit_subject.php?id=<?php echo $row['subject_id']; ?>"
                                        class="action-btn edit-btn"
                                    >
                                        Edit
                                    </a>


                                   <form
    method="POST"
    action="delete_subject.php"
    style="display:inline;"
    onsubmit="return confirm('Are you sure you want to delete this subject?');"
>
    <input
        type="hidden"
        name="id"
        value="<?php echo (int)$row['subject_id']; ?>"
    >

    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
    >

    <button type="submit" class="action-btn delete-btn">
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
                                No subjects found.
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