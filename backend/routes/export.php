<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

require_auth(['student','faculty','admin']);

$type = $_GET['type'] ?? 'complaints';
$conn = db();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_' . $type . '_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output','w');

if ($type === 'complaints') {
    if ($_SESSION['user']['role'] === 'student') {
        $stmt = $conn->prepare('SELECT id,title,category,status,created_at FROM complaints WHERE student_id=? ORDER BY created_at DESC');
        $stmt->bind_param('i', $_SESSION['user']['id']);
    } else {
        $stmt = $conn->prepare('SELECT id,title,category,status,created_at FROM complaints ORDER BY created_at DESC');
    }
    $stmt->execute();
    $result = $stmt->get_result();
    fputcsv($out, ['ID','Title','Category','Status','Created']);
    while ($row = $result->fetch_assoc()) {
        fputcsv($out, $row);
    }
} else {
    if ($_SESSION['user']['role'] === 'student') {
        $stmt = $conn->prepare('SELECT id,faculty_id,course,rating,created_at FROM feedback WHERE student_id=? ORDER BY created_at DESC');
        $stmt->bind_param('i', $_SESSION['user']['id']);
    } else {
        $stmt = $conn->prepare('SELECT id,faculty_id,course,rating,created_at FROM feedback ORDER BY created_at DESC');
    }
    $stmt->execute();
    $result = $stmt->get_result();
    fputcsv($out, ['ID','Faculty ID','Course','Rating','Created']);
    while ($row = $result->fetch_assoc()) {
        fputcsv($out, $row);
    }
}

fclose($out);
exit;

?>


