<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'db_connect.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
try {
if (empty($_POST['username']) || empty($_POST['email']) || empty($_POST['password']) || empty($_POST['confirm_password'])) {
throw new Exception("All fields are required");
}
$username = trim($_POST['username']);
$email = trim($_POST['email']);
$password = $_POST['password'];
$confirm_password = $_POST['confirm_password'];
if ($password !== $confirm_password) {
throw new Exception("Passwords do not match");
}
if (strlen($password) < 8) {
throw new Exception("Password must be at least 8 characters");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
throw new Exception("Invalid email format");
}
$stmt = $conn->prepare("SELECT UserID FROM Users WHERE EmailAddress = ?");
if (!$stmt) {
throw new Exception("Prepare failed: " . $conn->error);
}
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
throw new Exception("Email already registered");
}
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if (!$passwordHash) {
throw new Exception("Password hashing failed");
}
$stmt = $conn->prepare("INSERT INTO Users (Username, EmailAddress, Password) VALUES (?, ?, ?)");
if (!$stmt) {
throw new Exception("Prepare failed: " . $conn->error);
}
$stmt->bind_param("sss", $username, $email, $passwordHash);
if ($stmt->execute()) {
$user_id = $stmt->insert_id;
$_SESSION['user_id'] = $user_id;
$_SESSION['username'] = $username;
$_SESSION['email'] = $email;
header("Location: admin.php");
exit();
} else {
throw new Exception("Registration failed: " . $stmt->error);
}
} catch (Exception $e) {
$_SESSION['error'] = $e->getMessage();
header("Location: register.php");
exit();
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Registration</title>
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
--warning-light: #422006;
--info-light: #083344;
--success-light: #022c22;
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
.register-container {
width: 100%;
max-width: 450px;
animation: fadeIn 0.5s ease-out;
}
.register-card {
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
.register-card::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 4px;
background: linear-gradient(90deg, var(--primary), #5d7eff);
}
.register-header {
margin-bottom: 2rem;
}
.register-icon {
font-size: 2.5rem;
margin-bottom: 1rem;
color: var(--primary);
}
.register-title {
font-size: 1.75rem;
color: var(--dark);
margin-bottom: 0.5rem;
font-weight: 600;
}
.register-subtitle {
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
.password-strength {
height: 4px;
background-color: var(--gray-light);
border-radius: 2px;
margin-top: 0.5rem;
overflow: hidden;
}
.password-strength-bar {
height: 100%;
width: 0%;
background-color: var(--danger);
transition: var(--transition);
}
.password-requirements {
margin-top: 0.5rem;
font-size: 0.8rem;
color: var(--gray);
}
.requirement {
display: flex;
align-items: center;
margin-bottom: 0.25rem;
}
.requirement::before {
content: '○';
margin-right: 0.5rem;
font-size: 0.6rem;
}
.requirement.valid::before {
content: '✓';
color: var(--success);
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
.register-footer {
margin-top: 1.5rem;
color: var(--gray);
font-size: 0.9rem;
}
.register-footer a {
color: var(--primary);
text-decoration: none;
font-weight: 500;
transition: var(--transition);
}
.register-footer a:hover {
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
.register-card {
padding: 1.5rem;
}
.register-title {
font-size: 1.5rem;
}
}
</style>
</head>
<body>
<button class="theme-toggle" id="themeToggle">🌓</button>
<div class="register-container">
<div class="register-card">
<div class="register-header">
<div class="register-icon">📝</div>
<h1 class="register-title">Create Admin Account</h1>
<p class="register-subtitle">Fill in your details to register</p>
</div>
<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger">
<?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
</div>
<?php endif; ?>
<form method="POST" id="registrationForm">
<div class="form-group">
<label for="username">Username</label>
<input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required>
</div>
<div class="form-group">
<label for="email">Email Address</label>
<input type="email" class="form-control" id="email" name="email" placeholder="admin@example.com" required>
</div>
<div class="form-group">
<label for="password">Password</label>
<div class="password-container">
<input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required oninput="checkPasswordStrength()">
<button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
</div>
<div class="password-strength">
<div class="password-strength-bar" id="passwordStrengthBar"></div>
</div>
<div class="password-requirements">
<div class="requirement" id="lengthReq">At least 8 characters</div>
<div class="requirement" id="upperReq">Contains uppercase letter</div>
<div class="requirement" id="lowerReq">Contains lowercase letter</div>
<div class="requirement" id="numberReq">Contains number</div>
<div class="requirement" id="specialReq">Contains special character</div>
</div>
</div>
<div class="form-group">
<label for="confirm_password">Confirm Password</label>
<div class="password-container">
<input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="••••••••" required>
<button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁️</button>
</div>
</div>
<button type="submit" class="btn" id="registerBtn">Register</button>
</form>
<div class="register-footer">
Already have an account? <a href="login.php">Login here</a>
</div>
</div>
</div>
<script>
function togglePassword(fieldId) {
const passwordField = document.getElementById(fieldId);
const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
passwordField.setAttribute('type', type);
const toggleBtn = passwordField.nextElementSibling;
toggleBtn.textContent = type === 'password' ? '👁️' : '🔒';
}
function checkPasswordStrength() {
const password = document.getElementById('password').value;
const strengthBar = document.getElementById('passwordStrengthBar');
const requirements = {
length: password.length >= 8,
upper: /[A-Z]/.test(password),
lower: /[a-z]/.test(password),
number: /[0-9]/.test(password),
special: /[^A-Za-z0-9]/.test(password)
};
document.getElementById('lengthReq').classList.toggle('valid', requirements.length);
document.getElementById('upperReq').classList.toggle('valid', requirements.upper);
document.getElementById('lowerReq').classList.toggle('valid', requirements.lower);
document.getElementById('numberReq').classList.toggle('valid', requirements.number);
document.getElementById('specialReq').classList.toggle('valid', requirements.special);
const strength = Object.values(requirements).filter(Boolean).length;
let color, width;
switch(strength) {
case 0:
case 1:
color = 'var(--danger)';
width = '25%';
break;
case 2:
color = 'var(--warning)';
width = '50%';
break;
case 3:
color = 'var(--info)';
width = '75%';
break;
case 4:
color = 'var(--success)';
width = '100%';
break;
}
strengthBar.style.backgroundColor = color;
strengthBar.style.width = width;
}
document.getElementById('registrationForm').addEventListener('submit', function(e) {
const password = document.getElementById('password').value;
const confirmPassword = document.getElementById('confirm_password').value;
if (password !== confirmPassword) {
e.preventDefault();
alert('Passwords do not match');
return false;
}
if (password.length < 8) {
e.preventDefault();
alert('Password must be at least 8 characters');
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
</script>
</body>
</html>
