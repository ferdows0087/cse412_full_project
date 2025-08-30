<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// Search & Filter
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where = [];
if ($search) {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $where[] = "(file_name LIKE '%$search_safe%' OR email LIKE '%$search_safe%' OR folder_name LIKE '%$search_safe%')";
}
if ($category) {
    $where[] = "folder_name = '" . mysqli_real_escape_string($conn, $category) . "'";
}

$sql = "SELECT Id, file_name, email, uploaded_at, img_dir, folder_name FROM uploads_files";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY uploaded_at ASC";
$query = mysqli_query($conn, $sql);

function highlightText($text, $word) {
    if (!$word) return htmlspecialchars($text);
    return preg_replace(
        "/(" . preg_quote($word, '/') . ")/i",
        '<span class="text-blue-600 font-bold">$1</span>',
        htmlspecialchars($text)
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard | Uploaded Files</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
  .table-container {
    max-height: 500px;
    overflow-y: auto;
  }
</style>
</head>
<body class="bg-gray-100 min-h-screen py-10 px-4 relative">

<div class="max-w-7xl mx-auto bg-white shadow-lg rounded-lg p-8">
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-gray-800">📂 Uploaded Files</h1>
    <div class="space-x-4">
      <a href="homepage.php" class="text-sm text-indigo-600 hover:underline">🏠 Homepage</a>
      <a href="logout.php" class="text-sm text-red-500 hover:underline">🚪 Logout</a>
    </div>
  </div>

  <!-- Search and Filter -->
  <form method="GET" class="mb-4 flex flex-wrap gap-2">
      <input type="text" name="search" placeholder="Search..." 
             value="<?= htmlspecialchars($search) ?>" 
             class="border px-2 py-1 rounded w-64">
      <select name="category" class="border px-2 py-1 rounded">
          <option value="">All</option>
          <option value="assignment" <?= $category=='assignment'?'selected':'' ?>>Assignment</option>
          <option value="image" <?= $category=='image'?'selected':'' ?>>Image</option>
          <option value="other" <?= $category=='other'?'selected':'' ?>>Other</option>
          <option value="default" <?= $category=='default'?'selected':'' ?>>Default</option>
      </select>
      <button type="submit" class="bg-indigo-500 text-white px-3 py-1 rounded">Filter</button>
  </form>

  <!-- টেবিল কন্টেইনার -->
  <div class="table-container border border-gray-200 rounded-md">
    <table class="w-full table-auto border-collapse">
      <thead class="bg-gray-100 text-gray-700 text-sm font-semibold sticky top-0 z-10">
        <tr>
          <th class="px-4 py-3 text-left">📄 File Name</th>
          <th class="px-4 py-3 text-left">📧 Email</th>
          <th class="px-4 py-3 text-left">📅 Uploaded At</th>
          <th class="px-4 py-3 text-left">📁 Folder Name</th>
          <th class="px-4 py-3 text-left">👁 Preview File</th>
          <th class="px-4 py-3 text-left">⬇ Download</th>
          <th class="px-4 py-3 text-left">✏️ Rename</th>
          <th class="px-4 py-3 text-left">🗑 Delete</th>
        </tr>
      </thead>
      <tbody class="text-sm text-gray-700 divide-y divide-gray-200">
        <?php if (mysqli_num_rows($query) > 0): ?>
          <?php while ($row = mysqli_fetch_assoc($query)): ?>
            <tr class="hover:bg-gray-50">
              <td class="px-4 py-3"><?= highlightText($row['file_name'], $search) ?></td>
              <td class="px-4 py-3"><?= highlightText($row['email'], $search) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars($row['uploaded_at']) ?></td>
              <td class="px-4 py-3"><?= highlightText($row['folder_name'], $search) ?></td>
              <td class="px-4 py-3">
                <?php
                  $file_ext = strtolower(pathinfo($row['img_dir'], PATHINFO_EXTENSION));
                  if (in_array($file_ext, ['jpg','jpeg','png','gif','pdf'])) {
                      echo '<a href="'.htmlspecialchars($row['img_dir']).'" target="_blank" class="text-purple-600 hover:underline">Preview</a>';
                  } else {
                      echo '<a href="'.htmlspecialchars($row['img_dir']).'" target="_blank" class="text-blue-600 hover:underline">Open File</a>';
                  }
                ?>
              </td>
              <td class="px-4 py-3">
                <a href="<?= htmlspecialchars($row['img_dir']) ?>" download class="text-green-600 hover:underline">Download</a>
              </td>
              <td class="px-4 py-3">
                <form method="POST" action="rename.php" class="flex space-x-2">
                  <input type="hidden" name="id" value="<?= $row['Id'] ?>">
                  <input type="hidden" name="type" value="file">
                  <input type="text" name="new_name" placeholder="New name" required class="border rounded px-2 py-1 w-32 text-sm">
                  <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm">Rename</button>
                </form>
              </td>
              <td class="px-4 py-3">
                <button onclick="openDeleteModal(<?= $row['Id'] ?>)" class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs">
                  Delete
                </button>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="text-center text-gray-500 py-6">No files uploaded yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center z-50">
  <div class="bg-white p-6 rounded-lg shadow-xl w-96">
    <h2 class="text-xl font-bold text-red-600 mb-4">⚠ Confirm Deletion</h2>
    <p class="text-gray-700 mb-6">Are you sure you want to delete this file?</p>
    <div class="flex justify-end space-x-3">
      <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
      <form id="deleteForm" method="POST" action="delete.php">
        <input type="hidden" name="id" id="deleteId">
        <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">Yes, Delete</button>
      </form>
    </div>
  </div>
</div>

<!-- Scroll To Top Button -->
<button id="scrollBtn" class="hidden fixed bottom-6 right-6 bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded shadow-lg">Scroll to Top</button>

<script>
function openDeleteModal(id) {
  document.getElementById('deleteId').value = id;
  document.getElementById('deleteModal').classList.remove('hidden');
}
function closeDeleteModal() {
  document.getElementById('deleteModal').classList.add('hidden');
}

// Scroll button logic for window scroll
const scrollBtn = document.getElementById('scrollBtn');
window.addEventListener('scroll', () => {
  if (window.scrollY > 200) {
    scrollBtn.classList.remove('hidden');
  } else {
    scrollBtn.classList.add('hidden');
  }
});

scrollBtn.addEventListener('click', () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
});
</script>
</body>
</html>
