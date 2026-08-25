<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user_id'])) {
header("Location: https://stu163532.webhosting.arden.ac.uk/COM6011/login.php");
exit();
}
$userId = $_SESSION['user_id'];
require_once 'db_connect.php';
$uploadDir = "images/";
if (!is_dir($uploadDir)) {
mkdir($uploadDir, 0777, true);
}
$editCertification = null;
if (isset($_GET['edit'])) {
$editID = (int)$_GET['edit'];
$result = $conn->query("SELECT c.*, m.FilePath AS CertificationURL
FROM Certifications c
LEFT JOIN Media m ON c.CertificationURL = m.MediaID
WHERE c.CertificationID = $editID AND c.UserID = $userId");
if ($result && $result->num_rows > 0) {
$editCertification = $result->fetch_assoc();
}
}
if (isset($_GET['delete'])) {
$deleteID = (int)$_GET['delete'];
$result = $conn->query("SELECT CertificationURL FROM Certifications WHERE CertificationID = $deleteID AND UserID = $userId");
if ($result && $result->num_rows > 0) {
$row = $result->fetch_assoc();
$mediaID = $row['CertificationURL'];
$conn->query("DELETE FROM Certifications WHERE CertificationID = $deleteID AND UserID = $userId");
if ($mediaID) {
$media = $conn->query("SELECT FilePath FROM Media WHERE MediaID = $mediaID AND UserID = $userId")->fetch_assoc();
if ($media && file_exists($media['FilePath'])) {
unlink($media['FilePath']);
}
$conn->query("DELETE FROM Media WHERE MediaID = $mediaID AND UserID = $userId");
}
$_SESSION['message'] = "Certification deleted successfully!";
}
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
// Sanitize inputs
$certificationName = $conn->real_escape_string($_POST['certification_name']);
$issuer = $conn->real_escape_string($_POST['issuer'] ?? '');
$date = $conn->real_escape_string($_POST['date'] ?? '');
$description = $conn->real_escape_string($_POST['description'] ?? '');
$mediaID = null;
if (!empty($_FILES['certification_image']['name'])) {
$fileName = time() . "_" . basename($_FILES["certification_image"]["name"]);
$targetFile = $uploadDir . $fileName;
if (move_uploaded_file($_FILES["certification_image"]["tmp_name"], $targetFile)) {
$stmt = $conn->prepare("INSERT INTO Media (FileName, FilePath, MediaType, UserID) VALUES (?, ?, 'image', ?)");
$stmt->bind_param("ssi", $fileName, $targetFile, $userId);
$stmt->execute();
$mediaID = $stmt->insert_id;
$stmt->close();
}
}
if (isset($_POST['add_certification'])) {
$stmt = $conn->prepare("INSERT INTO Certifications (CertificationName, Issuer, Date, CertificationURL, Description, UserID) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssi", $certificationName, $issuer, $date, $mediaID, $description, $userId);
} else {
$editID = (int)$_POST['edit_id'];
if (!$mediaID) {
$result = $conn->query("SELECT CertificationURL FROM Certifications WHERE CertificationID = $editID AND UserID = $userId");
if ($result && $result->num_rows > 0) {
$row = $result->fetch_assoc();
$mediaID = $row['CertificationURL'];
}
}
$stmt = $conn->prepare("UPDATE Certifications SET CertificationName=?, Issuer=?, Date=?, CertificationURL=?, Description=? WHERE CertificationID=? AND UserID=?");
$stmt->bind_param("sssssii", $certificationName, $issuer, $date, $mediaID, $description, $editID, $userId);
}
if ($stmt->execute()) {
$_SESSION['message'] = "Certification " . (isset($_POST['add_certification']) ? "added" : "updated") . " successfully!";
} else {
$_SESSION['message'] = "Error: " . $stmt->error;
}
$stmt->close();
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
$certifications = $conn->query("SELECT c.*, m.FilePath AS CertificationImageURL, u.Username
FROM Certifications c
JOIN Users u ON c.UserID = u.UserID
LEFT JOIN Media m ON c.CertificationURL = m.MediaID
WHERE c.UserID = $userId
ORDER BY c.Date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certifications Management</title>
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
.main-content {
flex: 1;
margin-left: var(--sidebar-width);
transition: var(--transition-slow);
padding: 30px;
background-color: var(--light);
}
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
@keyframes fadeIn {
from { opacity: 0; transform: translateY(10px); }
to { opacity: 1; transform: translateY(0); }
}
.card {
animation: fadeIn 0.6s ease forwards;
}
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
<p>Certifications Management</p>
</div>
<div class="sidebar-menu">
<ul>
<li><a href="admin.php"><span>📊</span> Dashboard</a></li>
<li><a href="user_registration.php"><span>👥</span> Users</a></li>
<li><a href="profile_crud.php"><span>👤</span> Profile</a></li>
<li><a href="projects_crud.php"><span>📂</span> Projects</a></li>
<li><a href="blogs_crud.php"><span>📝</span> Blog Posts</a></li>
<li><a href="experience_crud.php"><span>💼</span> Experience</a></li>
<li><a href="education_crud.php"><span>🎓</span> Education</a></li>
<li><a href="skills_crud.php"><span>💡</span> Skills</a></li>
<li><a href="certifications_crud.php" class="active"><span>🏅</span> Certifications</a></li>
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
<!-- Certifications Form -->
<div class="card">
<h3 class="card-title"><?= isset($editCertification) ? '🏅 Edit Certification' : '🏅 Add New Certification' ?></h3>
<?php if (isset($_SESSION['message'])): ?>
<div class="alert <?= strpos($_SESSION['message'], 'Error') !== false ? 'alert-danger' : 'alert-success' ?>">
<?= $_SESSION['message']; unset($_SESSION['message']); ?>
</div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data" id="certificationForm">
<input type="hidden" name="edit_id" value="<?= $editCertification['CertificationID'] ?? '' ?>">
<div class="form-group">
<label for="certification_name">🏅 Certification Name</label>
<input type="text" name="certification_name" id="certification_name" class="form-control"
value="<?= htmlspecialchars($editCertification['CertificationName'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="issuer">🏢 Issuing Organization</label>
<input type="text" name="issuer" id="issuer" class="form-control"
value="<?= htmlspecialchars($editCertification['Issuer'] ?? '') ?>">
</div>
<div class="form-group">
<label for="date">📅 Date Obtained</label>
<input type="date" name="date" id="date" class="form-control"
value="<?= $editCertification['Date'] ?? '' ?>">
</div>
<div class="form-group">
<label for="description">📝 Description</label>
<textarea name="description" id="description" class="form-control"><?= htmlspecialchars($editCertification['Description'] ?? '') ?></textarea>
</div>
<div class="form-group">
<label for="certification_image">🖼️ Certification Image (Optional)</label>
<input type="file" name="certification_image" id="certification_image" class="form-control" accept="image/*">
<div class="help-text">Max file size: 2MB. Supported formats: JPG, PNG, GIF</div>
<?php if (isset($editCertification['CertificationImageURL']) && !empty($editCertification['CertificationImageURL'])): ?>
<div class="image-preview-container">
<p class="current-image-label">Current Image:</p>
<img src="<?= $editCertification['CertificationImageURL'] ?>" class="image-preview" id="currentImage">
</div>
<?php endif; ?>
<img id="imagePreview" class="image-preview" style="display: none;">
</div>
<div class="form-group">
<button type="submit" name="<?= isset($editCertification) ? 'update_certification' : 'add_certification' ?>" class="btn btn-success">
<span><?= isset($editCertification) ? '💾' : '➕' ?></span> <?= isset($editCertification) ? 'Update Certification' : 'Add Certification' ?>
</button>
<?php if (isset($editCertification)): ?>
<a href="certifications_crud.php" class="btn btn-secondary"><span>❌</span> Cancel</a>
<?php endif; ?>
</div>
</form>
</div>
<!-- Certifications Table -->
<div class="card">
<h3 class="card-title">🏅 All Certifications</h3>
<div class="table-responsive">
<?php if ($certifications->num_rows > 0): ?>
<table class="table">
<thead>
<tr>
<th>ID</th>
<th>Image</th>
<th>Certification</th>
<th>Issuer</th>
<th>Date</th>
<th>Description</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php while ($row = $certifications->fetch_assoc()): ?>
<tr>
<td><?= $row['CertificationID'] ?></td>
<td>
<?php if ($row['CertificationImageURL']): ?>
<img src="<?= $row['CertificationImageURL'] ?>" class="image-preview">
<?php else: ?>
No Image
<?php endif; ?>
</td>
<td><?= htmlspecialchars($row['CertificationName']) ?></td>
<td><?= htmlspecialchars($row['Issuer']) ?></td>
<td><?= date('M j, Y', strtotime($row['Date'])) ?></td>
<td><?= $row['Description'] ? htmlspecialchars(substr($row['Description'], 0, 50)) . (strlen($row['Description']) > 50 ? '...' : '') : 'N/A' ?></td>
<td class="action-buttons">
<a href="?edit=<?= $row['CertificationID'] ?>" class="btn btn-warning"><span>✏️</span> Edit</a>
<a href="?delete=<?= $row['CertificationID'] ?>" class="btn btn-danger" onclick="return confirmDelete()"><span>🗑️</span> Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<div class="empty-state">
<span>🏅</span>
<p>No certifications found. Add your first certification!</p>
</div>
<?php endif; ?>
</div>
</div>
</div>
</div>
<script>
document.getElementById('certification_image').addEventListener('change', function(e) {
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
document.getElementById('certificationForm').addEventListener('submit', function(e) {
const certName = document.getElementById('certification_name').value.trim();
const date = document.getElementById('date').value;
if (!certName) {
alert('Please enter a certification name');
e.preventDefault();
return false;
}
if (!date) {
alert('Please select a date obtained');
e.preventDefault();
return false;
}
const isEdit = <?= isset($editCertification) ? 'true' : 'false' ?>;
let confirmationMessage;
if (isEdit) {
confirmationMessage = `Are you sure you want to update the certification "${certName}"?\n\nThis will overwrite the existing certification details.`;
} else {
confirmationMessage = `Are you sure you want to add the new certification "${certName}"?\n\nThis will create a new certification entry.`;
}
if (!confirm(confirmationMessage)) {
e.preventDefault();
return false;
}
return true;
});
function confirmDelete() {
const confirmationMessage = `⚠️ WARNING: Are you sure you want to delete this certification?\n\nThis action will:\n- Permanently delete the certification\n- Remove any associated image\n\nThis cannot be undone!`;
if (confirm(confirmationMessage)) {
alert(`🗑️ Deleting certification...`);
return true;
} else {
alert(`✅ Certification was NOT deleted.`);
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
document.querySelector('.menu-toggle').addEventListener('click', function() {
document.querySelector('.sidebar').classList.toggle('active');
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
