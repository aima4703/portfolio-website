<?php
// Example / utility script: generates a bcrypt hash for a given plaintext password.
// Usage: php hash_passwords.php <plaintext-password>
$password = $argv[1] ?? null;
if (!$password) {
die("Usage: php hash_passwords.php <plaintext-password>\n");
}
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
echo "Hashed Password: " . $hashedPassword . "\n";
?>
