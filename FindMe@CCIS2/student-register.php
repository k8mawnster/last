<?php
// CRITICAL FIX: Universal pathing
require_once dirname(__FILE__) . '/includes/db_connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']); 
    $fullname = trim($_POST['fullname']);
    $course_id = $_POST['course']; // Now receiving course_id
    $password = $_POST['password'];

    // 1. Validation
    if (empty($student_id) || empty($fullname) || empty($course_id) || empty($password)) {
        $message = "All fields are required.";
    } elseif (!preg_match('/^\d{2}-\d{6}$/', $student_id)) {
        $message = "Invalid Student ID format. Must be XX-XXXXXX.";
    } else {
        try {
            // 2. Check if student ID already exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE student_id = :id");
            $stmt->bindParam(':id', $student_id);
            $stmt->execute();
            if ($stmt->fetchColumn() > 0) {
                $message = "Registration failed: This Student ID is already registered.";
            } else {
                // 3. Hash the password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // 4. Insert new user, using course_id
                $stmt = $db->prepare("INSERT INTO users (student_id, full_name, password_hash, course_id, user_role) VALUES (:id, :fullname, :passhash, :course_id, 'Student')");
                $stmt->bindParam(':id', $student_id);
                $stmt->bindParam(':fullname', $fullname);
                $stmt->bindParam(':passhash', $password_hash);
                $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT); // Bind as integer
                
                if ($stmt->execute()) {
                    $message = "Registration successful! You can now log in.";
                } else {
                    $message = "Registration failed due to a database error.";
                }
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch available courses (id and code) for the select box
function get_courses_for_dropdown($db) {
    try {
        $stmt = $db->query("SELECT course_id, course_code FROM courses ORDER BY course_code");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}
$courses = get_courses_for_dropdown($db);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - Student Register</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <div class="form-wrapper">
        <div class="logo-header">
            <img src="img/logo.png" alt="Map Pin Icon" class="logo-icon">
            <h1>FindMe@CCIS</h1>
            <p>Lost and Found Management System</p>
        </div>
        
        <!-- Back link points to the unified index page -->
        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        <div class="form-title">Student Register</div>

        <?php if ($message): ?>
            <p style="color: <?php echo strpos($message, 'successful') !== false ? 'var(--color-green-button-light)' : 'var(--color-red)'; ?>; text-align: center; margin-bottom: 15px; font-weight: bold;"><?php echo $message; ?></p>
        <?php endif; ?>

        <form action="student-register.php" method="POST">
            <div class="form-group">
                <label for="student_id_input">Student ID</label>
                <input type="text" id="student_id_input" name="student_id" placeholder="XX-XXXXXX" maxlength="9" required value="<?php echo $_POST['student_id'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" required value="<?php echo $_POST['fullname'] ?? ''; ?>">
            </div>

            <div class="form-group">
                <label for="course">Course</label>
                <select id="course" name="course" required>
                    <option value="" disabled selected>Choose</option>
                    <?php foreach ($courses as $course): ?>
                        <!-- Value is course_id, displayed text is course_code -->
                        <option value="<?php echo htmlspecialchars($course['course_id']); ?>" <?php echo (($_POST['course'] ?? '') == $course['course_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['course_code']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-register">REGISTER</button>
        </form>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <script>
        // --- STUDENT ID MASKING LOGIC (For XX-XXXXXX) ---
        (function() {
            const idInput = document.getElementById('student_id_input');
            if (!idInput) return;

            idInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/[^0-9]/g, ''); // Keep only digits

                if (value.length > 2) {
                    value = value.substring(0, 2) + '-' + value.substring(2, 8);
                }
                
                e.target.value = value;
            });
        })();
    </script>
</body>
</html>