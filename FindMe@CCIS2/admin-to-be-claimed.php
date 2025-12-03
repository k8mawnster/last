<?php
require_once 'includes/db_connect.php';
// check_login('Admin'); 

// Function to fetch all items that have a VERIFIED claim (ready for pickup)
function get_items_for_pickup($db) {
    // FIX: Updated query to fetch ALL necessary details for modal (claimer details, proof, etc.)
    $stmt = $db->query("
        SELECT 
            c.claim_id AS id, 
            c.claimer_full_name AS claimant_name, 
            c.claimer_email AS claimant_email, /* ADDED: Email for modal */
            c.proof_description, c.proof_photo_url, /* ADDED: Proof details */
            DATE_FORMAT(c.claim_date, '%d-%m-%Y') AS approved_date,
            i.name AS item_name, 
            i.image_url AS item_image,
            i.last_known_location AS pick_up_location,
            cat.name AS item_category,
            co.course_code AS claimant_course /* ADDED: Course code for modal */
        FROM claims c
        JOIN items i ON c.item_id = i.item_id
        JOIN categories cat ON i.category_id = cat.category_id
        JOIN users u ON c.claimed_by_user_id = u.user_id /* Join users */
        LEFT JOIN courses co ON u.course_id = co.course_id /* Join courses */
        WHERE c.claim_status = 'Verified' 
        ORDER BY c.claim_date ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$items_for_pickup = get_items_for_pickup($db);
$pickup_count = count($items_for_pickup);

// REMOVED: $mock_claim_for_js array
// ADDED: Pass the real data to JS
$items_for_pickup_json = json_encode($items_for_pickup);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - To Be Claimed</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            <i class="fas fa-cog"></i>
            <i class="fas fa-user-circle"></i>
            <span>Admin User</span> 
        </div>
    </header>

    <div class="main-content-wrapper">
        <div class="admin-list-container">
            
            <a href="admin-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="page-header-text">
                <h2>TO BE CLAIMED</h2>
                <p>Items ready for pickup by approved claimants</p>
            </div>


            <?php if ($pickup_count === 0): ?>
                <p style="text-align: center; margin-top: 20px; color: #666;">No items are currently ready for pickup.</p>
            <?php else: ?>
                <?php foreach ($items_for_pickup as $item): ?>
                <div class="admin-item-card">
                    <div class="admin-item-details">
                        <div class="item-image-box">
                            <img src="<?php echo htmlspecialchars($item['item_image']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                        </div>
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                            <p><?php echo htmlspecialchars($item['item_category']); ?></p>
                            <p style="margin-top: 8px;">Claimant: <strong><?php echo htmlspecialchars($item['claimant_name']); ?></strong></p>
                            <p>Pick-up Location: <?php echo htmlspecialchars($item['pick_up_location']); ?></p>
                            <p style="font-size: 0.9em; margin-top: 5px;">Approved Date: <?php echo htmlspecialchars($item['approved_date']); ?></p>
                        </div>
                    </div>

                    <div class="admin-actions">
                        <span class="status-tag tag-ready-for-pickup" style="min-width: 130px; margin-bottom: 5px;">Ready for Pick-up</span>
                        
                        <button class="btn-view-details" onclick="showClaimDetailsModal(<?php echo $item['id']; ?>)">View Details</button>
                        <button class="btn-mark-resolved" onclick="showResolveConfirmation(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>', '<?php echo htmlspecialchars($item['claimant_name']); ?>')"><i class="fas fa-check-circle"></i> Mark as Resolved</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <div id="claimDetailsModal" class="modal-backdrop">
        <div class="modal-content modal-details">
            <div class="details-header">
                <h3>Claim Details</h3>
                <i class="fas fa-times" style="cursor: pointer;" onclick="closeModal('claimDetailsModal')"></i>
            </div>
            <div id="claim-details-body">
                <p>Loading pick-up details...</p>
            </div>
        </div>
    </div>
    
    <div id="resolveConfirmationModal" class="modal-backdrop modal-confirmation">
        <div class="modal-content" style="max-width: 450px;">
            <i class="fas fa-times" style="position: absolute; top: 15px; right: 15px; cursor: pointer;" onclick="closeModal('resolveConfirmationModal')"></i>
            <h3>Confirmation</h3>
            <p id="resolve-confirm-text">Are you sure you want to mark "Item Name" as resolved?</p>
            <p style="font-size: 0.9em; margin-bottom: 25px;">This indicates that Claimant Name has successfully picked up the item.</p>
            <div class="modal-actions" style="justify-content: center;">
                <button class="btn-mark-resolved" onclick="processResolve()">Mark as Resolved</button> 
                <button class="btn-modal-exit" onclick="closeModal('resolveConfirmationModal')">Cancel</button>
            </div>
            <input type="hidden" id="resolve-claim-id">
        </div>
    </div>
    
    <script>
        // Data populated by PHP for quick access
        const itemsForPickupData = <?php echo $items_for_pickup_json; ?>;

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Helper function to find data by claim ID
        function getClaimDetailsById(id) {
             return itemsForPickupData.find(item => item.id === id);
        }

        // --- Resolve Modal (AJAX implementation) ---
        
        function showResolveConfirmation(id, item_name, claimant_name) {
            document.getElementById('resolve-claim-id').value = id;
            document.getElementById('resolve-confirm-text').innerHTML = `Are you sure you want to mark "<strong>${item_name}</strong>" as resolved?`;
            document.getElementById('resolveConfirmationModal').style.display = 'flex';
        }

        async function processResolve() {
            let claimId = document.getElementById('resolve-claim-id').value;

            closeModal('resolveConfirmationModal');
            
            try {
                // Fetch call to dedicated claim API endpoint
                const response = await fetch('api/claim_action.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        id: claimId,
                        action: 'resolve'
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    alert(`Claim ${claimId} successfully marked as resolved.`);
                    window.location.reload(); 
                } else {
                    alert(`Error resolving claim: ${result.message}`);
                }
                
            } catch (error) {
                alert(`Network error during resolution: ${error.message}`);
                window.location.reload(); 
            }
        }

        // --- Claim Details Modal (Uses real data for View Details) ---

        function showClaimDetailsModal(id) {
            const claim = getClaimDetailsById(id);
            const body = document.getElementById('claim-details-body');
            
            if (!claim) {
                body.innerHTML = '<p>Claim details not found.</p>';
                document.getElementById('claimDetailsModal').style.display = 'flex';
                return;
            }

            // Fallback for Pick-up Date/Time if not stored in DB (as only status is stored in claims table)
            // Assuming pick-up is set to the same day the claim was approved for this mock detail:
            const pickupDate = claim.approved_date;
            const pickupTime = "9:00 am - 10:00 am"; 
            
            // Populate the modal content with dynamic data
            body.innerHTML = `
                <div class="details-image" style="height: auto;">
                    <img src="${claim.item_image}" alt="${claim.item_name}" style="max-height: 250px;">
                </div>
                <div class="details-content" style="padding-top: 15px;">
                    <h4 style="font-size: 1.3em;">${claim.item_name}</h4>
                    <div class="detail-row"><i class="fas fa-folder"></i><span>Category: ${claim.item_category}</span></div>
                    
                    <h4 style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">Claimant Information</h4>
                    <div class="detail-row">Name: <strong>${claim.claimant_name}</strong></div>
                    <div class="detail-row">E-mail: ${claim.claimant_email}</div>
                    <div class="detail-row">Course: ${claim.claimant_course}</div>
                    
                    <h4 style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">Proof of Ownership</h4>
                    <p>${claim.proof_description || 'No proof description provided.'}</p>
                    <a href="${claim.proof_photo_url || '#'} " target="_blank" style="color: var(--color-blue-dark); text-decoration: underline; font-size: 0.9em; display: ${claim.proof_photo_url ? 'block' : 'none'};">View Proof Photo</a>


                    <h4 style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">Pick-up Information (Set by Admin)</h4>
                    <div class="detail-row">Location: Lost and Found Office, CCIS</div>
                    <div class="detail-row">Date: ${pickupDate}</div>
                    <div class="detail-row">Time: ${pickupTime}</div>
                    <div class="detail-row">Requirements: School ID</div>

                    <span class="status-tag tag-ready-for-pickup" style="margin-top: 15px;">Ready for Pick-up</span>
                </div>
            `;
            document.getElementById('claimDetailsModal').style.display = 'flex';
        }
    </script>
</body>
</html>