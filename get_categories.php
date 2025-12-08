<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$user_id = $_SESSION['user_id'];
$type = $_GET['type'] ?? '';

$sql = "SELECT id, name FROM categories WHERE user_id = ? AND type = ? ORDER BY name";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $type);
$stmt->execute();
$result = $stmt->get_result();

$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

header('Content-Type: application/json');
echo json_encode($categories);
?>