<?php

session_start();

/* ADMIN SESSION CHECK */

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";


/* POST REQUEST CHECK */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: courses.php");
    exit();
}


/* CSRF TOKEN CHECK */

if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Security verification failed.");
}


/* COURSE ID VALIDATION */

if (
    !isset($_POST['id']) ||
    !ctype_digit((string)$_POST['id']) ||
    (int)$_POST['id'] <= 0
) {
    header("Location: courses.php");
    exit();
}

$id = (int)$_POST['id'];


/* DELETE COURSE */

$query = "DELETE FROM courses WHERE course_id = ?";

$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param($stmt, "i", $id);

try {

    mysqli_stmt_execute($stmt);

    header("Location: courses.php");
    exit();

} catch (mysqli_sql_exception $e) {

    if ((int)$e->getCode() === 1451) {

        $_SESSION['delete_error'] =
            "Cannot delete this course because students or subjects are linked to it.";

    } else {

        $_SESSION['delete_error'] =
            "Unable to delete course. Please try again.";

    }

    header("Location: courses.php");
    exit();

}

?>