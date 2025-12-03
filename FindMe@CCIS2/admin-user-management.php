<?php
require_once dirname(__FILE__) . '/includes/db_connect.php';
// check_login('Admin'); 

// Function to fetch all NON-ADMIN USERS (STUDENTS)
function get_all_users($db) {
    // FIX: Rewritten query to explicitly select all required and existing columns.
    $stmt = $db->query("
        SELECT 
            u.user_id AS id, 
            u.full_name, 
            co.course_code AS course_code, /* FIX: Selecting readable course code */
            u.student_id
        FROM users u
        LEFT JOIN courses co ON u.course_id = co.course_id 
        WHERE u.user_role = 'Student'
        ORDER BY u.full_name ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$system_users = get_all_users($db);
$user_count = count($system_users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Management</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <!-- CUSTOM HEADER -->
    <header class="navbar">
        <div class="logo-area">
            <img src="img/logo.png" alt="FindMe@CCIS Logo" class="logo-image">
            <div class="logo-text">
                <h1>FindMe@CCIS</h1>
                <h3>Lost and Found Management System</h3>
            </div>
        </div>
        <div class="user-area">
            <i class="fas fa-cog"></i>
            <i class="fas fa-user-circle"></i>
            <span>Admin User</span> 
        </div>
    </header>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="main-content-wrapper">
        <div class="admin-list-container">
            
            <a href="admin-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="page-header-text" style="margin-bottom: 10px;">
                <h2>USER MANAGEMENT</h2>
                <p>Manage system users.</p>
            </div>
            
            <!-- Search Bar and User Count -->
            <div class="user-management-controls" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <div class="user-count-tag"><?php echo $user_count; ?> Total Users</div>
                <div class="search-box" style="position: relative;">
                    <input type="text" placeholder="Search User" style="padding: 8px 15px; border-radius: 20px; border: 1px solid #ccc; width: 250px;">
                    <i class="fas fa-search" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #666;"></i>
                </div>
            </div>


            <!-- USER LIST (PHP LOOP) -->
            <?php if ($user_count === 0): ?>
                <p style="text-align: center; margin-top: 20px; color: #666;">No users found.</p>
            <?php else: ?>
                <?php foreach ($system_users as $user): ?>
                <div class="user-card">
                    <div class="user-info">
                        <div class="user-icon-box">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="user-details-text">
                            <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                            <!-- NOTE: Check if course code exists (NULLable foreign key) -->
                            <p>Course: <?php echo htmlspecialchars($user['course_code'] ?? 'N/A'); ?></p> 
                            <p>Student ID: <strong><?php echo htmlspecialchars($user['student_id']); ?></strong></p>
                        </div>
                    </div>
                    
                    <div class="user-actions">
                        <!-- Delete Button -->
                        <button class="btn-delete-user" onclick="showDeleteConfirmation(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <!-- MODALS AND JS -->

    <!-- 1. DELETE CONFIRMATION MODAL -->
    <div id="deleteConfirmationModal" class="modal-backdrop modal-confirmation">
        <div class="modal-content" style="max-width: 350px;">
            <i class="fas fa-times" style="position: absolute; top: 15px; right: 15px; cursor: pointer;" onclick="closeModal('deleteConfirmationModal')"></i>
            <h3>Confirmation</h3>
            <p id="delete-confirm-text">Are you sure you want to delete this user?</p>
            <div class="modal-actions" style="justify-content: center;">
                <button class="btn-delete-final" onclick="processDelete()">Remove</button>
                <button class="btn-modal-exit" onclick="closeModal('deleteConfirmationModal')">Cancel</button>
            </div>
            <input type="hidden" id="delete-user-id">
        </div>
    </div>

    <script>
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function showDeleteConfirmation(id, name) {
            document.getElementById('delete-user-id').value = id;
            document.getElementById('delete-confirm-text').innerHTML = `Are you sure you want to delete this user? (${name})`;
            document.getElementById('deleteConfirmationModal').style.display = 'flex';
        }

        async function processDelete() {
            let userId = document.getElementById('delete-user-id').value;

            closeModal('deleteConfirmationModal');
            
            try {
                // Fetch call to dedicated user API endpoint
                const response = await fetch('api/user_action.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        id: userId,
                        action: 'delete'
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    alert(`User ID ${userId} deleted.`);
                    window.location.reload(); 
                } else {
                    alert(`Error deleting user: ${result.message}`);
                    window.location.reload(); 
                }
                
            } catch (error) {
                alert(`Network error during deletion: ${error.message}`);
                window.location.reload(); 
            }
        }
    </script>
</body>
</html>