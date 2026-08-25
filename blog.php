<?php
if (session_status() === PHP_SESSION_NONE) {
session_start();
}
require_once 'db_connect.php';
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
// Get all blog posts for this user
$blogs = $conn->query("SELECT b.*, m.FilePath AS ImageURL, u.Username
FROM Blogs b
LEFT JOIN Media m ON b.MediaID = m.MediaID
JOIN Users u ON b.UserID = u.UserID
WHERE b.UserID = $user_id
ORDER BY b.CreatedAt DESC");
// Get recent posts for sidebar
$recentPosts = $conn->query("SELECT BlogID, Title, CreatedAt
FROM Blogs
WHERE UserID = $user_id
ORDER BY CreatedAt DESC
LIMIT 5");
?>
<style>
/* Blog Styles */
.section {
padding: 90px 0 60px; /* Top: 80px, Bottom: 60px */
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
.blog-controls {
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
.blog-filter {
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
.blog-container {
display: grid;
grid-template-columns: 1fr 300px;
gap: 40px;
}
.blog-grid {
display: grid;
grid-template-columns: repeat(2, 1fr);
gap: 25px;
}
@media (max-width: 992px) {
.blog-container {
grid-template-columns: 1fr;
}
.blog-sidebar {
position: static;
margin-top: 40px;
}
}
@media (max-width: 768px) {
.blog-grid {
grid-template-columns: 1fr;
}
.section {
padding: 40px 0;
}
.blog-controls {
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
.modal-content {
margin: 30px auto;
padding: 20px;
}
}
.blog-card {
background-color: var(--white);
border-radius: 8px;
overflow: hidden;
box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
transition: all 0.3s ease;
border-top: 3px solid var(--primary);
}
.blog-card:hover {
transform: translateY(-5px);
box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}
.blog-badge {
position: absolute;
top: 10px;
right: 10px;
background-color: var(--primary);
color: white;
padding: 3px 8px;
border-radius: 3px;
font-size: 0.75rem;
font-weight: 500;
}
.blog-img {
height: 180px;
overflow: hidden;
position: relative;
}
.blog-img img {
width: 100%;
height: 100%;
object-fit: cover;
transition: all 0.3s ease;
}
.blog-card:hover .blog-img img {
transform: scale(1.05);
}
.blog-info {
padding: 18px;
}
.blog-info h3 {
font-size: 1.1rem;
margin-bottom: 8px;
}
.blog-info p {
color: var(--text-muted);
margin-bottom: 12px;
font-size: 0.9rem;
line-height: 1.5;
}
.blog-tags {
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
/* Sidebar */
.blog-sidebar {
position: sticky;
top: 20px;
}
.sidebar-widget {
background-color: var(--white);
border-radius: 8px;
padding: 18px;
margin-bottom: 25px;
box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
}
.widget-title {
font-size: 1.1rem;
margin-bottom: 15px;
padding-bottom: 10px;
border-bottom: 1px solid var(--border-color);
}
.recent-posts {
list-style: none;
padding: 0;
margin: 0;
}
.recent-posts li {
margin-bottom: 12px;
padding-bottom: 12px;
border-bottom: 1px solid var(--border-color);
}
.recent-posts li:last-child {
margin-bottom: 0;
padding-bottom: 0;
border-bottom: none;
}
.recent-posts a {
color: var(--dark);
text-decoration: none;
font-weight: 500;
transition: all 0.2s;
display: block;
margin-bottom: 5px;
font-size: 0.9rem;
}
.recent-posts a:hover {
color: var(--primary);
}
.post-date {
display: block;
font-size: 0.75rem;
color: var(--text-muted);
}
/* No Posts */
.no-results {
grid-column: 1 / -1;
text-align: center;
padding: 40px 20px;
color: var(--text-muted);
}
.no-results h3 {
margin-bottom: 10px;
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
</style>
<!-- Blog Section -->
<section id="blog" class="section">
<div class="container">
<div class="section-title">
<h2>My Blog</h2>
<p>Thoughts, insights, and updates from <?php echo htmlspecialchars($user['Username']); ?></p>
</div>
<!-- Blog Controls -->
<div class="blog-controls">
<div class="search-box">
<span class="search-icon">🔍</span>
<input type="text" id="blogSearch" placeholder="Search posts...">
</div>
<div class="sort-options">
<select id="sortPosts">
<option value="date-desc">Newest First</option>
<option value="date-asc">Oldest First</option>
<option value="name-asc">Title (A-Z)</option>
<option value="name-desc">Title (Z-A)</option>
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
<div class="blog-container">
<div class="blog-main">
<div class="blog-grid">
<?php if ($blogs->num_rows === 0): ?>
<div class="no-results">
<h3>📭 No blog posts found</h3>
<p>No blog posts have been added yet.</p>
</div>
<?php else: ?>
<?php while($blog = $blogs->fetch_assoc()):
$year = date('Y', strtotime($blog['CreatedAt']));
?>
<div class="blog-card"
data-year="<?php echo htmlspecialchars($year); ?>"
data-date="<?php echo htmlspecialchars($blog['CreatedAt']); ?>"
data-name="<?php echo htmlspecialchars(strtolower($blog['Title'])); ?>">
<?php if($blog['ImageURL']): ?>
<div class="blog-img">
<img src="<?php echo htmlspecialchars($blog['ImageURL']); ?>"
alt="<?php echo htmlspecialchars($blog['Title']); ?>"
data-modal-image="<?php echo htmlspecialchars($blog['ImageURL']); ?>">
<span class="blog-badge"><?php echo htmlspecialchars($year); ?></span>
</div>
<?php endif; ?>
<div class="blog-info">
<h3><?php echo htmlspecialchars($blog['Title']); ?></h3>
<p><?php echo substr(htmlspecialchars($blog['Content']), 0, 100) . '...'; ?></p>
<div class="blog-tags">
<span class="tag">📅 <?php echo date('M Y', strtotime($blog['CreatedAt'])); ?></span>
<span class="tag">✍️ <?php echo htmlspecialchars($blog['Username']); ?></span>
</div>
<button class="btn btn-sm btn-outline-primary view-blog"
data-blog-id="<?php echo $blog['BlogID']; ?>"
data-blog-title="<?php echo htmlspecialchars($blog['Title']); ?>"
data-blog-image="<?php echo htmlspecialchars($blog['ImageURL'] ?? ''); ?>"
data-blog-author="<?php echo htmlspecialchars($blog['Username']); ?>"
data-blog-date="<?php echo date('F j, Y', strtotime($blog['CreatedAt'])); ?>"
data-blog-content="<?php echo htmlspecialchars($blog['Content']); ?>">
👁️ View Details
</button>
</div>
</div>
<?php endwhile; ?>
<?php endif; ?>
</div>
</div>
<div class="blog-sidebar">
<div class="sidebar-widget">
<h3 class="widget-title">Recent Posts</h3>
<ul class="recent-posts">
<?php while($post = $recentPosts->fetch_assoc()): ?>
<li>
<a href="#" class="view-blog-sidebar"
data-blog-id="<?php echo $post['BlogID']; ?>">
<?php echo htmlspecialchars($post['Title']); ?>
</a>
<span class="post-date"><?php echo date('M j, Y', strtotime($post['CreatedAt'])); ?></span>
</li>
<?php endwhile; ?>
</ul>
</div>
</div>
</div>
</div>
</section>
<!-- Blog Modal -->
<div id="blogModal" class="modal">
<div class="modal-content">
<span class="close-modal">✕</span>
<div id="modalBlogContent"></div>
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
// Blog Search
const blogSearch = document.getElementById('blogSearch');
const blogItems = document.querySelectorAll('.blog-card');
blogSearch.addEventListener('input', function() {
const searchTerm = this.value.toLowerCase();
blogItems.forEach(item => {
const name = item.getAttribute('data-name');
const description = item.querySelector('p').textContent.toLowerCase();
if (name.includes(searchTerm) || description.includes(searchTerm)) {
item.style.display = 'block';
} else {
item.style.display = 'none';
}
});
checkForNoResults('.blog-grid', '.blog-card');
});
// Sort Posts
const sortPosts = document.getElementById('sortPosts');
sortPosts.addEventListener('change', function() {
const sortValue = this.value;
const container = document.querySelector('.blog-grid');
const items = Array.from(document.querySelectorAll('.blog-card'));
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
const blogGrid = document.querySelector('.blog-grid');
viewToggleBtns.forEach(btn => {
btn.addEventListener('click', function() {
viewToggleBtns.forEach(b => b.classList.remove('active'));
this.classList.add('active');
const view = this.getAttribute('data-view');
blogGrid.classList.remove('grid-view', 'list-view');
blogGrid.classList.add(`${view}-view`);
});
});
// Blog Modal functionality
const blogModal = document.getElementById('blogModal');
const modalBlogContent = document.getElementById('modalBlogContent');
// View blog from main grid
const viewBlogButtons = document.querySelectorAll('.view-blog');
viewBlogButtons.forEach(button => {
button.addEventListener('click', function() {
const blogData = {
title: this.getAttribute('data-blog-title'),
author: this.getAttribute('data-blog-author'),
date: this.getAttribute('data-blog-date'),
image: this.getAttribute('data-blog-image'),
content: this.getAttribute('data-blog-content')
};
// Populate modal
modalBlogContent.innerHTML = `
<h2>${blogData.title}</h2>
${blogData.image ? `<img src="${blogData.image}" class="modal-image" alt="${blogData.title}" style="cursor:pointer" onclick="document.getElementById('imageModal').querySelector('img').src='${blogData.image}'; document.getElementById('imageModal').style.display='block'">` : ''}
<p><strong>✍️ Author:</strong> ${blogData.author}</p>
<p><strong>📅 Date:</strong> ${blogData.date}</p>
<div class="blog-full-content">
<p>${blogData.content.replace(/\n/g, '<br>')}</p>
</div>
<button class="btn btn-secondary mt-3" onclick="document.getElementById('blogModal').style.display='none'">✕ Close</button>
`;
blogModal.style.display = 'block';
});
});
// View blog from sidebar
const sidebarLinks = document.querySelectorAll('.view-blog-sidebar');
sidebarLinks.forEach(link => {
link.addEventListener('click', function(e) {
e.preventDefault();
const blogId = this.getAttribute('data-blog-id');
// Find the matching blog in the grid
const matchingBlog = document.querySelector(`.view-blog[data-blog-id="${blogId}"]`);
if (matchingBlog) {
matchingBlog.click();
}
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
// Close Modals
const closeButtons = document.querySelectorAll('.close-modal');
closeButtons.forEach(button => {
button.addEventListener('click', function() {
this.closest('.modal').style.display = 'none';
});
});
// Close modal when clicking outside
window.addEventListener('click', function(e) {
if (e.target.classList.contains('modal')) {
e.target.style.display = 'none';
}
});
// Helper function to check for no results
function checkForNoResults(containerSelector, itemSelector) {
const container = document.querySelector(containerSelector);
const items = document.querySelectorAll(itemSelector);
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
// Scroll animations
const animateOnScroll = () => {
const items = document.querySelectorAll('.blog-card');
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
// Reset all filters
function resetFilters() {
document.getElementById('blogSearch').value = '';
document.getElementById('sortPosts').value = 'date-desc';
document.querySelector('.view-toggle-btn[data-view="grid"]').click();
const blogItems = document.querySelectorAll('.blog-card');
blogItems.forEach(item => {
item.style.display = 'block';
});
const noResults = document.querySelector('.no-results');
if (noResults) {
noResults.remove();
}
}
</script>
<?php
$conn->close();
require_once 'footer.php';
