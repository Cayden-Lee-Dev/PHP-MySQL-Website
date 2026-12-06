<?php
// 1. Initialize database connection and ensure tables exist/are seeded
require_once 'db.php';

// 2. Load the shared header template
include_once 'header.php';

// 3. Fetch all BBQ pits from the database
try {
    $stmt = $pdo->query("SELECT * FROM `bbq_pits` ORDER BY `name` ASC");
    $pits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pits = [];
}
?>

<!-- ── HERO SECTION ── -->
<section class="hero-section">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <h1 class="hero-title">
            Book Your <br>
            <span class="highlight-text">BBQ Pit</span> Today
        </h1>
        <p class="hero-subtitle">
            Come and enjoy a relaxing weekend with your family at one of our various BBQ Pits around Singapore!
        </p>
        <a href="bbqpit.php" class="hero-btn">
            Browse More <span class="btn-arrow">&#9654;</span>
        </a>
    </div>
</section>

<!-- ── REGION FILTER BAR ── -->
<div class="filter-bar">
    <div class="filter-container">
        <span class="filter-label">Available parts of Singapore</span>
        <div class="filter-options">
            <button class="filter-btn active" data-filter="all">Top</button>
            <button class="filter-btn" data-filter="North">North</button>
            <button class="filter-btn" data-filter="South">South</button>
            <button class="filter-btn" data-filter="East">East</button>
            <button class="filter-btn" data-filter="West">West</button>
        </div>
    </div>
</div>

<!-- ── BBQ PITS GRID SECTION ── -->
<section class="pits-section">
    <h2 class="section-title">Available BBQ Pits For Reserve</h2>
    
    <div class="pits-grid" id="pitsGrid">
        <?php if (!empty($pits)): ?>
            <?php foreach ($pits as $pit): 
                $is_default = in_array($pit['name'], ['East Coast Park', 'Jurong Lake Garden', 'Sembawang Park']);
                $display_style = $is_default ? 'block' : 'none';
            ?>
                <div class="pit-card" data-region="<?php echo htmlspecialchars($pit['area']); ?>" data-default="<?php echo $is_default ? 'true' : 'false'; ?>" style="display: <?php echo $display_style; ?>;">
                    <div class="card-img-container">
                        <img src="./Images/<?php echo htmlspecialchars($pit['image']); ?>" 
                             alt="<?php echo htmlspecialchars($pit['name']); ?>" 
                             class="card-img">
                    </div>
                    <div class="card-body">
                        <h3 class="card-title" style="margin-bottom: 0;"><?php echo htmlspecialchars($pit['name']); ?></h3>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results">
                <p>No BBQ pits found. Please check back later!</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
// 4. Load the shared footer template
include_once 'footer.php';
?>
