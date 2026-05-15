<?php
require "../../../admin/db.php";
if ($_SESSION["role"] != "student") {
    header("Location: ../../../login.php");
    exit();
}

$studentId = $_SESSION["user_id"] ?? null;
$student = null;
if ($studentId) {
    $stmt = $conn->prepare("SELECT full_name, class_id, roll FROM students WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows) {
        $student = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <style>
        body { margin: 0; font-family: Inter, Arial, sans-serif; background: linear-gradient(180deg, #f7f9ff 0%, #eef4ff 100%); color: #10203b; }
        .page-shell { max-width: 900px; margin: 0 auto; padding: 28px 24px 40px; }
        .card { background: #fff; border-radius: 28px; border: 1px solid rgba(16, 32, 59, 0.08); box-shadow: 0 24px 48px rgba(16, 32, 59, 0.08); padding: 32px; }
        .top-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 32px; }
        .top-bar h1 { margin: 0; font-size: clamp(2rem, 2.4vw, 2.6rem); }
        .top-bar .meta { color: #556182; font-size: 0.98rem; }
        .nav-links { display: flex; flex-wrap: wrap; gap: 12px; }
        .nav-links a { text-decoration: none; color: #fff; background: #3b69e4; padding: 12px 18px; border-radius: 999px; font-weight: 700; transition: transform 0.2s ease; }
        .nav-links a:hover { transform: translateY(-1px); }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 32px; }
        .summary-card { padding: 26px; background: #f8fbff; border-radius: 22px; border: 1px solid rgba(59, 105, 228, 0.14); }
        .summary-card strong { display: block; margin-bottom: 10px; font-size: 1rem; color: #10203b; }
        .summary-card p { margin: 0; color: #556182; line-height: 1.65; }
        .action-block { display: grid; gap: 18px; }
        .action-card { display: block; padding: 24px; border-radius: 24px; background: #eef4ff; text-decoration: none; color: #10203b; border: 1px solid rgba(59, 105, 228, 0.12); transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .action-card:hover { transform: translateY(-2px); box-shadow: 0 18px 32px rgba(59, 105, 228, 0.12); }
        .action-card h2 { margin: 0 0 10px; font-size: 1.15rem; }
        .action-card p { margin: 0; color: #556182; }
        .profile-pill { display: inline-flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; color: #3b69e4; }
        @media (max-width: 720px) { .top-bar { flex-direction: column; align-items: flex-start; } }
    </style>
</head>
<body>
    <div class="page-shell">
        <div class="card">
            <div class="top-bar">
                <div>
                    <h1>Welcome back, <?= htmlspecialchars($student['full_name'] ?? 'Student') ?></h1>
                    <div class="meta">
                        <?= $student ? 'Roll: ' . htmlspecialchars($student['roll']) . ' · Class ID: ' . htmlspecialchars($student['class_id']) : 'Student information not found.' ?>
                    </div>
                </div>
                <div class="nav-links">
                    <a href="view_grades.php">View Grades</a>
                    <a href="ask_teacher.php">Ask Teacher</a>
                    <a href="profile.php">My Profile</a>
                    <a href="../../../admin/logout.php">Logout</a>
                </div>
            </div>

            <div class="summary-grid">
                <div class="summary-card">
                    <strong>Student Progress</strong>
                    <p>Review your latest class grades and track how you are performing across subjects.</p>
                </div>
                <div class="summary-card">
                    <strong>Need Help?</strong>
                    <p>Use the Ask Teacher tool to send a message directly to your teacher anytime.</p>
                </div>
                <div class="summary-card">
                    <strong>Account Access</strong>
                    <p>Edit your profile and keep your school information up to date with a few clicks.</p>
                </div>
            </div>

            <div class="action-block">
                <a class="action-card" href="view_grades.php">
                    <h2>📊 View My Grades</h2>
                    <p>Open the grade report and see your performance for each subject.</p>
                </a>
                <a class="action-card" href="ask_teacher.php">
                    <h2>✉️ Ask a Teacher</h2>
                    <p>Send a question or note to your teacher and stay connected.</p>
                </a>
                <a class="action-card" href="profile.php">
                    <h2>👤 Edit Profile</h2>
                    <p>Update your personal details and confirm your enrollment information.</p>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
