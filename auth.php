<?php
session_start();
require_once 'config/db.php';
require_once 'includes/security.php';

// Function to set toast message
function setToast($message, $type = 'success') {
    $_SESSION['toast_message'] = $message;
    $_SESSION['toast_type'] = $type;
}

// Handle Logout
if (isset($_GET['logout']) || isset($_POST['logout'])) {
    // Clear all session data
    $_SESSION = array();
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Clear remember me cookie if exists
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    setToast("You have been logged out successfully.", "success");
    header("Location: index.php");
    exit();
}

// Handle Registration
if (isset($_POST['register'])) {
    // Verify CSRF token
    Security::verifyCSRFToken($_POST['csrf_token']);
    
    $name = Security::sanitize($_POST['name']);
    $email = Security::sanitize($_POST['email']);
    $phone = Security::sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!Security::validateEmail($email)) $errors[] = "Invalid email format";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (!Security::validatePhone($phone)) $errors[] = "Invalid phone number! Must be 10 digits starting with 6-9";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";
    
    if (empty($errors)) {
        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            setToast("Email already registered! Please login.", "error");
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role, created_at) VALUES (?, ?, ?, ?, 'user', NOW())");
            $insert_stmt->bind_param("ssss", $name, $email, $phone, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $user_id = $conn->insert_id;
                
                // Create welcome notification
                $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'welcome')");
                $welcome_msg = "Welcome to TaxiBook! Start booking your rides now.";
                $notify_stmt->bind_param("is", $user_id, $welcome_msg);
                $notify_stmt->execute();
                
                setToast("Registration successful! Please login.", "success");
            } else {
                setToast("Registration failed. Please try again.", "error");
            }
        }
    } else {
        setToast(implode("<br>", $errors), "error");
    }
    
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit();
}

// Handle Login
if (isset($_POST['login'])) {
    // Verify CSRF token
    Security::verifyCSRFToken($_POST['csrf_token']);
    
    $email = Security::sanitize($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    $errors = [];
    if (empty($email)) $errors[] = "Email is required";
    if (empty($password)) $errors[] = "Password is required";
    
    if (empty($errors)) {
        // Check login attempts (prevent brute force)
        $attempt_check = Security::checkLoginAttempts($email);
        if ($attempt_check !== true) {
            setToast($attempt_check, "error");
            header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
            exit();
        }
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Reset login attempts on success
                Security::resetLoginAttempts($email);
                
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                // Remember me functionality (30 days)
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = time() + (86400 * 30);
                    setcookie('remember_token', $token, $expiry, '/', '', false, true);
                }
                
                setToast("Welcome back, " . $user['name'] . "!", "success");
                
                // Redirect based on role
                if ($user['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
                    unset($_SESSION['redirect_after_login']);
                    header("Location: $redirect");
                    exit();
                }
            } else {
                setToast("Invalid password!", "error");
            }
        } else {
            setToast("Email not found!", "error");
        }
    } else {
        setToast(implode("<br>", $errors), "error");
    }
    
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit();
}

// Handle AJAX login
if (isset($_POST['ajax_login'])) {
    header('Content-Type: application/json');
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Security validation failed']);
        exit();
    }
    
    $email = Security::sanitize($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            echo json_encode(['success' => true, 'message' => 'Login successful!', 'user' => $user['name']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid password!']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Email not found!']);
    }
    exit();
}

// Handle AJAX register
if (isset($_POST['ajax_register'])) {
    header('Content-Type: application/json');
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Security validation failed']);
        exit();
    }
    
    $name = Security::sanitize($_POST['name']);
    $email = Security::sanitize($_POST['email']);
    $phone = Security::sanitize($_POST['phone']);
    $password = $_POST['password'];
    
    // Validate
    if (!Security::validateEmail($email)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format!']);
        exit();
    }
    
    if (!Security::validatePhone($phone)) {
        echo json_encode(['success' => false, 'message' => 'Invalid phone number! Must be 10 digits starting with 6-9']);
        exit();
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters!']);
        exit();
    }
    
    // Check if email exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered!']);
        exit();
    }
    
    // Insert user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $insert_stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role, created_at) VALUES (?, ?, ?, ?, 'user', NOW())");
    $insert_stmt->bind_param("ssss", $name, $email, $phone, $hashed_password);
    
    if ($insert_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Registration successful! Please login.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed!']);
    }
    exit();
}

// If no action specified, redirect to home
header("Location: index.php");
exit();
?>