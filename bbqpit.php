<?php
/* ==========================================================================
   EGL204 / EGL205 Web Development Project
   BBQ Pits Catalog Page (bbqpit.php)
   ========================================================================== */

require_once 'db.php';

// 1. Setup Pagination and Search parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 9; // Display 9 BBQ pits per page
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    if (!empty($search)) {
        // Count total matching pits for search
        $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM `bbq_pits` WHERE `name` LIKE :search");
        $totalStmt->execute(['search' => '%' . $search . '%']);
        $totalPits = $totalStmt->fetchColumn();
        $totalPages = ceil($totalPits / $limit);

        // Fetch matching pits with pagination LIMIT
        $stmt = $pdo->prepare("SELECT * FROM `bbq_pits` WHERE `name` LIKE :search ORDER BY `id` ASC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $pits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Count all pits
        $totalStmt = $pdo->query("SELECT COUNT(*) FROM `bbq_pits`");
        $totalPits = $totalStmt->fetchColumn();
        $totalPages = ceil($totalPits / $limit);

        // Fetch paginated pits
        $stmt = $pdo->prepare("SELECT * FROM `bbq_pits` ORDER BY `id` ASC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $pits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $pits = [];
    $totalPages = 1;
}

// 2. Handle AJAX request for dynamic search and pagination
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    header('Content-Type: application/json');
    
    // Build Pits Cards HTML
    ob_start();
    if (!empty($pits)):
        foreach ($pits as $pit): ?>
            <div class="pit-card" data-region="<?php echo htmlspecialchars($pit['area']); ?>">
                <div class="card-img-container">
                    <img src="./Images/<?php echo htmlspecialchars($pit['image']); ?>" 
                         alt="<?php echo htmlspecialchars($pit['name']); ?>" 
                         class="card-img">
                </div>
                <div class="card-body">
                    <h3 class="card-title"><?php echo htmlspecialchars($pit['name']); ?></h3>
                    <a href="bbqpit_info.php?id=<?php echo $pit['id']; ?>" class="reserve-btn">Reserve Now</a>
                </div>
            </div>
        <?php endforeach;
    else: ?>
        <div class="no-results" style="width: 100%; grid-column: span 3; text-align: center; margin-top: 30px; padding: 40px 0;">
            <p style="font-size: 1.25rem; color: #888;">No BBQ pits match your search query.</p>
        </div>
    <?php endif;
    $html = ob_get_clean();

    // Build Pagination HTML
    ob_start();
    if ($totalPages > 1): ?>
        <div class="pagination-container" style="display: flex; justify-content: center; align-items: center; gap: 15px; margin: 50px auto 20px;">
            <?php if ($page > 1): ?>
                <a href="bbqpit.php?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="reserve-btn pagination-link" data-page="<?php echo $page - 1; ?>" style="padding: 10px 25px; text-decoration: none; width: auto; font-size: 1rem; text-align: center; border-radius: 50px; font-weight: 700; background-color: #B35924; color: #fff; transition: all 0.3s ease;">&#9668; Previous</a>
            <?php endif; ?>
            
            <span class="pagination-info" style="font-weight: 700; color: #ffffff; font-size: 1.1rem; padding: 0 10px;">
                Page <?php echo $page; ?> of <?php echo $totalPages; ?>
            </span>
            
            <?php if ($page < $totalPages): ?>
                <a href="bbqpit.php?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="reserve-btn pagination-link" data-page="<?php echo $page + 1; ?>" style="padding: 10px 25px; text-decoration: none; width: auto; font-size: 1rem; text-align: center; border-radius: 50px; font-weight: 700; background-color: #B35924; color: #fff; transition: all 0.3s ease;">Next &#9658;</a>
            <?php endif; ?>
        </div>
    <?php endif;
    $pagination = ob_get_clean();

    echo json_encode([
        'html' => $html,
        'pagination' => $pagination
    ]);
    exit();
}

include_once 'header.php';
?>

<!-- BBQ Pits Catalog Container -->
<div class="product-listing-section">
    <div class="product-header">
        <h1 class="listing-title">Available BBQ Pits</h1>
        
        <!-- Live Search Bar -->
        <form method="GET" action="bbqpit.php" class="search-wrapper" style="margin: 0; width: 100%; max-width: 450px;">
            <svg viewBox="0 0 24 24" class="search-icon" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input type="text" name="search" id="searchPits" placeholder="Search for BBQ Pits..." class="search-input" autocomplete="off" value="<?php echo htmlspecialchars($search); ?>">
        </form>
    </div>

    <!-- BBQ Pits Display Grid -->
    <div class="pits-grid" id="listingGrid">
        <?php if (!empty($pits)): ?>
            <?php foreach ($pits as $pit): ?>
                <div class="pit-card" data-region="<?php echo htmlspecialchars($pit['area']); ?>">
                    <div class="card-img-container">
                        <img src="./Images/<?php echo htmlspecialchars($pit['image']); ?>" 
                             alt="<?php echo htmlspecialchars($pit['name']); ?>" 
                             class="card-img">
                    </div>
                    <div class="card-body">
                        <h3 class="card-title"><?php echo htmlspecialchars($pit['name']); ?></h3>
                        <a href="bbqpit_info.php?id=<?php echo $pit['id']; ?>" class="reserve-btn">Reserve Now</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results" style="width: 100%; grid-column: span 3; text-align: center; margin-top: 30px; padding: 40px 0;">
                <p style="font-size: 1.25rem; color: #888;">No BBQ pits match your search query.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Controls -->
    <div class="pagination-wrapper">
        <?php if ($totalPages > 1): ?>
            <div class="pagination-container" style="display: flex; justify-content: center; align-items: center; gap: 15px; margin: 50px auto 20px;">
                <?php if ($page > 1): ?>
                    <a href="bbqpit.php?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="reserve-btn pagination-link" data-page="<?php echo $page - 1; ?>" style="padding: 10px 25px; text-decoration: none; width: auto; font-size: 1rem; text-align: center; border-radius: 50px; font-weight: 700; background-color: #B35924; color: #fff; transition: all 0.3s ease;">&#9668; Previous</a>
                <?php endif; ?>
                
                <span class="pagination-info" style="font-weight: 700; color: #ffffff; font-size: 1.1rem; padding: 0 10px;">
                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                </span>
                
                <?php if ($page < $totalPages): ?>
                    <a href="bbqpit.php?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="reserve-btn pagination-link" data-page="<?php echo $page + 1; ?>" style="padding: 10px 25px; text-decoration: none; width: auto; font-size: 1rem; text-align: center; border-radius: 50px; font-weight: 700; background-color: #B35924; color: #fff; transition: all 0.3s ease;">Next &#9658;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- AJAX Search & Pagination script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        var searchInput = $('#searchPits');

        // Function to perform AJAX search and pagination
        function fetchPits(page, searchQuery) {
            $('#listingGrid').fadeTo(180, 0.3, function() {
                $.ajax({
                    url: 'bbqpit.php',
                    method: 'GET',
                    data: {
                        ajax: 1,
                        page: page,
                        search: searchQuery
                    },
                    dataType: 'json',
                    success: function(response) {
                        $('#listingGrid').html(response.html).fadeTo(200, 1.0);
                        $('.pagination-wrapper').html(response.pagination);
                        
                        // Update URL state without page reload
                        var newUrl = 'bbqpit.php?page=' + page;
                        if (searchQuery) {
                            newUrl += '&search=' + encodeURIComponent(searchQuery);
                        }
                        window.history.pushState({ path: newUrl }, '', newUrl);
                    },
                    error: function() {
                        $('#listingGrid').fadeTo(100, 1.0);
                    }
                });
            });
        }

        // Live input listener for search
        var searchTimeout = null;
        searchInput.on('input', function() {
            clearTimeout(searchTimeout);
            var query = $(this).val();
            searchTimeout = setTimeout(function() {
                fetchPits(1, query);
            }, 300);
        });

        // Pagination button click listener
        $(document).on('click', '.pagination-link', function(e) {
            e.preventDefault();
            var pageNum = $(this).attr('data-page');
            var query = searchInput.val();
            fetchPits(pageNum, query);
        });
    });
</script>

<?php
include_once 'footer.php';
?>
