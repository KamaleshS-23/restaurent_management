<?php
// Database config
$host = "localhost";
$user = "root";
$pass = "Kamalesh23kk@"; // password for root use
$dbname = "restaurant_management"; // your database
$port = 3308; // specify your port

$conn = new mysqli($host, $user, $pass, $dbname, $port); // Add the port parameter
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get data from JS
$data = json_decode(file_get_contents("php://input"), true);

$username = $conn->real_escape_string($data["username"]);
$email = $conn->real_escape_string($data["email"]);
$password = password_hash($data["password"], PASSWORD_DEFAULT);

// Check if email already exists
$check = $conn->query("SELECT * FROM users WHERE email = '$email'");
if ($check->num_rows > 0) {
    echo "Email already registered.";
} else {
    $sql = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')";
    if ($conn->query($sql)) {
        echo "success";
    } else {
        echo "Database error.";
    }
}

$conn->close();
?>
