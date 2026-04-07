<?php
session_start();
require_once 'db.php';

const DECK_SIZE = 5;

// ── Redirect if no deck ──────────────────────────────────────────────────────
if (empty($_SESSION['deck']) || count($_SESSION['deck']) !== DECK_SIZE) {
    header('Location: deck.php');
    exit;
}

$pdo    = getDB();
$message     = '';
$messageType = '';
$tradeDone   = false;

// ── Handle trade form submission ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $giveId    = (int)($_POST['give_id']    ?? 0);
    $receiveId = (int)($_POST['receive_id'] ?? 0);

    // Basic validation
    $allIds = $pdo->query('SELECT id FROM cards')->fetchAll(PDO::FETCH_COLUMN);

    if (!$giveId || !$receiveId) {
        $message     = 'Please select both cards to trade.';
        $messageType = 'warning';
    } elseif ($giveId === $receiveId) {
        $message     = 'You cannot trade a card for itself.';
        $messageType = 'warning';
    } elseif (!in_array($giveId, $_SESSION['deck'])) {
        $message     = 'The card you are giving must be in your deck.';
        $messageType = 'warning';
    } elseif (!in_array($receiveId, $allIds)) {
        $message     = 'The card you want to receive is invalid.';
        $messageType = 'warning';
    } else {
        // Perform the swap in the session deck
        $deck = $_SESSION['deck'];
        $pos  = array_search($giveId, $deck);
        if ($pos !== false) {
            $deck[$pos] = $receiveId;
        }
        $_SESSION['deck'] = array_values($deck);

        $giveStmt    = $pdo->prepare('SELECT name FROM cards WHERE id = ?');
        $receiveStmt = $pdo->prepare('SELECT name FROM cards WHERE id = ?');
        $giveStmt->execute([$giveId]);
        $receiveStmt->execute([$receiveId]);
        $giveName    = $giveStmt->fetchColumn();
        $receiveName = $receiveStmt->fetchColumn();

        $message     = "Trade complete! You swapped \"{$giveName}\" for \"{$receiveName}\".";
        $messageType = 'success';
        $tradeDone   = true;
    }
}

// ── Load decks ───────────────────────────────────────────────────────────────
$playerIds    = $_SESSION['deck'];
$placeholders = implode(',', array_fill(0, count($playerIds), '?'));

$stmt      = $pdo->prepare("SELECT * FROM cards WHERE id IN ({$placeholders})");
$stmt->execute($playerIds);
$playerDeck = $stmt->fetchAll();

// Cards NOT in player's deck (available to receive)
$avail = $pdo->prepare(
    "SELECT * FROM cards WHERE id NOT IN ({$placeholders}) ORDER BY level DESC, attack_power DESC"
);
$avail->execute($playerIds);
$availableCards = $avail->fetchAll();

function badgeClass(string $type): string {
    $known = ['Fire','Ice','Lightning','Dark','Earth','Water','Wind','Magic'];
    return in_array($type, $known) ? "badge-{$type}" : 'badge-default';
}

function stars(int $level): string {
    return str_repeat('★', min($level, 6)) . str_repeat('☆', max(0, 6 - $level));
}

function renderMiniDeck(array $deck): void {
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
    <title>Trade — CardGame</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
    <span class="brand">&#9876; CardGame</span>
    <a href="index.php">Collection</a>
    <a href="deck.php">My Deck</a>
    <a href="battle.php">Battle</a>
    <a href="trade.php" class="active">Trade</a>
</nav>

<div class="page">
    <h1>Card Trade</h1>
    <p class="subtitle">Swap one card from your deck with a card outside your deck.</p>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif ?>

    <!-- Current deck preview -->
    <div class="panel">
        <h2>Your Current Deck</h2>
        <div class="card-grid" style="grid-template-columns:repeat(auto-fill,minmax(140px,1fr));">
            <?php renderMiniDeck($playerDeck); ?>
        </div>
    </div>

    <!-- Trade form -->
    <?php if (!empty($availableCards)): ?>
    <div class="panel">
        <h2>Make a Trade</h2>
        <form method="post" id="trade-form">
            <div class="trade-layout">
                <!-- Give -->
                <div>
                    <label for="give_id" style="font-weight:600;">Card to Give Up</label>
                    <select name="give_id" id="give_id" class="select-control"
                            onchange="previewGive(this.value)">
                        <option value="">— Select from your deck —</option>
                        <?php foreach ($playerDeck as $card): ?>
                        <option value="<?= $card['id'] ?>"
                            <?= (isset($_POST['give_id']) && (int)$_POST['give_id'] === (int)$card['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($card['name']) ?>
                            (Pwr: <?= $card['attack_power'] ?>)
                        </option>
                        <?php endforeach ?>
                    </select>
                    <div id="give-preview" style="margin-top:.8rem;"></div>
                </div>

                <div class="trade-arrow">&#8646;</div>

                <!-- Receive -->
                <div>
                    <label for="receive_id" style="font-weight:600;">Card to Receive</label>
                    <select name="receive_id" id="receive_id" class="select-control"
                            onchange="previewReceive(this.value)">
                        <option value="">— Select a card —</option>
                        <?php foreach ($availableCards as $card): ?>
                        <option value="<?= $card['id'] ?>"
                            <?= (isset($_POST['receive_id']) && (int)$_POST['receive_id'] === (int)$card['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($card['name']) ?>
                            (Pwr: <?= $card['attack_power'] ?>, Lvl: <?= $card['level'] ?>)
                        </option>
                        <?php endforeach ?>
                    </select>
                    <div id="receive-preview" style="margin-top:.8rem;"></div>
                </div>
            </div>

            <div class="flex-row mt-3">
                <button type="submit" class="btn btn-secondary">&#8646; Execute Trade</button>
                <a href="battle.php" class="btn btn-outline">Back to Battle</a>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div class="alert alert-info">
        No other cards available to trade. All cards are in your deck!
    </div>
    <?php endif ?>

    <?php if ($tradeDone): ?>
    <div class="flex-row mt-2">
        <a href="battle.php" class="btn btn-primary">&#9654; Go to Battle</a>
        <a href="deck.php"   class="btn btn-outline">&#9998; Rebuild Deck</a>
    </div>
    <?php endif ?>
</div>

<script src="js/game.js"></script>
<script>
// Card data injected from PHP for JS previews
const cardMap = <?= json_encode(
    array_combine(
        array_column(array_merge($playerDeck, $availableCards), 'id'),
        array_merge($playerDeck, $availableCards)
    )
, JSON_HEX_TAG) ?>;

function renderCard(card) {
    if (!card) return '';
    const badges = ['Fire','Ice','Lightning','Dark','Earth','Water','Wind','Magic'];
    const badge  = badges.includes(card.attack_type) ? `badge-${card.attack_type}` : 'badge-default';
    const stars  = '★'.repeat(Math.min(card.level,6)) + '☆'.repeat(Math.max(0,6-card.level));
    return `<div class="game-card" style="max-width:160px;">
        <img src="${card.image_url}" alt="${card.name}" loading="lazy">
        <div class="card-info">
            <div class="card-name">${card.name}</div>
            <div class="card-stats">
                <div class="stat"><span class="stat-label">Type</span>
                    <span class="badge ${badge}">${card.attack_type}</span></div>
                <div class="stat"><span class="stat-label">Power</span>
                    <span class="stat-value">${card.attack_power}</span></div>
                <div class="stat"><span class="stat-label">Level</span>
                    <span class="stat-value">${stars}</span></div>
            </div>
        </div>
    </div>`;
}

function previewGive(id) {
    document.getElementById('give-preview').innerHTML = renderCard(cardMap[id]);
}
function previewReceive(id) {
    document.getElementById('receive-preview').innerHTML = renderCard(cardMap[id]);
}

// Restore previews on page load if values already selected
window.addEventListener('DOMContentLoaded', () => {
    const g = document.getElementById('give_id');
    const r = document.getElementById('receive_id');
    if (g && g.value)    previewGive(g.value);
    if (r && r.value)    previewReceive(r.value);
});
</script>
</body>
</html>
