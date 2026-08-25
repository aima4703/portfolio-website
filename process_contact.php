<?php
session_start();
require_once 'db_connect.php';
require_once 'header.php';
if (!isset($_SESSION['user_id'])) {
header("Location: login.php");
exit();
}
$userId = $_SESSION['user_id'];
$name = $_POST['name'];
$email = $_POST['email'];
$subject = $_POST['subject'];
$message = $_POST['message'];
$stmt = $conn->prepare("INSERT INTO Messages (UserID, Name, Email, Subject, Message) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("issss", $userId, $name, $email, $subject, $message);
$stmt->execute();
$_SESSION['message'] = "Thank you for your message! I'll get back to you soon.";
header("Location: contact.php");
exit();
?>
