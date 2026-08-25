<?php
if (session_status() === PHP_SESSION_NONE) {
session_start();
}
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();
$error = null;
$projects = $certifications = $categories = $projectYears = null;
$user = null;
try {
require_once 'db_connect.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
throw new Exception("Database connection not established");
}
if ($conn->connect_error) {
throw new Exception("Database connection failed: " . $conn->connect_error);
}
$requested_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if ($requested_user_id > 0) {
$user_id = $requested_user_id;
}
require_once 'header.php';
$userQuery = $conn->prepare("SELECT * FROM Users WHERE UserID = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$user = $userQuery->get_result()->fetch_assoc();
if (!$user) {
header("Location: index.php");
exit();
}
// Get all projects with categories and media for this user
$projectsQuery = $conn->prepare("SELECT p.*, m.FilePath AS ImageURL,
GROUP_CONCAT(c.CategoryName SEPARATOR ', ') AS Categories,
GROUP_CONCAT(c.CategoryID SEPARATOR ',') AS CategoryIDs
FROM Projects p
LEFT JOIN Media m ON p.MediaID = m.MediaID
LEFT JOIN ProjectCategories pc ON p.ProjectID = pc.ProjectID
LEFT JOIN Categories c ON pc.CategoryID = c.CategoryID
WHERE p.UserID = ?
GROUP BY p.ProjectID
ORDER BY p.StartDate DESC");
$projectsQuery->bind_param("i", $user_id);
$projectsQuery->execute();
$projects = $projectsQuery->get_result();
// Get all certifications with media for this user
$certificationsQuery = $conn->prepare("SELECT c.*, m.FilePath AS ImageURL
FROM Certifications c
LEFT JOIN Media m ON c.CertificationURL = m.MediaID
WHERE c.UserID = ?
ORDER BY c.Date DESC");
$certificationsQuery->bind_param("i", $user_id);
$certificationsQuery->execute();
$certifications = $certificationsQuery->get_result();
// Get all distinct categories for filtering for this user
$categoriesQuery = $conn->prepare("SELECT DISTINCT c.CategoryID, c.CategoryName
FROM Categories c
JOIN ProjectCategories pc ON c.CategoryID = pc.CategoryID
JOIN Projects p ON pc.ProjectID = p.ProjectID
WHERE p.UserID = ?");
$categoriesQuery->bind_param("i", $user_id);
$categoriesQuery->execute();
$categories = $categoriesQuery->get_result();
// Get all distinct years for year filtering for this user
$yearsQuery = $conn->prepare("SELECT DISTINCT YEAR(StartDate) as year
FROM Projects
WHERE UserID = ?
ORDER BY year DESC");
$yearsQuery->bind_param("i", $user_id);
$yearsQuery->execute();
$projectYears = $yearsQuery->get_result();
} catch (Exception $e) {
error_log("Error in portfolio.php: " . $e->getMessage());
$error = "We're experiencing technical difficulties. Please try again later.";
}
?>
<style>
/* Portfolio Styles */
.section {
padding: 90px 0 60px;
}
.section-title {
margin-bottom: 40px;
text-align: center;
}
.section-title h2 {
font-size: 2rem;
margin-bottom: 10px;
}
.section-title p {
color: var(--text-muted);
font-size: 1.1rem;
}
.portfolio-controls {
display: flex;
justify-content: space-between;
align-items: center;
flex-wrap: wrap;
gap: 15px;
margin-bottom: 30px;
padding: 15px;
background-color: var(--white);
border-radius: 8px;
box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}
.portfolio-filter {
display: flex;
justify-content: center;
flex-wrap: wrap;
gap: 10px;
margin-bottom: 30px;
padding: 15px;
background-color: var(--white);
border-radius: 8px;
box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}
.filter-btn {
padding: 8px 16px;
border: 2px solid var(--primary);
background-color: transparent;
color: var(--primary);
border-radius: 20px;
cursor: pointer;
transition: all 0.3s ease;
font-weight: 500;
font-size: 0.9rem;
}
.filter-btn:hover, .filter-btn.active {
background-color: var(--primary);
color: var(--white);
}
.sort-options {
display: flex;
align-items: center;
gap: 10px;
}
.sort-options select, .year-filter select {
padding: 8px 12px;
border-radius: 5px;
border: 1px solid #ddd;
background-color: var(--white);
color: var(--text-color);
font-size: 0.9rem;
cursor: pointer;
}
.search-box {
position: relative;
flex-grow: 1;
max-width: 300px;
}
.search-box input {
width: 100%;
padding: 8px 15px 8px 35px;
border-radius: 20px;
border: 1px solid #ddd;
transition: all 0.3s ease;
font-size: 0.9rem;
}
.search-box input:focus {
border-color: var(--primary);
outline: none;
box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.1);
}
.search-icon {
position: absolute;
left: 12px;
top: 50%;
transform: translateY(-50%);
color: #777;
}
.portfolio-grid {
display: grid;
grid-template-columns: repeat(3, 1fr);
gap: 25px;
}
/* Projects specific styles */
#projects .portfolio-item {
border-top: 3px solid var(--primary);
}
/* Certifications specific styles */
#certifications .portfolio-item {
border-top: 3px solid var(--secondary);
}
@media (max-width: 992px) {
.portfolio-grid {
grid-template-columns: repeat(2, 1fr);
}
}
@media (max-width: 576px) {
.portfolio-grid {
grid-template-columns: 1fr;
}
}
.portfolio-item {
background-color: var(--white);
border-radius: 8px;
overflow: hidden;
box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
transition: all 0.3s ease;
}
.portfolio-item:hover {
transform: translateY(-5px);
box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}
.portfolio-badge {
position: absolute;
top: 10px;
right: 10px;
color: white;
padding: 3px 8px;
border-radius: 3px;
font-size: 0.75rem;
font-weight: 500;
}
#projects .portfolio-badge {
background-color: var(--primary);
}
#certifications .portfolio-badge {
background-color: var(--secondary);
}
.portfolio-img {
height: 180px;
overflow: hidden;
position: relative;
}
.portfolio-img img {
width: 100%;
height: 100%;
object-fit: cover;
transition: all 0.3s ease;
}
.portfolio-item:hover .portfolio-img img {
transform: scale(1.05);
}
.portfolio-info {
padding: 18px;
}
.portfolio-info h3 {
font-size: 1.1rem;
margin-bottom: 8px;
}
.portfolio-info p {
color: var(--text-muted);
margin-bottom: 12px;
font-size: 0.9rem;
line-height: 1.5;
}
.portfolio-tags {
display: flex;
flex-wrap: wrap;
gap: 6px;
margin-bottom: 12px;
}
.tag {
background-color: rgba(var(--primary-rgb), 0.1);
color: var(--primary);
padding: 4px 8px;
border-radius: 15px;
font-size: 0.75rem;
font-weight: 500;
}
.rating {
color: #ffb800;
display: flex;
align-items: center;
gap: 3px;
margin-top: 8px;
font-size: 0.9rem;
}
.rating span {
color: var(--text-muted);
font-size: 0.8rem;
margin-left: 5px;
}
/* Modal Styles */
.modal {
display: none;
position: fixed;
z-index: 1000;
left: 0;
top: 0;
width: 100%;
height: 100%;
background-color: rgba(0, 0, 0, 0.7);
overflow: auto;
}
.modal-content {
background-color: var(--white);
margin: 50px auto;
padding: 25px;
border-radius: 8px;
max-width: 700px;
width: 90%;
position: relative;
animation: modalFadeIn 0.3s;
}
@keyframes modalFadeIn {
from { opacity: 0; transform: translateY(-20px); }
to { opacity: 1; transform: translateY(0); }
}
.close-modal {
position: absolute;
top: 15px;
right: 15px;
font-size: 1.5rem;
cursor: pointer;
color: #777;
transition: all 0.2s;
}
.close-modal:hover {
color: #333;
}
.modal-image {
width: 100%;
max-height: 350px;
object-fit: contain;
margin-bottom: 15px;
border-radius: 5px;
}
.project-full-desc, .cert-full-desc {
margin-top: 20px;
padding-top: 20px;
border-top: 1px solid #eee;
}
.project-full-desc h3, .cert-full-desc h3 {
margin-bottom: 15px;
}
.project-full-desc p, .cert-full-desc p {
white-space: pre-line;
line-height: 1.6;
}
/* View Toggle */
.view-toggle {
display: flex;
border: 1px solid #ddd;
border-radius: 5px;
overflow: hidden;
}
.view-toggle-btn {
padding: 7px 12px;
background: transparent;
border: none;
cursor: pointer;
transition: all 0.2s;
font-size: 1rem;
}
.view-toggle-btn.active {
background-color: var(--primary);
color: var(--white);
}
/* No Results */
.no-results {
grid-column: 1 / -1;
text-align: center;
padding: 40px 20px;
color: var(--text-muted);
}
.no-results h3 {
margin-bottom: 10px;
}
/* Error Message */
.error-message {
background-color: #ffeeee;
color: #cc0000;
padding: 15px;
border-radius: 5px;
margin-bottom: 20px;
text-align: center;
}
/* Responsive */
@media (max-width: 768px) {
.section {
padding: 40px 0;
}
.portfolio-controls {
flex-direction: column;
gap: 12px;
}
.sort-options {
width: 100%;
flex-direction: column;
gap: 12px;
}
.search-box {
max-width: 100%;
}
.portfolio-grid {
grid-template-columns: 1fr;
}
.modal-content {
margin: 30px auto;
padding: 20px;
}
}
</style>
<!-- Projects Section -->
<section id="projects" class="section">
<div class="container">
<?php if (isset($error)): ?>
<div class="error-message">
<?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>
<div class="section-title">
<h2>My Portfolio</h2>
<p>A showcase of <?php echo htmlspecialchars($user['Username']); ?>'s projects and work</p>
</div>
<!-- Portfolio Controls -->
<div class="portfolio-controls">
<div class="search-box">
<span class="search-icon">🔍</span>
<input type="text" id="projectSearch" placeholder="Search projects...">
</div>
<div class="sort-options">
<select id="sortProjects">
<option value="date-desc">Newest First</option>
<option value="date-asc">Oldest First</option>
<option value="rating-desc">Highest Rated</option>
<option value="rating-asc">Lowest Rated</option>
<option value="name-asc">Name (A-Z)</option>
<option value="name-desc">Name (Z-A)</option>
</select>
<select id="yearFilter">
<option value="all">All Years</option>
<?php if ($projectYears): ?>
<?php while($year = $projectYears->fetch_assoc()): ?>
<option value="<?php echo htmlspecialchars($year['year']); ?>"><?php echo htmlspecialchars($year['year']); ?></option>
<?php endwhile; ?>
<?php endif; ?>
</select>
<div class="view-toggle">
<button class="view-toggle-btn active" data-view="grid" title="Grid View">
🟧🟧
</button>
<button class="view-toggle-btn" data-view="list" title="List View">
≡ ≡ ≡
</button>
</div>
</div>
</div>
<!-- Portfolio Filter -->
<div class="portfolio-filter">
<button class="filter-btn active" data-filter="all">All Projects</button>
<?php if ($categories): ?>
<?php while($cat = $categories->fetch_assoc()): ?>
<button class="filter-btn" data-filter="<?php echo htmlspecialchars($cat['CategoryID']); ?>">
<?php echo htmlspecialchars($cat['CategoryName']); ?>
</button>
<?php endwhile; ?>
<?php endif; ?>
</div>
<!-- Projects Grid -->
<div class="portfolio-grid projects-grid">
<?php if (!$projects || $projects->num_rows === 0): ?>
<div class="no-results">
<h3>📭 No projects found</h3>
<p>No projects have been added to your portfolio.</p>
</div>
<?php else: ?>
<?php while($project = $projects->fetch_assoc()):
$startDate = date('M Y', strtotime($project['StartDate']));
$endDate = $project['EndDate'] ? date('M Y', strtotime($project['EndDate'])) : 'Present';
$year = date('Y', strtotime($project['StartDate']));
?>
<div class="portfolio-item"
data-categories="<?php echo htmlspecialchars($project['CategoryIDs']); ?>"
data-year="<?php echo htmlspecialchars($year); ?>"
data-rating="<?php echo htmlspecialchars($project['Rating'] ?? 0); ?>"
data-date="<?php echo htmlspecialchars($project['StartDate']); ?>"
data-name="<?php echo htmlspecialchars(strtolower($project['ProjectName'])); ?>">
<?php if(!empty($project['ImageURL'])): ?>
<div class="portfolio-img">
<img src="<?php echo htmlspecialchars($project['ImageURL']); ?>"
alt="<?php echo htmlspecialchars($project['ProjectName']); ?>"
data-modal-image="<?php echo htmlspecialchars($project['ImageURL']); ?>">
<span class="portfolio-badge"><?php echo htmlspecialchars($year); ?></span>
</div>
<?php endif; ?>
<div class="portfolio-info">
<h3><?php echo htmlspecialchars($project['ProjectName']); ?></h3>
<p><?php echo substr(htmlspecialchars($project['Description']), 0, 100) . '...'; ?></p>
<div class="portfolio-tags">
<?php
$categoryNames = !empty($project['Categories']) ? explode(', ', $project['Categories']) : [];
foreach($categoryNames as $category):
if(!empty($category)):
?>
<span class="tag"><?php echo htmlspecialchars($category); ?></span>
<?php endif; endforeach; ?>
<span class="tag">📅 <?php echo htmlspecialchars($startDate . ' - ' . $endDate); ?></span>
</div>
<?php if(!empty($project['Rating']) && $project['Rating'] > 0): ?>
<div class="rating">
<?php
$fullStars = floor($project['Rating']);
$halfStar = ($project['Rating'] - $fullStars) >= 0.5;
for($i = 1; $i <= 5; $i++):
if($i <= $fullStars):
?>
⭐
<?php elseif($halfStar && $i == $fullStars + 1): ?>
🌗
<?php else: ?>
☆
<?php endif; endfor; ?>
<span>(<?php echo htmlspecialchars(number_format($project['Rating'], 1)); ?>/5)</span>
</div>
<?php endif; ?>
<button class="btn btn-sm btn-outline-primary view-details"
data-project-id="<?php echo htmlspecialchars($project['ProjectID']); ?>"
data-project-name="<?php echo htmlspecialchars($project['ProjectName']); ?>"
data-project-image="<?php echo htmlspecialchars($project['ImageURL'] ?? ''); ?>"
data-project-categories="<?php echo htmlspecialchars($project['Categories'] ?? ''); ?>"
data-project-dates="<?php echo htmlspecialchars($startDate . ' - ' . $endDate); ?>"
data-project-rating="<?php echo htmlspecialchars($project['Rating'] ?? 0); ?>"
data-project-description="<?php echo htmlspecialchars($project['Description']); ?>">
👁️ View Details
</button>
</div>
</div>
<?php endwhile; ?>
<?php endif; ?>
</div>
</div>
</section>
<!-- Certifications Section -->
<section id="certifications" class="section bg-light">
<div class="container">
<div class="section-title">
<h2>My Certifications</h2>
<p>All my professional certifications and achievements</p>
</div>
<!-- Certifications Controls -->
<div class="portfolio-controls">
<div class="search-box">
<span class="search-icon">🔍</span>
<input type="text" id="certSearch" placeholder="Search certifications...">
</div>
<div class="sort-options">
<select id="sortCerts">
<option value="date-desc">Newest First</option>
<option value="date-asc">Oldest First</option>
<option value="name-asc">Name (A-Z)</option>
<option value="name-desc">Name (Z-A)</option>
</select>
</div>
</div>
<!-- Certifications Grid -->
<div class="portfolio-grid certs-grid">
<?php if (!$certifications || $certifications->num_rows === 0): ?>
<div class="no-results">
<h3>📭 No certifications found</h3>
<p>No certifications have been added to your portfolio.</p>
</div>
<?php else: ?>
<?php while($cert = $certifications->fetch_assoc()):
$certYear = date('Y', strtotime($cert['Date']));
?>
<div class="portfolio-item"
data-year="<?php echo htmlspecialchars($certYear); ?>"
data-date="<?php echo htmlspecialchars($cert['Date']); ?>"
data-name="<?php echo htmlspecialchars(strtolower($cert['CertificationName'])); ?>">
<?php if(!empty($cert['ImageURL'])): ?>
<div class="portfolio-img">
<img src="<?php echo htmlspecialchars($cert['ImageURL']); ?>"
alt="<?php echo htmlspecialchars($cert['CertificationName']); ?>"
data-modal-image="<?php echo htmlspecialchars($cert['ImageURL']); ?>">
<span class="portfolio-badge">🏆 <?php echo htmlspecialchars($certYear); ?></span>
</div>
<?php endif; ?>
<div class="portfolio-info">
<h3><?php echo htmlspecialchars($cert['CertificationName']); ?></h3>
<div class="text-muted mb-2">🏛️ <?php echo htmlspecialchars($cert['Issuer']); ?></div>
<div class="text-muted mb-3">📅 <?php echo htmlspecialchars(date('M Y', strtotime($cert['Date']))); ?></div>
<?php if(!empty($cert['Description'])): ?>
<p class="text-muted"><?php echo substr(htmlspecialchars($cert['Description']), 0, 100) . '...'; ?></p>
<?php endif; ?>
<button class="btn btn-sm btn-outline-primary view-cert"
data-cert-id="<?php echo htmlspecialchars($cert['CertificationID']); ?>"
data-cert-name="<?php echo htmlspecialchars($cert['CertificationName']); ?>"
data-cert-image="<?php echo htmlspecialchars($cert['ImageURL'] ?? ''); ?>"
data-cert-issuer="<?php echo htmlspecialchars($cert['Issuer']); ?>"
data-cert-date="<?php echo htmlspecialchars(date('M Y', strtotime($cert['Date']))); ?>"
data-cert-description="<?php echo htmlspecialchars($cert['Description']); ?>">
👁️ View Details
</button>
</div>
</div>
<?php endwhile; ?>
<?php endif; ?>
</div>
</div>
</section>
<!-- Project Details Modal -->
<div id="projectModal" class="modal">
<div class="modal-content">
<span class="close-modal">✕</span>
<div id="modalProjectContent"></div>
</div>
</div>
<!-- Certification Details Modal -->
<div id="certModal" class="modal">
<div class="modal-content">
<span class="close-modal">✕</span>
<div id="modalCertContent"></div>
</div>
</div>
<!-- Image Modal -->
<div id="imageModal" class="modal">
<div class="modal-content">
<span class="close-modal">✕</span>
<img id="modalImage" class="modal-image" src="" alt="">
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
// Portfolio Filtering - Projects Only
const projectFilterButtons = document.querySelectorAll('#projects .filter-btn');
const projectItems = document.querySelectorAll('.projects-grid .portfolio-item');
projectFilterButtons.forEach(button => {
button.addEventListener('click', () => {
projectFilterButtons.forEach(btn => btn.classList.remove('active'));
button.classList.add('active');
const filterValue = button.getAttribute('data-filter');
projectItems.forEach(item => {
if (filterValue === 'all') {
item.style.display = 'block';
} else {
const categories = item.getAttribute('data-categories').split(',');
if (categories.includes(filterValue)) {
item.style.display = 'block';
} else {
item.style.display = 'none';
}
}
});
checkForNoResults('.projects-grid', '.portfolio-item');
});
});
// Project Search - Projects Only
const projectSearch = document.getElementById('projectSearch');
projectSearch.addEventListener('input', function() {
const searchTerm = this.value.toLowerCase();
projectItems.forEach(item => {
const name = item.getAttribute('data-name');
const description = item.querySelector('p').textContent.toLowerCase();
if (name.includes(searchTerm) || description.includes(searchTerm)) {
item.style.display = 'block';
} else {
item.style.display = 'none';
}
});
checkForNoResults('.projects-grid', '.portfolio-item');
});
// Sort Projects - Projects Only
const sortProjects = document.getElementById('sortProjects');
sortProjects.addEventListener('change', function() {
const sortValue = this.value;
const container = document.querySelector('.projects-grid');
const items = Array.from(container.querySelectorAll('.portfolio-item'));
items.sort((a, b) => {
switch(sortValue) {
case 'date-desc':
return new Date(b.getAttribute('data-date')) - new Date(a.getAttribute('data-date'));
case 'date-asc':
return new Date(a.getAttribute('data-date')) - new Date(b.getAttribute('data-date'));
case 'rating-desc':
return parseFloat(b.getAttribute('data-rating')) - parseFloat(a.getAttribute('data-rating'));
case 'rating-asc':
return parseFloat(a.getAttribute('data-rating')) - parseFloat(b.getAttribute('data-rating'));
case 'name-asc':
return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
case 'name-desc':
return b.getAttribute('data-name').localeCompare(a.getAttribute('data-name'));
default:
return 0;
}
});
items.forEach(item => container.appendChild(item));
});
// Year Filter - Projects Only
const yearFilter = document.getElementById('yearFilter');
yearFilter.addEventListener('change', function() {
const year = this.value;
projectItems.forEach(item => {
if (year === 'all' || item.getAttribute('data-year') === year) {
item.style.display = 'block';
} else {
item.style.display = 'none';
}
});
checkForNoResults('.projects-grid', '.portfolio-item');
});
// Certification Search - Certifications Only
const certSearch = document.getElementById('certSearch');
const certItems = document.querySelectorAll('.certs-grid .portfolio-item');
certSearch.addEventListener('input', function() {
const searchTerm = this.value.toLowerCase();
certItems.forEach(item => {
const name = item.getAttribute('data-name');
const issuer = item.querySelector('.text-muted')?.textContent.toLowerCase() || '';
const desc = item.querySelector('p.text-muted')?.textContent.toLowerCase() || '';
if (name.includes(searchTerm) || issuer.includes(searchTerm) || desc.includes(searchTerm)) {
item.style.display = 'block';
} else {
item.style.display = 'none';
}
});
checkForNoResults('.certs-grid', '.portfolio-item');
});
// Sort Certifications - Certifications Only
const sortCerts = document.getElementById('sortCerts');
sortCerts.addEventListener('change', function() {
const sortValue = this.value;
const container = document.querySelector('.certs-grid');
const items = Array.from(container.querySelectorAll('.portfolio-item'));
items.sort((a, b) => {
switch(sortValue) {
case 'date-desc':
return new Date(b.getAttribute('data-date')) - new Date(a.getAttribute('data-date'));
case 'date-asc':
return new Date(a.getAttribute('data-date')) - new Date(b.getAttribute('data-date'));
case 'name-asc':
return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
case 'name-desc':
return b.getAttribute('data-name').localeCompare(a.getAttribute('data-name'));
default:
return 0;
}
});
items.forEach(item => container.appendChild(item));
});
// View Toggle
const viewToggleBtns = document.querySelectorAll('.view-toggle-btn');
const portfolioGrids = document.querySelectorAll('.portfolio-grid');
viewToggleBtns.forEach(btn => {
btn.addEventListener('click', function() {
viewToggleBtns.forEach(b => b.classList.remove('active'));
this.classList.add('active');
const view = this.getAttribute('data-view');
portfolioGrids.forEach(grid => {
grid.classList.remove('grid-view', 'list-view');
grid.classList.add(`${view}-view`);
});
});
});
// Image Modal
const imageModal = document.getElementById('imageModal');
const modalImage = document.getElementById('modalImage');
const imageLinks = document.querySelectorAll('[data-modal-image]');
imageLinks.forEach(link => {
link.addEventListener('click', function(e) {
e.preventDefault();
modalImage.src = this.getAttribute('data-modal-image');
modalImage.alt = this.alt;
imageModal.style.display = 'block';
});
});
// Project Details Modal
const projectModal = document.getElementById('projectModal');
const projectModalContent = document.getElementById('modalProjectContent');
const viewDetailsBtns = document.querySelectorAll('.view-details');
viewDetailsBtns.forEach(btn => {
btn.addEventListener('click', function() {
const projectData = {
id: this.getAttribute('data-project-id'),
name: this.getAttribute('data-project-name'),
image: this.getAttribute('data-project-image'),
categories: this.getAttribute('data-project-categories'),
dates: this.getAttribute('data-project-dates'),
rating: this.getAttribute('data-project-rating'),
description: this.getAttribute('data-project-description')
};
projectModalContent.innerHTML = `
<h2>${projectData.name}</h2>
${projectData.image ? `<img src="${projectData.image}" class="modal-image" alt="${projectData.name}" style="cursor:pointer" onclick="document.getElementById('imageModal').querySelector('img').src='${projectData.image}'; document.getElementById('imageModal').style.display='block'">` : ''}
<p><strong>📅 Date:</strong> ${projectData.dates}</p>
<p><strong>🏷️ Categories:</strong> ${projectData.categories}</p>
${projectData.rating > 0 ? `<p><strong>⭐ Rating:</strong> ${projectData.rating}/5</p>` : ''}
<div class="project-full-desc">
<h3>📝 Description</h3>
<p>${projectData.description.replace(/\n/g, '<br>')}</p>
</div>
<button class="btn btn-secondary mt-3" onclick="document.getElementById('projectModal').style.display='none'">✕ Close</button>
`;
projectModal.style.display = 'block';
});
});
// Certification Details Modal
const certModal = document.getElementById('certModal');
const certModalContent = document.getElementById('modalCertContent');
const viewCertBtns = document.querySelectorAll('.view-cert');
viewCertBtns.forEach(btn => {
btn.addEventListener('click', function() {
const certData = {
id: this.getAttribute('data-cert-id'),
name: this.getAttribute('data-cert-name'),
image: this.getAttribute('data-cert-image'),
issuer: this.getAttribute('data-cert-issuer'),
date: this.getAttribute('data-cert-date'),
description: this.getAttribute('data-cert-description')
};
certModalContent.innerHTML = `
<h2>${certData.name}</h2>
${certData.image ? `<img src="${certData.image}" class="modal-image" alt="${certData.name}" style="cursor:pointer" onclick="document.getElementById('imageModal').querySelector('img').src='${certData.image}'; document.getElementById('imageModal').style.display='block'">` : ''}
<p><strong>🏛️ Issuer:</strong> ${certData.issuer}</p>
<p><strong>📅 Date Earned:</strong> ${certData.date}</p>
<div class="cert-full-desc">
<h3>📝 Description</h3>
<p>${certData.description.replace(/\n/g, '<br>')}</p>
</div>
<button class="btn btn-secondary mt-3" onclick="document.getElementById('certModal').style.display='none'">✕ Close</button>
`;
certModal.style.display = 'block';
});
});
// Close Modals
const closeButtons = document.querySelectorAll('.close-modal');
closeButtons.forEach(button => {
button.addEventListener('click', function() {
this.closest('.modal').style.display = 'none';
});
});
window.addEventListener('click', function(e) {
if (e.target.classList.contains('modal')) {
e.target.style.display = 'none';
}
});
function checkForNoResults(containerSelector, itemSelector) {
const container = document.querySelector(containerSelector);
const items = container.querySelectorAll(itemSelector);
const visibleItems = Array.from(items).filter(item =>
window.getComputedStyle(item).display !== 'none');
let noResults = container.querySelector('.no-results');
if (visibleItems.length === 0) {
if (!noResults) {
noResults = document.createElement('div');
noResults.className = 'no-results';
noResults.innerHTML = '<h3>🔍 No results found</h3><p>Try adjusting your search or filters</p><button class="btn btn-primary mt-2" onclick="resetFilters()">🔄 Reset Filters</button>';
container.appendChild(noResults);
}
} else if (noResults) {
container.removeChild(noResults);
}
}
const animateOnScroll = () => {
const items = document.querySelectorAll('.portfolio-item');
items.forEach(item => {
const itemTop = item.getBoundingClientRect().top;
const windowHeight = window.innerHeight;
if (itemTop < windowHeight * 0.75) {
item.classList.add('visible');
}
});
};
window.addEventListener('scroll', animateOnScroll);
animateOnScroll(); // Run once on load
});
function resetFilters() {
document.querySelector('#projects .filter-btn[data-filter="all"]').click();
document.getElementById('projectSearch').value = '';
document.getElementById('yearFilter').value = 'all';
document.getElementById('sortProjects').value = 'date-desc';
document.getElementById('certSearch').value = '';
document.getElementById('sortCerts').value = 'date-desc';
document.querySelector('.view-toggle-btn[data-view="grid"]').click();
}
</script>
<?php
if (isset($projectsQuery)) $projectsQuery->close();
if (isset($certificationsQuery)) $certificationsQuery->close();
if (isset($categoriesQuery)) $categoriesQuery->close();
if (isset($yearsQuery)) $yearsQuery->close();
if (isset($conn)) $conn->close();
ob_end_flush();
require_once 'footer.php';
?>
