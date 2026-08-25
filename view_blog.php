<?php
require_once 'db_connect.php';
$blog_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
try {
if (!$conn) {
throw new Exception("Database connection failed");
}
$blogQuery = "
SELECT
b.*,
u.Username,
p.ImageURL AS AuthorImage
FROM Blogs b
JOIN Users u ON b.UserID = u.UserID
JOIN Profile p ON u.UserID = p.UserID
WHERE b.BlogID = ?
";
$stmt = $conn->prepare($blogQuery);
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$blog = $stmt->get_result()->fetch_assoc();
if (!$blog) {
throw new Exception("Blog not found");
}
} catch (Exception $e) {
$error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($blog['Title'] ?? 'Blog'); ?></title>
<style>
body {
font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
line-height: 1.6;
margin: 0;
padding: 0;
background-color: #f8fafc;
color: #1e293b;
}
.container {
max-width: 800px;
margin: 0 auto;
padding: 40px 20px;
}
.blog-header {
text-align: center;
margin-bottom: 40px;
}
.blog-title {
font-size: 2.2rem;
margin-bottom: 20px;
}
.blog-author {
display: flex;
align-items: center;
justify-content: center;
gap: 15px;
margin-bottom: 30px;
}
.author-img {
width: 60px;
height: 60px;
border-radius: 50%;
object-fit: cover;
}
.blog-content {
line-height: 1.8;
font-size: 1.1rem;
}
.back-link {
display: inline-block;
margin-top: 40px;
color: #5a67d8;
text-decoration: none;
font-weight: 600;
}
</style>
</head>
<body>
<div class="container">
<?php if (isset($error)): ?>
<div style="background: #ffebee; color: #c62828; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
<h3>⚠️ Error</h3>
<p><?php echo htmlspecialchars($error); ?></p>
</div>
<?php else: ?>
<div class="blog-header">
<h1 class="blog-title"><?php echo htmlspecialchars($blog['Title']); ?></h1>
<div class="blog-author">
<img
src="<?php echo htmlspecialchars($blog['AuthorImage'] ?? 'images/default-image.png'); ?>"
class="author-img"
alt="<?php echo htmlspecialchars($blog['Username']); ?>"
>
<div>
<div>By <?php echo htmlspecialchars($blog['Username']); ?></div>
<div style="color: #64748b; font-size: 0.9rem;">
<?php echo date('F j, Y', strtotime($blog['CreatedAt'])); ?>
</div>
</div>
</div>
</div>
<div class="blog-content">
<?php echo nl2br(htmlspecialchars($blog['Content'])); ?>
</div>
<a href="index.php#blogs" class="back-link">← Back to all blogs</a>
<?php endif; ?>
</div>
</body>
</html>
<?php
if (isset($conn)) {
$conn->close();
}
?>
