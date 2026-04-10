<?php
$host = "localhost";
$user = "root";
$pass = "Kamalesh23kk@";
$dbname = "restaurant_management";
$port = 3308;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$data = json_decode(file_get_contents("php://input"), true);
$email = $conn->real_escape_string($data["email"]);
$password = $data["password"];

$result = $conn->query("SELECT * FROM admins WHERE email = '$email'");
if ($result->num_rows == 1) {
    $admin = $result->fetch_assoc();
    if (password_verify($password, $admin["password"])) {
        echo "success";
    } else {
        echo "Incorrect password.";
    }
} else {
    echo "Admin not found.";
}

$conn->close();
?>