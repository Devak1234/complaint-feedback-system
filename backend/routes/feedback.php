<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', 0);
require_once __DIR__ . '/../config.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        require_method('POST');
        require_auth(['student']);
        $studentId = $_SESSION['user']['id'];
        $facultyId = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
        $course = sanitize_text($_POST['course'] ?? '');
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = sanitize_text($_POST['comment'] ?? '');
        $isAnonymous = (int)($_POST['is_anonymous'] ?? 0) === 1 ? 1 : 0;
        if ($rating < 1 || $rating > 5) json_error('Rating must be 1-5');
        try {
            $stmt = db()->prepare('INSERT INTO feedback (student_id, faculty_id, course, rating, comment, is_anonymous) VALUES (?,?,?,?,?,?)');
            $stmt->bind_param('iisisi', $studentId, $facultyId, $course, $rating, $comment, $isAnonymous);
            $stmt->execute();
            json_success(['id' => $stmt->insert_id], 201);
        } catch (Throwable $e) {
            error_log("Feedback create error: " . $e->getMessage());
            throw $e;
        }
        break;

    case 'count':
        require_method('GET');
        require_auth(['student']);
        $stmt = db()->prepare('SELECT COUNT(*) as count FROM feedback WHERE student_id=?');
        $stmt->bind_param('i', $_SESSION['user']['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        json_success(['count' => $row['count']]);
        break;

    case 'list':
        require_method('GET');
        require_auth(['student','faculty','admin']);
        $conn = db();
        $role = $_SESSION['user']['role'];
        if ($role === 'student') {
            $stmt = $conn->prepare('SELECT f.*, fc.name AS faculty_name FROM feedback f LEFT JOIN faculty fc ON fc.id=f.faculty_id WHERE f.student_id=? ORDER BY f.created_at DESC');
            $stmt->bind_param('i', $_SESSION['user']['id']);
        } elseif ($role === 'faculty') {
            $stmt = $conn->prepare('SELECT f.*, s.name AS student_name FROM feedback f JOIN students s ON s.id=f.student_id WHERE f.faculty_id=? ORDER BY f.created_at DESC');
            $stmt->bind_param('i', $_SESSION['user']['id']);
        } else {
            $stmt = $conn->prepare('SELECT f.*, s.name AS student_name, fc.name AS faculty_name FROM feedback f JOIN students s ON s.id=f.student_id LEFT JOIN faculty fc ON fc.id=f.faculty_id ORDER BY f.created_at DESC');
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        json_success(['feedback' => $rows]);
        break;

    default:
        json_error('Not Found', 404);
}

?>


