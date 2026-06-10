<?php
session_start();

header("Access-Control-Allow-Origin: *");
header('Content-Type: application/json');

require "../includes/database_connect.php";

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
$city_name = trim($_GET['city'] ?? '');

if ($city_name === '') {
    echo json_encode([]);
    exit;
}

$city_name = mysqli_real_escape_string($conn, $city_name);
$sql = "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1";
$res = mysqli_query($conn, $sql);
if (!$res) {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    exit;
}
$city = mysqli_fetch_assoc($res);
if (!$city) {
    echo json_encode(['success' => true, 'properties' => []]);
    exit;
}
$city_id = intval($city['id']);

$sql = "SELECT * FROM properties WHERE city_id = $city_id";
$res = mysqli_query($conn, $sql);
if (!$res) {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    exit;
}
$properties = mysqli_fetch_all($res, MYSQLI_ASSOC);

$property_ids = array_column($properties, 'id');
$interested_map = [];
if (count($property_ids) > 0) {
    $ids = implode(',', array_map('intval', $property_ids));
    $sql = "SELECT property_id, user_id FROM interested_users_properties WHERE property_id IN ($ids)";
    $r = mysqli_query($conn, $sql);
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $pid = $row['property_id'];
            $uid = $row['user_id'];
            if (!isset($interested_map[$pid])) {
                $interested_map[$pid] = ['count' => 0, 'users' => []];
            }
            $interested_map[$pid]['count']++;
            $interested_map[$pid]['users'][] = $uid;
        }
    }
}

$new_properties = [];
foreach ($properties as $property) {
    $imgs = @glob(__DIR__ . "/../img/properties/" . $property['id'] . "/*");
    $image = 'img/placeholder.png';
    if ($imgs && count($imgs) > 0) {
        $image = 'img/properties/' . $property['id'] . '/' . basename($imgs[0]);
    }

    $pid = $property['id'];
    $cnt = $interested_map[$pid]['count'] ?? 0;
    $is_interested = false;
    if ($user_id !== null && isset($interested_map[$pid]['users']) && in_array($user_id, $interested_map[$pid]['users'])) {
        $is_interested = true;
    }

    $property['interested_users_count'] = $cnt;
    $property['is_interested'] = $is_interested;
    $property['image'] = $image;

    $new_properties[] = $property;
}

echo json_encode($new_properties);