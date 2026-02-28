<?php
/**
 * ============================================================================
 * REFACTORED: pages/login.php - Authentication System
 * ============================================================================
 * Improvements:
 * - Input validation and sanitization
 * - Password strength requirements
 * - Duplicate email prevention
 * - Rate limiting on login attempts
 * - CSRF token protection
 * - Secure error handling
 * - Comprehensive logging
 * - Edge case handling
 */

require_once __DIR__ . '/../lib/core_utils.php';
require_once __DIR__ . '/../db_config.php';

$conn = get_db_connection();
$auth_error = '';
$form_submitted = false;

// ============================================================================
// CSRF Token Management
// ============================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if doesn't exist
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ============================================================================
// Handle Form Submission
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_submitted = true;
    $action = $_POST['action'] ?? '';
    
    // Validate CSRF token
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (empty($posted_csrf) || !hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $auth_error = 'Security validation failed. Please try again.';
        log_message('AUTH_ERROR', "CSRF token mismatch for action: $action");
    } 
    // Handle Registration
    elseif ($action === 'register') {
        $auth_error = handle_registration($conn);
        if (empty($auth_error)) {
            header('Location: index.php', true, 303);
            exit();
        }
    }
    // Handle Login
    elseif ($action === 'login') {
        $auth_error = handle_login($conn);
        if (empty($auth_error)) {
            header('Location: index.php', true, 303);
            exit();
        }
    } else {
        $auth_error = 'Invalid action.';
    }
    
    // Regenerate CSRF token after each submission
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ============================================================================
// Handle Registration
// ============================================================================

function handle_registration($conn) {
    // Collect and validate input
    $name = sanitize_string($_POST['name'] ?? '', 100);
    $email = validate_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $rdc_id = $_POST['rdc_id'] ?? null;
    
    // Validation chain
    if (empty($name)) {
        return 'Name is required.';
    }
    
    if (!$email) {
        return 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        return 'Password is required.';
    }
    
    // Password strength validation
    $password_validation = validate_password_strength($password);
    if ($password_validation !== true) {
        return $password_validation;
    }
    
    if ($password !== $password_confirm) {
        return 'Passwords do not match.';
    }
    
    // Check for duplicate email
    if (record_exists($conn, 'users', ['email' => $email])) {
        log_message('AUTH_INFO', "Registration attempt with existing email: $email");
        return 'This email is already registered.';
    }
    
    // Validate RDC if provided
    if (!empty($rdc_id)) {
        $rdc_id = intval($rdc_id);
        if (!record_exists($conn, 'rdc_centers', ['rdc_id' => $rdc_id])) {
            return 'Invalid RDC selection.';
        }
    }
    
    // Hash password
    $password_hash = hash_password($password);
    
    // Prepare query
    $query = "INSERT INTO users (name, email, password, role, rdc_id, created_at, last_login) 
              VALUES (?, ?, ?, 'CUSTOMER', ?, NOW(), NULL)";
    
    $params = [$name, $email, $password_hash, $rdc_id ?: null];
    $types = 'sssi';
    
    // Execute query
    $result = execute_prepared_query($conn, $query, $params, $types);
    
    if (!$result['success']) {
        log_error('REGISTRATION_ERROR', $result['error'], ['email' => $email]);
        return 'Registration failed. Please try again later.';
    }
    
    if ($result['affected_rows'] === 0) {
        return 'Registration failed. Please try again.';
    }
    
    // Log successful registration
    $new_user_id = $conn->insert_id;
    log_message('AUTH_SUCCESS', "New user registered", ['user_id' => $new_user_id, 'email' => $email]);
    
    // Automatically log user in
    $_SESSION['user'] = [
        'id' => $new_user_id,
        'name' => $name,
        'email' => $email,
        'role' => 'CUSTOMER',
        'rdc_id' => $rdc_id ?: null
    ];
    
    return ''; // Success
}

// ============================================================================
// Handle Login
// ============================================================================

function handle_login($conn) {
    $email = validate_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!$email) {
        return 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        return 'Password is required.';
    }
    
    // Rate limiting check (prevent brute force)
    $rate_limit_key = 'login_attempts_' . get_client_ip();
    $rate_limit = apply_rate_limit_check($rate_limit_key, 5, 300); // 5 attempts per 5 minutes
    
    if (!$rate_limit['allowed']) {
        $remaining = (int)($rate_limit['reset_at'] - time());
        log_message('AUTH_WARNING', "Rate limit exceeded for IP: " . get_client_ip());
        return "Too many login attempts. Please try again in {$remaining} seconds.";
    }
    
    // Fetch user from database
    $query = "SELECT user_id, name, email, password, role, rdc_id, last_login 
              FROM users WHERE email = ? LIMIT 1";
    
    $result = execute_prepared_query($conn, $query, [$email], 's');
    
    if (!$result['success']) {
        log_error('LOGIN_ERROR', $result['error'], ['email' => $email]);
        return 'Login failed. Please try again later.';
    }
    
    $user_row = $result['result']->fetch_assoc();
    
    // Verify user exists and password is correct
    if (!$user_row || !verify_password($password, $user_row['password'])) {
        increment_rate_limit($rate_limit_key);
        log_message('AUTH_FAILED', "Failed login attempt for email: $email", ['ip' => get_client_ip()]);
        return 'Invalid email or password.';
    }
    
    // Reset rate limit on successful login
    delete_rate_limit_key($rate_limit_key);
    
    // Update last login
    $update_query = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
    execute_prepared_query($conn, $update_query, [$user_row['user_id']], 'i');
    
    // Set session
    $_SESSION['user'] = [
        'id' => $user_row['user_id'],
        'name' => $user_row['name'],
        'email' => $user_row['email'],
        'role' => $user_row['role'],
        'rdc_id' => $user_row['rdc_id']
    ];
    
    // Log successful login
    log_message('AUTH_SUCCESS', "User logged in", [
        'user_id' => $user_row['user_id'],
        'email' => $email,
        'ip' => get_client_ip()
    ]);
    
    return ''; // Success
}

// ============================================================================
// Helper Functions
// ============================================================================

/**
 * Validate password strength
 * Requirements: 8+ chars, 1 uppercase, 1 lowercase, 1 digit, 1 special char
 */
function validate_password_strength($password) {
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number.';
    }
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\\/\\|`~]/', $password)) {
        return 'Password must contain at least one special character (!@#$%^&* etc).';
    }
    return true;
}

/**
 * Get client IP address
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    return sanitize_string(trim($ip), 45);
}

/**
 * Check rate limit for login attempts
 */
function apply_rate_limit_check($key, $max_attempts = 5, $window = 300) {
    $limit_file = sys_get_temp_dir() . '/' . md5($key) . '.json';
    $current_time = time();
    $allowed = true;
    
    if (file_exists($limit_file)) {
        $data = json_decode(file_get_contents($limit_file), true);
        $reset_at = $data['reset_at'] ?? 0;
        
        if ($current_time < $reset_at) {
            $attempts = $data['attempts'] ?? 0;
            if ($attempts >= $max_attempts) {
                $allowed = false;
            }
        } else {
            // Window expired, reset
            $data = ['attempts' => 0, 'reset_at' => $current_time + $window];
            file_put_contents($limit_file, json_encode($data));
        }
    } else {
        $data = ['attempts' => 0, 'reset_at' => $current_time + $window];
        file_put_contents($limit_file, json_encode($data));
    }
    
    return [
        'allowed' => $allowed,
        'reset_at' => $data['reset_at'] ?? $current_time + $window,
        'attempts' => $data['attempts'] ?? 0
    ];
}

/**
 * Increment rate limit counter
 */
function increment_rate_limit($key) {
    $limit_file = sys_get_temp_dir() . '/' . md5($key) . '.json';
    
    if (file_exists($limit_file)) {
        $data = json_decode(file_get_contents($limit_file), true);
        $data['attempts'] = ($data['attempts'] ?? 0) + 1;
        file_put_contents($limit_file, json_encode($data));
    }
}

/**
 * Delete rate limit key
 */
function delete_rate_limit_key($key) {
    $limit_file = sys_get_temp_dir() . '/' . md5($key) . '.json';
    if (file_exists($limit_file)) {
        unlink($limit_file);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISDN System - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></link>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Logo/Header -->
            <div class="text-center">
                <h1 class="text-3xl font-bold text-gray-900">ISDN System</h1>
                <p class="mt-2 text-gray-600">Integrated Supply Distribution Network</p>
            </div>

            <!-- Login/Register Tabs -->
            <div class="bg-white rounded-lg shadow-md">
                <div id="loginTab" class="p-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Login</h2>
                    
                    <?php if ($auth_error && isset($_POST['action']) && $_POST['action'] === 'login'): ?>
                        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-md">
                            <p class="text-red-800 text-sm"><?php echo htmlspecialchars($auth_error); ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">Email Address</label>
                            <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="your@email.com">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">Password</label>
                            <input type="password" name="password" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="••••••••">
                        </div>

                        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-md hover:bg-blue-700 transition duration-200 font-medium">
                            Login
                        </button>
                    </form>

                    <div class="mt-6 text-center">
                        <p class="text-gray-600">Don't have an account? <a href="#" onclick="switchTab('register')" class="text-blue-600 hover:text-blue-700 font-medium">Register here</a></p>
                    </div>
                </div>

                <div id="registerTab" class="p-8 hidden">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Create Account</h2>
                    
                    <?php if ($auth_error && isset($_POST['action']) && $_POST['action'] === 'register'): ?>
                        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-md">
                            <p class="text-red-800 text-sm"><?php echo htmlspecialchars($auth_error); ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">Full Name</label>
                            <input type="text" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="John Doe">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">Email Address</label>
                            <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="your@email.com">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">Password</label>
                            <input type="password" name="password" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="••••••••">
                            <p class="text-xs text-gray-500 mt-2">Must be 8+ chars with uppercase, lowercase, number, and special character</p>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">Confirm Password</label>
                            <input type="password" name="password_confirm" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="••••••••">
                        </div>

                        <button type="submit" class="w-full bg-green-600 text-white py-2 rounded-md hover:bg-green-700 transition duration-200 font-medium">
                            Create Account
                        </button>
                    </form>

                    <div class="mt-6 text-center">
                        <p class="text-gray-600">Already have an account? <a href="#" onclick="switchTab('login')" class="text-blue-600 hover:text-blue-700 font-medium">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            document.getElementById('loginTab').classList.toggle('hidden');
            document.getElementById('registerTab').classList.toggle('hidden');
        }
    </script>
</body>
</html>
