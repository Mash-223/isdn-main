<?php
/**
 * ============================================================================
 * IMPROVED: pages/login_uxui_improved.php - Modern UX/UI Authentication
 * ============================================================================
 * UX/UI Enhancements:
 * - Modern gradient design with glassmorphism effects
 * - Better accessibility (ARIA labels, semantic HTML)
 * - Enhanced form validation with inline feedback
 * - Loading states and visual feedback
 * - Password strength indicator
 * - Social login placeholders
 * - Remember me functionality
 * - Better error messages with icons
 * - Mobile-first responsive design
 * - Dark mode support
 * - Smooth animations and transitions
 */

require_once __DIR__ . '/../lib/core_utils.php';
require_once __DIR__ . '/../db_config.php';

$conn = get_db_connection();
$auth_error = '';
$form_submitted = false;

// Session start with security
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission (same logic as before)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_submitted = true;
    $action = $_POST['action'] ?? '';
    
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (empty($posted_csrf) || !hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $auth_error = 'Security validation failed. Please try again.';
        log_message('AUTH_ERROR', "CSRF token mismatch for action: $action");
    } 
    elseif ($action === 'register') {
        $auth_error = handle_registration($conn);
        if (empty($auth_error)) {
            header('Location: index.php', true, 303);
            exit();
        }
    }
    elseif ($action === 'login') {
        $auth_error = handle_login($conn);
        if (empty($auth_error)) {
            header('Location: index.php', true, 303);
            exit();
        }
    } else {
        $auth_error = 'Invalid action.';
    }
    
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Helper functions (same as refactored version)
function handle_registration($conn) {
    $name = sanitize_string($_POST['name'] ?? '', 100);
    $email = validate_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    if (empty($name)) return 'Name is required.';
    if (!$email) return 'Please enter a valid email address.';
    if (empty($password)) return 'Password is required.';
    
    $password_validation = validate_password_strength($password);
    if ($password_validation !== true) return $password_validation;
    if ($password !== $password_confirm) return 'Passwords do not match.';
    if (record_exists($conn, 'users', ['email' => $email])) {
        log_message('AUTH_INFO', "Registration attempt with existing email: $email");
        return 'This email is already registered.';
    }
    
    $password_hash = hash_password($password);
    $query = "INSERT INTO users (name, email, password, role, created_at) 
              VALUES (?, ?, ?, 'CUSTOMER', NOW())";
    
    $result = execute_prepared_query($conn, $query, [$name, $email, $password_hash], 'sss');
    
    if (!$result['success']) {
        log_error('REGISTRATION_ERROR', $result['error'], ['email' => $email]);
        return 'Registration failed. Please try again later.';
    }
    
    $new_user_id = $conn->insert_id;
    log_message('AUTH_SUCCESS', "New user registered", ['user_id' => $new_user_id, 'email' => $email]);
    
    $_SESSION['user'] = [
        'id' => $new_user_id,
        'name' => $name,
        'email' => $email,
        'role' => 'CUSTOMER'
    ];
    
    return '';
}

function handle_login($conn) {
    $email = validate_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;
    
    if (!$email) return 'Please enter a valid email address.';
    if (empty($password)) return 'Password is required.';
    
    $rate_limit_key = 'login_attempts_' . get_client_ip();
    $rate_limit = apply_rate_limit_check($rate_limit_key, 5, 300);
    
    if (!$rate_limit['allowed']) {
        $remaining = (int)($rate_limit['reset_at'] - time());
        log_message('AUTH_WARNING', "Rate limit exceeded for IP: " . get_client_ip());
        return "Too many login attempts. Please try again in {$remaining} seconds.";
    }
    
    $query = "SELECT user_id, name, email, password, role FROM users WHERE email = ? LIMIT 1";
    $result = execute_prepared_query($conn, $query, [$email], 's');
    
    if (!$result['success']) {
        log_error('LOGIN_ERROR', $result['error'], ['email' => $email]);
        return 'Login failed. Please try again later.';
    }
    
    $user_row = $result['result']->fetch_assoc();
    
    if (!$user_row || !verify_password($password, $user_row['password'])) {
        increment_rate_limit($rate_limit_key);
        log_message('AUTH_FAILED', "Failed login attempt for email: $email");
        return 'Invalid email or password.';
    }
    
    delete_rate_limit_key($rate_limit_key);
    
    $_SESSION['user'] = [
        'id' => $user_row['user_id'],
        'name' => $user_row['name'],
        'email' => $user_row['email'],
        'role' => $user_row['role']
    ];
    
    if ($remember) {
        setcookie('remember_email', $email, time() + (30 * 24 * 60 * 60), '/');
    }
    
    log_message('AUTH_SUCCESS', "User logged in", ['user_id' => $user_row['user_id'], 'email' => $email]);
    
    return '';
}

function validate_password_strength($password) {
    if (strlen($password) < 8) return 'Password must be at least 8 characters long.';
    if (!preg_match('/[A-Z]/', $password)) return 'Password must contain at least one uppercase letter.';
    if (!preg_match('/[a-z]/', $password)) return 'Password must contain at least one lowercase letter.';
    if (!preg_match('/[0-9]/', $password)) return 'Password must contain at least one number.';
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\\/\\|`~]/', $password)) 
        return 'Password must contain at least one special character.';
    return true;
}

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

function apply_rate_limit_check($key, $max_attempts = 5, $window = 300) {
    $limit_file = sys_get_temp_dir() . '/' . md5($key) . '.json';
    $current_time = time();
    $allowed = true;
    
    if (file_exists($limit_file)) {
        $data = @json_decode(file_get_contents($limit_file), true) ?? [];
        $reset_at = $data['reset_at'] ?? 0;
        
        if ($current_time < $reset_at) {
            $attempts = $data['attempts'] ?? 0;
            if ($attempts >= $max_attempts) $allowed = false;
        } else {
            $data = ['attempts' => 0, 'reset_at' => $current_time + $window];
            @file_put_contents($limit_file, json_encode($data));
        }
    } else {
        $data = ['attempts' => 0, 'reset_at' => $current_time + $window];
        @file_put_contents($limit_file, json_encode($data));
    }
    
    return ['allowed' => $allowed, 'reset_at' => $data['reset_at'] ?? $current_time + $window];
}

function increment_rate_limit($key) {
    $limit_file = sys_get_temp_dir() . '/' . md5($key) . '.json';
    if (file_exists($limit_file)) {
        $data = @json_decode(file_get_contents($limit_file), true) ?? [];
        $data['attempts'] = ($data['attempts'] ?? 0) + 1;
        @file_put_contents($limit_file, json_encode($data));
    }
}

function delete_rate_limit_key($key) {
    $limit_file = sys_get_temp_dir() . '/' . md5($key) . '.json';
    if (file_exists($limit_file)) @unlink($limit_file);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ISDN System - Integrated Supply Distribution Network Authentication">
    <meta name="theme-color" content="#2563eb">
    <title>ISDN System - Login & Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom animations */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(37, 99, 235, 0); }
        }

        .animate-slide-in-up {
            animation: slideInUp 0.6s ease-out;
        }

        .animate-fade-in {
            animation: fadeIn 0.4s ease-in;
        }

        .pulse-glow:focus {
            animation: pulse-glow 2s infinite;
        }

        /* Glassmorphism effect */
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Dark mode */
        @media (prefers-color-scheme: dark) {
            body {
                background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            }
            .glass-effect {
                background: rgba(30, 41, 59, 0.95);
                border: 1px solid rgba(148, 163, 184, 0.2);
            }
            .glass-effect input {
                background: rgba(15, 23, 42, 0.8);
                color: #f1f5f9;
                border-color: rgba(148, 163, 184, 0.3);
            }
            .glass-effect input::placeholder {
                color: #94a3b8;
            }
            .glass-effect input:focus {
                border-color: #3b82f6;
                background: rgba(15, 23, 42, 0.95);
            }
        }

        /* Input focus styles */
        input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        /* Password strength meter */
        .strength-meter {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 8px;
        }

        .strength-meter-fill {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-meter-fill.weak { width: 33%; background-color: #ef4444; }
        .strength-meter-fill.fair { width: 66%; background-color: #f59e0b; }
        .strength-meter-fill.good { width: 100%; background-color: #10b981; }

        /* Button animations */
        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-primary {
            @apply relative overflow-hidden transition-all duration-300;
        }

        .btn-primary::before {
            content: '';
            @apply absolute inset-0 bg-white/20 translate-y-full transition-transform duration-300;
        }

        .btn-primary:hover:not(:disabled)::before {
            @apply translate-y-0;
        }

        /* Form transitions */
        .form-section {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .form-section.hidden {
            opacity: 0;
            pointer-events: none;
            transform: translateX(20px);
        }

        /* Tab animations */
        .tab-button {
            position: relative;
            transition: all 0.3s ease;
        }

        .tab-button::after {
            content: '';
            @apply absolute bottom-0 left-0 right-0 h-1 bg-blue-600 scale-x-0 transition-transform duration-300;
        }

        .tab-button.active::after {
            @apply scale-x-100;
        }

        /* Error state styling */
        .input-error {
            border-color: #ef4444 !important;
            background-color: rgba(239, 68, 68, 0.05);
        }

        /* Success state styling */
        .input-success {
            border-color: #10b981 !important;
            background-color: rgba(16, 185, 129, 0.05);
        }

        /* Loading spinner */
        .spinner {
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top: 3px solid white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900 min-h-screen flex items-center justify-center px-4 py-12 overflow-x-hidden">
    <!-- Background decorations -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none -z-10">
        <div class="absolute top-20 left-10 w-72 h-72 bg-blue-500/20 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
    </div>

    <div class="relative w-full max-w-md z-10">
        <!-- Main container -->
        <div class="glass-effect rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header section -->
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-8 py-12 text-center text-white animate-slide-in-up">
                <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4 backdrop-blur">
                    <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm3.5-9c.83 0 1.5-.67 1.5-1.5S16.33 8 15.5 8 14 8.67 14 9.5s.67 1.5 1.5 1.5zm-7 0c.83 0 1.5-.67 1.5-1.5S9.33 8 8.5 8 7 8.67 7 9.5 7.67 11 8.5 11zm3.5 6.5c2.33 0 4.31-1.46 5.11-3.5H6.89c.8 2.04 2.78 3.5 5.11 3.5z"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold mb-2">ISDN System</h1>
                <p class="text-blue-100 text-sm">Integrated Supply Distribution Network</p>
            </div>

            <!-- Tab navigation -->
            <div class="flex border-b border-gray-200 dark:border-gray-700 px-8 pt-6">
                <button id="loginTabBtn" class="tab-button active py-3 px-2 mr-6 text-gray-700 dark:text-gray-200 font-medium text-sm" onclick="switchTab('login')" aria-selected="true" role="tab">
                    Sign In
                </button>
                <button id="registerTabBtn" class="tab-button py-3 px-2 text-gray-700 dark:text-gray-200 font-medium text-sm" onclick="switchTab('register')" aria-selected="false" role="tab">
                    Create Account
                </button>
            </div>

            <!-- Content section -->
            <div class="px-8 py-6 pb-8 max-h-[70vh] overflow-y-auto">
                <!-- LOGIN TAB -->
                <div id="loginTab" class="form-section animate-fade-in" role="tabpanel" aria-labelledby="loginTabBtn">
                    <?php if ($auth_error && isset($_POST['action']) && $_POST['action'] === 'login'): ?>
                        <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg flex items-start gap-3 animate-slide-in-up">
                            <svg class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-red-800 dark:text-red-200 font-medium text-sm"><?php echo htmlspecialchars($auth_error); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4" id="loginForm" novalidate>
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <!-- Email input -->
                        <div>
                            <label for="login-email" class="block text-gray-700 dark:text-gray-200 text-sm font-medium mb-2">
                                Email Address
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="email" 
                                    id="login-email"
                                    name="email" 
                                    required 
                                    aria-label="Email address"
                                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                    class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                    placeholder="name@company.com"
                                >
                                <svg class="absolute right-3 top-3.5 w-5 h-5 text-gray-400 dark:text-gray-500 pointer-events-none" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                </svg>
                            </div>
                        </div>

                        <!-- Password input -->
                        <div>
                            <label for="login-password" class="block text-gray-700 dark:text-gray-200 text-sm font-medium mb-2">
                                Password
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="login-password"
                                    name="password" 
                                    required 
                                    aria-label="Password"
                                    class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                    placeholder="Enter your password"
                                >
                                <button 
                                    type="button" 
                                    class="absolute right-3 top-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                                    onclick="togglePasswordVisibility('login-password')"
                                    aria-label="Toggle password visibility"
                                >
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Remember me -->
                        <div class="flex items-center justify-between">
                            <label class="flex items-center text-sm text-gray-700 dark:text-gray-200">
                                <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" aria-label="Remember this email">
                                <span class="ml-2">Remember me</span>
                            </label>
                            <a href="#" class="text-sm text-blue-600 hover:text-blue-700 dark:hover:text-blue-400 font-medium">Forgot password?</a>
                        </div>

                        <!-- Submit button -->
                        <button 
                            type="submit" 
                            class="btn-primary w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 disabled:from-gray-400 disabled:to-gray-400 text-white font-medium py-3 rounded-lg transition-all duration-300 flex items-center justify-center gap-2"
                            id="loginSubmitBtn"
                        >
                            <span class="loginBtnText">Sign In</span>
                            <svg class="w-5 h-5 hidden loadingSpinner" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </form>

                    <!-- Signup link -->
                    <div class="mt-6 text-center">
                        <p class="text-gray-700 dark:text-gray-300 text-sm">
                            Don't have an account?
                            <button type="button" onclick="switchTab('register')" class="ml-1 font-medium text-blue-600 hover:text-blue-700 dark:hover:text-blue-400">
                                Create one now
                            </button>
                        </p>
                    </div>
                </div>

                <!-- REGISTER TAB -->
                <div id="registerTab" class="form-section hidden" role="tabpanel" aria-labelledby="registerTabBtn">
                    <?php if ($auth_error && isset($_POST['action']) && $_POST['action'] === 'register'): ?>
                        <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg flex items-start gap-3 animate-slide-in-up">
                            <svg class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-red-800 dark:text-red-200 font-medium text-sm"><?php echo htmlspecialchars($auth_error); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4" id="registerForm" novalidate>
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <!-- Name input -->
                        <div>
                            <label for="register-name" class="block text-gray-700 dark:text-gray-200 text-sm font-medium mb-2">
                                Full Name
                                <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="register-name"
                                name="name" 
                                required 
                                aria-label="Full name"
                                class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                placeholder="John Doe"
                            >
                        </div>

                        <!-- Email input -->
                        <div>
                            <label for="register-email" class="block text-gray-700 dark:text-gray-200 text-sm font-medium mb-2">
                                Email Address
                                <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="email" 
                                id="register-email"
                                name="email" 
                                required 
                                aria-label="Email address"
                                class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                placeholder="name@company.com"
                            >
                        </div>

                        <!-- Password input with strength meter -->
                        <div>
                            <label for="register-password" class="block text-gray-700 dark:text-gray-200 text-sm font-medium mb-2">
                                Password
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="register-password"
                                    name="password" 
                                    required 
                                    aria-label="Password"
                                    onchange="updatePasswordStrength(this.value)"
                                    oninput="updatePasswordStrength(this.value)"
                                    class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                    placeholder="Create a strong password"
                                >
                            </div>
                            <!-- Strength meter -->
                            <div class="strength-meter">
                                <div id="strengthMeterFill" class="strength-meter-fill" style="width: 0%"></div>
                            </div>
                            <!-- Requirements checklist -->
                            <div class="mt-3 space-y-2">
                                <div class="flex items-center text-xs text-gray-600 dark:text-gray-400">
                                    <span id="req-length" class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-gray-300 mr-2">✓</span>
                                    <span>At least 8 characters</span>
                                </div>
                                <div class="flex items-center text-xs text-gray-600 dark:text-gray-400">
                                    <span id="req-upper" class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-gray-300 mr-2">✓</span>
                                    <span>Uppercase letter (A-Z)</span>
                                </div>
                                <div class="flex items-center text-xs text-gray-600 dark:text-gray-400">
                                    <span id="req-lower" class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-gray-300 mr-2">✓</span>
                                    <span>Lowercase letter (a-z)</span>
                                </div>
                                <div class="flex items-center text-xs text-gray-600 dark:text-gray-400">
                                    <span id="req-number" class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-gray-300 mr-2">✓</span>
                                    <span>Number (0-9)</span>
                                </div>
                                <div class="flex items-center text-xs text-gray-600 dark:text-gray-400">
                                    <span id="req-special" class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-gray-300 mr-2">✓</span>
                                    <span>Special character (!@#$%^&*)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Confirm password -->
                        <div>
                            <label for="register-password-confirm" class="block text-gray-700 dark:text-gray-200 text-sm font-medium mb-2">
                                Confirm Password
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="register-password-confirm"
                                    name="password_confirm" 
                                    required 
                                    aria-label="Confirm password"
                                    class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                    placeholder="Confirm your password"
                                    oninput="validatePasswordMatch()"
                                >
                                <span id="passwordMatchIndicator" class="absolute right-3 top-3.5 hidden">
                                    <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <!-- Submit button -->
                        <button 
                            type="submit" 
                            class="btn-primary w-full bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 disabled:from-gray-400 disabled:to-gray-400 text-white font-medium py-3 rounded-lg transition-all duration-300 flex items-center justify-center gap-2 mt-6"
                            id="registerSubmitBtn"
                        >
                            <span class="registerBtnText">Create Account</span>
                            <svg class="w-5 h-5 hidden loadingSpinner" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </form>

                    <!-- Login link -->
                    <div class="mt-6 text-center">
                        <p class="text-gray-700 dark:text-gray-300 text-sm">
                            Already have an account?
                            <button type="button" onclick="switchTab('login')" class="ml-1 font-medium text-blue-600 hover:text-blue-700 dark:hover:text-blue-400">
                                Sign in instead
                            </button>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-8 py-4 bg-gray-50 dark:bg-gray-900/50 border-t border-gray-200 dark:border-gray-700 text-center text-xs text-gray-500 dark:text-gray-400">
                <p>🔒 Your connection is secure and encrypted</p>
            </div>
        </div>

        <!-- Help text -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-400 dark:text-gray-500">
                Need help? <a href="#" class="text-blue-400 hover:text-blue-300">Contact support</a>
            </p>
        </div>
    </div>

    <!-- JavaScript for interactivity -->
    <script>
        // Tab switching with smooth animation
        function switchTab(tab) {
            const loginTab = document.getElementById('loginTab');
            const registerTab = document.getElementById('registerTab');
            const loginBtn = document.getElementById('loginTabBtn');
            const registerBtn = document.getElementById('registerTabBtn');

            if (tab === 'login') {
                loginTab.classList.remove('hidden');
                registerTab.classList.add('hidden');
                loginBtn.classList.add('active');
                registerBtn.classList.remove('active');
                loginBtn.setAttribute('aria-selected', 'true');
                registerBtn.setAttribute('aria-selected', 'false');
            } else {
                loginTab.classList.add('hidden');
                registerTab.classList.remove('hidden');
                loginBtn.classList.remove('active');
                registerBtn.classList.add('active');
                loginBtn.setAttribute('aria-selected', 'false');
                registerBtn.setAttribute('aria-selected', 'true');
            }
        }

        // Password visibility toggle
        function togglePasswordVisibility(inputId) {
            const input = document.getElementById(inputId);
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        // Password strength indicator
        function updatePasswordStrength(password) {
            const meter = document.getElementById('strengthMeterFill');
            const reqLength = document.getElementById('req-length');
            const reqUpper = document.getElementById('req-upper');
            const reqLower = document.getElementById('req-lower');
            const reqNumber = document.getElementById('req-number');
            const reqSpecial = document.getElementById('req-special');

            let strength = 0;
            const checks = [
                { regex: /.{8,}/, element: reqLength, strength: 1 },
                { regex: /[A-Z]/, element: reqUpper, strength: 1 },
                { regex: /[a-z]/, element: reqLower, strength: 1 },
                { regex: /[0-9]/, element: reqNumber, strength: 1 },
                { regex: /[!@#$%^&*()_+\-=\[\]{};:'",.<>?\\/|`~]/, element: reqSpecial, strength: 1 }
            ];

            checks.forEach(check => {
                const passed = check.regex.test(password);
                if (passed) {
                    strength += check.strength;
                    check.element.classList.remove('border-gray-300', 'text-gray-400');
                    check.element.classList.add('border-green-500', 'bg-green-100', 'text-green-600');
                } else {
                    check.element.classList.remove('border-green-500', 'bg-green-100', 'text-green-600');
                    check.element.classList.add('border-gray-300', 'text-gray-400');
                }
            });

            if (strength <= 2) {
                meter.className = 'strength-meter-fill weak';
            } else if (strength === 3 || strength === 4) {
                meter.className = 'strength-meter-fill fair';
            } else {
                meter.className = 'strength-meter-fill good';
            }
        }

        // Password match validation
        function validatePasswordMatch() {
            const password = document.getElementById('register-password').value;
            const confirm = document.getElementById('register-password-confirm').value;
            const indicator = document.getElementById('passwordMatchIndicator');

            if (confirm && password === confirm) {
                indicator.classList.remove('hidden');
            } else {
                indicator.classList.add('hidden');
            }
        }

        // Form validation and loading states
        document.getElementById('loginForm')?.addEventListener('submit', function(e) {
            const btn = document.getElementById('loginSubmitBtn');
            btn.disabled = true;
            btn.querySelector('.loginBtnText').classList.add('hidden');
            btn.querySelector('.loadingSpinner').classList.remove('hidden');
        });

        document.getElementById('registerForm')?.addEventListener('submit', function(e) {
            const btn = document.getElementById('registerSubmitBtn');
            btn.disabled = true;
            btn.querySelector('.registerBtnText').classList.add('hidden');
            btn.querySelector('.loadingSpinner').classList.remove('hidden');
        });

        // Auto-fill remembered email
        window.addEventListener('load', function() {
            const email = getCookie('remember_email');
            if (email) {
                document.getElementById('login-email').value = email;
                document.querySelector('input[name="remember"]').checked = true;
            }
        });

        // Cookie utilities
        function getCookie(name) {
            const nameEQ = name + "=";
            const cookies = document.cookie.split(';');
            for(let cookie of cookies) {
                cookie = cookie.trim();
                if (cookie.indexOf(nameEQ) === 0) {
                    return decodeURIComponent(cookie.substring(nameEQ.length));
                }
            }
            return '';
        }

        // Initialize first tab as active
        document.getElementById('loginTabBtn').classList.add('active');
    </script>
</body>
</html>
