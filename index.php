<?php
require_once 'db_connect.php';
$users = [];
$projects = [];
$blogs = [];
$featured = [];
$error = '';
try {
if (!$conn) {
throw new Exception("Database connection failed: " . mysqli_connect_error());
}
// Query 1: Get all users with their profiles and skills
$usersQuery = "
SELECT
u.UserID,
u.Username,
p.Name,
p.ImageURL,
p.Bio,
GROUP_CONCAT(DISTINCT s.SkillName ORDER BY s.SkillLevel DESC SEPARATOR ', ') AS TopSkills,
(SELECT COUNT(*) FROM Projects WHERE UserID = u.UserID) AS ProjectCount,
(SELECT COUNT(*) FROM Experience WHERE UserID = u.UserID) AS ExperienceCount,
(SELECT COUNT(*) FROM Certifications WHERE UserID = u.UserID) AS CertificationCount
FROM Users u
LEFT JOIN Profile p ON u.UserID = p.UserID
LEFT JOIN Skills s ON u.UserID = s.UserID
GROUP BY u.UserID
ORDER BY u.CreatedAt DESC
LIMIT 12
";
$usersResult = $conn->query($usersQuery);
if (!$usersResult) {
throw new Exception("Users query failed: " . $conn->error);
}
$users = $usersResult->fetch_all(MYSQLI_ASSOC);
// Query 2: Get featured projects
$projectsQuery = "
SELECT
p.ProjectID,
p.ProjectName,
p.Description,
p.Rating,
u.Username,
u.UserID,
pr.ImageURL AS UserImage,
m.FilePath AS ProjectImage,
GROUP_CONCAT(DISTINCT c.CategoryName SEPARATOR ', ') AS Categories
FROM Projects p
JOIN Users u ON p.UserID = u.UserID
JOIN Profile pr ON u.UserID = pr.UserID
LEFT JOIN Media m ON p.MediaID = m.MediaID
LEFT JOIN ProjectCategories pc ON p.ProjectID = pc.ProjectID
LEFT JOIN Categories c ON pc.CategoryID = c.CategoryID
WHERE m.MediaType = 'image' OR m.MediaID IS NULL
GROUP BY p.ProjectID
ORDER BY p.Rating DESC
LIMIT 8
";
$projectsResult = $conn->query($projectsQuery);
if (!$projectsResult) {
throw new Exception("Projects query failed: " . $conn->error);
}
$projects = $projectsResult->fetch_all(MYSQLI_ASSOC);
// Query 3: Get featured blogs
$blogsQuery = "
SELECT
b.BlogID,
b.Title,
SUBSTRING(b.Content, 1, 150) AS Excerpt,
u.Username,
p.ImageURL AS AuthorImage,
m.FilePath AS BlogImage,
b.CreatedAt
FROM Blogs b
JOIN Users u ON b.UserID = u.UserID
JOIN Profile p ON u.UserID = p.UserID
LEFT JOIN Media m ON b.MediaID = m.MediaID
ORDER BY b.CreatedAt DESC
LIMIT 3
";
$blogsResult = $conn->query($blogsQuery);
if (!$blogsResult) {
throw new Exception("Blogs query failed: " . $conn->error);
}
$blogs = $blogsResult->fetch_all(MYSQLI_ASSOC);
// Query 4: Get featured showcase (top rated projects and users)
$featuredQuery = "
(SELECT
'project' AS type,
p.ProjectID AS id,
p.ProjectName AS title,
p.Description AS description,
m.FilePath AS image,
p.Rating AS rating,
u.Username,
pr.ImageURL AS userImage
FROM Projects p
JOIN Users u ON p.UserID = u.UserID
JOIN Profile pr ON u.UserID = pr.UserID
LEFT JOIN Media m ON p.MediaID = m.MediaID
ORDER BY p.Rating DESC
LIMIT 2)
UNION ALL
(SELECT
'user' AS type,
u.UserID AS id,
p.Name AS title,
p.Bio AS description,
p.ImageURL AS image,
(SELECT AVG(Rating) FROM Projects WHERE UserID = u.UserID) AS rating,
u.Username,
p.ImageURL AS userImage
FROM Users u
JOIN Profile p ON u.UserID = p.UserID
WHERE (SELECT COUNT(*) FROM Projects WHERE UserID = u.UserID) > 0
ORDER BY rating DESC
LIMIT 2)
ORDER BY rating DESC
LIMIT 4
";
$featuredResult = $conn->query($featuredQuery);
if (!$featuredResult) {
throw new Exception("Featured query failed: " . $conn->error);
}
$featured = $featuredResult->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
$error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PortfolioHub | Discover Creative Work</title>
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
--accent: #8b5cf6;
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
line-height: 1.7;
transition: var(--transition);
overflow-x: hidden;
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
.header-content {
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
.nav-links {
display: flex;
align-items: center;
gap: 25px;
}
.nav-links a {
color: var(--dark);
text-decoration: none;
font-weight: 500;
transition: var(--transition);
display: flex;
align-items: center;
gap: 8px;
position: relative;
}
.nav-links a::after {
content: '';
position: absolute;
bottom: -5px;
left: 0;
width: 0;
height: 2px;
background: var(--primary);
transition: var(--transition);
}
.nav-links a:hover::after {
width: 100%;
}
.nav-links a:hover {
color: var(--primary);
}
.login-btn {
background: linear-gradient(45deg, var(--primary));
color: var(--white); /* This ensures the text color is white */
padding: 10px 24px;
border-radius: 50px;
font-weight: 600;
transition: var(--transition);
border: none;
cursor: pointer;
text-decoration: none;
display: inline-block;
box-shadow: 0 4px 15px rgba(90, 103, 216, 0.3);
}
.login-btn:hover {
transform: translateY(-2px);
box-shadow: 0 8px 25px rgba(90, 103, 216, 0.4);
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
/* Featured Showcase */
.showcase-section {
padding: 60px 0 40px;
position: relative;
overflow: hidden;
}
.showcase-title {
text-align: center;
margin-bottom: 40px;
position: relative;
}
.showcase-title h2 {
font-size: 2.8rem;
margin-bottom: 15px;
background: linear-gradient(45deg, var(--primary), var(--accent));
-webkit-background-clip: text;
background-clip: text;
color: transparent;
display: inline-block;
}
.showcase-title p {
color: var(--secondary);
max-width: 700px;
margin: 0 auto;
font-size: 1.2rem;
}
.showcase-grid {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
gap: 30px;
margin-top: 50px;
}
.showcase-card {
background: var(--white);
border-radius: var(--border-radius);
overflow: hidden;
box-shadow: var(--box-shadow);
transition: var(--transition);
position: relative;
z-index: 1;
border: 1px solid var(--gray-light);
}
.showcase-card::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: linear-gradient(135deg, rgba(90, 103, 216, 0.1), rgba(139, 92, 246, 0.1));
z-index: -1;
opacity: 0;
transition: var(--transition);
}
.showcase-card:hover::before {
opacity: 1;
}
.showcase-card:hover {
transform: translateY(-10px);
box-shadow: var(--box-shadow-lg);
}
.showcase-img {
height: 220px;
overflow: hidden;
position: relative;
}
.showcase-img img {
width: 100%;
height: 100%;
object-fit: cover;
transition: var(--transition);
}
.showcase-card:hover .showcase-img img {
transform: scale(1.1);
}
.showcase-badge {
position: absolute;
top: 15px;
right: 15px;
background: var(--primary);
color: var(--white);
padding: 5px 15px;
border-radius: 50px;
font-size: 0.8rem;
font-weight: 600;
text-transform: uppercase;
letter-spacing: 1px;
}
.showcase-content {
padding: 25px;
position: relative;
}
.showcase-rating {
position: absolute;
top: -20px;
right: 20px;
background: var(--white);
width: 40px;
height: 40px;
border-radius: 50%;
display: flex;
align-items: center;
justify-content: center;
font-weight: 700;
color: var(--primary);
box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
border: 2px solid var(--primary);
}
.showcase-title {
font-size: 1.5rem;
margin-bottom: 10px;
color: var(--dark);
}
.showcase-desc {
color: var(--secondary);
margin-bottom: 20px;
display: -webkit-box;
-webkit-line-clamp: 3;
-webkit-box-orient: vertical;
overflow: hidden;
}
.showcase-author {
display: flex;
align-items: center;
gap: 10px;
margin-top: 15px;
padding-top: 15px;
border-top: 1px solid var(--gray-light);
}
.author-img {
width: 36px;
height: 36px;
border-radius: 50%;
object-fit: cover;
border: 2px solid var(--primary-light);
}
.author-name {
font-size: 0.9rem;
color: var(--secondary);
}
.view-btn {
display: inline-block;
padding: 8px 20px;
background: var(--primary);
color: var(--white);
border-radius: 50px;
text-decoration: none;
font-weight: 600;
transition: var(--transition);
margin-top: 15px;
font-size: 0.9rem;
}
.view-btn:hover {
background: var(--primary-dark);
transform: translateY(-2px);
box-shadow: 0 5px 15px rgba(90, 103, 216, 0.3);
}
/* Floating Elements */
.floating-element {
position: absolute;
border-radius: 50%;
filter: blur(60px);
opacity: 0.3;
z-index: -1;
}
.floating-1 {
width: 300px;
height: 300px;
background: var(--primary);
top: 10%;
left: 5%;
animation: float 8s ease-in-out infinite;
}
.floating-2 {
width: 400px;
height: 400px;
background: var(--accent);
bottom: 10%;
right: 5%;
animation: float 10s ease-in-out infinite reverse;
}
@keyframes float {
0%, 100% { transform: translateY(0) translateX(0); }
50% { transform: translateY(-50px) translateX(20px); }
}
/* Section Styles */
.section {
padding: 80px 0;
position: relative;
}
.section-title {
text-align: center;
margin-bottom: 60px;
}
.section-title h2 {
font-size: 2.5rem;
position: relative;
display: inline-block;
margin-bottom: 20px;
}
.section-title h2::after {
content: '';
position: absolute;
bottom: -10px;
left: 50%;
transform: translateX(-50%);
width: 80px;
height: 4px;
background: linear-gradient(45deg, var(--primary), var(--accent));
border-radius: 2px;
}
.section-title p {
color: var(--secondary);
max-width: 700px;
margin: 0 auto;
font-size: 1.1rem;
}
/* Portfolio Grid */
.portfolio-grid {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
gap: 30px;
}
.portfolio-card {
background: var(--white);
border-radius: var(--border-radius);
overflow: hidden;
box-shadow: var(--box-shadow);
transition: var(--transition);
position: relative;
z-index: 1;
}
.portfolio-card::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 5px;
background: linear-gradient(45deg, var(--primary), var(--accent));
}
.portfolio-card:hover {
transform: translateY(-10px);
box-shadow: var(--box-shadow-lg);
}
.portfolio-img {
height: 250px;
overflow: hidden;
position: relative;
display: flex;
align-items: flex-start;
justify-content: center;
}
.portfolio-img img {
width: 100%;
height: 100%;
object-fit: cover;
object-position: center top;
}
.portfolio-card:hover .portfolio-img img {
transform: scale(1.05);
}
.portfolio-content {
padding: 25px;
}
.portfolio-name {
font-size: 1.5rem;
margin-bottom: 10px;
display: flex;
align-items: center;
gap: 10px;
}
.portfolio-bio {
color: var(--secondary);
margin-bottom: 15px;
display: -webkit-box;
-webkit-line-clamp: 3;
-webkit-box-orient: vertical;
overflow: hidden;
}
.portfolio-stats {
display: flex;
gap: 15px;
margin-bottom: 15px;
font-size: 0.9rem;
flex-wrap: wrap;
}
.stat-item {
display: flex;
align-items: center;
gap: 5px;
background: var(--secondary-light);
padding: 5px 12px;
border-radius: 50px;
font-size: 0.85rem;
}
.portfolio-skills {
display: flex;
flex-wrap: wrap;
gap: 8px;
margin-bottom: 20px;
}
.skill-tag {
background: linear-gradient(45deg, var(--primary-light), var(--primary));
color: var(--white);
padding: 5px 15px;
border-radius: 50px;
font-size: 0.85rem;
font-weight: 500;
}
/* Projects Section */
.projects-grid {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
gap: 25px;
}
.project-card {
background: var(--white);
border-radius: var(--border-radius);
overflow: hidden;
box-shadow: var(--box-shadow);
transition: var(--transition);
position: relative;
}
.project-card:hover {
transform: translateY(-5px);
box-shadow: var(--box-shadow-lg);
}
.project-img {
height: 200px;
overflow: hidden;
position: relative;
}
.project-img img {
width: 100%;
height: 100%;
object-fit: cover;
transition: var(--transition);
}
.project-card:hover .project-img img {
transform: scale(1.05);
}
.project-content {
padding: 20px;
}
.project-title {
font-size: 1.3rem;
margin-bottom: 10px;
}
.project-stats {
display: grid;
grid-template-columns: 1fr 1fr;
gap: 15px;
margin-bottom: 15px;
}
.stat-box {
text-align: center;
background: var(--secondary-light);
padding: 10px;
border-radius: var(--border-radius-sm);
}
.stat-number {
font-size: 1.5rem;
font-weight: 700;
color: var(--primary);
}
.stat-label {
font-size: 0.8rem;
color: var(--secondary);
}
.project-author {
display: flex;
align-items: center;
gap: 10px;
margin-top: 15px;
padding-top: 15px;
border-top: 1px solid var(--gray-light);
}
.author-img {
width: 30px;
height: 30px;
border-radius: 50%;
object-fit: cover;
}
.author-name {
font-size: 0.9rem;
color: var(--secondary);
}
/* Blogs Section */
.blogs-grid {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
gap: 30px;
}
.blog-card {
background: var(--white);
border-radius: var(--border-radius);
overflow: hidden;
box-shadow: var(--box-shadow);
transition: var(--transition);
}
.blog-card:hover {
transform: translateY(-5px);
box-shadow: var(--box-shadow-lg);
}
.blog-img {
height: 200px;
overflow: hidden;
}
.blog-img img {
width: 100%;
height: 100%;
object-fit: cover;
transition: var(--transition);
}
.blog-card:hover .blog-img img {
transform: scale(1.05);
}
.blog-content {
padding: 25px;
}
.blog-title {
font-size: 1.3rem;
margin-bottom: 15px;
}
.blog-author {
display: flex;
align-items: center;
gap: 10px;
margin-bottom: 15px;
}
.author-img {
width: 40px;
height: 40px;
border-radius: 50%;
object-fit: cover;
}
.blog-excerpt {
color: var(--secondary);
margin-bottom: 20px;
}
/* Error Message */
.error-message {
background-color: var(--danger-light);
color: var(--danger);
padding: 20px;
border-radius: var(--border-radius);
margin: 20px 0;
text-align: center;
border-left: 4px solid var(--danger);
}
/* Call to Action */
.cta-section {
background: linear-gradient(135deg, var(--primary-dark), var(--primary));
color: var(--white);
text-align: center;
padding: 100px 0;
margin-bottom: 80px;
border-radius: var(--border-radius);
position: relative;
overflow: hidden;
}
.cta-content {
max-width: 800px;
margin: 0 auto;
position: relative;
z-index: 2;
}
.cta-title {
font-size: 2.5rem;
margin-bottom: 20px;
}
.cta-buttons {
display: flex;
gap: 20px;
justify-content: center;
margin-top: 30px;
}
.cta-btn {
padding: 12px 30px;
border-radius: 50px;
font-weight: 600;
text-decoration: none;
transition: var(--transition);
}
.cta-btn-primary {
background-color: var(--white);
color: var(--primary);
box-shadow: 0 5px 20px rgba(255, 255, 255, 0.3);
}
.cta-btn-secondary {
background-color: transparent;
color: var(--white);
border: 2px solid var(--white);
}
.cta-btn-primary:hover {
transform: translateY(-3px);
box-shadow: 0 8px 25px rgba(255, 255, 255, 0.4);
}
.cta-btn-secondary:hover {
background-color: rgba(255, 255, 255, 0.1);
transform: translateY(-3px);
}
/* Footer Styles */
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
.footer-bottom {
text-align: center;
padding-top: 20px;
border-top: 1px solid var(--gray-light);
font-size: 0.9rem;
opacity: 0.8;
}
/* Animations */
@keyframes fadeIn {
from { opacity: 0; transform: translateY(20px); }
to { opacity: 1; transform: translateY(0); }
}
@keyframes fadeInDown {
from {
opacity: 0;
transform: translateY(-20px);
}
to {
opacity: 1;
transform: translateY(0);
}
}
/* Responsive Design */
@media (max-width: 768px) {
.portfolio-grid,
.projects-grid,
.blogs-grid,
.showcase-grid {
grid-template-columns: 1fr;
}
.header-content {
flex-direction: column;
gap: 20px;
}
.nav-links {
flex-wrap: wrap;
justify-content: center;
}
.section-title h2 {
font-size: 2rem;
}
.footer-content {
grid-template-columns: 1fr;
}
.cta-buttons {
flex-direction: column;
align-items: center;
}
}
</style>
</head>
<body>
<header class="main-header">
<div class="container">
<div class="header-content">
<a href="index.php" class="logo">
<span>✨ PortfolioHub</span>
</a>
<nav class="nav-links">
<a href="#Portfolios">Professionals</a>
<a href="#projects">Projects</a>
<a href="#blogs">Blogs</a>
<button class="theme-toggle" id="themeToggle">🌓</button>
<a href="login.php" class="login-btn" style="color: white;">Login</a>
<a href="register.php" class="login-btn" style="background: linear-gradient(45deg, var(--accent), var(--primary-dark)); color: white;">Sign Up</a>
</nav>
</div>
</div>
</header>
<main class="container">
<?php if ($error): ?>
<div class="error-message">
<h3>Database Error</h3>
<p><?php echo htmlspecialchars($error); ?></p>
<p>Please try again later or contact support.</p>
</div>
<?php else: ?>
<section id="professionals" class="section">
<div class="container">
<div class="section-title">
<h2>All Featured Professionals</h2>
<p>Connect with talented individuals across various industries</p>
</div>
<?php if (empty($users)): ?>
<div class="error-message">
<h3>No Portfolios Found</h3>
<p>We couldn't find any professional profiles to display.</p>
</div>
<?php else: ?>
<div class="portfolio-grid">
<?php foreach ($users as $user): ?>
<div class="portfolio-card">
<div class="portfolio-img">
<?php if (!empty($user['ImageURL'])): ?>
<img src="<?php echo htmlspecialchars($user['ImageURL']); ?>" alt="<?php echo htmlspecialchars($user['Name'] ?? $user['Username']); ?>">
<?php else: ?>
<img src="https://via.placeholder.com/400x300?text=No+Image" alt="Profile Image">
<?php endif; ?>
</div>
<div class="portfolio-content">
<h3 class="portfolio-name">
<?php echo htmlspecialchars($user['Name'] ?? $user['Username']); ?>
</h3>
<?php if (!empty($user['Bio'])): ?>
<p class="portfolio-bio"><?php echo htmlspecialchars($user['Bio']); ?></p>
<?php endif; ?>
<div class="portfolio-stats">
<span class="stat-item">
📊 <?php echo $user['ProjectCount'] ?? 0; ?> Projects
</span>
<span class="stat-item">
🏆 <?php echo $user['ExperienceCount'] ?? 0; ?> Experiences
</span>
<span class="stat-item">
🎓 <?php echo $user['CertificationCount'] ?? 0; ?> Certifications
</span>
</div>
<?php if (!empty($user['TopSkills'])): ?>
<div class="portfolio-skills">
<?php
$skills = explode(',', $user['TopSkills']);
foreach(array_slice($skills, 0, 4) as $skill): ?>
<span class="skill-tag"><?php echo htmlspecialchars(trim($skill)); ?></span>
<?php endforeach; ?>
</div>
<?php endif; ?>
<a href="view_portfolio.php?user_id=<?php echo $user['UserID']; ?>" class="view-btn">
👀 View Portfolio
</a>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</section>
<section id="projects" class="section">
<div class="container">
<div class="section-title">
<h2>All Featured Projects</h2>
<p>Explore trending work from our community</p>
</div>
<?php if (empty($projects)): ?>
<div class="error-message">
<h3>No Projects Found</h3>
<p>We couldn't find any projects to display.</p>
</div>
<?php else: ?>
<div class="projects-grid">
<?php foreach ($projects as $project): ?>
<div class="project-card">
<div class="project-img">
<?php if (!empty($project['ProjectImage'])): ?>
<img src="<?php echo htmlspecialchars($project['ProjectImage']); ?>" alt="<?php echo htmlspecialchars($project['ProjectName']); ?>">
<?php else: ?>
<img src="https://via.placeholder.com/600x400?text=Project" alt="Project Image">
<?php endif; ?>
</div>
<div class="project-content">
<h3 class="project-title"><?php echo htmlspecialchars($project['ProjectName']); ?></h3>
<div class="project-stats">
<div class="stat-box">
<div class="stat-number">⭐ <?php echo $project['Rating'] ?? 0; ?></div>
<div class="stat-label">Rating</div>
</div>
<div class="stat-box">
<div class="stat-number">👁️ <?php echo rand(100, 2000); ?></div>
<div class="stat-label">Views</div>
</div>
</div>
<div class="project-author">
<img src="<?php echo htmlspecialchars($project['UserImage'] ?? 'https://via.placeholder.com/50?text=User'); ?>" class="author-img" alt="<?php echo htmlspecialchars($project['Username']); ?>">
<span class="author-name"><?php echo htmlspecialchars($project['Username']); ?></span>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</section>
<section id="blogs" class="section">
<div class="container">
<div class="section-title">
<h2>All Featured Blogs</h2>
<p>Discover insights from our community members</p>
</div>
<?php if (empty($blogs)): ?>
<div class="error-message">
<h3>No Blogs Found</h3>
<p>We couldn't find any blogs to display.</p>
</div>
<?php else: ?>
<div class="blogs-grid">
<?php foreach ($blogs as $blog): ?>
<div class="blog-card">
<div class="blog-img">
<?php if (!empty($blog['BlogImage'])): ?>
<img src="<?php echo htmlspecialchars($blog['BlogImage']); ?>" alt="<?php echo htmlspecialchars($blog['Title']); ?>">
<?php else: ?>
<img src="https://via.placeholder.com/600x400?text=Blog" alt="Blog Image">
<?php endif; ?>
</div>
<div class="blog-content">
<h3 class="blog-title">
<?php echo htmlspecialchars($blog['Title']); ?>
</h3>
<div class="blog-author">
<img src="<?php echo htmlspecialchars($blog['AuthorImage'] ?? 'https://via.placeholder.com/50?text=User'); ?>" class="author-img" alt="<?php echo htmlspecialchars($blog['Username']); ?>">
<span>✍️ <?php echo htmlspecialchars($blog['Username']); ?></span>
</div>
<p class="blog-excerpt">
<?php echo htmlspecialchars($blog['Excerpt']); ?>...
</p>
<a href="view_blog.php?id=<?php echo $blog['BlogID']; ?>" style="color: var(--primary); text-decoration: none; font-weight: 600;">
📖 Read More
</a>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</section>
<section class="cta-section">
<div class="container">
<div class="cta-content">
<h2 class="cta-title">Ready to showcase your work? 🚀</h2>
<p>Join thousands of professionals who are already sharing their portfolios and getting discovered</p>
<div class="cta-buttons">
<a href="register.php" class="cta-btn cta-btn-primary">✨ Sign Up Free</a>
<a href="#professionals" class="cta-btn cta-btn-secondary">🌟 Explore More</a>
</div>
</div>
</div>
</section>
<?php endif; ?>
</main>
<footer class="main-footer">
<div class="container">
<div class="footer-content">
<div class="footer-column">
<h3>About PortfolioHub</h3>
<p>A platform connecting talented professionals with opportunities worldwide. 🌍</p>
</div>
<div class="footer-column">
<h3>Quick Links</h3>
<ul class="footer-links">
<li><a href="#professionals">👥 Professionals</a></li>
<li><a href="#projects">💼 Projects</a></li>
<li><a href="#blogs">📝 Blogs</a></li>
</ul>
</div>
<div class="footer-column">
<h3>Connect</h3>
<ul class="footer-links">
<li><a href="login.php">🔑 Login</a></li>
<li><a href="register.php">✨ Register</a></li>
</ul>
</div>
</div>
<div class="footer-bottom">
<p>&copy; <?php echo date('Y'); ?> PortfolioHub. All rights reserved. 🚀</p>
</div>
</div>
</footer>
<script>
const themeToggle = document.getElementById('themeToggle');
const body = document.body;
const currentTheme = localStorage.getItem('theme') || 'light';
if (currentTheme === 'dark') {
body.setAttribute('data-theme', 'dark');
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
const animateOnScroll = () => {
const elements = document.querySelectorAll('.showcase-card, .portfolio-card, .project-card, .blog-card');
elements.forEach(element => {
const elementPosition = element.getBoundingClientRect().top;
const screenPosition = window.innerHeight / 1.2;
if (elementPosition < screenPosition) {
element.style.animation = 'fadeIn 0.6s ease forwards';
}
});
};
window.addEventListener('load', () => {
animateOnScroll();
const showcaseCards = document.querySelectorAll('.showcase-card');
showcaseCards.forEach((card, index) => {
card.style.animationDelay = `${index * 0.1}s`;
card.style.opacity = '0';
});
});
window.addEventListener('scroll', animateOnScroll);
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
anchor.addEventListener('click', function(e) {
e.preventDefault();
const target = document.querySelector(this.getAttribute('href'));
if (target) {
window.scrollTo({
top: target.offsetTop - 100,
behavior: 'smooth'
});
}
});
});
document.addEventListener('mousemove', (e) => {
const floating1 = document.querySelector('.floating-1');
const floating2 = document.querySelector('.floating-2');
if (floating1 && floating2) {
const x = e.clientX / window.innerWidth;
const y = e.clientY / window.innerHeight;
floating1.style.transform = `translate(${x * 30}px, ${y * 30}px)`;
floating2.style.transform = `translate(${x * -30}px, ${y * -30}px)`;
}
});
document.querySelectorAll('.portfolio-card, .project-card, .blog-card, .showcase-card').forEach(card => {
card.addEventListener('mousemove', (e) => {
const rect = card.getBoundingClientRect();
const x = e.clientX - rect.left;
const y = e.clientY - rect.top;
card.style.setProperty('--mouse-x', `${x}px`);
card.style.setProperty('--mouse-y', `${y}px`);
});
});
</script>
</body>
</html>
<?php
if (isset($conn)) {
$conn->close();
}
?>
