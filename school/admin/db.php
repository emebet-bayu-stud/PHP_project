<?php
// Database configuration
$servername = "127.0.0.1";
$username = "school_user";
$password = "School123!";
$dbname = "school_management";

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// SQL to create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','teacher','student') NOT NULL
    )",

    "CREATE TABLE IF NOT EXISTS classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(20) NOT NULL
    )",

    "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        gender ENUM('male','female') NOT NULL,
        class_id INT NOT NULL,
        roll VARCHAR(10) DEFAULT NULL,
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE
    )",

    "CREATE TABLE IF NOT EXISTS teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        subject_id INT DEFAULT NULL,
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    )",

    "CREATE TABLE IF NOT EXISTS subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        class_id INT NOT NULL,
        FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE
    )",

    "CREATE TABLE IF NOT EXISTS grades (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        subject_id INT NOT NULL,
        grade VARCHAR(5) DEFAULT NULL,
        FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE
    )",

    "CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
    )",

    "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT NOT NULL,
        to_user_id INT NOT NULL,
        message TEXT NOT NULL,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(from_user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY(to_user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
];

// Execute table creation
foreach ($tables as $sql) {
    if ($conn->query($sql) === TRUE) {
        // Table created successfully
    } else {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

function ensureDefaultData() {
    global $conn;

    $classCount = $conn->query("SELECT COUNT(*) AS cnt FROM classes")->fetch_assoc()['cnt'] ?? 0;
    if ($classCount == 0) {
        $classNames = ['9', '10', '11', '12', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        $stmt = $conn->prepare("INSERT INTO classes (class_name) VALUES (?)");
        foreach ($classNames as $name) {
            $stmt->bind_param("s", $name);
            $stmt->execute();
        }
    }

    $subjectCount = $conn->query("SELECT COUNT(*) AS cnt FROM subjects")->fetch_assoc()['cnt'] ?? 0;
    if ($subjectCount == 0) {
        $subjects = ['Mathematics', 'English', 'Science', 'History'];
        $classes = $conn->query("SELECT id FROM classes");
        $stmt = $conn->prepare("INSERT INTO subjects (name, class_id) VALUES (?, ?)");
        while ($class = $classes->fetch_assoc()) {
            foreach ($subjects as $subject) {
                $stmt->bind_param("si", $subject, $class['id']);
                $stmt->execute();
            }
        }
    }

    $adminCount = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role='admin'")->fetch_assoc()['cnt'] ?? 0;
    if ($adminCount == 0) {
        $defaultAdmin = 'admin';
        $defaultAdminPass = password_hash('Admin123!', PASSWORD_DEFAULT);
        $role = 'admin';
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $defaultAdmin, $defaultAdminPass, $role);
        $stmt->execute();
    }

    $teacherCount = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role='teacher'")->fetch_assoc()['cnt'] ?? 0;
    if ($teacherCount == 0) {
        $defaultTeacher = 'teacher1';
        $defaultTeacherPass = password_hash('Teacher123!', PASSWORD_DEFAULT);
        $role = 'teacher';
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $defaultTeacher, $defaultTeacherPass, $role);
        $stmt->execute();
        $teacherId = $conn->insert_id;
        if ($teacherId) {
            $stmt = $conn->prepare("INSERT INTO teachers (user_id, full_name) VALUES (?, ?)");
            $fullName = 'Teacher One';
            $stmt->bind_param("is", $teacherId, $fullName);
            $stmt->execute();
        }
    }

    $studentCount = $conn->query("SELECT COUNT(*) AS cnt FROM students")->fetch_assoc()['cnt'] ?? 0;
    if ($studentCount == 0) {
        $defaultStudent = 'student1';
        $defaultStudentPass = password_hash('Student123!', PASSWORD_DEFAULT);
        $role = 'student';
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $defaultStudent, $defaultStudentPass, $role);
        $stmt->execute();
        $studentId = $conn->insert_id;
        $firstClass = $conn->query("SELECT id FROM classes ORDER BY id ASC LIMIT 1")->fetch_assoc()['id'] ?? null;
        if ($studentId && $firstClass) {
            $stmt = $conn->prepare("INSERT INTO students (user_id, full_name, gender, class_id, roll) VALUES (?, ?, ?, ?, ?)");
            $fullName = 'Sample Student';
            $gender = 'female';
            $roll = '1001';
            $stmt->bind_param("issis", $studentId, $fullName, $gender, $firstClass, $roll);
            $stmt->execute();
        }
    }
}

ensureDefaultData();

// Start session (only if not already started)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to get user role
function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

// Function to redirect based on role
function redirectBasedOnRole() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }

    $role = getUserRole();
    switch ($role) {
        case 'admin':
            header("Location: dashboard.php");
            break;
        case 'teacher':
            header("Location: teacher/dashboard.php");
            break;
        case 'student':
            header("Location: student/dashboard.php");
            break;
        default:
            header("Location: ../login.php");
            break;
    }
    exit();
}

// Function to sanitize input
function sanitizeInput($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

// Function to hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

?>
