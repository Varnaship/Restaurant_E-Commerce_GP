<?php
$selectionType = isset($_GET['deal']) ? 'deal' : 'item';
$selection = $_GET[$selectionType] ?? '';
$isValidSelection = is_string($selection)
    && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $selection) === 1;

if (!$isValidSelection) {
    http_response_code(404);
    $itemName = 'Item not found';
} else {
    $itemName = ucwords(str_replace('-', ' ', $selection));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../resources/css/header.css">
    <link rel="stylesheet" href="../resources/css/menu.css">
    <link rel="stylesheet" href="../resources/css/footer.css">
    <title><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?> | Food Chain Varnaship</title>
</head>
<body>
    <?php include 'header.html'; ?>

    <main class="item-main">
        <section class="item-detail-card" aria-labelledby="item-title">
            <div class="item-detail-image">
                <img src="../resources/images/restaurant-logo.jpg" alt="Food Chain Varnaship logo">
            </div>
            <div class="item-detail-copy">
                <p class="menu-eyebrow"><?= $selectionType === 'deal' ? 'Weekly deal' : 'From our menu' ?></p>
                <h1 id="item-title"><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($isValidSelection): ?>
                    <p>Product details and food photography will be connected to the menu database soon.</p>
                <?php else: ?>
                    <p>We couldn't find that item. Please choose something from our menu.</p>
                <?php endif; ?>
                <a class="item-back-link" href="menu.php">Back to the menu</a>
            </div>
        </section>
    </main>

    <?php include 'footer.html'; ?>
</body>
</html>
