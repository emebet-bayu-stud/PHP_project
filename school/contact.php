<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require "admin/db.php";

$msg = "";
$errors = [];
$name = $_SESSION['username'] ?? '';
$email = '';
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $message = trim($_POST["message"] ?? '');

    if (empty($name)) {
        $errors['name'] = "Name is required.";
    }
    if (empty($email)) {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format.";
    }
    if (empty($message)) {
        $errors['message'] = "Message is required.";
    }

    if (empty($errors)) {
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $stmt = $conn->prepare("INSERT INTO contact_messages(user_id, name, email, message) VALUES(?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isss", $user_id, $name, $email, $message);
            if ($stmt->execute()) {
                $msg = "Thank you for contacting us. We'll respond as soon as possible.";
                $message = '';
                if (!isset($_SESSION['user_id'])) {
                    $name = '';
                    $email = '';
                }
            } else {
                $errors['general'] = "Unable to save your message. Please try again.";
            }
        } else {
            $errors['general'] = "Could not prepare message insert: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Advanced School Management System</title>
    <meta name="description" content="Get in touch with our school management support team. We're here to help with any questions or technical issues.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="site-brand">
                <img src="download.jfif" alt="School Management System Logo">
                <div>
                    <h1>Advanced School Management</h1>
                    <p>Contact our support team</p>
                </div>
            </div>
            <nav class="site-nav">
                <a href="index.php">Home</a>
                <a href="aboutus.php">About</a>
                <a href="contact.php">Contact</a>
                <a class="btn-secondary" href="login.php">Login</a>
            </nav>
        </header>

        <section class="contact-hero">
            <h2 class="section-title">Support for Your School Journey</h2>
            <p>Whether you need technical help, training guidance, or implementation support, our team is ready to assist your high school every step of the way.</p>
        </section>

        <div class="contact-grid">
            <div class="contact-info">
                <div class="contact-card">
                    <h3>📧 Support & Troubleshooting</h3>
                    <p>Report issues, ask questions, or request help with your school setup.</p>
                    <p><strong>Email:</strong> support@schoolmanagement.edu</p>
                    <p><strong>Response Time:</strong> Within 24 hours</p>
                </div>

                <div class="contact-card">
                    <h3>🎓 Training & Onboarding</h3>
                    <p>Need help getting teachers and administrators up to speed? We provide guidance and best practices.</p>
                    <p><strong>Book a session:</strong> training@schoolmanagement.edu</p>
                </div>

                <div class="contact-card">
                    <h3>🏫 Implementation Help</h3>
                    <p>Need help configuring classes, schedules, or grading rules? Our team will help you launch quickly.</p>
                    <p><strong>Contact:</strong> implement@schoolmanagement.edu</p>
                </div>

                <div class="contact-card">
                    <h3>📘 Resources & Guides</h3>
                    <p>Access step-by-step guides for attendance, grades, report cards, and parent communication.</p>
                    <ul>
                        <li><a href="#faq">Frequently Asked Questions</a></li>
                        <li><a href="#docs">User Documentation</a></li>
                        <li><a href="#status">System Status</a></li>
                    </ul>
                </div>
            </div>

            <div class="contact-form-section">
                <div class="feature-card">
                    <h3>Send us a Message</h3>
                    <?php if (!empty($msg)): ?>
                        <div class="success-message">
                            <p>✅ <?= htmlspecialchars($msg) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="error-message">
                            <p>❌ <?= htmlspecialchars($errors['general']) ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="contact-form">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" placeholder="Your full name"
                                   value="<?= htmlspecialchars($name) ?>" required>
                            <?php if (!empty($errors['name'])): ?>
                                <p class="error-text"><?= htmlspecialchars($errors['name']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" placeholder="your.email@example.com"
                                   value="<?= htmlspecialchars($email) ?>" required>
                            <?php if (!empty($errors['email'])): ?>
                                <p class="error-text"><?= htmlspecialchars($errors['email']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" rows="6"
                                      placeholder="Please describe your question or issue in detail..." required><?= htmlspecialchars($message) ?></textarea>
                            <?php if (!empty($errors['message'])): ?>
                                <p class="error-text"><?= htmlspecialchars($errors['message']) ?></p>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn-primary">Send Message</button>
                    </form>

                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <div class="login-prompt">
                            <p>💡 <a href="login.php">Login to your account</a> for faster response and message history.</p>
                        </div>
                    <?php endif; ?>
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
</body>
</html>
