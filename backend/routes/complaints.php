<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        require_method('POST');
        require_auth(['student']);
        $studentId = $_SESSION['user']['id'];
        $title = sanitize_text($_POST['title'] ?? '');
        $category = sanitize_text($_POST['category'] ?? '');
        $description = sanitize_text($_POST['description'] ?? '');
        $isAnonymous = (int)($_POST['is_anonymous'] ?? 0) === 1 ? 1 : 0;
        $assignedFacultyId = !empty($_POST['assigned_faculty_id']) ? (int)$_POST['assigned_faculty_id'] : null;
        if (!$title || !$category || !$description) json_error('Missing required fields');

        // Handle upload
        $attachmentPath = null;
        if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg','image/png','application/pdf'];
            if (!in_array($_FILES['attachment']['type'], $allowed, true)) {
                json_error('Invalid file type');
            }
            if ($_FILES['attachment']['size'] > 5 * 1024 * 1024) {
                json_error('File too large');
            }
            $uploads = __DIR__ . '/../../assets/uploads';
            if (!is_dir($uploads)) mkdir($uploads, 0775, true);
            $ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
            $filename = 'cmp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploads . '/' . $filename;
            move_uploaded_file($_FILES['attachment']['tmp_name'], $dest);
            $attachmentPath = 'assets/uploads/' . $filename;
        }

        $conn = db();
        $stmt = $conn->prepare('INSERT INTO complaints (student_id, title, category, description, attachment_path, assigned_faculty_id, is_anonymous) VALUES (?,?,?,?,?,?,?)');
        $stmt->bind_param('issssii', $studentId, $title, $category, $description, $attachmentPath, $assignedFacultyId, $isAnonymous);
        $stmt->execute();
        json_success(['id' => $stmt->insert_id], 201);
        break;

    case 'list':
        require_method('GET');
        require_auth(['student','faculty','admin']);
        $conn = db();
        $role = $_SESSION['user']['role'];
        if ($role === 'student') {
            $stmt = $conn->prepare('SELECT c.*, f.name AS assigned_faculty_name FROM complaints c LEFT JOIN faculty f ON f.id=c.assigned_faculty_id WHERE c.student_id=? ORDER BY c.created_at DESC');
            $stmt->bind_param('i', $_SESSION['user']['id']);
        } elseif ($role === 'faculty') {
            $stmt = $conn->prepare('SELECT c.*, s.name AS student_name FROM complaints c JOIN students s ON s.id=c.student_id WHERE c.assigned_faculty_id=? ORDER BY c.created_at DESC');
            $stmt->bind_param('i', $_SESSION['user']['id']);
        } else {
            $stmt = $conn->prepare('SELECT c.*, s.name AS student_name, f.name AS assigned_faculty_name FROM complaints c JOIN students s ON s.id=c.student_id LEFT JOIN faculty f ON f.id=c.assigned_faculty_id ORDER BY c.created_at DESC');
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        json_success(['complaints' => $rows]);
        break;

    case 'assigned':
        require_method('GET');
        require_auth(['faculty']);
        $conn = db();
        $stmt = $conn->prepare('SELECT c.*, s.name AS student_name FROM complaints c JOIN students s ON s.id=c.student_id WHERE c.assigned_faculty_id=? ORDER BY c.created_at DESC');
        $stmt->bind_param('i', $_SESSION['user']['id']);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        json_success(['complaints' => $rows]);
        break;

    case 'update':
        require_method('POST');
        require_auth(['admin','faculty']);
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) json_error('Missing complaint id');
        $status = $_POST['status'] ?? null;
        $assigned = isset($_POST['assigned_faculty_id']) ? (int)$_POST['assigned_faculty_id'] : null;
        $note = sanitize_text($_POST['note'] ?? '');
        $conn = db();
        if ($status) {
            $stmt = $conn->prepare('UPDATE complaints SET status=? WHERE id=?');
            $stmt->bind_param('si', $status, $id);
            $stmt->execute();
        }
        if ($assigned !== null) {
            $stmt2 = $conn->prepare('UPDATE complaints SET assigned_faculty_id=? WHERE id=?');
            $stmt2->bind_param('ii', $assigned, $id);
            $stmt2->execute();
        }
        if ($note) {
            $responderRole = $_SESSION['user']['role'] === 'admin' ? 'Admin' : 'Faculty';
            $responderId = $_SESSION['user']['id'];
            $stmt3 = $conn->prepare('INSERT INTO responses (complaint_id, responder_role, responder_id, note) VALUES (?,?,?,?)');
            $stmt3->bind_param('isis', $id, $responderRole, $responderId, $note);
            $stmt3->execute();
        }
        json_success(['updated' => true]);
        break;

    case 'responses':
        require_method('GET');
        require_auth(['student','faculty','admin']);
        $id = (int)($_GET['id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM responses WHERE complaint_id=? ORDER BY created_at ASC');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        json_success(['responses' => $rows]);
        break;

    default:
        json_error('Not Found', 404);
}

?>


