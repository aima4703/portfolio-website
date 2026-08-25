<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user_id'])) {
header("Location: https://stu163532.webhosting.arden.ac.uk/COM6011/login.php");
exit();
}
require_once 'db_connect.php';
$user_id = $_SESSION['user_id'];
$profile_img = null;
$profile_query = $conn->query("SELECT ImageURL FROM Profile WHERE UserID = $user_id");
if ($profile_query && $profile_query->num_rows > 0) {
$profile_data = $profile_query->fetch_assoc();
$profile_img = $profile_data['ImageURL'] ?? null;
if ($profile_img && !filter_var($profile_img, FILTER_VALIDATE_URL)) {
// For local paths, check if file exists
if (!file_exists($profile_img)) {
$profile_img = null;
}
}
}
$dashboard_data = [];
$result = $conn->query("
SELECT
(SELECT COUNT(*) FROM Projects WHERE UserID = $user_id) as projects_count,
(SELECT COUNT(*) FROM Blogs WHERE UserID = $user_id) as blogs_count,
(SELECT COUNT(*) FROM Certifications WHERE UserID = $user_id) as certs_count,
(SELECT COUNT(*) FROM Projects WHERE UserID = $user_id AND StartDate >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as projects_week,
(SELECT COUNT(*) FROM Blogs WHERE UserID = $user_id AND CreatedAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as blogs_week,
(SELECT COUNT(*) FROM Certifications WHERE UserID = $user_id AND Date >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as certs_month
");
if ($result) {
$dashboard_data = $result->fetch_assoc();
}
$activities = [];
$result = $conn->query("
(SELECT 'project' as type, ProjectName as title, StartDate as date FROM Projects WHERE UserID = $user_id ORDER BY StartDate DESC LIMIT 2)
UNION
(SELECT 'blog' as type, Title as title, CreatedAt as date FROM Blogs WHERE UserID = $user_id ORDER BY CreatedAt DESC LIMIT 2)
UNION
(SELECT 'certification' as type, CertificationName as title, Date as date FROM Certifications WHERE UserID = $user_id ORDER BY Date DESC LIMIT 2)
ORDER BY date DESC LIMIT 5
");
if ($result) {
while ($row = $result->fetch_assoc()) {
$activities[] = $row;
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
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
.menu-toggle span#menuToggleBtn {
font-size: 1.5rem;
cursor: pointer;
display: none;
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
.menu-toggle span {
font-size: 1.5rem;
color: var(--dark);
transition: var(--transition);
}
.menu-toggle:hover span {
color: var(--primary);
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
.view-portfolio-btn {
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
gap: 8px;
}
.view-portfolio-btn:hover {
background: var(--primary-dark);
transform: translateY(-2px);
box-shadow: 0 6px 16px rgba(90, 103, 216, 0.3);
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
.dashboard-date {
color: var(--gray);
font-size: 0.95rem;
display: flex;
align-items: center;
}
.dashboard-date span {
margin-right: 8px;
font-size: 1.1rem;
}
.stats-grid {
display: grid;
grid-template-columns: repeat(3, minmax(0, 1fr));
gap: 25px;
margin-bottom: 30px;
width: 100%;
}
.stat-card {
background-color: var(--white);
border-radius: var(--border-radius);
padding: 25px;
box-shadow: var(--box-shadow);
transition: var(--transition-slow);
position: relative;
overflow: hidden;
border: 1px solid var(--gray-light);
min-width: 0;
}
.stat-card:hover {
transform: translateY(-5px);
box-shadow: var(--box-shadow-lg);
}
.stat-card::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 4px;
}
.stat-card.projects::before { background: linear-gradient(90deg, var(--primary), #8a9eff); }
.stat-card.blogs::before { background: linear-gradient(90deg, var(--info), #7dc4ff); }
.stat-card.certs::before { background: linear-gradient(90deg, var(--warning), #ffd86d); }
.stat-card-header {
display: flex;
justify-content: space-between;
align-items: center;
margin-bottom: 20px;
}
.stat-card-title {
font-size: 0.95rem;
color: var(--gray);
font-weight: 500;
text-transform: uppercase;
letter-spacing: 0.5px;
}
.stat-card-icon {
width: 48px;
height: 48px;
border-radius: 12px;
display: flex;
align-items: center;
justify-content: center;
font-size: 1.4rem;
transition: var(--transition);
}
.stat-card.projects .stat-card-icon { background-color: var(--primary-light); color: var(--primary); }
.stat-card.blogs .stat-card-icon { background-color: var(--info-light); color: var(--info); }
.stat-card.certs .stat-card-icon { background-color: var(--warning-light); color: var(--warning); }
.stat-card:hover .stat-card-icon {
transform: rotate(15deg) scale(1.1);
}
.stat-card-value {
font-size: 2.4rem;
font-weight: 700;
margin: 15px 0;
color: var(--dark);
transition: var(--transition);
}
.stat-card:hover .stat-card-value {
color: var(--primary);
}
.stat-card-footer {
display: flex;
align-items: center;
font-size: 0.85rem;
color: var(--gray);
padding-top: 10px;
border-top: 1px dashed var(--gray-light);
}
.stat-card-trend {
display: flex;
align-items: center;
margin-left: 10px;
font-weight: 500;
}
.trend-up { color: var(--success); }
.trend-down { color: var(--danger); }
/* Activity Feed */
.activity-feed {
background-color: var(--white);
border-radius: var(--border-radius);
padding: 25px;
box-shadow: var(--box-shadow);
margin-bottom: 30px;
border: 1px solid var(--gray-light);
}
.section-header {
display: flex;
justify-content: space-between;
align-items: center;
margin-bottom: 25px;
}
.section-title {
font-size: 1.4rem;
color: var(--dark);
font-weight: 600;
position: relative;
padding-bottom: 8px;
}
.section-title::after {
content: '';
position: absolute;
bottom: 0;
left: 0;
width: 40px;
height: 3px;
background: var(--primary);
border-radius: 3px;
}
.section-link {
color: var(--primary);
text-decoration: none;
font-size: 0.9rem;
font-weight: 500;
display: flex;
align-items: center;
transition: var(--transition);
}
.section-link:hover {
color: var(--primary-dark);
transform: translateX(5px);
}
.section-link span {
margin-left: 5px;
font-size: 0.8rem;
}
.activity-item {
display: flex;
padding: 18px 0;
border-bottom: 1px solid var(--gray-light);
transition: var(--transition);
}
.activity-item:hover {
background-color: rgba(0, 0, 0, 0.01);
transform: translateX(5px);
}
.activity-item:last-child {
border-bottom: none;
}
.activity-badge {
width: 48px;
height: 48px;
border-radius: 12px;
display: flex;
align-items: center;
justify-content: center;
margin-right: 18px;
flex-shrink: 0;
font-size: 1.3rem;
transition: var(--transition);
}
.activity-item:hover .activity-badge {
transform: scale(1.1);
}
.activity-badge.project { background-color: var(--primary-light); color: var(--primary); }
.activity-badge.blog { background-color: var(--info-light); color: var(--info); }
.activity-badge.certification { background-color: var(--warning-light); color: var(--warning); }
.activity-content {
flex: 1;
}
.activity-text {
margin-bottom: 8px;
font-weight: 500;
color: var(--dark);
}
.activity-time {
font-size: 0.85rem;
color: var(--gray);
display: flex;
align-items: center;
}
.activity-time span {
margin-right: 6px;
font-size: 0.9rem;
}
/* Recent Tables */
.recent-table {
background-color: var(--white);
border-radius: var(--border-radius);
padding: 25px;
box-shadow: var(--box-shadow);
margin-bottom: 30px;
overflow-x: auto;
border: 1px solid var(--gray-light);
}
table {
width: 100%;
border-collapse: collapse;
}
table th, table td {
padding: 15px;
text-align: left;
border-bottom: 1px solid var(--gray-light);
}
table th {
color: var(--gray);
font-weight: 600;
font-size: 0.85rem;
text-transform: uppercase;
letter-spacing: 0.5px;
background-color: var(--light);
}
table tr:last-child td {
border-bottom: none;
}
table tr:hover {
background-color: rgba(0, 0, 0, 0.02);
}
.status {
display: inline-block;
padding: 6px 12px;
border-radius: 20px;
font-size: 0.8rem;
font-weight: 500;
letter-spacing: 0.3px;
}
.status.published {
background-color: var(--success-light);
color: var(--success);
}
.status.pending {
background-color: var(--warning-light);
color: var(--warning);
}
.status.draft {
background-color: var(--info-light);
color: var(--info);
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
.sidebar-overlay {
position: fixed;
top: 0;
left: 0;
right: 0;
bottom: 0;
background-color: rgba(0,0,0,0.5);
z-index: 99;
display: none;
}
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
.menu-toggle span#menuToggleBtn {
display: block;
}
.sidebar.active + .sidebar-overlay {
display: block;
}
}
@media (max-width: 992px) {
.main-content {
padding: 20px;
}
.stats-grid {
grid-template-columns: repeat(3, minmax(0, 1fr));
}
}
@media (max-width: 768px) {
.top-nav {
flex-direction: column;
align-items: flex-start;
padding: 15px;
}
.view-portfolio-btn {
margin-bottom: 15px;
margin-right: 0;
width: 100%;
justify-content: center;
}
.user-info {
width: 100%;
justify-content: flex-end;
}
.dashboard-title {
font-size: 1.8rem;
}
.stat-card {
padding: 20px;
}
.stat-card-value {
font-size: 2rem;
}
.stats-grid {
grid-template-columns: 1fr;
}
.activity-item {
flex-direction: column;
}
.activity-badge {
margin-bottom: 15px;
}
table th, table td {
padding: 10px;
}
.sidebar {
width: 260px;
}
}
/* Animations */
@keyframes fadeIn {
from { opacity: 0; transform: translateY(10px); }
to { opacity: 1; transform: translateY(0); }
}
.stat-card {
animation: fadeIn 0.6s ease forwards;
}
.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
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
<p>Dashboard Overview</p>
</div>
<div class="sidebar-menu">
<ul>
<li><a href="admin.php" class="active"><span>📊</span> Dashboard</a></li>
<li><a href="user_registration.php"><span>👥</span> Users</a></li>
<li><a href="profile_crud.php"><span>👤</span> Profile</a></li>
<li><a href="projects_crud.php"><span>📂</span> Projects</a></li>
<li><a href="blogs_crud.php"><span>📝</span> Blog Posts</a></li>
<li><a href="experience_crud.php"><span>💼</span> Experience</a></li>
<li><a href="education_crud.php"><span>🎓</span> Education</a></li>
<li><a href="skills_crud.php"><span>💡</span> Skills</a></li>
<li><a href="certifications_crud.php"><span>🏅</span> Certifications</a></li>
</ul>
<div class="divider"></div>
<ul>
<li><a href="view_portfolio.php?user_id=<?php echo $user_id; ?>" target="_blank"><span>🌐</span> View Portfolio</a></li>
</ul>
</div>
</div>
<div class="sidebar-overlay"></div>
<!-- Main Content -->
<div class="main-content">
<!-- Top Nav -->
<div class="top-nav">
<div class="menu-toggle">
<span id="menuToggleBtn">☰</span>
<button class="theme-toggle" id="themeToggle">🌓</button>
</div>
<div style="display: flex; align-items: center; gap: 20px;">
<a href="view_portfolio.php?user_id=<?php echo $user_id; ?>" target="_blank" class="view-portfolio-btn">
<span>🌐</span> View Portfolio
</a>
<div class="user-info">
<div class="avatar">
<?php if (!empty($profile_img)): ?>
<img src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile Image" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
<?php else: ?>
<?php echo substr(htmlspecialchars($_SESSION['username'] ?? 'A'), 0, 1); ?>
<?php endif; ?>
</div>
<div class="user-dropdown">
<span class="user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?> <i class="dropdown-arrow">▼</i></span>
<div class="dropdown-menu">
<a href="profile_crud.php"><span>✏️</span> Edit Profile</a>
<a href="logout.php"><span>🚪</span> Logout</a>
</div>
</div>
</div>
</div>
</div>
<!-- Dashboard Header -->
<div class="dashboard-header">
<h1 class="dashboard-title">Dashboard Overview</h1>
<div class="dashboard-date"><span>📅</span> <?php echo date('l, F j, Y'); ?></div>
</div>
<!-- Stats Grid -->
<div class="stats-grid">
<div class="stat-card projects">
<div class="stat-card-header">
<div class="stat-card-title">Total Projects</div>
<div class="stat-card-icon">📂</div>
</div>
<div class="stat-card-value"><?php echo $dashboard_data['projects_count'] ?? 0; ?></div>
<div class="stat-card-footer">
<span><?php echo $dashboard_data['projects_week'] ?? 0; ?> this week</span>
<span class="stat-card-trend <?php echo ($dashboard_data['projects_week'] > 0) ? 'trend-up' : 'trend-down'; ?>">
<?php echo ($dashboard_data['projects_week'] > 0) ? '↑' : '↓'; ?>
</span>
</div>
</div>
<div class="stat-card blogs">
<div class="stat-card-header">
<div class="stat-card-title">Blog Posts</div>
<div class="stat-card-icon">📝</div>
</div>
<div class="stat-card-value"><?php echo $dashboard_data['blogs_count'] ?? 0; ?></div>
<div class="stat-card-footer">
<span><?php echo $dashboard_data['blogs_week'] ?? 0; ?> this week</span>
<span class="stat-card-trend <?php echo ($dashboard_data['blogs_week'] > 0) ? 'trend-up' : 'trend-down'; ?>">
<?php echo ($dashboard_data['blogs_week'] > 0) ? '↑' : '↓'; ?>
</span>
</div>
</div>
<div class="stat-card certs">
<div class="stat-card-header">
<div class="stat-card-title">Certifications</div>
<div class="stat-card-icon">🏅</div>
</div>
<div class="stat-card-value"><?php echo $dashboard_data['certs_count'] ?? 0; ?></div>
<div class="stat-card-footer">
<span><?php echo $dashboard_data['certs_month'] ?? 0; ?> this month</span>
<span class="stat-card-trend <?php echo ($dashboard_data['certs_month'] > 0) ? 'trend-up' : 'trend-down'; ?>">
<?php echo ($dashboard_data['certs_month'] > 0) ? '↑' : '↓'; ?>
</span>
</div>
</div>
</div>
<!-- Activity Feed -->
<div class="activity-feed">
<div class="section-header">
<h3 class="section-title">Recent Activity</h3>
<a href="#" class="section-link">View All <span>➡️</span></a>
</div>
<div class="activity-list">
<?php if (!empty($activities)): ?>
<?php foreach ($activities as $activity): ?>
<div class="activity-item">
<div class="activity-badge <?php echo htmlspecialchars($activity['type']); ?>">
<?php
switch($activity['type']) {
case 'project': echo '📂'; break;
case 'blog': echo '📝'; break;
case 'certification': echo '🏅'; break;
default: echo '🔔';
}
?>
</div>
<div class="activity-content">
<div class="activity-text">
<?php
switch($activity['type']) {
case 'project': echo 'New project added: '; break;
case 'blog': echo 'New blog post: '; break;
case 'certification': echo 'New certification: '; break;
}
echo htmlspecialchars($activity['title']);
?>
</div>
<div class="activity-time">
<span>⏱️</span>
<?php
$date = new DateTime($activity['date']);
$now = new DateTime();
$interval = $now->diff($date);
if ($interval->y > 0) {
echo $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
} elseif ($interval->m > 0) {
echo $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
} elseif ($interval->d > 0) {
echo $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
} elseif ($interval->h > 0) {
echo $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
} elseif ($interval->i > 0) {
echo $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
} else {
echo 'Just now';
}
?>
</div>
</div>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="empty-state">
<span>🔕</span>
<p>No recent activity found</p>
</div>
<?php endif; ?>
</div>
</div>
<!-- Recent Projects -->
<div class="recent-table">
<div class="section-header">
<h3 class="section-title">Recent Projects</h3>
<a href="projects_crud.php" class="section-link">View All <span>➡️</span></a>
</div>
<table>
<thead>
<tr>
<th>Name</th>
<th>Category</th>
<th>Rating</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php
$projects = $conn->query("SELECT p.ProjectID, p.ProjectName, p.Rating, c.CategoryName
FROM Projects p
JOIN ProjectCategories pc ON p.ProjectID = pc.ProjectID
JOIN Categories c ON pc.CategoryID = c.CategoryID
WHERE p.UserID = $user_id
ORDER BY p.StartDate DESC LIMIT 5");
if ($projects->num_rows > 0) {
while($row = $projects->fetch_assoc()) {
echo '<tr>
<td>'.htmlspecialchars($row['ProjectName']).'</td>
<td>'.htmlspecialchars($row['CategoryName']).'</td>
<td>'.str_repeat('★', $row['Rating']).str_repeat('☆', 5 - $row['Rating']).'</td>
<td><span class="status published">Published</span></td>
</tr>';
}
} else {
echo '<tr><td colspan="4" class="empty-state">
<span>📁</span>
<p>No projects found</p>
</td></tr>';
}
?>
</tbody>
</table>
</div>
<!-- Recent Blog Posts -->
<div class="recent-table">
<div class="section-header">
<h3 class="section-title">Recent Blog Posts</h3>
<a href="blogs_crud.php" class="section-link">View All <span>➡️</span></a>
</div>
<table>
<thead>
<tr>
<th>Title</th>
<th>Date</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php
$blogs = $conn->query("SELECT BlogID, Title, CreatedAt
FROM Blogs
WHERE UserID = $user_id
ORDER BY CreatedAt DESC LIMIT 5");
if ($blogs->num_rows > 0) {
while($row = $blogs->fetch_assoc()) {
echo '<tr>
<td>'.htmlspecialchars($row['Title']).'</td>
<td>'.date('M d, Y', strtotime($row['CreatedAt'])).'</td>
<td><span class="status published">Published</span></td>
</tr>';
}
} else {
echo '<tr><td colspan="3" class="empty-state">
<span>📄</span>
<p>No blog posts found</p>
</td></tr>';
}
?>
</tbody>
</table>
</div>
</div>
</div>
<script>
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
const menuToggleBtn = document.getElementById('menuToggleBtn');
const sidebar = document.querySelector('.sidebar');
const sidebarOverlay = document.querySelector('.sidebar-overlay');
menuToggleBtn.addEventListener('click', (e) => {
e.stopPropagation();
sidebar.classList.toggle('active');
});
sidebarOverlay.addEventListener('click', () => {
sidebar.classList.remove('active');
});
document.querySelectorAll('.sidebar-menu a').forEach(link => {
link.addEventListener('click', () => {
if (window.innerWidth <= 1200) {
sidebar.classList.remove('active');
}
});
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
</script>
</body>
</html>
<?php
$conn->close();
?>
