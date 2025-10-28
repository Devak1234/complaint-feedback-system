<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

require_method('GET');
require_auth(['student','faculty','admin']);

$conn = db();
$role = $_SESSION['user']['role'];
$userId = (int)$_SESSION['user']['id'];

// Complaint counts
if ($role === 'student') {
    $stmt = $conn->prepare('SELECT status, COUNT(*) as total FROM complaints WHERE student_id=? GROUP BY status');
    $stmt->bind_param('i', $userId);
} elseif ($role === 'faculty') {
    $stmt = $conn->prepare('SELECT status, COUNT(*) as total FROM complaints WHERE assigned_faculty_id=? GROUP BY status');
    $stmt->bind_param('i', $userId);
} else {
    $stmt = $conn->prepare('SELECT status, COUNT(*) as total FROM complaints GROUP BY status');
}
$stmt->execute();
$statusCounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Category distribution
if ($role === 'student') {
    $stmt2 = $conn->prepare('SELECT category, COUNT(*) as total FROM complaints WHERE student_id=? GROUP BY category');
    $stmt2->bind_param('i', $userId);
} else {
    $stmt2 = $conn->prepare('SELECT category, COUNT(*) as total FROM complaints GROUP BY category');
}
$stmt2->execute();
$categoryCounts = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// Faculty ratings (admin only or faculty self)
if ($role === 'faculty') {
    $stmt3 = $conn->prepare('SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM feedback WHERE faculty_id=?');
    $stmt3->bind_param('i', $userId);
} else {
    $stmt3 = $conn->prepare('SELECT faculty_id, COALESCE(f.name, "Unknown") as faculty_name, AVG(rating) as avg_rating, COUNT(*) as total FROM feedback fb LEFT JOIN faculty f ON f.id=fb.faculty_id GROUP BY faculty_id ORDER BY avg_rating DESC LIMIT 5');
}
$stmt3->execute();
$ratings = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);

json_success([
    'statusCounts' => $statusCounts,
    'categoryCounts' => $categoryCounts,
    'ratings' => $ratings
]);

?>


