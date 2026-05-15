<?php
require "admin/db.php";

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';
    switch ($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'teacher':
            header("Location: admin/teacher/dashboard.php");
            break;
        case 'student':
            header("Location: admin/teacher/student/dashboard.php");
            break;
        default:
            header("Location: index.php");
            break;
    }
    exit();
}

$error = "";
$success = "";
$forgotError = "";
$tab = 'login';
$loginData = ['username' => ''];
$registerData = ['role' => '', 'username' => '', 'fullname' => '', 'gender' => '', 'class_id' => '', 'roll' => ''];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_GET['action'])) {
        if ($_GET['action'] == 'register') {
            $tab = 'register';
            $errors = [];
            $registerData['role'] = $_POST["role"] ?? '';
            $registerData['username'] = trim($_POST["username"] ?? '');
            $raw_password = $_POST["password"] ?? '';
            $registerData['fullname'] = trim($_POST["fullname"] ?? '');
            $registerData['gender'] = $_POST["gender"] ?? '';
            $registerData['class_id'] = $_POST["class_id"] ?? '';
            $registerData['roll'] = trim($_POST["roll"] ?? '');

            if (empty($registerData['role'])) {
                $errors['role'] = "Role is required.";
            }
            if (empty($registerData['username'])) {
                $errors['username'] = "Username is required.";
            }
            if (empty($raw_password)) {
                $errors['password'] = "Password is required.";
            } elseif (strlen($raw_password) < 6 || !preg_match('/\\d/', $raw_password)) {
                $errors['password'] = "Password must be at least 6 characters and include at least one number.";
            }
            if (empty($registerData['fullname'])) {
                $errors['fullname'] = "Full name is required.";
            }
            if ($registerData['role'] == 'student') {
                if (empty($registerData['gender'])) {
                    $errors['gender'] = "Gender is required.";
                }
                if (empty($registerData['class_id'])) {
                    $errors['class_id'] = "Class is required.";
                }
                if (empty($registerData['roll'])) {
                    $errors['roll'] = "Roll is required.";
                } elseif (!ctype_digit($registerData['roll'])) {
                    $errors['roll'] = "Roll must be a number.";
                }
            }

            if (empty($errors)) {
                $stmt = $conn->prepare("SELECT id FROM users WHERE username=?");
                $stmt->bind_param("s", $registerData['username']);
                $stmt->execute();
                if ($stmt->get_result()->num_rows == 0) {
                    $password = password_hash($raw_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users(username,password,role) VALUES(?,?,?)");
                    $stmt->bind_param("sss", $registerData['username'], $password, $registerData['role']);
                    $stmt->execute();
                    $user_id = $conn->insert_id;

                    if ($registerData['role'] == 'student') {
                        $stmt2 = $conn->prepare("INSERT INTO students(user_id,full_name,gender,class_id,roll) VALUES(?,?,?,?,?)");
                        $stmt2->bind_param("issis", $user_id, $registerData['fullname'], $registerData['gender'], $registerData['class_id'], $registerData['roll']);
                        $stmt2->execute();
                    } elseif ($registerData['role'] == 'teacher') {
                        $stmt2 = $conn->prepare("INSERT INTO teachers(user_id,full_name) VALUES(?,?)");
                        $stmt2->bind_param("is", $user_id, $registerData['fullname']);
                        $stmt2->execute();
                    }

                    $_SESSION["user_id"] = $user_id;
                    $_SESSION["role"] = $registerData['role'];
                    $_SESSION["username"] = $registerData['username'];

                    if ($registerData['role'] == "admin") {
                        header("Location: admin/dashboard.php");
                    } elseif ($registerData['role'] == "teacher") {
                        header("Location: admin/teacher/dashboard.php");
                    } else {
                        header("Location: admin/teacher/student/dashboard.php");
                    }
                    exit();
                } else {
                    $errors['username'] = "Username already exists.";
                }
            }
        } elseif ($_GET['action'] == 'forgot') {
            $tab = 'forgot';
            $username = trim($_POST["username"] ?? '');
            $new_password = $_POST["new_password"] ?? '';
            if ($username && $new_password) {
                if (strlen($new_password) < 6 || !preg_match('/\\d/', $new_password)) {
                    $forgotError = 'New password must be at least 6 characters and include at least one number.';
                } else {
                    $newpass = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password=? WHERE username=?");
                    $stmt->bind_param("ss", $newpass, $username);
                    $stmt->execute();
                    if ($stmt->affected_rows > 0) {
                        $success = "Password reset successfully. Please login with your new password.";
                    } else {
                        $forgotError = "Username not found.";
                    }
                }
            } else {
                $forgotError = "Username and new password are required.";
            }
        }
    } else {
        $loginData['username'] = trim($_POST["username"] ?? '');
        $password = $_POST["password"] ?? '';
        $loginError = '';

        if (empty($loginData['username']) || empty($password)) {
            $loginError = "All login fields are required.";
        } else {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
            $stmt->bind_param("s", $loginData['username']);
            $stmt->execute();
            $result = $stmt->get_result();

            $user = null;
            if ($result && $result->num_rows == 1) {
                $user = $result->fetch_assoc();
            } else {
                $stmt2 = $conn->prepare("SELECT u.* FROM users u JOIN students s ON s.user_id = u.id WHERE TRIM(s.roll) = TRIM(?)");
                $stmt2->bind_param("s", $loginData['username']);
                $stmt2->execute();
                $r2 = $stmt2->get_result();
                if ($r2 && $r2->num_rows == 1) {
                    $user = $r2->fetch_assoc();
                } elseif ($r2 && $r2->num_rows > 1) {
                    $matched = null;
                    $matches = 0;
                    while ($row = $r2->fetch_assoc()) {
                        if (password_verify($password, $row['password'])) {
                            $matched = $row;
                            $matches++;
                        }
                    }
                    if ($matches == 1) {
                        $user = $matched;
                    } elseif ($matches > 1) {
                        $loginError = "Multiple users match these credentials. Contact administrator.";
                    } else {
                        $loginError = "Wrong password.";
                    }
                }
            }

            if ($user) {
                if (password_verify($password, $user["password"])) {
                    $_SESSION["user_id"] = $user['id'];
                    $_SESSION["role"] = $user['role'];
                    $_SESSION["username"] = $user['username'];

                    if ($user["role"] == "admin") {
                        header("Location: admin/dashboard.php");
                    } elseif ($user["role"] == "teacher") {
                        header("Location: admin/teacher/dashboard.php");
                    } else {
                        header("Location: admin/teacher/student/dashboard.php");
                    }
                    exit();
                } else {
                    $loginError = "Wrong password.";
                }
            }
        }

        if (empty($loginError) && empty($user)) {
            $loginError = "User not found.";
        }

        $error = $loginError;
    }
}

$classes = $conn->query("SELECT id, class_name FROM classes ORDER BY class_name ASC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Login - Advanced School Management System</title>
    <meta name="description"
        content="Secure login portal for administrators, teachers, and students. Access your role-based dashboard.">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <div class="container">
        <header class="header">
            <div class="site-brand">
                <img src="download.jfif" alt="School Management System Logo">
                <div>
                    <h1>Advanced School Management</h1>
                    <p>Secure access portal</p>
                </div>
            </div>
            <nav class="site-nav">
                <a href="index.php">Home</a>
                <a href="aboutus.php">About</a>
                <a href="contact.php">Contact</a>
            </nav>
        </header>

        <div class="auth-page">
            <div class="auth-intro">
                <h2>Secure Access for High School Staff and Students</h2>
                <p>Log in to view schedules, record attendance, manage grades, and stay connected with your school
                    community.</p>
                <div class="role-info">
                    <div class="role-card">
                        <h4>👨‍💼 School Admins</h4>
                        <p>Organize classes, manage users, and keep the school running smoothly.</p>
                    </div>
                    <div class="role-card">
                        <h4>👩‍🏫 Teachers</h4>
                        <p>Track student performance, record grades, and share updates.</p>
                    </div>
                    <div class="role-card">
                        <h4>🎓 Students</h4>
                        <p>See your academic progress, class information, and ask teachers questions.</p>
                    </div>
                </div>
            </div>

            <div class="auth-card">
                <div class="tabs">
                    <button type="button" class="tab active" data-tab="login"
                        data-tip="Sign in with your username or roll number.">Sign In</button>
                    <button type="button" class="tab" data-tab="register"
                        data-tip="Create a new account for admin, teacher, or student.">Create Account</button>
                    <button type="button" class="tab" data-tab="forgot" data-tip="Reset your password securely.">Reset
                        Password</button>
                </div>

                <div class="hover-hint" id="hoverHint">Hover over the tabs or buttons to see quick guidance.</div>

                <div id="login" class="tab-content active">
                    <h3>Sign In to Your Account</h3>
                    <?php if (!empty($error)): ?>
                    <div class="error-message">
                        <p>❌ <?= htmlspecialchars($error) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($success)): ?>
                    <div class="success-message">
                        <p>✅ <?= htmlspecialchars($success) ?></p>
                    </div>
                    <?php endif; ?>

                    <form id="loginForm" method="post" action="" autocomplete="on">
                        <div class="form-group">
                            <label for="login-username">Username or Student Roll</label>
                            <input type="text" id="login-username" name="username"
                                placeholder="Enter your username or roll number" autocomplete="username" required
                                value="<?= htmlspecialchars($loginData['username'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="login-password">Password</label>
                            <input type="password" id="login-password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" required>
                        </div>

                        <button id="loginBtn" type="submit" class="btn-primary">Sign In</button>
                    </form>

                    <div class="form-footer">
                        <p>Don't have an account? <a href="#register"
                                onclick="showTab('register'); return false;">Create one here</a></p>
                        <p>Forgot your password? <a href="#forgot" onclick="showTab('forgot'); return false;">Reset
                                it</a></p>
                    </div>
                </div>

                <div id="register" class="tab-content">
                    <h3>Create New Account</h3>
                    <?php if (!empty($errors)): ?>
                    <div class="error-message">
                        <p>Please correct the following errors:</p>
                        <ul>
                            <?php foreach ($errors as $field => $message): ?>
                            <li><?= htmlspecialchars($message) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <form method="post" action="?action=register" autocomplete="on">
                        <div class="form-group">
                            <label for="role">Account Type *</label>
                            <select name="role" id="roleSelect" required
                                data-tip="Select whether you are a student, teacher, or administrator.">
                                <option value="">Select your role</option>
                                <option value="student" <?= ($registerData['role'] === 'student' ? 'selected' : '') ?>>
                                    Student</option>
                                <option value="teacher" <?= ($registerData['role'] === 'teacher' ? 'selected' : '') ?>>
                                    Teacher</option>
                                <option value="admin" <?= ($registerData['role'] === 'admin' ? 'selected' : '') ?>>
                                    Administrator</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="reg-username">Username *</label>
                            <input type="text" id="reg-username" name="username" placeholder="Choose a unique username"
                                autocomplete="username" required
                                data-tip="Your login name should be unique and easy to remember."
                                value="<?= htmlspecialchars($registerData['username']) ?>">
                        </div>

                        <div class="form-group">
                            <label for="reg-password">Password *</label>
                            <input type="password" id="reg-password" name="password"
                                placeholder="At least 6 characters with 1 number" autocomplete="new-password" required
                                data-tip="Use a secure password with at least one number." pattern="(?=.*\d).{6,}"
                                title="At least 6 characters and include at least one number">
                        </div>

                        <div class="form-group">
                            <label for="fullname">Full Name *</label>
                            <input type="text" id="fullname" name="fullname" placeholder="Your complete name"
                                data-tip="Enter your full legal name." required
                                value="<?= htmlspecialchars($registerData['fullname']) ?>">
                        </div>

                        <div class="form-group student-fields" id="gender-group"
                            style="display: <?= ($registerData['role'] === 'student' ? 'block' : 'none') ?>;">
                            <label for="gender">Gender *</label>
                            <select name="gender" id="genderSelect"
                                data-tip="Choose the gender you prefer to use in the system.">
                                <option value="">Select gender</option>
                                <option value="male" <?= ($registerData['gender'] === 'male' ? 'selected' : '') ?>>Male
                                </option>
                                <option value="female" <?= ($registerData['gender'] === 'female' ? 'selected' : '') ?>>
                                    Female</option>
                            </select>
                        </div>

                        <div class="form-group student-fields" id="class-group"
                            style="display: <?= ($registerData['role'] === 'student' ? 'block' : 'none') ?>;">
                            <label for="class_id">Class *</label>
                            <select name="class_id" id="class_id" data-tip="Select the class you will be enrolled in.">
                                <option value="">Select your class</option>
                                <?php if ($classes): while ($class = $classes->fetch_assoc()): ?>
                                <option value="<?= $class['id'] ?>"
                                    <?= ($registerData['class_id'] == $class['id'] ? 'selected' : '') ?>>
                                    <?= htmlspecialchars($class['class_name']) ?>
                                </option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>

                        <div class="form-group student-fields" id="roll-group"
                            style="display: <?= ($registerData['role'] === 'student' ? 'block' : 'none') ?>;">
                            <label for="roll">Roll Number *</label>
                            <input type="text" id="roll" name="roll" placeholder="Your roll number (numbers only)"
                                data-tip="Enter your official class roll number."
                                value="<?= htmlspecialchars($registerData['roll']) ?>">
                        </div>

                        <button type="submit" class="btn-primary"
                            data-tip="Submit the form to create your account.">Create Account</button>
                    </form>

                    <div class="form-footer">
                        <p>Already have an account? <a href="#login" onclick="showTab('login'); return false;">Sign in
                                here</a></p>
                    </div>
                </div>

                <div id="forgot" class="tab-content">
                    <h3>Reset Your Password</h3>
                    <?php if (!empty($success)): ?>
                    <div class="success-message">
                        <p>✅ <?= htmlspecialchars($success) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($forgotError)): ?>
                    <div class="error-message">
                        <p>❌ <?= htmlspecialchars($forgotError) ?></p>
                    </div>
                    <?php endif; ?>

                    <form method="post" action="?action=forgot" autocomplete="on">
                        <div class="form-group">
                            <label for="forgot-username">Username</label>
                            <input type="text" id="forgot-username" name="username" placeholder="Enter your username"
                                autocomplete="username" required>
                        </div>

                        <div class="form-group">
                            <label for="new-password">New Password</label>
                            <input type="password" id="new-password" name="new_password"
                                placeholder="At least 6 characters with 1 number" autocomplete="new-password" required
                                pattern="(?=.*\d).{6,}" title="At least 6 characters and include at least one number">
                        </div>

                        <button type="submit" class="btn-primary">Reset Password</button>
                    </form>

                    <div class="form-footer">
                        <p>Remember your password? <a href="#login" onclick="showTab('login'); return false;">Sign in
                                here</a></p>
                    </div>
                </div>
            </div>
        </div>

        <footer class="footer">
            <div class="footer-content">
                <div class="footer-brand">
                    <h3>Advanced School Management System</h3>
                    <p>Streamlining attendance, grading, and communication for every high school.</p>
                </div>
                <div class="footer-links">
                    <a href="index.php">Home</a>
                    <a href="aboutus.php">About Us</a>
                    <a href="contact.php">Contact</a>
                    <a href="login.php">Login</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Advanced School Management System. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script>
    function showTab(tabName) {
        document.querySelectorAll('.tab').forEach(function(button) {
            button.classList.toggle('active', button.dataset.tab === tabName);
        });
        document.querySelectorAll('.tab-content').forEach(function(content) {
            content.classList.toggle('active', content.id === tabName);
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.tab').forEach(function(button) {
            button.addEventListener('click', function() {
                showTab(this.dataset.tab);
            });
        });

        const roleSelect = document.getElementById('roleSelect');
        const studentFields = document.querySelectorAll('.student-fields');
        const classSelect = document.getElementById('class_id');
        const rollInput = document.getElementById('roll');
        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const hoverHint = document.getElementById('hoverHint');

        function setHoverHint(text) {
            if (hoverHint) {
                hoverHint.textContent = text;
            }
        }

        function resetHoverHint() {
            if (hoverHint) {
                hoverHint.textContent = 'Hover over the tabs or buttons to see quick guidance.';
            }
        }

        document.querySelectorAll('.tab, .btn-primary, .btn-secondary, [data-tip]').forEach(function(control) {
            control.addEventListener('mouseover', function() {
                this.classList.add('hovered');
                setHoverHint(this.dataset.tip || 'Click to continue.');
            });
            control.addEventListener('mouseout', function() {
                this.classList.remove('hovered');
                resetHoverHint();
            });
        });

        if (roleSelect) {
            roleSelect.addEventListener('change', function() {
                const isStudent = this.value === 'student';
                studentFields.forEach(function(field) {
                    field.style.display = isStudent ? 'block' : 'none';
                });
            });
        }

        if (loginForm && loginBtn) {
            loginForm.addEventListener('submit', function() {
                loginBtn.disabled = true;
                loginBtn.textContent = 'Logging in…';
            });
        }

        const selectedTab = location.hash ? location.hash.replace('#', '') : '<?= htmlspecialchars($tab) ?>';
        if (['login', 'register', 'forgot'].includes(selectedTab)) {
            showTab(selectedTab);
        }
    });
    </script>
</body>

</html>