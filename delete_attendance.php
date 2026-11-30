
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

include "includes/config.php";

// Only POST requests allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: attendance.php");
    exit();
}

// CSRF Token Validation
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['delete_error'] = "Invalid request. Security verification failed.";
    header("Location: attendance.php");
    exit();
}

// Validate Attendance ID
$id = $_POST['id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id <= 0) {
    $_SESSION['delete_error'] = "Invalid attendance record ID.";
    header("Location: attendance.php");
    exit();
}

$id = (int)$id;

// Delete Attendance using Prepared Statement
$query = "DELETE FROM attendance WHERE attendance_id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['delete_success'] = "Attendance deleted successfully!";
    } else {
        $_SESSION['delete_error'] = "Attendance record not found.";
    }

} else {
    $_SESSION['delete_error'] = "Unable to delete attendance. Please try again.";
}

mysqli_stmt_close($stmt);

header("Location: attendance.php");
exit();

?>
