<?php

session_start();

// Admin Login Check
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

// Only POST request allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: subjects.php");
    exit();
}

// CSRF Token Verification
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Security verification failed.");
}

// Validate Subject ID
if (
    !isset($_POST['id']) ||
    !ctype_digit((string)$_POST['id']) ||
    (int)$_POST['id'] <= 0
) {
    header("Location: subjects.php");
    exit();
}

$id = (int)$_POST['id'];

// Delete Subject
$query = "DELETE FROM subjects WHERE subject_id = ?";
$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param($stmt, "i", $id);

try {

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header("Location: subjects.php");
    exit();

} catch (mysqli_sql_exception $e) {

    mysqli_stmt_close($stmt);

    if ((int)$e->getCode() === 1451) {
        $_SESSION['delete_error'] = "Cannot delete this subject because attendance records are linked to it.";
    } else {
        $_SESSION['delete_error'] = "Unable to delete subject. Please try again.";
    }

    header("Location: subjects.php");
    exit();
}

?>