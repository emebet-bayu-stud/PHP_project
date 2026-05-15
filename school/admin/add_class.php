<?php
require "db.php";
if ($_SESSION["role"] != "admin") {
    header("Location: ../login.php");
    exit();
}

$msg = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $class_name = trim($_POST["class_name"]);

    if (empty($class_name)) {
        $errors['class_name'] = "Class name is required.";
    } else {
        // Split input to handle "9 A" format
        $parts = preg_split('/\s+/', $class_name);
        
        if (count($parts) == 2) {
            // Format: "Grade Class" (e.g., "9 A")
            $grade = $parts[0];
            $class = $parts[1];
            $validGrades = ['9', '10', '11', '12'];
            $validClasses = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
            
            if (!in_array($grade, $validGrades)) {
                $errors['class_name'] = "Grade must be 9-12.";
            } elseif (!in_array($class, $validClasses)) {
                $errors['class_name'] = "Class must be A-J.";
            }
        } elseif (count($parts) == 1) {
            // Single value format (just grade or just class)
            $validGrades = ['9', '10', '11', '12'];
            $validClasses = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
            
            if (!in_array($class_name, array_merge($validGrades, $validClasses))) {
                $errors['class_name'] = "Only grades 9-12 and classes A-J are allowed.";
            }
        } else {
            $errors['class_name'] = "Invalid format. Use 'Grade Class' (e.g., '9 A') or single value.";
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO classes(class_name) VALUES(?)");
        $stmt->bind_param("s", $class_name);
        $stmt->execute();
        $msg = "Class added successfully";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Class</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #4facfe 75%, #667eea 100%);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .container {
            max-width: 500px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h2 {
            text-align: center;
            color: #764ba2;
            font-size: 28px;
            margin-bottom: 30px;
            font-weight: 700;
        }
        
        form { display: flex; flex-direction: column; }
        
        input {
            margin: 15px 0;
            padding: 14px;
            border: 2px solid #e0e7ff;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        button {
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            margin-top: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            text-align: center;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .error {
            color: #dc2626;
            font-size: 0.95em;
            margin-top: 8px;
            background: #fee2e2;
            padding: 8px 12px;
            border-radius: 6px;
            border-left: 4px solid #dc2626;
        }
        
        .back {
            text-align: center;
            margin-top: 25px;
        }
        
        .back a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        
        .back a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
    </style>
    </style>
</head>
<body>
    <div class="container">
        <h2>Add Class</h2>
        <?php if ($msg): ?>
            <p class="success"><?= $msg ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="text" name="class_name" placeholder="Grade Class (e.g., 9 A) or single value (9-12 or A-J)" value="<?= isset($_POST['class_name']) ? htmlspecialchars($_POST['class_name']) : '' ?>" required>
            <?php if (isset($errors['class_name'])): ?>
                <p class="error"><?= $errors['class_name'] ?></p>
            <?php endif; ?>

            <button type="submit">Add Class</button>
        </form>

        <div class="back">
            <a href="dashboard.php">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>