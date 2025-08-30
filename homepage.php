<?php
session_start();
include("connect.php");

// Manually require PHPMailer classes from local folder
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];
$query = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");

if ($user = mysqli_fetch_assoc($query)) {
    $user_id = $user['Id'];
    $message = '';
    $showPopup = false; // flag to show popup
} else {
    header("Location: login.php");
    exit();
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $fileName = basename($_FILES['file']['name']);
    $selectedFolder = trim($_POST['folder_name']);
    $targetFolder = $selectedFolder !== "" ? $selectedFolder : "default";

    $targetDir = "uploads/" . $email . "/" . $targetFolder . "/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    $targetFile = $targetDir . $fileName;

    // Check file in database
    $checkQuery = $conn->prepare("SELECT file_name FROM uploads_files WHERE file_name = ? AND email = ? AND folder_name = ?");
    $checkQuery->bind_param("sss", $fileName, $email, $targetFolder);
    $checkQuery->execute();
    $checkResult = $checkQuery->get_result();

    if ($checkResult->num_rows > 0) {
        $message = '<div class="bg-yellow-100 text-yellow-700 p-3 rounded mb-4">⚠️ This file already exists in this folder.</div>';
    } else {
        if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
            $stmt = $conn->prepare("INSERT INTO uploads_files (file_name, email, uploaded_at, img_dir, folder_name) VALUES (?, ?, NOW(), ?, ?)");
            $stmt->bind_param("ssss", $fileName, $email, $targetFile, $targetFolder);
            if ($stmt->execute()) {

                // Send email using PHPMailer
                $mail = new PHPMailer(true);
                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'mdferdows4@gmail.com'; 
                    $mail->Password   = 'dqsuyorssogogpoh'; 
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
                    $mail->Port       = 465;

                    
                    $mail->setFrom('mdferdows4@gmail.com', 'File Upload System');
                    $mail->addAddress('2021-3-60-102@std.ewubd.edu', 'Ferdows Website');

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'File Upload Confirmation';
                    $mail->Body = "Hello <b>" . htmlspecialchars($user['firstName']) . "</b>,<br>Your file <b>" . htmlspecialchars($fileName) . "</b> has been uploaded successfully to folder <b>" . htmlspecialchars($targetFolder) . "</b>.";

                    $mail->send();

                    $message = '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">✅ File uploaded and email sent to <b>' . htmlspecialchars($email) . '</b></div>';
                    $showPopup = true;
                } catch (Exception $e) {
                    $message = '<div class="bg-yellow-100 text-yellow-700 p-3 rounded mb-4">⚠️ File uploaded but email could not be sent. Mailer Error: ' . $mail->ErrorInfo . '</div>';
                    $showPopup = true;
                }

            } else {
                $message = '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">❌ Failed to save to database.</div>';
            }
        } else {
            $message = '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">❌ File upload failed.</div>';
        }
    }
}

// Check new folder
if (!empty($_POST['new_folder'])) {
    $newFolder = trim($_POST['new_folder']);
    $checkFolder = $conn->prepare("SELECT * FROM folders WHERE folder_name = ? AND user_id = ?");
    $checkFolder->bind_param("si", $newFolder, $user_id);
    $checkFolder->execute();
    $checkFolderResult = $checkFolder->get_result();

    if ($checkFolderResult->num_rows === 0) {
        $insertFolder = $conn->prepare("INSERT INTO folders (folder_name, user_id) VALUES (?, ?)");
        $insertFolder->bind_param("si", $newFolder, $user_id);
        $insertFolder->execute();
    }
    $_POST['folder_name'] = $newFolder;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Homepage</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="text-center py-20 px-4">
    <p class="text-4xl font-bold">
        Hello <?= htmlspecialchars($user['firstName'].' '.$user['lastName']) ?> 🙂
    </p>

    <!-- Success or error message -->
    <div class="max-w-md mx-auto mt-6">
        <?= $message ?>
    </div>

    <!-- Email Popup -->
    <?php if ($showPopup): ?>
    <div id="emailPopup" class="fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg shadow-lg w-96 text-center">
            <h2 class="text-xl font-bold text-green-600">📧 Email notification sent</h2>
            <p class="mt-2 text-gray-700">Your file has been successfully submitted to:</p>
            <p class="font-semibold text-indigo-600"><?= htmlspecialchars($email) ?></p>
            <button onclick="document.getElementById('emailPopup').style.display='none'"
                class="mt-4 px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 focus:outline-none">
                OK
            </button>
        </div>
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.getElementById("emailPopup").style.display = "flex";
        });
    </script>
    <?php endif; ?>

    <!-- File Upload Form -->
    <div class="max-w-md mx-auto mt-6 bg-white p-6 rounded-lg shadow-md">
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Upload file</label>
            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
            <div class="space-y-1 text-center">
            <!-- Hidden file input -->
            <input id="file-upload" name="file" type="file" class="hidden" required>
            
            <!-- Custom label for file input -->
            <label for="file-upload" class="cursor-pointer flex flex-col items-center justify-center bg-white rounded-md font-medium text-indigo-600 hover:text-indigo-500 px-4 py-2">
                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                <path d="M28 8H20V32H28V8Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M20 32L16 36H32L28 32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="mt-2">Select file</span>
                <p class="text-xs text-gray-500 mt-1">PDF or TXT, max 5MB</p>
            </label>
        </div>
    </div>
        </div>
             <?php
                $folderOptions = "";
                $folderQuery = $conn->prepare("SELECT folder_name FROM folders WHERE user_id = ?");
                $folderQuery->bind_param("i", $user_id);
                $folderQuery->execute();
                $foldersResult = $folderQuery->get_result();
                while ($row = $foldersResult->fetch_assoc()) {
                    $folderName = htmlspecialchars($row['folder_name']);
                    $folderOptions .= "<option value=\"$folderName\">$folderName</option>";
                }
            ?>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Select folder</label>
                <select name="folder_name" class="w-full border border-gray-300 rounded-md p-2">
                    <option value="">Default</option>
                    <option value="Assignment">Assignment</option>
                    <option value="Image">Image</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="flex space-x-4">
                <button type="submit" class="flex-1 py-2 px-4 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                    Submit
                </button>
                <a href="dashboard.php" class="flex-1 py-2 px-4 bg-red-600 text-white rounded text-center hover:bg-red-700">
                    Dashboard
                </a>
            </div>
        </form>
    </div>

    <div class="mt-8">
        <a href="logout.php" class="text-red-600 hover:text-red-800 font-medium">Logout</a>
    </div>
</div>
</body>
</html>
