<?php
require_once 'db.php';

$pdo   = getDB();
$cards = $pdo->query('SELECT * FROM cards ORDER BY level DESC, attack_power DESC')->fetchAll();

// Active type filter
$types = $pdo->query('SELECT DISTINCT attack_type FROM cards ORDER BY attack_type')->fetchAll(PDO::FETCH_COLUMN);
$filter = isset($_GET['type']) && in_array($_GET['type'], $types) ? $_GET['type'] : '';

if ($filter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM cards WHERE attack_type = ? ORDER BY level DESC, attack_power DESC');
    $stmt->execute([$filter]);
    $cards = $stmt->fetchAll();
}

function badgeClass(string $type): string {
    $known = ['Fire','Ice','Lightning','Dark','Earth','Water','Wind','Magic'];
    return in_array($type, $known) ? "badge-{$type}" : 'badge-default';
}

function stars(int $level): string {
    return str_repeat('★', min($level, 6)) . str_repeat('☆', max(0, 6 - $level));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Collection — CardGame</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
    <span class="brand">&#9876; CardGame</span>
    <a href="index.php" class="active">Collection</a>
    <a href="deck.php">My Deck</a>
    <a href="battle.php">Battle</a>
    <a href="trade.php">Trade</a>
</nav>

<div class="page">
    <h1>Card Collection</h1>
    <p class="subtitle"><?= count($cards) ?> card<?= count($cards) !== 1 ? 's' : '' ?> available<?= $filter ? " — filtered by <strong>{$filter}</strong>" : '' ?></p>

    <!-- Type filter -->
    <div class="flex-row mt-1" style="margin-bottom:1.5rem;">
        <a href="index.php" class="btn <?= $filter === '' ? 'btn-secondary' : 'btn-outline' ?>">All</a>
        <?php foreach ($types as $type): ?>
            <a href="?type=<?= urlencode($type) ?>"
               class="btn <?= $filter === $type ? 'btn-secondary' : 'btn-outline' ?>">
                <?= htmlspecialchars($type) ?>
            </a>
        <?php endforeach ?>
    </div>

    <?php if (empty($cards)): ?>
        <div class="alert alert-warning">No cards found for this filter.</div>
    <?php else: ?>
    <div class="card-grid">
        <?php foreach ($cards as $card): ?>
        <div class="game-card">
            <img src="<?= htmlspecialchars($card['image_url']) ?>"
                 alt="<?= htmlspecialchars($card['name']) ?>"
                 loading="lazy">
            <div class="card-info">
                <div class="card-name"><?= htmlspecialchars($card['name']) ?></div>
                <div class="card-stats">
                    <div class="stat">
                        <span class="stat-label">Type</span>
                        <span class="badge <?= badgeClass($card['attack_type']) ?>">
                            <?= htmlspecialchars($card['attack_type']) ?>
                        </span>
                    </div>
                    <div class="stat">
                        <span class="stat-label">Power</span>
                        <span class="stat-value"><?= $card['attack_power'] ?></span>
                    </div>
                    <div class="stat">
                        <span class="stat-label">Level</span>
                        <span class="stat-value"><?= stars((int)$card['level']) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach ?>
    </div>
    <?php endif ?>

    <div class="flex-row mt-3">
        <a href="deck.php" class="btn btn-primary">Build Your Deck &rarr;</a>
    </div>
</div>

<script src="js/game.js"></script>
</body>
</html>
