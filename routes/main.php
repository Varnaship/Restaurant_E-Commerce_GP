<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover fresh, flavorful food made with care at Food Chain Varnaship.">
    <link rel="stylesheet" href="../resources/css/header.css">
    <link rel="stylesheet" href="../resources/css/main.css">
    <link rel="stylesheet" href="../resources/css/footer.css">
    <title>Food Chain Varnaship</title>
</head>
<body>
    <?php include 'header.html'; ?>

    <main>
        <section class="main-section">
            <div class="main-section-content">
                <p class="main-section-quote">Good food, good mood!</p>
                <h1 id="main-section-title">Enjoy the christmas holidays with us!</h1>
                <p class="main-section-description">
                    Fresh ingredients, comforting favorites, delicious meals available for dine-in, takeout, and delivery!
                </p>
                <a class="main-section-button" href="menu.php">Explore our menu</a>
            </div>
        </section>

        <section class="flavor-section" aria-labelledby="flavor-title">
            <div class="flavor-copy">
                <p class="section-quote">Made with care</p>
                <h2 id="flavor-title">Fresh from our kitchen to your table.</h2>
                <p>
                    At Food Chain Varnaship, every meal starts with ingredients we love
                    and a passion for bringing people together. From the first bite to
                    the last, we make room for bold flavors and feel-good moments.
                </p>
                <a class="text-link" href="menu.php">Find your new favorite <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="flavor-image-wrap">
                <img
                    class="flavor-image"
                    src="../resources/images/restaurant-logo.jpg"
                    alt="Food Chain Varnaship restaurant logo"
                    loading="lazy"
                >
            </div>
        </section>
    </main>

    <?php include 'footer.html'; ?>
</body>
</html>