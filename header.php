<?php
// header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($pageTitle) ? $pageTitle : 'Professional Portfolio'; ?></title>
<style>
:root {
--primary: #5a67d8;
--primary-light: #e0e7ff;
--primary-dark: #434190;
--secondary: #64748b;
--secondary-light: #f1f5f9;
--light: #f8fafc;
--dark: #1e293b;
--white: #ffffff;
--gray: #94a3b8;
--gray-light: #e2e8f0;
--accent: #8b5cf6;
--border-radius: 12px;
--box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
--transition: all 0.25s ease;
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
line-height: 1.7;
transition: var(--transition);
}
.container {
width: 90%;
max-width: 1400px;
margin: 0 auto;
padding: 0 20px;
}
/* Header Styles */
.main-header {
background: var(--white);
color: var(--dark);
padding: 20px 0;
position: sticky;
top: 0;
z-index: 1000;
box-shadow: var(--box-shadow);
transition: var(--transition);
backdrop-filter: blur(10px);
background-color: rgba(248, 250, 252, 0.8);
}
[data-theme="dark"] .main-header {
background-color: rgba(30, 41, 59, 0.8);
}
.header-container {
display: flex;
justify-content: space-between;
align-items: center;
}
.logo {
font-size: 1.8rem;
font-weight: 700;
color: var(--primary);
text-decoration: none;
display: flex;
align-items: center;
gap: 10px;
}
.logo span {
background: linear-gradient(45deg, var(--primary), var(--accent));
-webkit-background-clip: text;
background-clip: text;
color: transparent;
}
.main-nav ul {
display: flex;
list-style: none;
align-items: center;
gap: 25px;
}
.nav-link {
color: var(--dark);
text-decoration: none;
font-weight: 500;
transition: var(--transition);
display: flex;
align-items: center;
gap: 8px;
position: relative;
}
.nav-link::after {
content: '';
position: absolute;
bottom: -5px;
left: 0;
width: 0;
height: 2px;
background: var(--primary);
transition: var(--transition);
}
.nav-link:hover::after {
width: 100%;
}
.nav-link:hover {
color: var(--primary);
}
.btn {
padding: 10px 20px;
border-radius: 50px;
font-weight: 600;
transition: var(--transition);
text-align: center;
display: inline-flex;
align-items: center;
gap: 8px;
border: none;
cursor: pointer;
text-decoration: none;
}
.admin-btn {
background: var(--primary);
color: var(--white);
box-shadow: 0 4px 15px rgba(90, 103, 216, 0.3);
}
.admin-btn:hover {
background: var(--primary-dark);
transform: translateY(-2px);
box-shadow: 0 8px 25px rgba(90, 103, 216, 0.4);
}
.logout-btn {
background: #dc3545;
color: var(--white);
box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
}
.logout-btn:hover {
background: #bb2d3b;
transform: translateY(-2px);
box-shadow: 0 8px 25px rgba(187, 45, 59, 0.4);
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
}
.theme-toggle:hover {
background-color: var(--secondary-light);
transform: rotate(30deg);
}
.mobile-menu-btn {
display: none;
cursor: pointer;
font-size: 1.5rem;
color: var(--dark);
background: none;
border: none;
}
/* Active Link */
.nav-link.active {
color: var(--primary);
font-weight: 600;
}
/* Mobile Navigation */
@media (max-width: 768px) {
.main-nav {
position: fixed;
top: 70px;
left: -100%;
width: 80%;
height: calc(100vh - 70px);
background-color: var(--white);
transition: var(--transition);
box-shadow: var(--box-shadow);
z-index: 999;
padding: 20px;
overflow-y: auto;
}
.main-nav.active {
left: 0;
}
.main-nav ul {
flex-direction: column;
align-items: flex-start;
gap: 15px;
}
.mobile-menu-btn {
display: block;
}
}
</style>
</head>
<body>
<header class="main-header">
<div class="container header-container">
<a href="index.php" class="logo">
<span>✨ PortfolioHub</span>
</a>
<nav class="main-nav" id="mainNav">
<ul>
<li><!-- In your header.php file -->
<a href="<?php echo isset($_SESSION['user_id']) ? 'view_portfolio.php?user_id='.$_SESSION['user_id'] : 'index.php'; ?>" class="nav-link"><span>🏠</span> Home</a></li>
<?php if(isset($_SESSION['user_id'])): ?>
<!-- Logged-in user navigation -->
<li><a href="portfolio.php?user_id=<?php echo $_SESSION['user_id']; ?>" class="nav-link"><span>📁</span> Portfolio</a></li>
<li><a href="blog.php?user_id=<?php echo $_SESSION['user_id']; ?>" class="nav-link"><span>✍️</span> Blog</a></li>
<li><a href="#contact" class="nav-link"><span>✉️</span> Contact</a></li>
<li><a href="admin.php" class="btn admin-btn"><span>🔒</span> Admin</a></li>
<li><a href="logout.php" class="btn logout-btn"><span>🚪</span> Logout</a></li>
<?php else: ?>
<!-- Public profile navigation (when viewing someone's portfolio) -->
<?php if(isset($userId)): ?>
<li><a href="portfolio.php?user_id=<?php echo $userId; ?>" class="nav-link"><span>📁</span> Portfolio</a></li>
<li><a href="blog.php?user_id=<?php echo $userId; ?>" class="nav-link"><span>✍️</span> Blog</a></li>
<li><a href="#contact" class="nav-link"><span>✉️</span> Contact</a></li>
<?php else: ?>
<!-- Visitor navigation (not logged in and not viewing a profile) -->
<li><a href="login.php" class="nav-link"><span>🔑</span> Login</a></li>
<li><a href="register.php" class="nav-link"><span>✨</span> Sign Up</a></li>
<?php endif; ?>
<?php endif; ?>
<li>
<button class="theme-toggle" id="themeToggle">🌓</button>
</li>
</ul>
</nav>
<button class="mobile-menu-btn" id="mobileMenuBtn">
☰
</button>
</div>
</header>
<script>
// Mobile menu toggle
const mobileMenuBtn = document.getElementById('mobileMenuBtn');
const mainNav = document.getElementById('mainNav');
mobileMenuBtn.addEventListener('click', function() {
mainNav.classList.toggle('active');
this.textContent = mainNav.classList.contains('active') ? '✕' : '☰';
});
// Close mobile menu when clicking on a link
document.querySelectorAll('.nav-link, .btn').forEach(link => {
link.addEventListener('click', function() {
if (window.innerWidth <= 768) {
mainNav.classList.remove('active');
mobileMenuBtn.textContent = '☰';
}
});
});
// Theme toggle functionality
const themeToggle = document.getElementById('themeToggle');
// Check for saved theme preference
if (localStorage.getItem('theme') === 'dark') {
document.body.setAttribute('data-theme', 'dark');
themeToggle.textContent = '🌞';
}
themeToggle.addEventListener('click', function() {
if (document.body.getAttribute('data-theme') === 'dark') {
document.body.removeAttribute('data-theme');
localStorage.setItem('theme', 'light');
this.textContent = '🌓';
} else {
document.body.setAttribute('data-theme', 'dark');
localStorage.setItem('theme', 'dark');
this.textContent = '🌞';
}
});
// Add active class to current page link
document.querySelectorAll('.nav-link').forEach(link => {
if (link.href === window.location.href) {
link.classList.add('active');
}
});
</script>
