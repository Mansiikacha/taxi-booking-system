<?php
// includes/security.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

class Security {
    // Sanitize input - prevent XSS
    public static function sanitize($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    // Sanitize for database (use with prepared statements)
    public static function sanitizeForDB($input) {
        global $conn;
        return $conn->real_escape_string(trim($input));
    }
    
    // Validate URL - only allow safe URLs
    public static function validateURL($url) {
        // Remove dangerous protocols
        $url = filter_var($url, FILTER_SANITIZE_URL);
        
        // Check if it's a valid URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // List of allowed protocols
        $allowed_protocols = ['http', 'https'];
        $protocol = parse_url($url, PHP_URL_SCHEME);
        
        if (!in_array($protocol, $allowed_protocols)) {
            return false;
        }
        
        // Block dangerous keywords
        $dangerous = ['javascript:', 'data:', 'vbscript:', 'file:', 'ftp:'];
        foreach ($dangerous as $bad) {
            if (stripos($url, $bad) !== false) {
                return false;
            }
        }
        
        return $url;
    }
    
    // CSRF Token generation
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    // Verify CSRF Token
    public static function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            $_SESSION['toast_message'] = "Security validation failed. Please try again.";
            $_SESSION['toast_type'] = "error";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }
        return true;
    }
    
    // Validate email
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    // Validate phone number (Indian format)
    public static function validatePhone($phone) {
        return preg_match('/^[6-9]\d{9}$/', $phone);
    }
    
    // Validate date
    public static function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    // Prevent brute force - check login attempts
    public static function checkLoginAttempts($email) {
        $attempts_key = 'login_attempts_' . md5($email);
        $block_key = 'login_block_' . md5($email);
        
        if (isset($_SESSION[$block_key]) && $_SESSION[$block_key] > time()) {
            $remaining = ceil(($_SESSION[$block_key] - time()) / 60);
            return "Too many failed attempts. Please try again after {$remaining} minutes.";
        }
        
        if (!isset($_SESSION[$attempts_key])) {
            $_SESSION[$attempts_key] = ['count' => 1, 'first_attempt' => time()];
        } else {
            $_SESSION[$attempts_key]['count']++;
            
            // If more than 5 attempts in 15 minutes, block for 30 minutes
            if ($_SESSION[$attempts_key]['count'] > 5 && 
                (time() - $_SESSION[$attempts_key]['first_attempt']) < 900) {
                $_SESSION[$block_key] = time() + 1800; // Block 30 minutes
                unset($_SESSION[$attempts_key]);
                return "Too many failed attempts. Please try again after 30 minutes.";
            }
        }
        return true;
    }
    
    // Reset login attempts on successful login
    public static function resetLoginAttempts($email) {
        $attempts_key = 'login_attempts_' . md5($email);
        $block_key = 'login_block_' . md5($email);
        unset($_SESSION[$attempts_key]);
        unset($_SESSION[$block_key]);
    }
}
?>