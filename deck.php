<?php
session_start();
require_once 'db.php';

const DECK_SIZE = 5;

// ── Handle form submission ───────────────────────────────────────────────────
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = $_POST['selected_ids'] ?? '';
    $ids = array_filter(array_map('intval', explode(',', $raw)));
    $ids = array_values(array_unique($ids));

    if (count($ids) !== DECK_SIZE) {
        $message     = 'Please select exactly ' . DECK_SIZE . ' cards.';
        $messageType = 'warning';
    } else {
        // Validate all IDs exist in DB
        $pdo         = getDB();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt        = $pdo->prepare("SELECT id FROM cards WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
        $validIds    = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($validIds) !== DECK_SIZE) {
            $message     = 'Some selected cards are invalid. Please try again.';
            $messageType = 'warning';
        } else {
            $_SESSION['deck'] = $ids;
            header('Location: battle.php');
            exit;
        }
    }
}

// ── Load all cards ───────────────────────────────────────────────────────────
$pdo   = getDB();
$cards = $pdo->query('SELECT * FROM cards ORDER BY level DESC, attack_power DESC')->fetchAll();

// Restore previous selection from session
$currentDeck = $_SESSION['deck'] ?? [];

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
    <title>Build Deck — CardGame</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
    <span class="brand">&#9876; CardGame</span>
    <a href="index.php">Collection</a>
    <a href="deck.php" class="active">My Deck</a>
    <a href="battle.php">Battle</a>
    <a href="trade.php">Trade</a>
</nav>

<div class="page">
    <h1>Build Your Deck</h1>
    <p class="subtitle">Choose exactly <?= DECK_SIZE ?> cards to form your battle deck.</p>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif ?>

    <!-- Deck status bar -->
    <div class="deck-bar">
        <div class="deck-count">Selected: <span id="deck-count">0</span> / <?= DECK_SIZE ?></div>
        <div class="hint" id="deck-warning">Select exactly <?= DECK_SIZE ?> cards to build your deck.</div>
        <button type="button" id="clear-btn" class="btn btn-outline" onclick="clearDeck()">Clear</button>
    </div>

    <!-- Hidden form submitted by JS -->
    <form method="post" id="deck-form">
        <input type="hidden" name="selected_ids" id="selected-ids"
               value="<?= htmlspecialchars(implode(',', $currentDeck)) ?>">
        <div style="text-align:right; margin-bottom:1rem;">
            <button type="submit" id="submit-deck" class="btn btn-primary" disabled>
                Confirm Deck &amp; Go to Battle &rarr;
            </button>
        </div>
    </form>

    <!-- Card grid -->
    <div class="card-grid">
        <?php foreach ($cards as $card): ?>
        <div class="game-card selectable"
             data-id="<?= (int)$card['id'] ?>"
             title="Click to select / deselect">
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
</div>

<script src="js/game.js"></script>
<script>
function clearDeck() {
    document.getElementById('selected-ids').value = '';
    document.querySelectorAll('.game-card.selected').forEach(c => c.classList.remove('selected'));
    // Re-run sync by dispatching a custom event the module can listen to,
    // or just reload the selection state directly:
    document.getElementById('deck-count').textContent = '0';
    document.getElementById('submit-deck').disabled = true;
    const w = document.getElementById('deck-warning');
    if (w) { w.textContent = 'Select exactly <?= DECK_SIZE ?> cards to build your deck.'; w.style.color = ''; }
}
</script>
</body>
</html>
