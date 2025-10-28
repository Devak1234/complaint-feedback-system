<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        require_method('POST');

        // Handle both JSON and form data
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $role = $input['role'] ?? '';
        $name = sanitize_text($input['name'] ?? '');
        $email = sanitize_text($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $department = sanitize_text($input['department'] ?? '');
        $roll = sanitize_text($input['roll_no'] ?? '');
        $employee_no = sanitize_text($input['employee_no'] ?? '');
        $year_level = sanitize_text($input['year_level'] ?? '');

        // Debug logging
        error_log("Registration attempt: role=$role, name=$name, email=$email, department=$department, roll=$roll, employee_no=$employee_no, year_level=$year_level");

        if (!$role || !$name || !$email || !$password) {
            json_error('Missing required fields');
        }
        if ($role === 'student' && (!$roll || !$department || !$year_level)) {
            json_error('Roll number, department, and year are required for students');
        }
        if ($role === 'faculty' && (!$employee_no || !$department)) {
            json_error('Employee number and department are required for faculty');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Invalid email format');
        }
        if (strlen($password) < 6) {
            json_error('Password must be at least 6 characters long');
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $conn = db();
        try {
            if ($role === 'student') {
                $stmt = $conn->prepare('INSERT INTO students (roll_no, name, email, department, year_level, password_hash) VALUES (?,?,?,?,?,?)');
                $stmt->bind_param('ssssss', $roll, $name, $email, $department, $year_level, $hash);
            } elseif ($role === 'faculty') {
                $stmt = $conn->prepare('INSERT INTO faculty (employee_no, name, email, department, password_hash) VALUES (?,?,?,?,?)');
                $stmt->bind_param('sssss', $employee_no, $name, $email, $department, $hash);
            } elseif ($role === 'admin') {
                $stmt = $conn->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?,?,?)');
                $stmt->bind_param('sss', $name, $email, $hash);
            } else {
                json_error('Invalid role');
            }
            $stmt->execute();
            error_log("Registration successful for $email");
            json_success(['id' => $stmt->insert_id]);
        } catch (mysqli_sql_exception $e) {
            error_log("Registration failed for $email: " . $e->getMessage());
            if ($e->getCode() == 1062) { // Duplicate entry
                json_error('Email already exists');
            } else {
                throw $e;
            }
        }
        break;

    case 'login':
        require_method('POST');

        // Handle both JSON and form data
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $role = $input['role'] ?? '';
        $email = sanitize_text($input['email'] ?? '');
        $password = $input['password'] ?? '';

        // Debug logging
        error_log("Login attempt: role=$role, email=$email");

        if (!$role || !$email || !$password) {
            json_error('Missing credentials');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Invalid email format');
        }

        try {
            $conn = db();
            if ($role === 'student') {
                $stmt = $conn->prepare('SELECT id, roll_no, name, email, department, year_level, password_hash FROM students WHERE email = ?');
            } elseif ($role === 'faculty') {
                $stmt = $conn->prepare('SELECT id, employee_no, name, email, department, password_hash FROM faculty WHERE email = ?');
            } elseif ($role === 'admin') {
                $stmt = $conn->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = ?');
            } else {
                json_error('Invalid role');
            }

            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($row = $res->fetch_assoc()) {
                error_log("User found for $email, verifying password");
                if (password_verify($password, $row['password_hash'])) {
                    $_SESSION['user'] = [
                        'id' => (int)$row['id'],
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'role' => $role
                    ];
                    if ($role === 'student') {
                        $_SESSION['user']['roll_no'] = $row['roll_no'];
                        $_SESSION['user']['department'] = $row['department'];
                        $_SESSION['user']['year_level'] = $row['year_level'];
                    } elseif ($role === 'faculty') {
                        $_SESSION['user']['employee_no'] = $row['employee_no'];
                        $_SESSION['user']['department'] = $row['department'];
                    }
                    error_log("Login successful for $email");
                    json_success(['user' => $_SESSION['user']]);
                } else {
                    error_log("Password verification failed for $email");
                }
            } else {
                error_log("No user found for $email");
            }
            json_error('Invalid credentials', 401);
        } catch (Throwable $e) {
            error_log('Login error: ' . $e->getMessage());
            json_error('Login failed. Please try again.', 500);
        }
        break;

    case 'me':
        require_method('GET');
        if (!isset($_SESSION['user'])) json_error('Unauthorized', 401);
        json_success(['user' => $_SESSION['user']]);
        break;

    case 'logout':
        require_method('POST');
        // Clear the session
        $_SESSION = [];
        session_destroy();
        // Clear session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        json_success(['message' => 'Logged out successfully']);
        break;

    default:
        json_error('Not Found', 404);
}

?>


