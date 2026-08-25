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
$editExperience = null;
if (isset($_GET['edit'])) {
$editID = (int)$_GET['edit'];
$result = $conn->query("SELECT * FROM Experience WHERE ExperienceID = $editID AND UserID = $userId");
if ($result && $result->num_rows > 0) {
$editExperience = $result->fetch_assoc();
}
}
if (isset($_GET['delete'])) {
$deleteID = (int)$_GET['delete'];
$conn->query("DELETE FROM Experience WHERE ExperienceID = $deleteID AND UserID = $userId");
$_SESSION['message'] = "Experience deleted successfully!";
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
$jobTitle = $conn->real_escape_string($_POST['job_title']);
$company = $conn->real_escape_string($_POST['company']);
$location = $conn->real_escape_string($_POST['location']);
$startDate = $_POST['start_date'];
$endDate = empty($_POST['end_date']) ? NULL : $_POST['end_date'];
$description = $conn->real_escape_string($_POST['description']);
if (isset($_POST['add_experience'])) {
$stmt = $conn->prepare("INSERT INTO Experience (JobTitle, Company, Location, StartDate, EndDate, Description, UserID) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssssi", $jobTitle, $company, $location, $startDate, $endDate, $description, $userId);
} else {
$stmt = $conn->prepare("UPDATE Experience SET JobTitle=?, Company=?, Location=?, StartDate=?, EndDate=?, Description=? WHERE ExperienceID=? AND UserID=?");
$stmt->bind_param("ssssssii", $jobTitle, $company, $location, $startDate, $endDate, $description, $_POST['edit_id'], $userId);
}
if ($stmt->execute()) {
$_SESSION['message'] = "Experience " . (isset($_POST['add_experience']) ? "added" : "updated") . " successfully!";
} else {
$_SESSION['message'] = "Error: " . $stmt->error;
}
$stmt->close();
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}
$experiences = $conn->query("SELECT e.*, u.Username
FROM Experience e
JOIN Users u ON e.UserID = u.UserID
WHERE e.UserID = $userId
ORDER BY e.StartDate DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Experience Management</title>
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
.action-buttons {
display: flex;
gap: 10px;
}
.current-job {
background-color: var(--success-light);
font-weight: bold;
}
.date-cell {
white-space: nowrap;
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
<p>Experience Management</p>
</div>
<div class="sidebar-menu">
<ul>
<li><a href="admin.php"><span>📊</span> Dashboard</a></li>
<li><a href="user_registration.php"><span>👥</span> Users</a></li>
<li><a href="profile_crud.php"><span>👤</span> Profile</a></li>
<li><a href="projects_crud.php"><span>📂</span> Projects</a></li>
<li><a href="blogs_crud.php"><span>📝</span> Blog Posts</a></li>
<li><a href="experience_crud.php" class="active"><span>💼</span> Experience</a></li>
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
<!-- Experience Form -->
<div class="card">
<h3 class="card-title"><?= isset($editExperience) ? '💼 Edit Experience' : '💼 Add New Experience' ?></h3>
<?php if (isset($_SESSION['message'])): ?>
<div class="alert <?= strpos($_SESSION['message'], 'Error') !== false ? 'alert-danger' : 'alert-success' ?>">
<?= $_SESSION['message']; unset($_SESSION['message']); ?>
</div>
<?php endif; ?>
<form method="POST" id="experienceForm">
<input type="hidden" name="edit_id" value="<?= $editExperience['ExperienceID'] ?? '' ?>">
<div class="form-group">
<label for="job_title">💼 Job Title</label>
<input type="text" name="job_title" id="job_title" class="form-control"
value="<?= htmlspecialchars($editExperience['JobTitle'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="company">🏢 Company</label>
<input type="text" name="company" id="company" class="form-control"
value="<?= htmlspecialchars($editExperience['Company'] ?? '') ?>" required>
</div>
<div class="form-group">
<label for="location">📍 Location</label>
<input type="text" name="location" id="location" class="form-control"
value="<?= htmlspecialchars($editExperience['Location'] ?? '') ?>">
</div>
<div class="form-group">
<label for="start_date">📅 Start Date</label>
<input type="date" name="start_date" id="start_date" class="form-control"
value="<?= $editExperience['StartDate'] ?? '' ?>" required>
</div>
<div class="form-group">
<label for="end_date">📅 End Date (Leave empty if current job)</label>
<input type="date" name="end_date" id="end_date" class="form-control"
value="<?= $editExperience['EndDate'] ?? '' ?>">
</div>
<div class="form-group">
<label for="description">📝 Description</label>
<textarea name="description" id="description" class="form-control" required><?= htmlspecialchars($editExperience['Description'] ?? '') ?></textarea>
</div>
<div class="form-group">
<button type="submit" name="<?= isset($editExperience) ? 'update_experience' : 'add_experience' ?>" class="btn btn-success">
<span><?= isset($editExperience) ? '💾' : '➕' ?></span> <?= isset($editExperience) ? 'Update Experience' : 'Add Experience' ?>
</button>
<?php if (isset($editExperience)): ?>
<a href="experience_crud.php" class="btn btn-secondary"><span>❌</span> Cancel</a>
<?php endif; ?>
</div>
</form>
</div>
<!-- Experiences Table -->
<div class="card">
<h3 class="card-title">💼 All Experiences</h3>
<div class="table-responsive">
<?php if ($experiences->num_rows > 0): ?>
<table class="table">
<thead>
<tr>
<th>ID</th>
<th>Job Title</th>
<th>Company</th>
<th>Location</th>
<th>Start Date</th>
<th>End Date</th>
<th>Description</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php while ($row = $experiences->fetch_assoc()): ?>
<tr <?= empty($row['EndDate']) ? 'class="current-job"' : '' ?>>
<td><?= $row['ExperienceID'] ?></td>
<td><?= htmlspecialchars($row['JobTitle']) ?></td>
<td><?= htmlspecialchars($row['Company']) ?></td>
<td><?= htmlspecialchars($row['Location']) ?></td>
<td class="date-cell"><?= date('M Y', strtotime($row['StartDate'])) ?></td>
<td class="date-cell"><?= empty($row['EndDate']) ? 'Present' : date('M Y', strtotime($row['EndDate'])) ?></td>
<td><?= htmlspecialchars(substr($row['Description'], 0, 50)) . (strlen($row['Description']) > 50 ? '...' : '') ?></td>
<td class="action-buttons">
<a href="?edit=<?= $row['ExperienceID'] ?>" class="btn btn-warning"><span>✏️</span> Edit</a>
<a href="?delete=<?= $row['ExperienceID'] ?>" class="btn btn-danger" onclick="return confirmDelete()"><span>🗑️</span> Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<div class="empty-state">
<span>💼</span>
<p>No experiences found. Add your first experience!</p>
</div>
<?php endif; ?>
</div>
</div>
</div>
</div>
<script>
document.getElementById('experienceForm').addEventListener('submit', function(e) {
// First validate the form
const jobTitle = document.getElementById('job_title').value.trim();
const company = document.getElementById('company').value.trim();
const startDate = document.getElementById('start_date').value;
const endDate = document.getElementById('end_date').value;
if (!jobTitle) {
alert('Please enter a job title');
e.preventDefault();
return false;
}
if (!company) {
alert('Please enter a company name');
e.preventDefault();
return false;
}
if (!startDate) {
alert('Please select a start date');
e.preventDefault();
return false;
}
if (endDate && new Date(endDate) < new Date(startDate)) {
alert('End date cannot be before start date');
e.preventDefault();
return false;
}
const isEdit = <?= isset($editExperience) ? 'true' : 'false' ?>;
let confirmationMessage;
if (isEdit) {
confirmationMessage = `Are you sure you want to update the experience "${jobTitle}" at ${company}?\n\nThis will overwrite the existing experience details.`;
} else {
confirmationMessage = `Are you sure you want to add the new experience "${jobTitle}" at ${company}?\n\nThis will create a new experience entry.`;
}
if (!confirm(confirmationMessage)) {
e.preventDefault();
return false;
}
return true;
});
function confirmDelete() {
const confirmationMessage = `⚠️ WARNING: Are you sure you want to delete this experience?\n\nThis action will permanently delete the experience record.\n\nThis cannot be undone!`;
if (confirm(confirmationMessage)) {
alert(`🗑️ Deleting experience...`);
return true;
} else {
alert(`✅ Experience was NOT deleted.`);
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
