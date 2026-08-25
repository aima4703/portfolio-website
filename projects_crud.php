<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user_id'])) {
header("Location: https://stu163532.webhosting.arden.ac.uk/COM6011/login.php"); exit();
}
$userId = $_SESSION['user_id'];
// Database Connection
require_once 'db_connect.php';
$uploadDir = "images/";
if (!is_dir($uploadDir)) {
mkdir($uploadDir, 0777, true);
}
$categories = $conn->query("SELECT CategoryID, CategoryName FROM Categories");
$editProject = null;
if (isset($_GET['edit'])) {
$editID = (int)$_GET['edit'];
$result = $conn->query("SELECT p.*, m.FilePath AS ImageURL
FROM Projects p
LEFT JOIN Media m ON p.MediaID = m.MediaID
WHERE p.ProjectID = $editID AND p.UserID = $userId");
if ($result && $result->num_rows > 0) {
$editProject = $result->fetch_assoc();
// Get category for the project being edited
$catResult = $conn->query("SELECT CategoryID FROM ProjectCategories WHERE ProjectID = $editID");
if ($catResult && $catResult->num_rows > 0) {
$editProject['CategoryID'] = $catResult->fetch_assoc()['CategoryID'];
}
}
}
if (isset($_GET['delete'])) {
$deleteID = (int)$_GET['delete'];
// First get media ID to delete file if needed
$result = $conn->query("SELECT MediaID FROM Projects WHERE ProjectID = $deleteID AND UserID = $userId");
if ($result && $result->num_rows > 0) {
$row = $result->fetch_assoc();
$mediaID = $row['MediaID'];
$conn->query("DELETE FROM Projects WHERE ProjectID = $deleteID AND UserID = $userId");
$conn->query("DELETE FROM ProjectCategories WHERE ProjectID = $deleteID");
if ($mediaID) {
$media = $conn->query("SELECT FilePath FROM Media WHERE MediaID = $mediaID AND UserID = $userId")->fetch_assoc();
if ($media && file_exists($media['FilePath'])) {
unlink($media['FilePath']);
}
$conn->query("DELETE FROM Media WHERE MediaID = $mediaID AND UserID = $userId");
}
$_SESSION['message'] = "Project deleted successfully!";
}
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
// Sanitize inputs
$projectName = $conn->real_escape_string($_POST['project_name']);
$description = $conn->real_escape_string($_POST['description']);
$startDate = $conn->real_escape_string($_POST['start_date']);
$endDate = $conn->real_escape_string($_POST['end_date']);
$categoryID = (int)$_POST['category_id'];
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
if ($rating < 0) $rating = 0;
if ($rating > 5) $rating = 5;
$mediaID = null;
if (!empty($_FILES['image']['name'])) {
$fileName = time() . "_" . basename($_FILES['image']['name']);
$targetFile = $uploadDir . $fileName;
if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
$stmt = $conn->prepare("INSERT INTO Media (FileName, FilePath, MediaType, UserID) VALUES (?, ?, 'image', ?)");
$stmt->bind_param("ssi", $fileName, $targetFile, $userId);
$stmt->execute();
$mediaID = $stmt->insert_id;
$stmt->close();
if (isset($_POST['edit_id'])) {
$oldMedia = $conn->query("SELECT MediaID FROM Projects WHERE ProjectID = " . (int)$_POST['edit_id'] . " AND UserID = $userId")->fetch_assoc();
if ($oldMedia && $oldMedia['MediaID']) {
$oldImage = $conn->query("SELECT FilePath FROM Media WHERE MediaID = " . $oldMedia['MediaID'] . " AND UserID = $userId")->fetch_assoc();
if ($oldImage && $oldImage['FilePath'] && file_exists($oldImage['FilePath'])) {
unlink($oldImage['FilePath']);
}
$conn->query("DELETE FROM Media WHERE MediaID = " . $oldMedia['MediaID'] . " AND UserID = $userId");
}
}
}
} elseif (isset($_POST['edit_id'])) {
// Keep existing media if not uploading new one
$existing = $conn->query("SELECT MediaID FROM Projects WHERE ProjectID = " . (int)$_POST['edit_id'] . " AND UserID = $userId")->fetch_assoc();
$mediaID = $existing['MediaID'] ?? null;
}
if (isset($_POST['add_project'])) {
// Insert Project
$stmt = $conn->prepare("INSERT INTO Projects (ProjectName, Description, StartDate, EndDate, MediaID, UserID, Rating) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssiii", $projectName, $description, $startDate, $endDate, $mediaID, $userId, $rating);
if ($stmt->execute()) {
$projectID = $stmt->insert_id;
$stmt2 = $conn->prepare("INSERT INTO ProjectCategories (ProjectID, CategoryID) VALUES (?, ?)");
$stmt2->bind_param("ii", $projectID, $categoryID);
$stmt2->execute();
$stmt2->close();
$_SESSION['message'] = "Project added successfully!";
} else {
$_SESSION['message'] = "Error: " . $stmt->error;
}
} else {
$stmt = $conn->prepare("UPDATE Projects SET ProjectName=?, Description=?, StartDate=?, EndDate=?, MediaID=?, Rating=? WHERE ProjectID=? AND UserID=?");
$stmt->bind_param("ssssiiii", $projectName, $description, $startDate, $endDate, $mediaID, $rating, $_POST['edit_id'], $userId);
if ($stmt->execute()) {
$stmt2 = $conn->prepare("UPDATE ProjectCategories SET CategoryID=? WHERE ProjectID=?");
$stmt2->bind_param("ii", $categoryID, $_POST['edit_id']);
$stmt2->execute();
$stmt2->close();
$_SESSION['message'] = "Project updated successfully!";
} else {
$_SESSION['message'] = "Error: " . $stmt->error;
}
}
$stmt->close();
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
$projects = $conn->query("SELECT p.ProjectID, p.ProjectName, p.Description, p.StartDate, p.EndDate, p.Rating,
m.FilePath AS ImageURL, u.Username, c.CategoryName
FROM Projects p
JOIN Users u ON p.UserID = u.UserID
JOIN ProjectCategories pc ON p.ProjectID = pc.ProjectID
JOIN Categories c ON pc.CategoryID = c.CategoryID
LEFT JOIN Media m ON p.MediaID = m.MediaID
WHERE p.UserID = $userId");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Project Management</title>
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
overflow-x: hidden;
width: 100%;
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
.admin-container {
max-width: 100vw;
overflow: hidden;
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
.card {
width: 100%;
box-sizing: border-box;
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
width: 100%;
overflow-x: auto;
-webkit-overflow-scrolling: touch;
-ms-overflow-style: -ms-autohiding-scrollbar;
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
/* Star Rating */
.rating-stars {
color: var(--warning);
font-size: 1.2rem;
white-space: nowrap;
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
/* Adjust sidebar and main content for smaller screens */
@media (max-width: 1200px) {
.sidebar {
width: 250px;
}
.main-content {
margin-left: 250px;
}
}
@media (max-width: 992px) {
.sidebar {
width: 220px;
}
.main-content {
margin-left: 220px;
padding: 15px;
}
}
@media (max-width: 768px) {
.sidebar {
width: 200px;
}
.main-content {
margin-left: 200px;
padding: 10px;
}
.table th, .table td {
padding: 8px;
font-size: 0.8rem;
}
}
/* Prevent images from causing overflow */
.image-preview {
max-width: 100%;
height: auto;
}
/* Ensure form elements don't overflow */
.form-control {
max-width: 100%;
box-sizing: border-box;
}
@media (max-width: 576px) {
.form-control {
padding: 10px;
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
<p>Project Management</p>
</div>
<div class="sidebar-menu">
<ul>
<li><a href="admin.php"><span>📊</span> Dashboard</a></li>
<li><a href="user_registration.php"><span>👥</span> Users</a></li>
<li><a href="profile_crud.php"><span>👤</span> Profile</a></li>
<li><a href="projects_crud.php" class="active"><span>📂</span> Projects</a></li>
<li><a href="blogs_crud.php"><span>📝</span> Blog Posts</a></li>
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
<div class="card">
<h3 class="card-title"><?= isset($editProject) ? '📂 Edit Project' : '📂 Add New Project' ?></h3>
<?php if (isset($_SESSION['message'])): ?>
<div class="alert <?= strpos($_SESSION['message'], 'Error') !== false ? 'alert-danger' : 'alert-success' ?>">
<?= $_SESSION['message']; unset($_SESSION['message']); ?>
</div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data" id="projectForm">
<input type="hidden" name="edit_id" value="<?= $editProject['ProjectID'] ?? '' ?>">
<div class="form-group">
<label for="project_name">📛 Project Name</label>
<input type="text" name="project_name" id="project_name" class="form-control"
value="<?= htmlspecialchars($editProject['ProjectName'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="description">📝 Description</label>
<textarea name="description" id="description" class="form-control" required><?= htmlspecialchars($editProject['Description'] ?? '') ?></textarea>
</div>
<div class="form-group">
<label for="start_date">📅 Start Date</label>
<input type="date" name="start_date" id="start_date" class="form-control"
value="<?= $editProject['StartDate'] ?? '' ?>" required>
</div>
<div class="form-group">
<label for="end_date">📅 End Date</label>
<input type="date" name="end_date" id="end_date" class="form-control"
value="<?= $editProject['EndDate'] ?? '' ?>" required>
</div>
<div class="form-group">
<label for="category_id">🏷️ Select Category</label>
<select name="category_id" id="category_id" class="form-control" required>
<option value="">-- Select Category --</option>
<?php while ($row = $categories->fetch_assoc()): ?>
<option value="<?= $row['CategoryID'] ?>"
<?= (isset($editProject) && isset($editProject['CategoryID']) && $editProject['CategoryID'] == $row['CategoryID']) ? 'selected' : '' ?>>
<?= $row['CategoryName'] ?>
</option>
<?php endwhile; ?>
</select>
</div>
<div class="form-group">
<label for="image">🖼️ Upload Image (Optional)</label>
<input type="file" name="image" id="image" class="form-control" accept="image/*">
<div class="help-text">Max file size: 2MB. Supported formats: JPG, PNG, GIF</div>
<?php if (isset($editProject['ImageURL']) && !empty($editProject['ImageURL'])): ?>
<span class="current-image-label">Current Image:</span>
<img src="<?= $editProject['ImageURL'] ?>" class="image-preview" id="currentImage">
<?php endif; ?>
<img id="imagePreview" class="image-preview" style="display: none;">
</div>
<div class="form-group">
<label for="rating">⭐ Rating (0-5)</label>
<input type="number" name="rating" id="rating" class="form-control"
min="0" max="5" value="<?= $editProject['Rating'] ?? 0 ?>">
</div>
<div class="form-group">
<button type="submit" name="<?= isset($editProject) ? 'update_project' : 'add_project' ?>" class="btn btn-success">
<span><?= isset($editProject) ? '💾' : '➕' ?></span> <?= isset($editProject) ? 'Update Project' : 'Add Project' ?>
</button>
<?php if (isset($editProject)): ?>
<a href="projects_crud.php" class="btn btn-secondary"><span>❌</span> Cancel</a>
<?php endif; ?>
</div>
</form>
</div>
<div class="card">
<h3 class="card-title">📂 All Projects</h3>
<div class="table-responsive">
<?php if ($projects->num_rows > 0): ?>
<table class="table">
<thead>
<tr>
<th>ID</th>
<th>Image</th>
<th>Name</th>
<th>Description</th>
<th>Start Date</th>
<th>End Date</th>
<th>Category</th>
<th>Rating</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php while ($row = $projects->fetch_assoc()): ?>
<tr>
<td><?= $row['ProjectID'] ?></td>
<td><?= ($row['ImageURL']) ? "<img src='{$row['ImageURL']}' class='image-preview'>" : "No Image" ?></td>
<td><?= htmlspecialchars($row['ProjectName']) ?></td>
<td><?= htmlspecialchars(substr($row['Description'], 0, 50)) . (strlen($row['Description']) > 50 ? '...' : '') ?></td>
<td><?= $row['StartDate'] ?></td>
<td><?= $row['EndDate'] ?></td>
<td><?= $row['CategoryName'] ?></td>
<td class="rating-stars"><?= str_repeat('★', $row['Rating']) . str_repeat('☆', 5 - $row['Rating']) ?></td>
<td class="action-buttons">
<a href="?edit=<?= $row['ProjectID'] ?>" class="btn btn-warning"><span>✏️</span> Edit</a>
<a href="?delete=<?= $row['ProjectID'] ?>" class="btn btn-danger" onclick="return confirmDelete()"><span>🗑️</span> Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<div class="empty-state">
<span>📂</span>
<p>No projects found. Add your first project!</p>
</div>
<?php endif; ?>
</div>
</div>
</div>
</div>
<script>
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
document.getElementById('projectForm').addEventListener('submit', function(e) {
// First validate the form
const projectName = document.getElementById('project_name').value.trim();
const description = document.getElementById('description').value.trim();
const rating = document.getElementById('rating').value;
const startDate = document.getElementById('start_date').value;
const endDate = document.getElementById('end_date').value;
// Validate required fields
if (!projectName) {
alert('Please enter a project name');
e.preventDefault();
return false;
}
if (!description) {
alert('Please enter a project description');
e.preventDefault();
return false;
}
// Validate rating
if (rating < 0 || rating > 5) {
alert('Rating must be between 0 and 5');
e.preventDefault();
return false;
}
// Validate dates
if (startDate && endDate && startDate > endDate) {
alert('End date must be after start date');
e.preventDefault();
return false;
}
const isEdit = <?= isset($editProject) ? 'true' : 'false' ?>;
let confirmationMessage;
if (isEdit) {
confirmationMessage = `Are you sure you want to update the project "${projectName}"?\n\nThis will overwrite the existing project details.`;
} else {
confirmationMessage = `Are you sure you want to add the new project "${projectName}"?\n\nThis will create a new project entry.`;
}
if (!confirm(confirmationMessage)) {
e.preventDefault();
return false;
}
return true;
});
function confirmDelete() {
const confirmationMessage = `⚠️ WARNING: Are you sure you want to delete this project?\n\nThis action will:\n- Permanently delete the project\n- Remove any associated image\n- Delete category associations\n\nThis cannot be undone!`;
if (confirm(confirmationMessage)) {
// Show processing message
alert(`🗑️ Deleting project...`);
return true;
} else {
// Show cancellation message
alert(`✅ Project was NOT deleted.`);
return false;
}
}
// Theme Toggle
const themeToggle = document.getElementById('themeToggle');
const body = document.body;
// Check for saved theme preference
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
