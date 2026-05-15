<?php
require "../db.php";
if ($_SESSION["role"] != "teacher") {
    header("Location: ../../login.php");
    exit();
}

$msg = "";
$errors = [];

$students = $conn->query("SELECT id, full_name FROM students ORDER BY full_name ASC");
$subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name ASC");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = $_POST["student_id"] ?? '';
    $subject_id = $_POST["subject_id"] ?? '';
    $score = trim($_POST["score"] ?? '');
    $status = trim($_POST["status"] ?? '');

    if (empty($student_id)) {
        $errors['student'] = "Please select a student.";
    }
    if (empty($subject_id)) {
        $errors['subject'] = "Please select a subject.";
    }
    if ($score === '') {
        $errors['score'] = "Score is required.";
    } elseif (!is_numeric($score) || $score < 0 || $score > 100) {
        $errors['score'] = "Score must be a number between 0 and 100.";
    }
    if (empty($status)) {
        $errors['status'] = "Status is required.";
    }

    if (empty($errors)) {
        $grade = $score . '/' . $status;
        $stmt = $conn->prepare("INSERT INTO grades (student_id, subject_id, grade) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $student_id, $subject_id, $grade);
        $stmt->execute();
        $msg = "Grade saved successfully.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard</title>
    <style>
        body { font-family: Inter, Arial, sans-serif; background: linear-gradient(180deg, #eff6ff 0%, #ffffff 100%); margin: 0; padding: 0; }
        .dashboard-page { max-width: 980px; margin: 0 auto; padding: 32px 24px 48px; }
        .dashboard-card { background: #ffffff; border: 1px solid rgba(16, 32, 59, 0.08); border-radius: 28px; box-shadow: 0 24px 52px rgba(16, 32, 59, 0.08); padding: 34px; }
        .dashboard-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 32px; }
        .dashboard-header h2 { margin: 0; font-size: clamp(1.9rem, 2.4vw, 2.4rem); color: #10203b; }
        .dashboard-header .dashboard-actions a { display: inline-flex; align-items: center; gap: 10px; padding: 12px 22px; border-radius: 999px; text-decoration: none; background: #3b69e4; color: #fff; font-weight: 700; transition: transform 0.2s ease; }
        .dashboard-header .dashboard-actions a:hover { transform: translateY(-1px); }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 32px; }
        .info-card { background: #f8fbff; border-radius: 22px; padding: 22px; border: 1px solid rgba(59, 105, 228, 0.12); }
        .info-card strong { display: block; margin-bottom: 8px; color: #10203b; }
        .info-card p { margin: 0; color: #556182; }
        .form-grid { display: grid; gap: 18px; }
        .field-group { display: grid; gap: 8px; }
        .field-group label { font-weight: 700; color: #10203b; }
        .field-group select, .field-group input { width: 100%; padding: 14px 18px; border-radius: 16px; border: 1px solid rgba(16, 32, 59, 0.12); background: #f8fbff; color: #10203b; }
        .field-group select:focus, .field-group input:focus { outline: none; border-color: #3b69e4; box-shadow: 0 0 0 5px rgba(59, 105, 228, 0.08); }
        .error { color: #b91c1c; font-size: 0.95rem; margin-top: 6px; }
        .success { background: #ecfdf5; color: #0f6d42; padding: 16px 20px; border-radius: 18px; border: 1px solid rgba(15, 109, 66, 0.16); margin-bottom: 20px; }
        .submit-button { width: 100%; border: none; border-radius: 16px; padding: 16px; background: linear-gradient(135deg, #3b69e4, #254d9e); color: #fff; font-weight: 700; cursor: pointer; transition: transform 0.2s ease; }
        .submit-button:hover { transform: translateY(-1px); }
        .page-note { color: #556182; margin-top: 14px; }
        @media (max-width: 720px) { .dashboard-header { flex-direction: column; align-items: flex-start; } }
    </style>
</head>
<body>
    <div class="dashboard-page">
        <div class="dashboard-card">
            <div class="dashboard-header">
                <div>
                    <h2>Teacher Dashboard</h2>
                    <p class="page-note">Manage grades, review student progress, and stay connected with your classroom.</p>
                </div>
                <div class="dashboard-actions">
                    <a href="view_grades.php">View Grades</a>
                    <a href="view_messages.php">Messages</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <strong>Grade Management</strong>
                    <p>Add scores and pass/fail status for your students in one place.</p>
                </div>
                <div class="info-card">
                    <strong>Student Roster</strong>
                    <p>Choose any enrolled student and assign performance feedback quickly.</p>
                </div>
                <div class="info-card">
                    <strong>Subject Tracking</strong>
                    <p>Select from available subjects for each class and keep grades organized.</p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if (!$students || $students->num_rows === 0 || !$subjects || $subjects->num_rows === 0): ?>
                <p class="page-note">No students or subjects are available yet. Please ask an administrator to add students or subjects for your classroom.</p>
            <?php endif; ?>

            <form method="post" class="form-grid">
                <div class="field-group">
                    <label for="student_id">Student</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Select a student</option>
                        <?php if ($students): while ($s = $students->fetch_assoc()): ?>
                            <option value="<?= $s['id'] ?>" <?= (isset($_POST['student_id']) && $_POST['student_id'] == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['full_name']) ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                    <?php if (isset($errors['student'])): ?><div class="error"><?= htmlspecialchars($errors['student']) ?></div><?php endif; ?>
                </div>

                <div class="field-group">
                    <label for="subject_id">Subject</label>
                    <select id="subject_id" name="subject_id" required>
                        <option value="">Select a subject</option>
                        <?php if ($subjects): while ($sub = $subjects->fetch_assoc()): ?>
                            <option value="<?= $sub['id'] ?>" <?= (isset($_POST['subject_id']) && $_POST['subject_id'] == $sub['id']) ? 'selected' : '' ?>><?= htmlspecialchars($sub['name']) ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                    <?php if (isset($errors['subject'])): ?><div class="error"><?= htmlspecialchars($errors['subject']) ?></div><?php endif; ?>
                </div>

                <div class="field-group">
                    <label for="score">Score</label>
                    <input id="score" type="number" name="score" min="0" max="100" placeholder="Score (0–100)" value="<?= isset($_POST['score']) ? htmlspecialchars($_POST['score']) : '' ?>">
                    <?php if (isset($errors['score'])): ?><div class="error"><?= htmlspecialchars($errors['score']) ?></div><?php endif; ?>
                </div>

                <div class="field-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="">Select status</option>
                        <option value="pass" <?= (isset($_POST['status']) && $_POST['status'] === 'pass') ? 'selected' : '' ?>>Pass</option>
                        <option value="fail" <?= (isset($_POST['status']) && $_POST['status'] === 'fail') ? 'selected' : '' ?>>Fail</option>
                    </select>
                    <?php if (isset($errors['status'])): ?><div class="error"><?= htmlspecialchars($errors['status']) ?></div><?php endif; ?>
                </div>

                <button type="submit" class="submit-button">Save Grade</button>
            </form>
        </div>
    </div>
</body>
</html>
