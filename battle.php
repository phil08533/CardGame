<?php
session_start();
require_once 'db.php';

const DECK_SIZE = 5;

// ── Redirect if no deck saved ────────────────────────────────────────────────
if (empty($_SESSION['deck']) || count($_SESSION['deck']) !== DECK_SIZE) {
    header('Location: deck.php');
    exit;
}

$pdo = getDB();

// ── Load player deck ─────────────────────────────────────────────────────────
$playerIds    = $_SESSION['deck'];
$placeholders = implode(',', array_fill(0, DECK_SIZE, '?'));
$stmt         = $pdo->prepare("SELECT * FROM cards WHERE id IN ({$placeholders})");
$stmt->execute($playerIds);
$playerDeck   = $stmt->fetchAll();

// ── Build opponent deck (random cards, different from player's) ──────────────
$oppStmt    = $pdo->prepare(
    "SELECT * FROM cards WHERE id NOT IN ({$placeholders}) ORDER BY RAND() LIMIT " . DECK_SIZE
);
$oppStmt->execute($playerIds);
$opponentDeck = $oppStmt->fetchAll();

// Fall back: if not enough other cards, sample from all cards
if (count($opponentDeck) < DECK_SIZE) {
    $allStmt      = $pdo->query('SELECT * FROM cards ORDER BY RAND() LIMIT ' . DECK_SIZE);
    $opponentDeck = $allStmt->fetchAll();
}

// ── Calculate totals ─────────────────────────────────────────────────────────
$playerTotal   = array_sum(array_column($playerDeck,   'attack_power'));
$opponentTotal = array_sum(array_column($opponentDeck, 'attack_power'));

if ($playerTotal > $opponentTotal) {
    $result      = 'win';
    $resultText  = 'Victory! Your deck overpowered the opponent!';
    $resultClass = 'result-win';
} elseif ($playerTotal < $opponentTotal) {
    $result      = 'lose';
    $resultText  = 'Defeat! The opponent was stronger this time.';
    $resultClass = 'result-lose';
} else {
    $result      = 'draw';
    $resultText  = "It's a Draw! Perfectly matched power!";
    $resultClass = 'result-draw';
}

// Store battle result for trade page
$_SESSION['last_battle']   = $result;
$_SESSION['opponent_deck'] = array_column($opponentDeck, 'id');

function badgeClass(string $type): string {
    $known = ['Fire','Ice','Lightning','Dark','Earth','Water','Wind','Magic'];
    return in_array($type, $known) ? "badge-{$type}" : 'badge-default';
}

function stars(int $level): string {
    return str_repeat('★', min($level, 6)) . str_repeat('☆', max(0, 6 - $level));
}

function renderDeck(array $deck): void {
    foreach ($deck as $card): ?>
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
    <?php endforeach;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Battle — CardGame</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .deck-col h2 { text-align:center; font-size:1rem; color:var(--muted); margin-bottom:.8rem; }
        .deck-col .card-grid { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); }
    </style>
</head>
<body>
<nav>
    <span class="brand">&#9876; CardGame</span>
    <a href="index.php">Collection</a>
    <a href="deck.php">My Deck</a>
    <a href="battle.php" class="active">Battle</a>
    <a href="trade.php">Trade</a>
</nav>

<div class="page">
    <h1>Battle Arena</h1>
    <p class="subtitle">Your deck vs. a randomly assembled opponent.</p>

    <!-- Battle result banner -->
    <div class="battle-result <?= $resultClass ?>">
        <?= htmlspecialchars($resultText) ?>
        <div class="power-bar">
            Your power: <strong><?= $playerTotal ?></strong>
            &nbsp;vs&nbsp;
            Opponent power: <strong><?= $opponentTotal ?></strong>
        </div>
    </div>

    <!-- Arena -->
    <div class="battle-arena mt-3">

        <!-- Player deck -->
        <div class="deck-col">
            <h2>&#128100; Your Deck</h2>
            <div class="card-grid">
                <?php renderDeck($playerDeck); ?>
            </div>
            <div class="text-center mt-2" style="font-weight:700; color:var(--accent2);">
                Total Power: <?= $playerTotal ?>
            </div>
        </div>

        <div class="vs-badge">VS</div>

        <!-- Opponent deck -->
        <div class="deck-col">
            <h2>&#129302; Opponent</h2>
            <div class="card-grid">
                <?php renderDeck($opponentDeck); ?>
            </div>
            <div class="text-center mt-2" style="font-weight:700; color:var(--accent);">
                Total Power: <?= $opponentTotal ?>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex-row mt-3">
        <a href="battle.php" class="btn btn-primary">&#9654; Battle Again</a>
        <a href="trade.php"  class="btn btn-secondary">&#8646; Trade a Card</a>
        <a href="deck.php"   class="btn btn-outline">&#9998; Change Deck</a>
    </div>
</div>

<script src="js/game.js"></script>
</body>
</html>
