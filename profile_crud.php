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
$profileCount = $conn->query("SELECT COUNT(*) as count FROM Profile WHERE UserID = $userId")->fetch_assoc()['count'];
$hasProfile = $profileCount > 0;
$uploadDir = "images/";
if (!is_dir($uploadDir)) {
mkdir($uploadDir, 0777, true);
}
$editProfile = null;
if ($hasProfile) {
$result = $conn->query("SELECT * FROM Profile WHERE UserID = $userId LIMIT 1");
if ($result && $result->num_rows > 0) {
$editProfile = $result->fetch_assoc();
}
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
$profileId = isset($_POST['profile_id']) ? (int)$_POST['profile_id'] : 0;
if ($hasProfile && $profileId > 0) {
$checkOwnership = $conn->query("SELECT UserID FROM Profile WHERE ProfileID = $profileId LIMIT 1");
if ($checkOwnership && $checkOwnership->num_rows > 0) {
$profileData = $checkOwnership->fetch_assoc();
if ($profileData['UserID'] != $userId) {
$_SESSION['message'] = "Error: You can only edit your own profile!";
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
}
}
$name = $conn->real_escape_string($_POST['name']);
$email = $conn->real_escape_string($_POST['email']);
$bio = $conn->real_escape_string($_POST['bio']);
$address = $conn->real_escape_string($_POST['address'] ?? '');
$phone = $conn->real_escape_string($_POST['phone'] ?? '');
$imageURL = null;
if (!empty($_FILES['image']['name'])) {
$fileName = time() . "_" . basename($_FILES['image']['name']);
$targetFile = $uploadDir . $fileName;
if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
$imageURL = $targetFile;
if ($hasProfile) {
$oldImage = $conn->query("SELECT ImageURL FROM Profile WHERE UserID = $userId LIMIT 1")->fetch_assoc();
if ($oldImage && $oldImage['ImageURL'] && file_exists($oldImage['ImageURL'])) {
unlink($oldImage['ImageURL']);
}
}
}
} elseif ($hasProfile) {
$existing = $conn->query("SELECT ImageURL FROM Profile WHERE UserID = $userId LIMIT 1")->fetch_assoc();
$imageURL = $existing['ImageURL'] ?? null;
}
if (!$hasProfile) {
// Insert Profile
$stmt = $conn->prepare("INSERT INTO Profile (Name, Email, Bio, Address, Phone, UserID, ImageURL) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssis", $name, $email, $bio, $address, $phone, $userId, $imageURL);
} else {
$stmt = $conn->prepare("UPDATE Profile SET Name=?, Email=?, Bio=?, Address=?, Phone=?, ImageURL=? WHERE UserID=?");
$stmt->bind_param("ssssssi", $name, $email, $bio, $address, $phone, $imageURL, $userId);
}
if ($stmt->execute()) {
$_SESSION['message'] = "Profile " . (!$hasProfile ? "added" : "updated") . " successfully!";
} else {
$_SESSION['message'] = "Error: " . $stmt->error;
}
$stmt->close();
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
$profile = $conn->query("SELECT p.*, u.Username
FROM Profile p
JOIN Users u ON p.UserID = u.UserID
WHERE p.UserID = $userId
LIMIT 1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile Management</title>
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
display: flex;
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
<p>Profile Management</p>
</div>
<div class="sidebar-menu">
<ul>
<li><a href="admin.php"><span>📊</span> Dashboard</a></li>
<li><a href="user_registration.php"><span>👥</span> Users</a></li>
<li><a href="profile_crud.php" class="active"><span>👤</span> Profile</a></li>
<li><a href="projects_crud.php"><span>📂</span> Projects</a></li>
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
<!-- Profile Form -->
<div class="card">
<h3 class="card-title"><?= $hasProfile ? '✏️ Edit Your Profile' : '👤 Create Your Profile' ?></h3>
<?php if (isset($_SESSION['message'])): ?>
<div class="alert <?= strpos($_SESSION['message'], 'Error') !== false ? 'alert-danger' : 'alert-success' ?>">
<?= $_SESSION['message']; unset($_SESSION['message']); ?>
</div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data" id="profileForm">
<?php if ($hasProfile): ?>
<input type="hidden" name="profile_id" value="<?= $editProfile['ProfileID'] ?>">
<?php endif; ?>
<div class="form-group">
<label for="name">👤 Full Name</label>
<input type="text" name="name" id="name" class="form-control"
value="<?= htmlspecialchars($editProfile['Name'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="email">📧 Email</label>
<input type="email" name="email" id="email" class="form-control"
value="<?= htmlspecialchars($editProfile['Email'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="bio">📝 Bio</label>
<textarea name="bio" id="bio" class="form-control" required><?= htmlspecialchars($editProfile['Bio'] ?? '') ?></textarea>
</div>
<div class="form-group">
<label for="address">🏠 Address</label>
<input type="text" name="address" id="address" class="form-control"
value="<?= htmlspecialchars($editProfile['Address'] ?? '') ?>">
</div>
<div class="form-group">
<label for="phone">📱 Phone</label>
<input type="tel" name="phone" id="phone" class="form-control"
value="<?= htmlspecialchars($editProfile['Phone'] ?? '') ?>">
</div>
<div class="form-group">
<label for="image">🖼️ Upload Image (Optional)</label>
<input type="file" name="image" id="image" class="form-control" accept="image/*">
<div class="image-preview-container">
<?php if ($hasProfile && !empty($editProfile['ImageURL'])): ?>
<span class="current-image-label">Current Image:</span>
<img src="<?= $editProfile['ImageURL'] ?>" class="image-preview" id="currentImage">
<?php endif; ?>
<img id="imagePreview" class="image-preview" style="display: none;">
</div>
</div>
<div class="form-group">
<button type="submit" class="btn btn-success">
<span><?= $hasProfile ? '💾' : '➕' ?></span> <?= $hasProfile ? 'Update Profile' : 'Create Profile' ?>
</button>
</div>
</form>
</div>
<!-- Profile Table (Single Profile) -->
<div class="card">
<h3 class="card-title">👤 Your Profile</h3>
<div class="table-responsive">
<?php if ($hasProfile): ?>
<table class="table">
<thead>
<tr>
<th>ID</th>
<th>Image</th>
<th>Name</th>
<th>Email</th>
<th>Bio</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<tr>
<td><?= $editProfile['ProfileID'] ?></td>
<td><?= ($editProfile['ImageURL']) ? "<img src='{$editProfile['ImageURL']}' class='image-preview'>" : "No Image" ?></td>
<td><?= htmlspecialchars($editProfile['Name']) ?></td>
<td><?= htmlspecialchars($editProfile['Email']) ?></td>
<td><?= htmlspecialchars(substr($editProfile['Bio'], 0, 50)) . (strlen($editProfile['Bio']) > 50 ? '...' : '') ?></td>
<td class="action-buttons">
<a href="?edit=<?= $editProfile['ProfileID'] ?>" class="btn btn-warning"><span>✏️</span> Edit</a>
</td>
</tr>
</tbody>
</table>
<?php else: ?>
<div class="empty-state">
<span>👤</span>
<p>No profile found. Create your profile!</p>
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
document.getElementById('profileForm').addEventListener('submit', function(e) {
// First validate the form
const name = document.getElementById('name').value.trim();
const email = document.getElementById('email').value.trim();
const bio = document.getElementById('bio').value.trim();
// Validate required fields
if (!name) {
alert('Please enter a name');
e.preventDefault();
return false;
}
if (!email) {
alert('Please enter an email');
e.preventDefault();
return false;
}
if (!bio) {
alert('Please enter a bio');
e.preventDefault();
return false;
}
const hasProfile = <?= $hasProfile ? 'true' : 'false' ?>;
let confirmationMessage;
if (hasProfile) {
confirmationMessage = `Are you sure you want to update your profile "${name}"?`;
} else {
confirmationMessage = `Are you sure you want to create your profile "${name}"?`;
}
if (!confirm(confirmationMessage)) {
e.preventDefault();
return false;
}
return true;
});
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
