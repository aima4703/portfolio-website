<?php
// Include the database connection
include 'db_connect.php';
$sql = "SELECT DATABASE()";
$result = $conn->query($sql);
if ($result) {
$row = $result->fetch_array();
echo "✅ Connected to database: " . $row[0];
} else {
echo "❌ Error: " . $conn->error;
}
$conn->close();
?>
