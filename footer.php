<?php
// footer.php
?>
<footer class="main-footer">
<div class="container">
<div class="footer-content">
<div class="footer-column">
<h3>About PortfolioHub</h3>
<p><?php echo htmlspecialchars($footer_profile['Bio'] ?? 'A platform connecting talented professionals with opportunities worldwide. 🌍'); ?></p>
<div class="contact-info">
<?php if (!empty($footer_profile['Email'])): ?>
<div class="contact-item">
<span class="contact-icon">📧</span>
<a href="mailto:<?php echo htmlspecialchars($footer_profile['Email']); ?>">
<?php echo htmlspecialchars($footer_profile['Email']); ?>
</a>
</div>
<?php endif; ?>
<?php if (!empty($footer_profile['Phone'])): ?>
<div class="contact-item">
<span class="contact-icon">📞</span>
<a href="tel:<?php echo htmlspecialchars($footer_profile['Phone']); ?>">
<?php echo htmlspecialchars($footer_profile['Phone']); ?>
</a>
</div>
<?php endif; ?>
</div>
</div>
<div class="footer-column">
<h3>Quick Links</h3>
<ul class="footer-links">
<li><a href="index.php"><span class="link-icon">🏠</span> Home</a></li>
<?php if(isset($_SESSION['user_id'])): ?>
<!-- Logged-in user links -->
<li><a href="portfolio.php?user_id=<?php echo $_SESSION['user_id']; ?>"><span class="link-icon">📂</span> Portfolio</a></li>
<li><a href="blog.php?user_id=<?php echo $_SESSION['user_id']; ?>"><span class="link-icon">📝</span> Blog</a></li>
<li><a href="admin.php"><span class="link-icon">🔒</span> Admin</a></li>
<?php elseif(isset($userId)): ?>
<!-- Public profile links (when viewing someone's portfolio) -->
<li><a href="portfolio.php?user_id=<?php echo $userId; ?>"><span class="link-icon">📂</span> Portfolio</a></li>
<li><a href="blog.php?user_id=<?php echo $userId; ?>"><span class="link-icon">📝</span> Blog</a></li>
<?php else: ?>
<!-- Visitor links (not logged in and not viewing a profile) -->
<li><a href="login.php"><span class="link-icon">🔑</span> Login</a></li>
<li><a href="register.php"><span class="link-icon">✨</span> Sign Up</a></li>
<?php endif; ?>
<li><a href="#contact"><span class="link-icon">✉️</span> Contact</a></li>
</ul>
</div>
<div class="footer-column">
<h3>Connect</h3>
<ul class="footer-links">
<li><a href="login.php"><span class="link-icon">🔑</span> Login</a></li>
<li><a href="register.php"><span class="link-icon">✨</span> Register</a></li>
<?php if(isset($_SESSION['user_id'])): ?>
<li><a href="logout.php"><span class="link-icon">🚪</span> Logout</a></li>
<?php endif; ?>
</ul>
<div class="theme-toggle-container">
<button class="theme-toggle" id="footerThemeToggle">
<span class="theme-icon">🌓</span> Toggle Theme
</button>
</div>
</div>
</div>
<div class="footer-bottom">
<p>&copy; <?php echo date('Y'); ?> PortfolioHub. All rights reserved. 🚀</p>
</div>
</div>
</footer>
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
.main-footer {
background: var(--white);
color: var(--dark);
padding: 60px 0 20px;
box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08);
transition: var(--transition);
}
.footer-content {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
gap: 40px;
margin-bottom: 40px;
}
.footer-column h3 {
font-size: 1.3rem;
margin-bottom: 20px;
position: relative;
padding-bottom: 10px;
}
.footer-column h3::after {
content: '';
position: absolute;
bottom: 0;
left: 0;
width: 50px;
height: 3px;
background: linear-gradient(45deg, var(--primary), var(--accent));
}
.footer-column p {
margin-bottom: 20px;
opacity: 0.9;
}
.footer-links {
list-style: none;
padding-left: 0;
}
.footer-links li {
margin-bottom: 12px;
}
.footer-links a {
color: var(--dark);
text-decoration: none;
transition: var(--transition);
display: flex;
align-items: center;
gap: 8px;
opacity: 0.9;
}
.footer-links a:hover {
opacity: 1;
transform: translateX(5px);
color: var(--primary);
}
.contact-info {
margin: 20px 0;
}
.contact-item {
display: flex;
align-items: center;
gap: 10px;
margin-bottom: 15px;
}
.contact-item a {
color: var(--dark);
text-decoration: none;
transition: var(--transition);
}
.contact-item a:hover {
color: var(--primary);
}
.contact-icon {
font-size: 1.1rem;
color: var(--primary);
}
.theme-toggle-container {
margin-top: 25px;
}
.theme-toggle {
background: var(--primary-light);
color: var(--primary);
border: none;
padding: 30px 60px;
border-radius: var(--border-radius);
cursor: pointer;
display: flex;
align-items: center;
gap: 10px;
transition: var(--transition);
font-weight: 200;
}
.theme-toggle:hover {
background: var(--primary);
color: var(--white);
}
.theme-icon {
font-size: 1.1rem;
}
.footer-bottom {
text-align: center;
padding-top: 20px;
border-top: 1px solid var(--gray-light);
font-size: 0.9rem;
opacity: 0.8;
}
/* Responsive Design */
@media (max-width: 768px) {
.footer-content {
grid-template-columns: 1fr;
}
}
</style>
<script>
// Theme Toggle
const footerThemeToggle = document.getElementById('footerThemeToggle');
const themeIcon = footerThemeToggle.querySelector('.theme-icon');
// Check for saved theme preference
const currentTheme = localStorage.getItem('theme') || 'light';
document.body.setAttribute('data-theme', currentTheme);
themeIcon.textContent = currentTheme === 'dark' ? '🌞' : '🌓';
footerThemeToggle.addEventListener('click', function() {
const currentTheme = document.body.getAttribute('data-theme');
if (currentTheme === 'dark') {
document.body.setAttribute('data-theme', 'light');
localStorage.setItem('theme', 'light');
themeIcon.textContent = '🌓';
} else {
document.body.setAttribute('data-theme', 'dark');
localStorage.setItem('theme', 'dark');
themeIcon.textContent = '🌞';
}
});
</script>
</body>
</html>
