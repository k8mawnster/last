<?php
require_once dirname(__FILE__) . '/includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student'); 

// Fetch current user data
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_course = get_user_course_code($db); 

$user_data = [];
// Fetch necessary user data
try {
    // NOTE: If you need to edit the Student ID or Course ID, you'll need the current values for the form.
    $stmt = $db->prepare("SELECT student_id, course_id FROM users WHERE user_id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Error handling
    $user_data = ['student_id' => 'DB Error', 'course_id' => null];
}

$student_id = $user_data['student_id'] ?? 'N/A';
$current_course_id = $user_data['course_id'];

// Fetch all courses for the dropdown (needed for the edit form)
function get_all_courses($db) {
    try {
        $stmt = $db->query("SELECT course_id, course_code FROM courses ORDER BY course_code");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}
$all_courses = get_all_courses($db);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - Profile Settings</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Style to hide the edit form by default */
        .hidden-edit {
            display: none;
        }
        /* Ensure the edit button uses the right color (if not defined in style.css) */
        .btn-edit-save {
            background-color: var(--color-green-button-light); 
            color: var(--color-white); 
            border: none; 
            padding: 8px 15px; 
            border-radius: 20px; 
            font-size: 0.9em;
            width: 80px; 
            height: 30px;
        }
        /* Ensure the Log out text is visible (CRITICAL FIX) */
        .logout-link-container a {
             color: var(--color-red) !important;
             text-decoration: none;
             font-size: 1.2em;
             font-weight: bold;
        }
        /* Style for the Log out button (using the common red style) */
        .btn-logout {
            width: 120px; 
            font-weight: bold; 
            background-color: var(--color-red);
            padding: 8px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="logo-area">
            <img src="img/logo.png" alt="FindMe@CCIS Logo" class="logo-image">
            <div class="logo-text">
                <h1>FindMe@CCIS</h1>
                <h3>Lost and Found Management System</h3>
            </div>
        </div>
        <div class="user-area">
             <div class="notification-bell-container" style="margin-right: 15px;">
                <i class="fas fa-bell"></i>
            </div>
            <i class="fas fa-cog" style="color: #ffd966; margin-right: 15px;"></i>
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars($user_name); ?></span>
        </div>
    </header>

    <div class="main-content-wrapper" style="justify-content: flex-start;">
        <div class="admin-list-container" style="max-width: 600px; margin-top: 20px;">
            
            <a href="student-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="profile-card">
                <div class="page-header-text" style="padding-left: 15px;">
                    <span class="pending-count-tag" style="background-color: var(--color-green-button-light); color: var(--color-white); min-width: 80px;">
                        Profile
                    </span>
                </div>
                
                <div id="profileDisplay" class="user-card" style="margin-top: 10px; box-shadow: none; justify-content: space-between;">
                    <div class="user-info" style="align-items: flex-start; gap: 25px;">
                        <div class="user-icon-box" style="margin-top: 5px;">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="user-details-text">
                            <h4><?php echo htmlspecialchars($user_name); ?></h4>
                            <p style="margin-top: 10px;">Student ID: <strong><?php echo htmlspecialchars($student_id); ?></strong></p>
                            <p>Course: <strong><?php echo htmlspecialchars($user_course); ?></strong></p>
                            <p>Password: **********</p>
                        </div>
                    </div>
                    
                    <button type="button" class="btn-view-details" style="width: 80px; height: 30px; margin-top: 0;" onclick="toggleEditView(true)">Edit</button>
                </div>

                <div id="profileEditForm" class="user-card hidden-edit" style="margin-top: 10px; box-shadow: none; align-items: flex-start; flex-direction: column; width: 100%;">
                    <form onsubmit="return false;" style="width: 100%; display: flex; flex-direction: column; gap: 15px;">
                        
                        <div class="form-group">
                            <label for="edit-name">Full Name</label>
                            <input type="text" id="edit-name" name="edit-name" value="<?php echo htmlspecialchars($user_name); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="edit-course">Course</label>
                            <select id="edit-course" name="edit-course" required>
                                <?php foreach ($all_courses as $course): ?>
                                    <option value="<?php echo htmlspecialchars($course['course_id']); ?>" <?php echo ($current_course_id == $course['course_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['course_code']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="edit-pass">New Password</label>
                            <input type="password" id="edit-pass" name="edit-pass" placeholder="Enter new password">
                        </div>

                        <div class="form-group">
                            <label for="edit-repass">Re-enter New Password</label>
                            <input type="password" id="edit-repass" name="edit-repass" placeholder="Confirm new password">
                        </div>
                        
                        <div class="form-actions" style="justify-content: space-between; margin-top: 10px;">
                            <button type="submit" class="btn-edit-save">Save</button> 
                            <button type="button" class="btn-cancel" style="width: 120px;" onclick="toggleEditView(false)">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="logout.php" class="btn btn-logout">
                    Log out
                </a>
            </div>
            
        </div>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>
    
    <script>
        /**
         * Toggles between the read-only profile view and the edit form.
         * @param {boolean} showEdit - True to show the edit form, false to show the profile display.
         */
        function toggleEditView(showEdit) {
            const display = document.getElementById('profileDisplay');
            const editForm = document.getElementById('profileEditForm');

            if (showEdit) {
                display.classList.add('hidden-edit');
                editForm.classList.remove('hidden-edit');
            } else {
                editForm.classList.add('hidden-edit');
                display.classList.remove('hidden-edit');
                // Optional: Clear password fields upon cancel
                document.getElementById('edit-pass').value = '';
                document.getElementById('edit-repass').value = '';
            }
        }
        
        // Ensure initial state is correct
        document.addEventListener('DOMContentLoaded', () => {
            // Placeholder: Notification initialization can go here if needed.
        });
    </script>
</body>
</html>