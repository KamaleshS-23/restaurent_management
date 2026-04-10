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

$name = $conn->real_escape_string($data["name"]);
$email = $conn->real_escape_string($data["email"]);
$password = password_hash($data["password"], PASSWORD_DEFAULT);
$position = $conn->real_escape_string($data["position"]);
$auth_code = $conn->real_escape_string($data["auth_code"]);

$valid_code = "ADMIN123"; // You can change this code as needed

if ($auth_code !== $valid_code) {
    echo "Invalid authorization code.";
} else {
    $check = $conn->query("SELECT * FROM admins WHERE email = '$email'");
    if ($check->num_rows > 0) {
        echo "Email already registered.";
    } else {
        $sql = "INSERT INTO admins (name, email, password, position) VALUES ('$name', '$email', '$password', '$position')";
        if ($conn->query($sql)) {
            echo "success";
        } else {
            echo "Database error.";
        }
    }
}

$conn->close();
?>
