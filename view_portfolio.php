<?php
if (session_status() === PHP_SESSION_NONE) {
session_start();
}
require_once 'db_connect.php';
if (!isset($_GET['user_id'])) {
if (isset($_SESSION['user_id'])) {
$userId = $_SESSION['user_id'];
} else {
header("Location: index.php");
exit();
}
} else {
$userId = $_GET['user_id'];
}
$user = $conn->query("SELECT * FROM Users WHERE UserID = $userId")->fetch_assoc();
if (!$user) {
if (isset($_SESSION['user_id'])) {
header("Location: view_portfolio.php?user_id=".$_SESSION['user_id']);
} else {
header("Location: index.php");
}
exit();
}
require_once 'header.php';
$profile = $conn->query("SELECT * FROM Profile WHERE UserID = $userId")->fetch_assoc();
$skills = $conn->query("SELECT * FROM Skills WHERE UserID = $userId ORDER BY SkillLevel DESC");
$experiences = $conn->query("SELECT * FROM Experience WHERE UserID = $userId ORDER BY StartDate DESC");
$educations = $conn->query("SELECT * FROM Education WHERE UserID = $userId ORDER BY StartDate DESC");
$certifications = $conn->query("SELECT c.*, m.FilePath AS ImageURL FROM Certifications c LEFT JOIN Media m ON c.CertificationURL = m.MediaID WHERE c.UserID = $userId ORDER BY c.Date DESC LIMIT 3");
$blogs = $conn->query("SELECT b.*, m.FilePath AS ImageURL, u.Username FROM Blogs b LEFT JOIN Media m ON b.MediaID = m.MediaID JOIN Users u ON b.UserID = u.UserID WHERE b.UserID = $userId ORDER BY b.CreatedAt DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($user['Username']); ?> - Professional Portfolio</title>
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
--border-radius-sm: 8px;
--box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
--box-shadow-lg: 0 10px 30px rgba(0, 0, 0, 0.12);
--transition: all 0.25s ease;
--transition-slow: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}
body {
font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
background-color: var(--light);
color: var(--dark);
line-height: 1.6;
overflow-x: hidden;
-webkit-font-smoothing: antialiased;
}
.containers {
width: 90%;
max-width: 1200px;
margin: 0 auto;
padding: 0 20px;
}
/* Hero Section */
.hero {
background: linear-gradient(135deg, var(--primary-dark), var(--primary-dark));
color: var(--white);
text-align: center;
padding: 180px 0 120px;
position: relative;
overflow: hidden;
min-height: 100vh;
display: flex;
align-items: center;
}
.hero::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path fill="rgba(255,255,255,0.05)" d="M0,0 L100,0 L100,100 L0,100 Z" /></svg>');
background-size: 100px 100px;
opacity: 0.1;
z-index: 1;
}
.hero-content {
position: relative;
z-index: 2;
width: 100%;
}
.hero h1 {
font-size: 4rem;
margin-bottom: 20px;
font-weight: 700;
animation: fadeInUp 0.8s ease-out both;
text-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
position: relative;
display: inline-block;
}
.hero h1::after {
content: '';
position: absolute;
bottom: -10px;
left: 50%;
transform: translateX(-50%);
width: 100px;
height: 4px;
background-color: var(--white);
border-radius: 2px;
}
.hero p {
font-size: 1.8rem;
max-width: 700px;
margin: 0 auto 40px;
opacity: 0.9;
animation: fadeInUp 0.8s ease-out 0.2s both;
text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
.hero-btns {
display: flex;
justify-content: center;
gap: 20px;
margin-top: 30px;
animation: fadeInUp 0.8s ease-out 0.4s both;
}
/* Floating particles animation */
.particle {
position: absolute;
border-radius: 50%;
background-color: rgba(255, 255, 255, 0.5);
animation: floatParticle linear infinite;
z-index: 1;
}
@keyframes floatParticle {
0% {
transform: translateY(0) rotate(0deg);
opacity: 0;
}
10% {
opacity: 1;
}
100% {
transform: translateY(-100vh) rotate(360deg);
opacity: 0;
}
}
/* Buttons */
.btns {
display: inline-flex;
align-items: center;
justify-content: center;
padding: 15px 30px;
border-radius: 50px;
text-decoration: none;
font-weight: 600;
transition: var(--transition);
cursor: pointer;
width: auto;
font-size: 1.1rem;
position: relative;
overflow: hidden;
z-index: 1;
}
.btns::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: linear-gradient(45deg, var(--primary), var(--primary-dark));
z-index: -1;
transition: var(--transition);
opacity: 0;
}
.btns-primary {
background-color: var(--primary);
color: var(--white);
border: none;
box-shadow: 0 8px 20px rgba(90, 103, 216, 0.3);
}
.btns-primary:hover {
transform: translateY(-5px);
box-shadow: 0 12px 25px rgba(90, 103, 216, 0.4);
background-color: var(--primary-dark);
}
.btns-primary:hover::before {
opacity: 1;
}
.btns-outline {
background-color: transparent;
color: var(--white);
border: 2px solid var(--white);
box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}
.btns-outline:hover {
background-color: var(--white);
color: var(--primary);
transform: translateY(-5px);
box-shadow: 0 8px 20px rgba(255, 255, 255, 0.2);
}
/* Sections */
.section {
padding: 120px 0;
background-color: var(--white);
opacity: 1;
transform: translateY(0);
}
.section.bg-light {
background-color: var(--light);
}
.section-title {
text-align: center;
margin-bottom: 80px;
}
.section-title h2 {
font-size: 3rem;
color: var(--dark);
position: relative;
display: inline-block;
padding-bottom: 15px;
}
.section-title h2::after {
content: '';
position: absolute;
bottom: 0;
left: 50%;
transform: translateX(-50%);
width: 100px;
height: 4px;
background-color: var(--primary);
border-radius: 2px;
}
.section-title p {
color: var(--gray);
max-width: 700px;
margin: 20px auto 0;
font-size: 1.2rem;
}
/* About Section */
.about-content {
display: flex;
align-items: center;
gap: 50px;
}
.about-img {
flex: 1;
border-radius: var(--border-radius);
overflow: hidden;
box-shadow: var(--box-shadow);
position: relative;
}
.about-img::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: linear-gradient(45deg, rgba(90, 103, 216, 0.1), rgba(67, 65, 144, 0.1));
z-index: 1;
}
.about-img img {
width: 100%;
height: auto;
display: block;
transition: var(--transition);
position: relative;
z-index: 0;
}
.about-text {
flex: 1;
}
.about-text h3 {
font-size: 2.5rem;
margin-bottom: 20px;
color: var(--primary-dark);
position: relative;
display: inline-block;
}
.about-text h3::after {
content: '';
position: absolute;
bottom: -10px;
left: 0;
width: 60px;
height: 3px;
background-color: var(--primary);
}
.about-text p {
margin-bottom: 30px;
color: var(--gray);
line-height: 1.8;
font-size: 1.1rem;
}
.skill-bar {
width: 100%;
height: 10px;
background-color: var(--gray-light);
border-radius: 5px;
overflow: hidden;
margin-bottom: 15px;
}
.skill-item {
margin-bottom: 25px;
}
.skill-info {
display: flex;
justify-content: space-between;
margin-bottom: 8px;
}
.skill-name {
font-weight: 600;
color: var(--dark);
display: flex;
align-items: center;
gap: 8px;
}
.skill-progress {
height: 100%;
border-radius: 5px;
position: relative;
transition: width 1s ease-in-out;
}
/* Skill Progress Bar Colors */
.skill-progress.beginner {
background: linear-gradient(90deg, var(--secondary), #495057) !important;
}
.skill-progress.intermediate {
background: linear-gradient(90deg, var(--info), #138496) !important;
}
.skill-progress.advanced {
background: linear-gradient(90deg, var(--success), #218838) !important;
}
.skill-progress.expert {
background: linear-gradient(90deg, var(--danger), #c82333) !important;
}
@keyframes shine {
0% { background-position: 200% 0; }
100% { background-position: -200% 0; }
}
/* Skills Section */
.skills-container {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
gap: 30px;
margin-top: 50px;
}
.skill-card {
background: var(--white);
border-radius: var(--border-radius);
padding: 30px;
box-shadow: var(--box-shadow);
transition: var(--transition);
border-top: 4px solid var(--primary);
position: relative;
overflow: hidden;
}
.skill-card:hover {
transform: translateY(-10px);
box-shadow: var(--box-shadow-lg);
}
.skill-card-header {
display: flex;
align-items: center;
margin-bottom: 20px;
}
.skill-icon {
width: 50px;
height: 50px;
background-color: var(--primary-light);
border-radius: 50%;
display: flex;
align-items: center;
justify-content: center;
margin-right: 15px;
font-size: 1.5rem;
}
.skill-title {
font-size: 1.5rem;
color: var(--dark);
margin-bottom: 5px;
}
.skill-level {
font-size: 0.9rem;
color: var(--gray);
font-weight: 500;
}
.skill-description {
color: var(--gray);
line-height: 1.7;
margin-top: 15px;
}
/* Experience and Education Cards Design */
.experience-education-container {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
gap: 30px;
margin-top: 50px;
}
.exp-edu-card {
background: var(--white);
border-radius: var(--border-radius);
box-shadow: var(--box-shadow);
padding: 30px;
transition: var(--transition);
border-left: 5px solid var(--primary);
position: relative;
overflow: hidden;
opacity: 0;
transform: translateY(20px);
}
.exp-edu-card.animated {
opacity: 1;
transform: translateY(0);
}
.exp-edu-card:hover {
transform: translateY(-10px);
box-shadow: var(--box-shadow-lg);
}
.exp-edu-card::before {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: linear-gradient(135deg, rgba(90, 103, 216, 0.05) 0%, rgba(67, 65, 144, 0.05) 100%);
z-index: 0;
}
.exp-edu-header {
display: flex;
align-items: center;
margin-bottom: 20px;
position: relative;
z-index: 1;
}
.exp-edu-icon {
width: 60px;
height: 60px;
background: var(--primary-light);
border-radius: 50%;
display: flex;
align-items: center;
justify-content: center;
margin-right: 20px;
flex-shrink: 0;
font-size: 1.8rem;
}
.exp-edu-title {
font-size: 1.8rem;
color: var(--dark);
margin-bottom: 5px;
}
.exp-edu-subtitle {
font-size: 1.1rem;
color: var(--gray);
font-weight: 500;
}
.exp-edu-date {
display: inline-block;
background: var(--primary);
color: var(--white);
padding: 5px 15px;
border-radius: 50px;
font-size: 0.9rem;
margin-bottom: 20px;
position: relative;
z-index: 1;
}
.exp-edu-desc {
color: var(--gray);
line-height: 1.7;
margin-bottom: 20px;
position: relative;
z-index: 1;
}
.exp-edu-badge {
display: inline-block;
background: var(--primary-light);
color: var(--primary-dark);
padding: 8px 15px;
border-radius: 50px;
font-size: 0.9rem;
font-weight: 600;
margin-right: 10px;
margin-bottom: 10px;
position: relative;
z-index: 1;
}
.current-badge {
background: var(--success);
color: white;
}
/* Certifications Section */
.certifications-grid, .blog-grid {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
gap: 30px;
}
.certification-card, .blog-card {
background-color: var(--white);
border-radius: var(--border-radius);
overflow: hidden;
box-shadow: var(--box-shadow);
transition: var(--transition);
border-top: 4px solid var(--primary);
position: relative;
}
.certification-card:hover, .blog-card:hover {
transform: translateY(-10px);
box-shadow: var(--box-shadow-lg);
}
.certification-img, .blog-img {
height: 220px;
overflow: hidden;
position: relative;
}
.certification-img img, .blog-img img {
width: 100%;
height: 100%;
object-fit: cover;
transition: var(--transition);
}
.blog-card:hover .blog-img img,
.certification-card:hover .certification-img img {
transform: scale(1.1);
}
.blog-content, .certification-content {
padding: 25px;
}
.blog-date, .certification-date {
color: var(--gray);
font-size: 0.9rem;
margin-bottom: 10px;
display: flex;
align-items: center;
gap: 5px;
}
.certification-issuer {
color: var(--gray);
margin-bottom: 10px;
font-size: 0.9rem;
display: flex;
align-items: center;
gap: 5px;
}
.blog-title, .certification-title {
font-size: 1.5rem;
margin-bottom: 15px;
color: var(--dark);
}
.blog-excerpt {
color: var(--gray);
margin-bottom: 20px;
line-height: 1.7;
}
.read-more {
color: var(--primary);
text-decoration: none;
font-weight: 600;
display: inline-flex;
align-items: center;
gap: 5px;
transition: var(--transition);
}
.read-more::after {
content: '→';
margin-left: 5px;
transition: var(--transition);
}
.read-more:hover {
color: var(--primary-dark);
}
.read-more:hover::after {
transform: translateX(5px);
}
/* Contact Form */
.contact-form {
max-width: 700px;
margin: 0 auto;
background-color: var(--white);
padding: 50px;
border-radius: var(--border-radius);
box-shadow: var(--box-shadow);
border-top: 4px solid var(--primary);
}
.form-group {
margin-bottom: 30px;
}
.form-group label {
display: block;
margin-bottom: 10px;
font-weight: 600;
color: var(--dark);
font-size: 1.1rem;
}
.form-control {
width: 100%;
padding: 15px 20px;
border: 2px solid var(--gray-light);
border-radius: var(--border-radius);
font-family: inherit;
transition: var(--transition);
font-size: 1rem;
}
.form-control:focus {
border-color: var(--primary);
outline: none;
box-shadow: 0 0 0 4px var(--primary-light);
}
textarea.form-control {
min-height: 200px;
resize: vertical;
}
.text-center {
text-align: center;
}
/* Animations */
@keyframes fadeInUp {
from {
opacity: 0;
transform: translateY(30px);
}
to {
opacity: 1;
transform: translateY(0);
}
}
@keyframes float {
0% { transform: translateY(0px); }
50% { transform: translateY(-20px); }
100% { transform: translateY(0px); }
}
/* Emoji styling */
.emoji {
font-size: 1.2em;
vertical-align: middle;
line-height: 1;
}
/* Responsive Design */
@media (max-width: 1200px) {
.hero h1 {
font-size: 3.5rem;
}
.hero p {
font-size: 1.6rem;
}
}
@media (max-width: 992px) {
.about-content {
flex-direction: column;
}
.experience-education-container {
grid-template-columns: 1fr;
}
.hero h1 {
font-size: 3rem;
}
.section {
padding: 100px 0;
}
.skills-container {
grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
}
}
@media (max-width: 768px) {
.hero {
padding: 120px 0 80px;
min-height: auto;
}
.hero h1 {
font-size: 2.5rem;
}
.hero p {
font-size: 1.3rem;
}
.hero-btns {
flex-direction: column;
gap: 15px;
}
.section-title h2 {
font-size: 2.5rem;
}
.certifications-grid, .blog-grid {
grid-template-columns: 1fr;
}
.exp-edu-header {
flex-direction: column;
align-items: flex-start;
}
.exp-edu-icon {
margin-right: 0;
margin-bottom: 15px;
}
}
@media (max-width: 576px) {
.hero h1 {
font-size: 2.2rem;
}
.hero p {
font-size: 1.1rem;
}
.contact-form {
padding: 30px;
}
.section-title h2 {
font-size: 2rem;
}
.btns {
padding: 12px 25px;
font-size: 1rem;
}
.exp-edu-title {
font-size: 1.5rem;
}
.exp-edu-subtitle {
font-size: 1rem;
}
.experience-education-container {
grid-template-columns: 1fr;
}
.skills-container {
grid-template-columns: 1fr;
}
}
</style>
</head>
<body>
<!-- Hero Section -->
<section class="hero">
<div class="containers">
<div class="hero-content">
<h1>Hi, I'm <?php echo htmlspecialchars($user['Username']); ?></h1>
<p>
<?php
$userSkills = $conn->query("SELECT SkillName FROM Skills WHERE UserID = $userId ORDER BY SkillLevel DESC LIMIT 3");
$skillList = [];
while($skill = $userSkills->fetch_assoc()) {
$skillList[] = htmlspecialchars($skill['SkillName']);
}
echo implode(" <span class='emoji'>✨</span> ", $skillList);
?>
</p>
<div class="hero-btns">
<a href="portfolio.php?user_id=<?php echo $userId; ?>" class="btns btns-primary">
<span class='emoji'>👨‍💻</span> View My Work
</a>
<a href="#contact" class="btns btns-outline">
<span class='emoji'>📩</span> Contact Me
</a>
</div>
</div>
</div>
</section>
<!-- About Section -->
<section id="about" class="section">
<div class="containers">
<div class="section-title">
<h2>About Me <span class='emoji'>🤔</span></h2>
<p>Get to know me and my professional skills</p>
</div>
<div class="about-content">
<div class="about-img">
<?php if (!empty($profile['ImageURL'])): ?>
<img src="<?php echo htmlspecialchars($profile['ImageURL']); ?>" alt="<?php echo htmlspecialchars($user['Username']); ?>">
<?php else: ?>
<img src="images/default-profile.jpg" alt="<?php echo htmlspecialchars($user['Username']); ?>">
<?php endif; ?>
</div>
<div class="about-text">
<h3>Who Am I? <span class='emoji'>🤔</span></h3>
<p><?php echo !empty($profile['Bio']) ? htmlspecialchars($profile['Bio']) : ''; ?></p>
</div>
</div>
</div>
</section>
<!-- Skills Section -->
<section id="skills" class="section bg-light">
<div class="containers">
<div class="section-title">
<h2>My Skills <span class='emoji'>🛠️</span></h2>
<p>Here's a comprehensive overview of my technical abilities</p>
</div>
<div class="skills-container">
<?php
$allSkills = $conn->query("SELECT * FROM Skills WHERE UserID = $userId ORDER BY SkillLevel DESC");
while($skill = $allSkills->fetch_assoc()):
// Get the skill level as string (assuming SkillLevel contains values like 'Beginner', 'Intermediate', etc.)
$skillLevelStr = strtolower(trim($skill['SkillLevel']));
// Set default values
$skillClass = 'beginner';
$skillLabel = 'Beginner';
$emoji = '👶';
$percentage = 30; // Default percentage for beginner
// Determine skill level based on string comparison
switch($skillLevelStr) {
case 'expert':
$skillClass = 'expert';
$skillLabel = 'Expert';
$emoji = '🔥';
$percentage = 95;
break;
case 'advanced':
$skillClass = 'advanced';
$skillLabel = 'Advanced';
$emoji = '💪';
$percentage = 80;
break;
case 'intermediate':
$skillClass = 'intermediate';
$skillLabel = 'Intermediate';
$emoji = '👍';
$percentage = 60;
break;
case 'beginner':
default:
$skillClass = 'beginner';
$skillLabel = 'Beginner';
$emoji = ' 🔰';
$percentage = 30;
break;
}
?>
<div class="skill-card">
<div class="skill-card-header">
<div class="skill-icon">
<?php echo $emoji; ?>
</div>
<div>
<h3 class="skill-title"><?php echo htmlspecialchars($skill['SkillName']); ?></h3>
<span class="skill-level <?php echo $skillClass; ?>">
<?php echo $skillLabel; ?>
</span>
</div>
</div>
<div class="skill-bar">
<div class="skill-progress <?php echo $skillClass; ?>"
style="width: <?php echo $percentage; ?>%;"></div>
</div>
<?php if(!empty($skill['Description'])): ?>
<p class="skill-description">
<?php echo htmlspecialchars($skill['Description']); ?>
</p>
<?php else: ?>
<p class="skill-description">
No description provided for this skill.
</p>
<?php endif; ?>
</div>
<?php endwhile; ?>
</div>
</div>
</section>
<!-- Experience Section - New Design -->
<section id="experience" class="section">
<div class="containers">
<div class="section-title">
<h2>My Experience <span class='emoji'>💼</span></h2>
<p>My professional journey and career milestones</p>
</div>
<div class="experience-education-container">
<?php
$experiences = $conn->query("SELECT * FROM Experience WHERE UserID = $userId ORDER BY StartDate DESC");
while($exp = $experiences->fetch_assoc()):
$isCurrent = empty($exp['EndDate']);
$duration = date('M Y', strtotime($exp['StartDate'])) . ' - ' .
($isCurrent ? 'Present' : date('M Y', strtotime($exp['EndDate'])));
?>
<div class="exp-edu-card">
<div class="exp-edu-header">
<div class="exp-edu-icon">
<span class='emoji'>🏢</span>
</div>
<div>
<h3 class="exp-edu-title"><?php echo htmlspecialchars($exp['JobTitle']); ?></h3>
<p class="exp-edu-subtitle">
<?php echo htmlspecialchars($exp['Company']); ?> • <?php echo htmlspecialchars($exp['Location']); ?>
</p>
</div>
</div>
<span class="exp-edu-date">
<span class='emoji'>📅</span> <?php echo $duration; ?>
<?php if($isCurrent): ?>
<span class="exp-edu-badge current-badge">Current <span class='emoji'>🎯</span></span>
<?php endif; ?>
</span>
<p class="exp-edu-desc"><?php echo htmlspecialchars($exp['Description']); ?></p>
<?php if(!empty($exp['SkillsUsed'])): ?>
<div>
<?php
$skillsUsed = explode(',', $exp['SkillsUsed']);
foreach($skillsUsed as $skill):
if(trim($skill)): ?>
<span class="exp-edu-badge">
<span class='emoji'>🛠️</span> <?php echo htmlspecialchars(trim($skill)); ?>
</span>
<?php endif;
endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php endwhile; ?>
</div>
</div>
</section>
<!-- Education Section - New Design -->
<section id="education" class="section">
<div class="containers">
<div class="section-title">
<h2>My Education <span class='emoji'>🎓</span></h2>
<p>My academic background and qualifications</p>
</div>
<div class="experience-education-container">
<?php
$educations = $conn->query("SELECT * FROM Education WHERE UserID = $userId ORDER BY StartDate DESC");
while($edu = $educations->fetch_assoc()):
$isCurrent = empty($edu['EndDate']);
$duration = date('M Y', strtotime($edu['StartDate'])) . ' - ' .
($isCurrent ? 'Present' : date('M Y', strtotime($edu['EndDate'])));
?>
<div class="exp-edu-card">
<div class="exp-edu-header">
<div class="exp-edu-icon">
<span class='emoji'>🏫</span>
</div>
<div>
<h3 class="exp-edu-title"><?php echo htmlspecialchars($edu['Degree']); ?></h3>
<p class="exp-edu-subtitle">
<?php echo htmlspecialchars($edu['Institution']); ?>
<?php if(!empty($edu['FieldOfStudy'])): ?>
• <?php echo htmlspecialchars($edu['FieldOfStudy']); ?>
<?php endif; ?>
</p>
</div>
</div>
<span class="exp-edu-date">
<span class='emoji'>📅</span> <?php echo $duration; ?>
<?php if($isCurrent): ?>
<span class="exp-edu-badge current-badge">Current <span class='emoji'>🎯</span></span>
<?php endif; ?>
</span>
<p class="exp-edu-desc"><?php echo htmlspecialchars($edu['Description']); ?></p>
<?php if(!empty($edu['Grade'])): ?>
<span class="exp-edu-badge">
<span class='emoji'>📊</span> Grade: <?php echo htmlspecialchars($edu['Grade']); ?>
</span>
<?php endif; ?>
<?php if(!empty($edu['Activities'])): ?>
<span class="exp-edu-badge">
<span class='emoji'>🏆</span> Activities: <?php echo htmlspecialchars($edu['Activities']); ?>
</span>
<?php endif; ?>
</div>
<?php endwhile; ?>
</div>
</div>
</section>
<!-- Certifications Section -->
<section id="certifications" class="section bg-light">
<div class="containers">
<div class="section-title">
<h2>My Certifications <span class='emoji'>🏆</span></h2>
<p>Some of my professional certifications and achievements</p>
</div>
<div class="certifications-grid">
<?php
$certifications = $conn->query("SELECT c.*, m.FilePath AS ImageURL FROM Certifications c LEFT JOIN Media m ON c.CertificationURL = m.MediaID WHERE c.UserID = $userId ORDER BY c.Date DESC LIMIT 3");
while($cert = $certifications->fetch_assoc()): ?>
<div class="certification-card">
<?php if($cert['ImageURL']): ?>
<div class="certification-img">
<img src="<?php echo htmlspecialchars($cert['ImageURL']); ?>" alt="<?php echo htmlspecialchars($cert['CertificationName']); ?>">
</div>
<?php endif; ?>
<div class="certification-content">
<h3 class="certification-title"><?php echo htmlspecialchars($cert['CertificationName']); ?></h3>
<div class="certification-issuer">
<span class='emoji'>🏛️</span>
<?php echo htmlspecialchars($cert['Issuer']); ?>
</div>
<div class="certification-date">
<span class='emoji'>📅</span>
<?php echo date('M Y', strtotime($cert['Date'])); ?>
</div>
</div>
</div>
<?php endwhile; ?>
</div>
<div style="text-align: center; margin-top: 40px;">
<a href="portfolio.php?user_id=<?php echo $userId; ?>#certifications" class="btns btns-primary" style="display: inline-block;">
<span class='emoji'>📜</span> View All Certifications
</a>
</div>
</div>
</section>
<!-- Blog Section -->
<section id="blog" class="section">
<div class="containers">
<div class="section-title">
<h2>Latest Blog Posts <span class='emoji'>✍️</span></h2>
<p>My thoughts and insights on various topics</p>
</div>
<div class="blog-grid">
<?php
$blogs = $conn->query("SELECT b.*, m.FilePath AS ImageURL, u.Username FROM Blogs b LEFT JOIN Media m ON b.MediaID = m.MediaID JOIN Users u ON b.UserID = u.UserID WHERE b.UserID = $userId ORDER BY b.CreatedAt DESC LIMIT 3");
while($blog = $blogs->fetch_assoc()): ?>
<div class="blog-card">
<?php if($blog['ImageURL']): ?>
<div class="blog-img">
<img src="<?php echo htmlspecialchars($blog['ImageURL']); ?>" alt="<?php echo htmlspecialchars($blog['Title']); ?>">
</div>
<?php endif; ?>
<div class="blog-content">
<div class="blog-date">
<span class='emoji'>📅</span>
<?php echo date('M j, Y', strtotime($blog['CreatedAt'])); ?>
</div>
<h3 class="blog-title"><?php echo htmlspecialchars($blog['Title']); ?></h3>
<p class="blog-excerpt"><?php echo substr(htmlspecialchars($blog['Content']), 0, 150) . '...'; ?></p>
</div>
</div>
<?php endwhile; ?>
</div>
<div style="text-align: center; margin-top: 40px;">
<a href="blog.php?user_id=<?php echo $userId; ?>" class="btns btns-primary" style="display: inline-block;">
<span class='emoji'>📚</span> View All Posts
</a>
</div>
</div>
</section>
<!-- Contact Section -->
<section id="contact" class="section bg-light">
<div class="containers">
<div class="section-title">
<h2>Get In Touch <span class='emoji'>📨</span></h2>
<p>Feel free to contact me for any questions or opportunities</p>
</div>
<div class="contact-info" style="text-align: center; margin-bottom: 50px;">
<?php if (!empty($profile['Email'])): ?>
<p style="font-size: 1.2rem; margin-bottom: 15px;">
<strong><span class='emoji'>📧</span> Email:</strong>
<a href="mailto:<?php echo htmlspecialchars($profile['Email']); ?>" style="color: var(--primary); text-decoration: none;">
<?php echo htmlspecialchars($profile['Email']); ?>
</a>
</p>
<?php endif; ?>
<?php if (!empty($profile['Phone'])): ?>
<p style="font-size: 1.2rem; margin-bottom: 15px;">
<strong><span class='emoji'>📱</span> Phone:</strong>
<?php echo htmlspecialchars($profile['Phone']); ?>
</p>
<?php endif; ?>
<?php if (!empty($profile['Address'])): ?>
<p style="font-size: 1.2rem;">
<strong><span class='emoji'>🏠</span> Address:</strong>
<?php echo htmlspecialchars($profile['Address']); ?>
</p>
<?php endif; ?>
</div>
<div class="contact-form">
<form id="contactForm" action="process_contact.php" method="POST">
<div class="form-group">
<label for="name"><span class='emoji'>👤</span> Your Name</label>
<input type="text" id="name" name="name" class="form-control" required>
</div>
<div class="form-group">
<label for="email"><span class='emoji'>📧</span> Your Email</label>
<input type="email" id="email" name="email" class="form-control" required>
</div>
<div class="form-group">
<label for="subject"><span class='emoji'>📝</span> Subject</label>
<input type="text" id="subject" name="subject" class="form-control" required>
</div>
<div class="form-group">
<label for="message"><span class='emoji'>💬</span> Message</label>
<textarea id="message" name="message" class="form-control" required></textarea>
</div>
<button type="submit" class="btns btns-primary" style="width: 100%; padding: 15px;">
<span class='emoji'>🚀</span> Send Message
</button>
</form>
</div>
</div>
</section>
<script>
// Create floating particles for hero section
function createParticles() {
const hero = document.querySelector('.hero');
if (!hero) return;
const particleCount = 20;
for (let i = 0; i < particleCount; i++) {
const particle = document.createElement('div');
particle.classList.add('particle');
// Random size between 3px and 8px
const size = Math.random() * 5 + 3;
particle.style.width = `${size}px`;
particle.style.height = `${size}px`;
// Random position
particle.style.left = `${Math.random() * 100}%`;
particle.style.top = `${Math.random() * 100}%`;
// Random animation duration between 10s and 20s
const duration = Math.random() * 10 + 10;
particle.style.animationDuration = `${duration}s`;
// Random delay
particle.style.animationDelay = `${Math.random() * 5}s`;
hero.appendChild(particle);
}
}
// Animate experience and education cards when they come into view
function animateCardsOnScroll() {
const cards = document.querySelectorAll('.exp-edu-card, .skill-card');
const windowHeight = window.innerHeight;
cards.forEach((card, index) => {
const cardPosition = card.getBoundingClientRect().top;
const animationDelay = index * 0.1;
if (cardPosition < windowHeight - 100 && !card.classList.contains('animated')) {
card.style.animation = `fadeInUp 0.5s ease-out ${animationDelay}s forwards`;
card.classList.add('animated');
}
});
}
document.addEventListener('DOMContentLoaded', function() {
createParticles();
const profileImg = document.querySelector('.about-img img');
if (profileImg) {
profileImg.style.animation = 'float 6s ease-in-out infinite';
}
animateCardsOnScroll();
window.addEventListener('scroll', animateCardsOnScroll);
});
</script>
</body>
</html>
<?php
require_once 'footer.php';
$conn->close();
?>
