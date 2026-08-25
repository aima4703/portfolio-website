<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user_id'])) {
header("Location: https://stu163532.webhosting.arden.ac.uk/COM6011/login.php");
exit();
}
$userId = $_SESSION['user_id'];
// Database Connection
require_once 'db_connect.php';
$uploadDir = "images/";
if (!is_dir($uploadDir)) {
mkdir($uploadDir, 0777, true);
}
$editBlog = null;
if (isset($_GET['edit'])) {
$editID = (int)$_GET['edit'];
$result = $conn->query("SELECT b.*, m.FilePath AS ImageURL
FROM Blogs b
LEFT JOIN Media m ON b.MediaID = m.MediaID
WHERE b.BlogID = $editID AND b.UserID = $userId");
if ($result && $result->num_rows > 0) {
$editBlog = $result->fetch_assoc();
}
}
if (isset($_GET['delete'])) {
$deleteID = (int)$_GET['delete'];
// First get media ID to delete file if needed
$result = $conn->query("SELECT MediaID FROM Blogs WHERE BlogID = $deleteID AND UserID = $userId");
if ($result && $result->num_rows > 0) {
$row = $result->fetch_assoc();
$mediaID = $row['MediaID'];
$conn->query("DELETE FROM Blogs WHERE BlogID = $deleteID AND UserID = $userId");
if ($mediaID) {
$media = $conn->query("SELECT FilePath FROM Media WHERE MediaID = $mediaID AND UserID = $userId")->fetch_assoc();
if ($media && file_exists($media['FilePath'])) {
unlink($media['FilePath']);
}
$conn->query("DELETE FROM Media WHERE MediaID = $mediaID AND UserID = $userId");
}
$_SESSION['message'] = "Blog deleted successfully!";
}
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
// Sanitize inputs
$title = $conn->real_escape_string($_POST['title']);
$content = $conn->real_escape_string($_POST['content']);
$mediaID = null;
// Handle Image Upload
if (!empty($_FILES['image']['name'])) {
$fileName = time() . "_" . basename($_FILES['image']['name']);
$targetFile = $uploadDir . $fileName;
if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
// Insert or update media record
if (isset($_POST['edit_id'])) {
// Check if existing media exists
$existing = $conn->query("SELECT MediaID FROM Blogs WHERE BlogID = " . (int)$_POST['edit_id'] . " AND UserID = $userId")->fetch_assoc();
$mediaID = $existing['MediaID'] ?? null;
if ($mediaID) {
// Update existing media
$oldMedia = $conn->query("SELECT FilePath FROM Media WHERE MediaID = $mediaID AND UserID = $userId")->fetch_assoc();
if ($oldMedia && file_exists($oldMedia['FilePath'])) {
unlink($oldMedia['FilePath']);
}
$conn->query("UPDATE Media SET FileName='$fileName', FilePath='$targetFile' WHERE MediaID = $mediaID AND UserID = $userId");
} else {
// Create new media
$conn->query("INSERT INTO Media (FileName, FilePath, MediaType, UserID) VALUES ('$fileName', '$targetFile', 'image', $userId)");
$mediaID = $conn->insert_id;
}
} else {
$conn->query("INSERT INTO Media (FileName, FilePath, MediaType, UserID) VALUES ('$fileName', '$targetFile', 'image', $userId)");
$mediaID = $conn->insert_id;
}
}
} elseif (isset($_POST['edit_id'])) {
$existing = $conn->query("SELECT MediaID FROM Blogs WHERE BlogID = " . (int)$_POST['edit_id'] . " AND UserID = $userId")->fetch_assoc();
$mediaID = $existing['MediaID'] ?? null;
}
if (isset($_POST['add_blog'])) {
$stmt = $conn->prepare("INSERT INTO Blogs (Title, Content, MediaID, UserID) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssii", $title, $content, $mediaID, $userId);
} else {
$stmt = $conn->prepare("UPDATE Blogs SET Title=?, Content=?, MediaID=? WHERE BlogID=? AND UserID=?");
$stmt->bind_param("ssiii", $title, $content, $mediaID, $_POST['edit_id'], $userId);
}
if ($stmt->execute()) {
$_SESSION['message'] = "Blog " . (isset($_POST['add_blog']) ? "added" : "updated") . " successfully!";
} else {
$_SESSION['message'] = "Error: " . $stmt->error;
}
$stmt->close();
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
$blogs = $conn->query("SELECT b.BlogID, b.Title, b.Content, b.CreatedAt,
m.FilePath AS ImageURL, u.Username
FROM Blogs b
JOIN Users u ON b.UserID = u.UserID
LEFT JOIN Media m ON b.MediaID = m.MediaID
WHERE b.UserID = $userId
ORDER BY b.CreatedAt DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Management</title>
<style>
:root {
--primary: #5a67d8;
--primary-light: #e0e7ff;
--primary-dark: #434190;
--secondary: #64748b;
--secondary-light: #f1f5f9;
--success: #10b981;
--success-light: #d1fae5;
--info: #0ea5e9;
--info-light: #e0f2fe;
--warning: #f59e0b;
--warning-light: #fef3c7;
--danger: #ef4444;
--danger-light: #fee2e2;
--light: #f8fafc;
--dark: #1e293b;
--white: #ffffff;
--gray: #94a3b8;
--gray-light: #e2e8f0;
--sidebar-width: 280px;
--border-radius: 12px;
--border-radius-sm: 8px;
--box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
--box-shadow-lg: 0 10px 30px rgba(0, 0, 0, 0.12);
--transition: all 0.25s ease;
--transition-slow: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}
[data-theme="dark"] {
--primary: #818cf8;
--primary-light: #4f46e5;
--primary-dark: #6366f1;
--secondary: #94a3b8;
--secondary-light: #1e293b;
--light: #0f172a;
--dark: #f8fafc;
--white: #1e293b;
--gray: #64748b;
--gray-light: #334155;
--accent: #a78bfa;
}
* {
margin: 0;
padding: 0;
box-sizing: border-box;
}
body {
font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
background-color: var(--light);
color: var(--dark);
line-height: 1.6;
-webkit-font-smoothing: antialiased;
transition: var(--transition);
}
.admin-container {
display: flex;
min-height: 100vh;
position: relative;
}
/* Sidebar */
.sidebar {
width: var(--sidebar-width);
background: linear-gradient(135deg, var(--primary-dark), var(--primary));
box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
position: fixed;
height: 100%;
z-index: 100;
padding: 20px 0;
transition: var(--transition-slow);
transform: translateX(0);
color: white;
}
[data-theme="dark"] .sidebar {
background: linear-gradient(135deg, var(--primary-dark), var(--primary));
}
.sidebar-header {
padding: 0 25px 25px;
margin-bottom: 15px;
border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}
.sidebar-header h2 {
font-size: 1.5rem;
color: var(--white);
margin-bottom: 5px;
font-weight: 600;
}
.sidebar-header p {
font-size: 0.85rem;
color: rgba(255, 255, 255, 0.7);
font-weight: 400;
}
.sidebar-menu {
padding: 0 20px;
}
.sidebar-menu ul {
list-style: none;
}
.sidebar-menu li {
margin-bottom: 8px;
}
.sidebar-menu li a {
display: flex;
align-items: center;
padding: 12px 20px;
color: rgba(255, 255, 255, 0.9);
text-decoration: none;
border-radius: var(--border-radius-sm);
transition: var(--transition);
font-size: 0.95rem;
font-weight: 500;
}
.sidebar-menu li a:hover,
.sidebar-menu li a.active {
background-color: rgba(255, 255, 255, 0.1);
color: var(--white);
transform: translateX(5px);
}
.sidebar-menu li a span {
width: 24px;
height: 24px;
display: flex;
align-items: center;
justify-content: center;
margin-right: 12px;
font-size: 1.1rem;
}
.divider {
border: none;
height: 1px;
background-color: rgba(255, 255, 255, 0.1);
margin: 20px 0;
}
/* Main Content */
.main-content {
flex: 1;
margin-left: var(--sidebar-width);
transition: var(--transition-slow);
padding: 30px;
background-color: var(--light);
}
/* Top Nav */
.top-nav {
background-color: var(--white);
padding: 15px 30px;
display: flex;
justify-content: space-between;
align-items: center;
border-radius: var(--border-radius);
box-shadow: var(--box-shadow);
margin-bottom: 30px;
position: sticky;
top: 0;
z-index: 90;
}
.menu-toggle {
display: flex;
align-items: center;
gap: 10px;
cursor: pointer;
}
.theme-toggle {
background: none;
border: none;
color: var(--dark);
cursor: pointer;
font-size: 1.4rem;
transition: var(--transition);
width: 40px;
height: 40px;
display: flex;
align-items: center;
justify-content: center;
border-radius: 50%;
padding: 0;
}
.theme-toggle:hover {
background-color: var(--secondary-light);
transform: rotate(30deg);
}
.user-info {
display: flex;
align-items: center;
position: relative;
}
.user-info .avatar {
width: 42px;
height: 42px;
border-radius: 50%;
margin-right: 12px;
background-color: var(--primary);
color: var(--white);
display: flex;
align-items: center;
justify-content: center;
font-weight: bold;
text-transform: uppercase;
overflow: hidden;
border: 2px solid var(--primary-light);
transition: var(--transition);
}
.user-info:hover .avatar {
transform: scale(1.1);
}
.user-name {
font-weight: 500;
cursor: pointer;
transition: var(--transition);
}
.user-dropdown {
position: relative;
display: inline-block;
}
.dropdown-menu {
display: none;
position: absolute;
right: 0;
top: calc(100% + 10px);
background-color: var(--white);
min-width: 180px;
box-shadow: var(--box-shadow-lg);
border-radius: var(--border-radius-sm);
z-index: 110;
padding: 10px 0;
opacity: 0;
transform: translateY(-10px);
transition: var(--transition);
}
.dropdown-menu.show {
display: block;
opacity: 1;
transform: translateY(0);
}
.dropdown-menu a {
color: var(--dark);
padding: 10px 20px;
text-decoration: none;
display: block;
font-size: 0.9rem;
transition: var(--transition);
}
.dropdown-menu a:hover {
background-color: var(--primary-light);
color: var(--primary);
padding-left: 25px;
}
.dropdown-arrow {
font-size: 0.7rem;
margin-left: 8px;
transition: var(--transition);
}
.user-dropdown:hover .dropdown-arrow {
transform: rotate(180deg);
}
.btn {
margin-right: 20px;
background: var(--primary);
color: white;
padding: 10px 20px;
border-radius: var(--border-radius-sm);
text-decoration: none;
font-size: 0.9rem;
font-weight: 500;
transition: var(--transition);
box-shadow: 0 4px 12px rgba(90, 103, 216, 0.25);
border: none;
cursor: pointer;
display: inline-flex;
align-items: center;
}
.btn span {
margin-right: 8px;
}
.btn:hover {
background: var(--primary-dark);
transform: translateY(-2px);
box-shadow: 0 6px 16px rgba(90, 103, 216, 0.3);
}
.btn-success {
background-color: var(--success);
}
.btn-success:hover {
background-color: #0d9c6e;
}
.btn-secondary {
background-color: var(--secondary);
}
.btn-secondary:hover {
background-color: #556270;
}
.btn-warning {
background-color: var(--warning);
color: var(--dark);
}
.btn-warning:hover {
background-color: #e08d0b;
}
.btn-danger {
background-color: var(--danger);
}
.btn-danger:hover {
background-color: #dc3030;
}
/* Dashboard Content */
.dashboard-header {
margin-bottom: 30px;
}
.dashboard-title {
font-size: 2.2rem;
color: var(--dark);
margin-bottom: 8px;
font-weight: 700;
position: relative;
display: inline-block;
}
.dashboard-title::after {
content: '';
position: absolute;
bottom: -5px;
left: 0;
width: 60px;
height: 4px;
background: var(--primary);
border-radius: 2px;
}
/* Card Styles */
.card {
background-color: var(--white);
border-radius: var(--border-radius);
padding: 25px;
box-shadow: var(--box-shadow);
margin-bottom: 30px;
border: 1px solid var(--gray-light);
}
.card-title {
font-size: 1.4rem;
color: var(--dark);
font-weight: 600;
margin-bottom: 25px;
position: relative;
padding-bottom: 8px;
}
.card-title::after {
content: '';
position: absolute;
bottom: 0;
left: 0;
width: 40px;
height: 3px;
background: var(--primary);
border-radius: 3px;
}
/* Form Styles */
.form-group {
margin-bottom: 20px;
}
.form-group label {
display: block;
margin-bottom: 8px;
font-weight: 500;
color: var(--dark);
}
.form-control {
width: 100%;
padding: 12px 15px;
border: 1px solid var(--gray-light);
border-radius: var(--border-radius-sm);
font-size: 1rem;
transition: var(--transition);
}
.form-control:disabled {
background-color: var(--light);
cursor: not-allowed;
}
.form-control:focus {
border-color: var(--primary);
outline: none;
box-shadow: 0 0 0 3px var(--primary-light);
}
textarea.form-control {
min-height: 120px;
resize: vertical;
}
.help-text {
font-size: 0.85rem;
color: var(--gray);
margin-top: 5px;
}
/* Alert Messages */
.alert {
padding: 15px;
margin-bottom: 20px;
border-radius: var(--border-radius-sm);
border-left: 4px solid;
background-color: var(--light);
}
.alert-success {
border-left-color: var(--success);
color: var(--success);
}
.alert-danger {
border-left-color: var(--danger);
color: var(--danger);
}
/* Table Styles */
.table-responsive {
overflow-x: auto;
border-radius: var(--border-radius);
box-shadow: var(--box-shadow);
border: 1px solid var(--gray-light);
}
.table {
width: 100%;
border-collapse: collapse;
background-color: var(--white);
}
.table th, .table td {
padding: 15px;
text-align: left;
border-bottom: 1px solid var(--gray-light);
}
.table th {
color: var(--gray);
font-weight: 600;
font-size: 0.85rem;
text-transform: uppercase;
letter-spacing: 0.5px;
background-color: var(--light);
}
.table tr:last-child td {
border-bottom: none;
}
.table tr:hover {
background-color: rgba(0, 0, 0, 0.02);
}
/* Action Buttons */
.action-buttons {
display: flex;
gap: 10px;
}
/* Image Preview */
.image-preview-container {
margin-top: 10px;
}
.image-preview {
max-width: 200px;
max-height: 200px;
margin-top: 10px;
border: 1px solid var(--gray-light);
border-radius: var(--border-radius-sm);
object-fit: cover;
}
.current-image-label {
font-size: 0.9rem;
color: var(--gray);
margin-bottom: 5px;
display: block;
}
/* Empty State */
.empty-state {
padding: 40px 20px;
text-align: center;
color: var(--gray);
}
.empty-state span {
font-size: 2.5rem;
margin-bottom: 15px;
color: var(--secondary-light);
display: block;
}
.empty-state p {
font-size: 1rem;
}
/* Responsive */
@media (max-width: 1200px) {
.sidebar {
transform: translateX(-100%);
}
.sidebar.active {
transform: translateX(0);
}
.main-content {
margin-left: 0;
}
.menu-toggle {
display: block;
}
}
@media (max-width: 992px) {
.main-content {
padding: 20px;
}
.action-buttons {
flex-direction: column;
gap: 8px;
}
}
@media (max-width: 768px) {
.top-nav {
flex-direction: column;
align-items: flex-start;
padding: 15px;
}
.btn {
margin-bottom: 15px;
margin-right: 0;
width: 100%;
justify-content: center;
}
.user-info {
width: 100%;
justify-content: flex-end;
}
.table th, .table td {
padding: 10px;
font-size: 0.9rem;
}
}
@media (max-width: 576px) {
.form-control {
padding: 10px;
}
.image-preview {
max-width: 150px;
}
}
/* Animations */
@keyframes fadeIn {
from { opacity: 0; transform: translateY(10px); }
to { opacity: 1; transform: translateY(0); }
}
.card {
animation: fadeIn 0.6s ease forwards;
}
/* Custom Scrollbar */
::-webkit-scrollbar {
width: 8px;
height: 8px;
}
::-webkit-scrollbar-track {
background: var(--gray-light);
border-radius: 10px;
}
::-webkit-scrollbar-thumb {
background: var(--primary);
border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
background: var(--primary-dark);
}
</style>
</head>
<body>
<div class="admin-container">
<!-- Sidebar -->
<div class="sidebar">
<div class="sidebar-header">
<h2>Admin Panel</h2>
<p>Blog Management</p>
</div>
<div class="sidebar-menu">
<ul>
<li><a href="admin.php"><span>📊</span> Dashboard</a></li>
<li><a href="user_registration.php"><span>👥</span> Users</a></li>
<li><a href="profile_crud.php"><span>👤</span> Profile</a></li>
<li><a href="projects_crud.php"><span>📂</span> Projects</a></li>
<li><a href="blogs_crud.php" class="active"><span>📝</span> Blog Posts</a></li>
<li><a href="experience_crud.php"><span>💼</span> Experience</a></li>
<li><a href="education_crud.php"><span>🎓</span> Education</a></li>
<li><a href="skills_crud.php"><span>💡</span> Skills</a></li>
<li><a href="certifications_crud.php"><span>🏅</span> Certifications</a></li>
</ul>
<div class="divider"></div>
<ul>
<li>
<a href="view_portfolio.php?user_id=<?php echo htmlspecialchars($userId); ?>"
target="_blank">
<span>🌐</span> View Portfolio
</a>
</li>
</ul>
</div>
</div>
<!-- Main Content -->
<div class="main-content">
<!-- Top Nav -->
<div class="top-nav">
<div class="menu-toggle">
<button class="theme-toggle" id="themeToggle">🌓</button>
</div>
<div class="user-info">
<div class="avatar"><?php echo substr($_SESSION['username'] ?? 'A', 0, 1); ?></div>
<div class="user-dropdown">
<span class="user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?> <i class="dropdown-arrow">▼</i></span>
<div class="dropdown-menu">
<a href="profile_crud.php"><span>✏️</span> Edit Profile</a>
<a href="logout.php"><span>🚪</span> Logout</a>
</div>
</div>
</div>
</div>
<!-- Blog Form -->
<div class="card">
<h3 class="card-title"><?= isset($editBlog) ? '📝 Edit Blog Post' : '📝 Add New Blog Post' ?></h3>
<?php if (isset($_SESSION['message'])): ?>
<div class="alert <?= strpos($_SESSION['message'], 'Error') !== false ? 'alert-danger' : 'alert-success' ?>">
<?= $_SESSION['message']; unset($_SESSION['message']); ?>
</div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data" id="blogForm">
<input type="hidden" name="edit_id" value="<?= $editBlog['BlogID'] ?? '' ?>">
<div class="form-group">
<label for="title">📌 Title</label>
<input type="text" name="title" id="title" class="form-control"
value="<?= htmlspecialchars($editBlog['Title'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="content">📝 Content</label>
<textarea name="content" id="content" class="form-control" required><?= htmlspecialchars($editBlog['Content'] ?? '') ?></textarea>
</div>
<div class="form-group">
<label for="image">🖼️ Featured Image (Optional)</label>
<input type="file" name="image" id="image" class="form-control" accept="image/*">
<div class="image-preview-container">
<?php if (isset($editBlog['ImageURL']) && !empty($editBlog['ImageURL'])): ?>
<span class="current-image-label">Current Image:</span>
<img src="<?= $editBlog['ImageURL'] ?>" class="image-preview" id="currentImage">
<?php endif; ?>
<img id="imagePreview" class="image-preview" style="display: none;">
</div>
</div>
<div class="form-group">
<button type="submit" name="<?= isset($editBlog) ? 'update_blog' : 'add_blog' ?>" class="btn btn-success">
<span><?= isset($editBlog) ? '💾' : '➕' ?></span> <?= isset($editBlog) ? 'Update Blog Post' : 'Publish Blog Post' ?>
</button>
<?php if (isset($editBlog)): ?>
<a href="blogs_crud.php" class="btn btn-secondary"><span>❌</span> Cancel</a>
<?php endif; ?>
</div>
</form>
</div>
<!-- Blogs Table -->
<div class="card">
<h3 class="card-title">📚 All Blog Posts</h3>
<div class="table-responsive">
<?php if ($blogs->num_rows > 0): ?>
<table class="table">
<thead>
<tr>
<th>ID</th>
<th>Image</th>
<th>Title</th>
<th>Content Preview</th>
<th>Date</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php while ($row = $blogs->fetch_assoc()): ?>
<tr>
<td><?= $row['BlogID'] ?></td>
<td><?= ($row['ImageURL']) ? "<img src='{$row['ImageURL']}' class='image-preview'>" : "No Image" ?></td>
<td><?= htmlspecialchars($row['Title']) ?></td>
<td><?= htmlspecialchars(substr($row['Content'], 0, 50)) . (strlen($row['Content']) > 50 ? '...' : '') ?></td>
<td><?= date('M j, Y', strtotime($row['CreatedAt'])) ?></td>
<td class="action-buttons">
<a href="?edit=<?= $row['BlogID'] ?>" class="btn btn-warning"><span>✏️</span> Edit</a>
<a href="?delete=<?= $row['BlogID'] ?>" class="btn btn-danger" onclick="return confirmDelete()"><span>🗑️</span> Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<div class="empty-state">
<span>📝</span>
<p>No blog posts found. Add your first blog post!</p>
</div>
<?php endif; ?>
</div>
</div>
</div>
</div>
<script>
// Image Preview Functionality
document.getElementById('image').addEventListener('change', function(e) {
const file = e.target.files[0];
const preview = document.getElementById('imagePreview');
const currentImage = document.getElementById('currentImage');
if (file) {
const reader = new FileReader();
reader.onload = function(event) {
preview.src = event.target.result;
preview.style.display = 'block';
if (currentImage) {
currentImage.style.display = 'none';
}
}
reader.readAsDataURL(file);
} else {
preview.style.display = 'none';
if (currentImage) {
currentImage.style.display = 'block';
}
}
});
// Form Validation and Confirmation
document.getElementById('blogForm').addEventListener('submit', function(e) {
// First validate the form
const title = document.getElementById('title').value.trim();
const content = document.getElementById('content').value.trim();
// Validate required fields
if (!title) {
alert('Please enter a title');
e.preventDefault();
return false;
}
if (!content) {
alert('Please enter content');
e.preventDefault();
return false;
}
// Then show appropriate confirmation message
const isEdit = <?= isset($editBlog) ? 'true' : 'false' ?>;
let confirmationMessage;
if (isEdit) {
confirmationMessage = `Are you sure you want to update the blog post "${title}"?\n\nThis will overwrite the existing blog post.`;
} else {
confirmationMessage = `Are you sure you want to publish the new blog post "${title}"?\n\nThis will create a new blog post.`;
}
if (!confirm(confirmationMessage)) {
e.preventDefault();
return false;
}
return true;
});
function confirmDelete() {
const confirmationMessage = `⚠️ WARNING: Are you sure you want to delete this blog post?\n\nThis action will:\n- Permanently delete the blog post\n- Remove any associated image\n\nThis cannot be undone!`;
if (confirm(confirmationMessage)) {
alert(`🗑️ Deleting blog post...`);
return true;
} else {
alert(`✅ Blog post was NOT deleted.`);
return false;
}
}
const themeToggle = document.getElementById('themeToggle');
const body = document.body;
const currentTheme = localStorage.getItem('theme') || 'light';
if (currentTheme === 'dark') {
body.setAttribute('data-theme', 'dark');
themeToggle.textContent = '🌞';
}
themeToggle.addEventListener('click', () => {
if (body.getAttribute('data-theme') === 'dark') {
body.removeAttribute('data-theme');
localStorage.setItem('theme', 'light');
themeToggle.textContent = '🌓';
} else {
body.setAttribute('data-theme', 'dark');
localStorage.setItem('theme', 'dark');
themeToggle.textContent = '🌞';
}
});
document.querySelector('.user-dropdown').addEventListener('click', function(e) {
e.stopPropagation();
const menu = this.querySelector('.dropdown-menu');
menu.classList.toggle('show');
});
document.addEventListener('click', function() {
document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
menu.classList.remove('show');
});
});
const alert = document.querySelector('.alert');
if (alert) {
setTimeout(() => {
alert.style.transition = 'opacity 1s';
alert.style.opacity = '0';
setTimeout(() => alert.remove(), 1000);
}, 5000);
}
</script>
</body>
</html>
<?php
$conn->close();
?>
