<?php
require_once dirname(__FILE__) . '/includes/db_connect.php';
// check_login('Admin'); 

// Function to fetch all RESOLVED CLAIMS
function get_resolved_cases($db) {
    // FIX: Updated query to JOIN courses (co) and select the correct course_code
    $stmt = $db->query("
        SELECT 
            c.claim_id AS id, 
            c.claimer_full_name AS claimant_name, 
            DATE_FORMAT(c.claim_date, '%d-%m-%Y') AS resolved_date,
            i.name AS item_name, 
            i.image_url AS item_image,
            i.last_known_location AS pick_up_location,
            cat.name AS item_category
        FROM claims c
        JOIN items i ON c.item_id = i.item_id
        JOIN categories cat ON i.category_id = cat.category_id
        WHERE c.claim_status = 'Resolved'
        ORDER BY c.claim_date DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$resolved_cases = get_resolved_cases($db);
$resolved_count = count($resolved_cases);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Resolved Cases</title>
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

            <div class="page-header-text">
                <h2>RESOLVED CASES</h2>
                <p>Successfully completed lost & found cases.</p>
            </div>

            <!-- Custom Resolved Count Tag -->
            <div class="resolved-count-tag"><?php echo $resolved_count; ?> Resolved Cases</div>

            <!-- RESOLVED ITEM LIST (PHP LOOP) -->
            <?php if ($resolved_count === 0): ?>
                <p style="text-align: center; margin-top: 20px; color: #666;">No cases have been resolved yet.</p>
            <?php else: ?>
                <?php foreach ($resolved_cases as $item): ?>
                <div class="admin-item-card" style="align-items: flex-start;">
                    <div class="admin-item-details" style="flex-direction: column; gap: 10px;">
                        <div class="item-info" style="align-items: flex-start;">
                            <div class="item-image-box" style="margin-top: 5px;">
                                <img src="<?php echo htmlspecialchars($item['item_image']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                            </div>
                            <div class="item-details" style="margin-top: 5px;">
                                <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                                <p><?php echo htmlspecialchars($item['item_category']); ?></p>
                            </div>
                        </div>
                        
                        <!-- Resolution Details -->
                        <div style="font-size: 0.9em; padding-left: 100px;">
                            <p>Resolved by: <strong><?php echo htmlspecialchars($item['claimant_name']); ?></strong></p>
                            <p>Resolved Date: <?php echo htmlspecialchars($item['resolved_date']); ?></p>
                            <p>Pick-up Location: <?php echo htmlspecialchars($item['pick_up_location']); ?></p>
                        </div>
                    </div>

                    <!-- No action buttons needed here -->
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <script>
        // No specific JavaScript needed for this page as there are no actions or modals.
        function showClaimDetailsModal(id) {
             // Placeholder for modal view if needed later
             alert(`Showing history details for resolved claim ID: ${id}`);
        }
    </script>
</body>
</html>