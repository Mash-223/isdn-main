<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $email = $_POST['email'];
        $password = $_POST['password'];
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();

        if ($user_data && password_verify($password, $user_data['password'])) {
            $_SESSION['user'] = [
                'id' => $user_data['user_id'],
                'name' => $user_data['name'],
                'email' => $user_data['email'],
                'role' => $user_data['role'],
                'rdc' => $user_data['rdc_id']
            ];
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'register') {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        $rdc_id = !empty($_POST['rdc_id']) ? $_POST['rdc_id'] : null;

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, rdc_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $password, $role, $rdc_id);
        
        if ($stmt->execute()) {
            $success = "Account created! You can now login.";
        } else {
            $error = "Registration failed: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ISDN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        celadon: { 500: '#59a661', 600: '#47854e', 700: '#36633a' },
                        'hunter-green': { 800: '#2a3c2b', 900: '#151e16', 950: '#0f150f' },
                        'carbon-black': { 950: '#0d160f' }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-slate-50 dark:bg-carbon-black-950 flex items-center justify-center p-4 pb-40">
    <div class="absolute top-8 right-8">
        <button onclick="toggleTheme()" class="p-3 rounded-full bg-white dark:bg-hunter-green-900 shadow-xl border border-slate-100 dark:border-hunter-green-800 transition-all active:scale-90 dark:text-white">
            <i data-lucide="<?php echo $theme === 'light' ? 'moon' : 'sun'; ?>" id="theme-icon-login"></i>
        </button>
    </div>

    <div class="w-full max-w-md bg-white dark:bg-hunter-green-950 rounded-[40px] p-10 shadow-2xl border border-slate-100 dark:border-hunter-green-800 relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-48 h-48 bg-celadon-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-blue-500/10 rounded-full blur-3xl"></div>

        <div class="relative z-10 text-center mb-10">
            <div class="w-20 h-20 bg-celadon-600 rounded-3xl mx-auto flex items-center justify-center shadow-xl shadow-celadon-900/40 mb-6 rotate-3">
                <i data-lucide="truck" class="text-white w-10 h-10"></i>
            </div>
            <h1 class="text-4xl font-black text-hunter-green-950 dark:text-white tracking-tight mb-2">ISDN</h1>
            <p class="text-slate-500 dark:text-celadon-400 font-medium" id="auth-subtitle">Sign in to your customer account</p>
        </div>

        <!-- Login Form -->
        <form method="POST" id="login-form" class="space-y-6">
            <input type="hidden" name="action" value="login">
            <?php if (isset($error)): ?>
                <div class="bg-rose-50 text-rose-600 p-4 rounded-2xl text-xs font-bold border border-rose-100 mb-4"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if (isset($success)): ?>
                <div class="bg-celadon-50 text-celadon-600 p-4 rounded-2xl text-xs font-bold border border-celadon-100 mb-4"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Email Address</label>
                    <input type="email" name="email" required placeholder="email@isdn.lk" class="w-full px-5 py-4 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl border border-transparent focus:border-celadon-500 outline-none transition-all dark:text-white font-medium">
                </div>
                <div>
                    <div class="flex justify-between items-center mb-2 px-2">
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">Password</label>
                        <a href="#" class="text-[10px] font-bold text-celadon-600 hover:underline">Forgot?</a>
                    </div>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-5 py-4 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl border border-transparent focus:border-celadon-500 outline-none transition-all dark:text-white font-medium">
                </div>
            </div>

            <button type="submit" class="w-full bg-celadon-600 text-white py-4 rounded-2xl font-black shadow-lg shadow-celadon-900/20 active:scale-95 transition-all text-center">Sign In</button>
            
            <p class="text-center text-sm text-slate-500 dark:text-celadon-400">
                New to ISDN? <button type="button" onclick="setMode('register')" class="font-bold text-celadon-600 hover:underline">Create an account</button>
            </p>
        </form>

        <!-- Register Form -->
        <form method="POST" id="register-form" class="space-y-6 hidden">
            <input type="hidden" name="action" value="register">
            <input type="hidden" name="role" value="CUSTOMER"> <!-- Fixed for Retail Customers -->
            
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Full Name</label>
                    <input type="text" name="name" required placeholder="John Doe" class="w-full px-5 py-4 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl border border-transparent focus:border-celadon-500 outline-none transition-all dark:text-white font-medium">
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Email Address</label>
                    <input type="email" name="email" required placeholder="newuser@isdn.lk" class="w-full px-5 py-4 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl border border-transparent focus:border-celadon-500 outline-none transition-all dark:text-white font-medium">
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Password</label>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-5 py-4 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl border border-transparent focus:border-celadon-500 outline-none transition-all dark:text-white font-medium">
                </div>
            </div>

            <button type="submit" class="w-full bg-celadon-600 text-white py-4 rounded-2xl font-black shadow-lg shadow-celadon-900/20 active:scale-95 transition-all text-center">Create Account</button>
            
            <p class="text-center text-sm text-slate-500 dark:text-celadon-400">
                Already have an account? <button type="button" onclick="setMode('login')" class="font-bold text-celadon-600 hover:underline">Sign in instead</button>
            </p>
        </form>

        <script>
            function setMode(mode) {
                const loginForm = document.getElementById('login-form');
                const registerForm = document.getElementById('register-form');
                const subtitle = document.getElementById('auth-subtitle');

                if (mode === 'login') {
                    loginForm.classList.remove('hidden');
                    registerForm.classList.add('hidden');
                    subtitle.innerText = "Sign in to your customer account";
                } else {
                    loginForm.classList.add('hidden');
                    registerForm.classList.remove('hidden');
                    subtitle.innerText = "Create your retail account";
                }
            }
        </script>

        <p class="mt-8 text-center text-xs text-slate-400 dark:text-hunter-green-300 font-medium">Secured by ISDN Auth Gateway</p>
    </div>

    <!-- Development Toolbox -->
    <div class="fixed bottom-6 right-6 w-full max-w-lg px-4 hidden md:block z-50">
        <div class="bg-hunter-green-950/80 backdrop-blur-md border border-hunter-green-800 p-6 rounded-[2rem] shadow-2xl">
            <div class="flex items-center gap-2 mb-4">
                <i data-lucide="terminal" class="w-4 h-4 text-celadon-500"></i>
                <h3 class="text-[10px] font-black uppercase tracking-[0.2em] text-celadon-400">ISDN Development Toolbox</h3>
            </div>
            <div class="grid grid-cols-4 gap-3">
                <button onclick="fillAuth('customer@example.com', 'password123')" class="flex flex-col items-center gap-2 p-3 bg-white/5 hover:bg-white/10 rounded-2xl border border-white/5 transition-all group">
                    <i data-lucide="user" class="w-5 h-5 text-slate-400 group-hover:text-white"></i>
                    <span class="text-[9px] font-bold text-slate-500 group-hover:text-slate-300">Customer</span>
                </button>
                <button onclick="fillAuth('rdc@example.com', '121212')" class="flex flex-col items-center gap-2 p-3 bg-white/5 hover:bg-white/10 rounded-2xl border border-white/5 transition-all group">
                    <i data-lucide="building" class="w-5 h-5 text-slate-400 group-hover:text-white"></i>
                    <span class="text-[9px] font-bold text-slate-500 group-hover:text-slate-300">RDC Staff</span>
                </button>
                <button onclick="fillAuth('logistics@isdn.lk', 'password123')" class="flex flex-col items-center gap-2 p-3 bg-white/5 hover:bg-white/10 rounded-2xl border border-white/5 transition-all group">
                    <i data-lucide="truck" class="w-5 h-5 text-slate-400 group-hover:text-white"></i>
                    <span class="text-[9px] font-bold text-slate-500 group-hover:text-slate-300">Logistics</span>
                </button>
                <button onclick="fillAuth('ho@isdn.lk', 'password123')" class="flex flex-col items-center gap-2 p-3 bg-white/5 hover:bg-white/10 rounded-2xl border border-white/5 transition-all group">
                    <i data-lucide="shield" class="w-5 h-5 text-slate-400 group-hover:text-white"></i>
                    <span class="text-[9px] font-bold text-slate-500 group-hover:text-slate-300">HQ Admin</span>
                </button>
            </div>
            <p class="mt-4 text-center text-[9px] text-white/20 font-medium">Use these nodes to simulate cross-functional workflows.</p>
        </div>
    </div>

    <script>
        function fillAuth(email, pass) {
            setMode('login');
            setTimeout(() => {
                const inputs = document.querySelectorAll('#login-form input');
                inputs[1].value = email;
                inputs[2].value = pass;
                document.querySelector('#login-form button[type="submit"]').click();
            }, 100);
        }
    </script>

    <script>
        lucide.createIcons();
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            const icon = isDark ? 'sun' : 'moon';
            const iconEl = document.getElementById('theme-icon-login');
            iconEl.setAttribute('data-lucide', icon);
            lucide.createIcons();
            document.cookie = "isdn-theme=" + (isDark ? 'dark' : 'light') + "; path=/";
        }
    </script>
</body>
</html>
