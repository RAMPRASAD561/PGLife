<?php
header('Content-Type: application/json');
require("../includes/database_connect.php");

$full_name = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$college_name = trim($_POST['college_name'] ?? '');
$gender = trim($_POST['gender'] ?? '');

if ($full_name === '' || $phone === '' || $email === '' || $password === '' || $college_name === '' || $gender === '') {
    $response = array("success" => false, "message" => "Please fill in all signup fields, including gender.");
    echo json_encode($response);
    return;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response = array("success" => false, "message" => "Please enter a valid email address.");
    echo json_encode($response);
    return;
}

$full_name = mysqli_real_escape_string($conn, $full_name);
$phone = mysqli_real_escape_string($conn, $phone);
$email = mysqli_real_escape_string($conn, $email);
$password = sha1($password);
$college_name = mysqli_real_escape_string($conn, $college_name);
$gender = mysqli_real_escape_string($conn, $gender);

$sql = "SELECT * FROM users WHERE email='$email'";
$result = mysqli_query($conn, $sql);
if (!$result) {
    $response = array("success" => false, "message" => "Something went wrong! " . mysqli_error($conn));
    echo json_encode($response);
    return;
}

$row_count = mysqli_num_rows($result);
if ($row_count != 0) {
    $response = array("success" => false, "message" => "This email id is already registered with us!");
    echo json_encode($response);
    return;
}

$sql = "INSERT INTO users (email, password, full_name, phone, gender, college_name) VALUES ('$email', '$password', '$full_name', '$phone', '$gender', '$college_name')";
$result = mysqli_query($conn, $sql);
if (!$result) {
    $response = array("success" => false, "message" => "Something went wrong! " . mysqli_error($conn));
    echo json_encode($response);
    return;
}

$response = array("success" => true, "message" => "Your account has been created successfully!");
echo json_encode($response);
mysqli_close($conn);
