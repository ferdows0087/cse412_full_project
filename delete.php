<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // ফাইল লোকেশন বের করা
    $result = mysqli_query($conn, "SELECT img_dir FROM uploads_files WHERE Id = $id");
    $fileData = mysqli_fetch_assoc($result);

    if ($fileData && file_exists($fileData['img_dir'])) {
        unlink($fileData['img_dir']); // সার্ভার থেকে ফাইল মুছে ফেলা
    }

    // ডাটাবেস থেকে রেকর্ড ডিলিট করা
    mysqli_query($conn, "DELETE FROM uploads_files WHERE Id = $id");
}

header("Location: dashboard.php");
exit();
?>
