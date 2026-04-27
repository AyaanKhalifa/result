<?php
session_start();
require_once 'db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isTeacher() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'teacher';
}

/**
 * Login function
 * @param string $identifier (username or roll_no)
 * @param string $password
 * @param bool $is_student
 * @param int|null $class_id (for student login)
 * @param string|null $section (for student login)
 */
function login($identifier, $password, $is_student = false, $class_id = null, $section = null) {
    global $pdo;
    
    if ($is_student) {
        if (!$class_id || !$section) {
            return false;
        }

        $stmt = $pdo->prepare("
            SELECT s.id, s.roll_no, s.name, s.class_id, s.section, s.password, c.class_name
            FROM students s
            JOIN classes c ON s.class_id = c.id
            WHERE s.roll_no = ? AND s.class_id = ? AND s.section = ?
        ");
        $stmt->execute([$identifier, $class_id, $section]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['name'];
            $_SESSION['roll_no'] = $user['roll_no'];
            $_SESSION['class'] = $user['class_name'];
            $_SESSION['section'] = $user['section'];
            $_SESSION['role'] = 'student';
            return true;
        }
    } else {
        // Admin/Teacher login
        $stmt = $pdo->prepare("SELECT id, username, name, role, password FROM admins WHERE username = ?");
        $stmt->execute([$identifier]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            // Clean student data if any
            unset($_SESSION['roll_no'], $_SESSION['class'], $_SESSION['section']);
            return true;
        }
    }
    
    return false;
}

function logout() {
    session_destroy();
    header("Location: ../index.php");
    exit();
}
?>