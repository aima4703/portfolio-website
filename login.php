<?php
session_start();
require_once 'db_connect.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$email = $_POST['email'];
$password = $_POST['password'];
$stmt = $conn->prepare("SELECT * FROM Users WHERE EmailAddress = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 1) {
$user = $result->fetch_assoc();
if (password_verify($password, $user['Password'])) {
$_SESSION['user_id'] = $user['UserID'];
$_SESSION['username'] = $user['Username'];
$_SESSION['email'] = $user['EmailAddress'];
header("Location: admin.php");
exit();
}
}
$_SESSION['error'] = "Invalid email or password";
header("Location: login.php");
exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<style>
:root {
--primary: #5a67d8;
--primary-light: #e0e7ff;
--primary-dark: #434190;
--secondary: #64748b;
--secondary-light: #f1f5f9;
--success: #10b981;
--danger: #ef4444;
--danger-light: #fee2e2;
--light: #f8fafc;
--dark: #1e293b;
--white: #ffffff;
--gray: #94a3b8;
--gray-light: #e2e8f0;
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
--danger-light: #7f1d1d;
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
display: flex;
justify-content: center;
align-items: center;
min-height: 100vh;
padding: 20px;
background-image:
linear-gradient(rgba(74, 107, 255, 0.05) 1px, transparent 1px),
linear-gradient(90deg, rgba(74, 107, 255, 0.05) 1px, transparent 1px);
background-size: 20px 20px;
transition: var(--transition);
}
.login-container {
width: 100%;
max-width: 400px;
animation: fadeIn 0.5s ease-out;
}
.login-card {
background-color: var(--white);
border-radius: var(--border-radius);
box-shadow: var(--box-shadow);
padding: 2.5rem;
text-align: center;
position: relative;
overflow: hidden;
border: 1px solid var(--gray-light);
transition: var(--transition);
}
.login-card::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 4px;
background: linear-gradient(90deg, var(--primary), #5d7eff);
}
.login-header {
margin-bottom: 2rem;
}
.login-icon {
font-size: 2.5rem;
margin-bottom: 1rem;
color: var(--primary);
}
.login-title {
font-size: 1.75rem;
color: var(--dark);
margin-bottom: 0.5rem;
font-weight: 600;
}
.login-subtitle {
color: var(--gray);
font-size: 0.95rem;
}
.alert {
padding: 0.75rem 1rem;
border-radius: var(--border-radius);
margin-bottom: 1.5rem;
font-size: 0.9rem;
text-align: left;
}
.alert-danger {
background-color: var(--danger-light);
color: var(--danger);
border-left: 4px solid var(--danger);
}
.form-group {
margin-bottom: 1.25rem;
text-align: left;
}
.form-group label {
display: block;
margin-bottom: 0.5rem;
font-weight: 500;
color: var(--dark);
font-size: 0.95rem;
}
.form-control {
width: 100%;
padding: 0.75rem 1rem;
border: 1px solid var(--gray-light);
border-radius: var(--border-radius);
font-family: inherit;
transition: var(--transition);
background-color: var(--white);
color: var(--dark);
}
.form-control:focus {
border-color: var(--primary);
outline: none;
box-shadow: 0 0 0 3px var(--primary-light);
}
.password-container {
position: relative;
}
.toggle-password {
position: absolute;
right: 1rem;
top: 50%;
transform: translateY(-50%);
cursor: pointer;
color: var(--gray);
background: none;
border: none;
font-size: 1rem;
}
.btn {
display: block;
width: 100%;
background-color: var(--primary);
color: var(--white);
padding: 0.75rem;
border-radius: var(--border-radius);
font-weight: 500;
transition: var(--transition);
border: none;
cursor: pointer;
font-size: 1rem;
margin-top: 1rem;
}
.btn:hover {
background-color: var(--primary-dark);
transform: translateY(-2px);
box-shadow: 0 4px 12px rgba(74, 107, 255, 0.2);
}
.login-footer {
margin-top: 1.5rem;
color: var(--gray);
font-size: 0.9rem;
}
.login-footer a {
color: var(--primary);
text-decoration: none;
font-weight: 500;
transition: var(--transition);
}
.login-footer a:hover {
text-decoration: underline;
}
.theme-toggle {
position: absolute;
top: 20px;
right: 20px;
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
z-index: 10;
}
.theme-toggle:hover {
background-color: var(--secondary-light);
transform: rotate(30deg);
}
@keyframes fadeIn {
from {
opacity: 0;
transform: translateY(10px);
}
to {
opacity: 1;
transform: translateY(0);
}
}
@media (max-width: 480px) {
.login-card {
padding: 1.5rem;
}
.login-title {
font-size: 1.5rem;
}
}
</style>
</head>
<body>
<button class="theme-toggle" id="themeToggle">🌓</button>
<div class="login-container">
<div class="login-card">
<div class="login-header">
<div class="login-icon">🔐</div>
<h1 class="login-title">Admin Login</h1>
<p class="login-subtitle">Enter your credentials to continue</p>
</div>
<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger">
<?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
</div>
<?php endif; ?>
<form method="POST">
<div class="form-group">
<label for="email">Email Address</label>
<input type="email" class="form-control" id="email" name="email" placeholder="admin@example.com" required>
</div>
<div class="form-group">
<label for="password">Password</label>
<div class="password-container">
<input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
<button type="button" class="toggle-password" onclick="togglePassword()">👁️</button>
</div>
</div>
<button type="submit" class="btn">Sign In</button>
</form>
<div class="login-footer">
Don't have an account? <a href="register.php">Register now</a>
</div>
</div>
</div>
<script>
function togglePassword() {
const passwordField = document.getElementById('password');
const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
passwordField.setAttribute('type', type);
const toggleBtn = document.querySelector('.toggle-password');
toggleBtn.textContent = type === 'password' ? '👁️' : '🔒';
}
// Theme Toggle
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
</script>
</body>
</html>
