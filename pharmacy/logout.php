<?php
session_start();

// Connect to DB
$conn = new mysqli('localhost', 'root', '', 'pharmacy');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Debug line
if (!isset($_SESSION['username'])) {
    die("No session username found.");
} else {
    echo "Username found during logout: " . $_SESSION['username'] . "<br>";
}

$username = $_SESSION['username'];

// Update query
$sql = "UPDATE admin_credentials SET is_logged_in = 0 WHERE USERNAME = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->close();

// Clean session
session_unset();
session_destroy();

// Close connection
$conn->close();

// Redirect
header("Location: index.php");
exit();
?>
