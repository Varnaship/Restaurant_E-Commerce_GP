<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore pizzas, salads, burgers, sides, desserts, and drinks at Food Chain Varnaship.">
    <link rel="stylesheet" href="../resources/css/header.css">
    <link rel="stylesheet" href="../resources/css/menu.css">
    <link rel="stylesheet" href="../resources/css/footer.css">
    <title>Our Menu | Food Chain Varnaship</title>
</head>
<body>
    <?php include 'header.html'; ?>
    <main class="menu-main">
        <nav class="category-nav" aria-label="Menu categories">
            <a href="#pizzas">Pizzas</a>
            <a href="#salads">Salads</a>
            <a href="#burgers">Burgers</a>
            <a href="#sides">Sides</a>
            <a href="#desserts">Desserts</a>
            <a href="#drinks">Drinks</a>
        </nav>

        <section class="deals-section" aria-labelledby="deals-title">
            <div class="section-heading">
                <div>
                    <p class="menu-eyebrow">Limited-time favorites</p>
                    <h2 id="deals-title">Deals of the week</h2>
                </div>
                <div class="carousel-controls">
                    <button class="carousel-button deals-prev" type="button" aria-label="Previous deals">&larr;</button>
                    <button class="carousel-button deals-next" type="button" aria-label="Next deals">&rarr;</button>
                </div>
            </div>

            <div class="deals-track" role="region" aria-roledescription="carousel" aria-label="Deals of the week">
                <article class="deal-card deal-pizza">
                    <span class="deal-label">Family favorite</span>
                    <h3>Pizza Night</h3>
                    <p>Two large pizzas and a side to share.</p>
                    <p class="deal-price">From $29.99</p>
                    <a href="item.php?deal=pizza-night">See the deal <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="deal-card deal-lunch">
                    <span class="deal-label">Weekday special</span>
                    <h3>Lunch Break</h3>
                    <p>A classic burger, fries, and a drink.</p>
                    <p class="deal-price">From $12.50</p>
                    <a href="item.php?deal=lunch-break">See the deal <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="deal-card deal-salad">
                    <span class="deal-label">Fresh pick</span>
                    <h3>Double the Greens</h3>
                    <p>Two fresh garden salads for your table.</p>
                    <p class="deal-price">From $15.99</p>
                    <a href="item.php?deal=double-greens">See the deal <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="deal-card deal-lunch">
                    <span class="deal-label">Date night</span>
                    <h3>Dinner for Two</h3>
                    <p>Two mains, a side to share, and two drinks.</p>
                    <p class="deal-price">From $26.99</p>
                    <a href="item.php?deal=dinner-for-two">See the deal <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="deal-card deal-pizza">
                    <span class="deal-label">Something sweet</span>
                    <h3>Sweet Ending</h3>
                    <p>Two desserts to finish your meal on a high note.</p>
                    <p class="deal-price">From $8.99</p>
                    <a href="item.php?deal=sweet-ending">See the deal <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="deal-card deal-salad">
                    <span class="deal-label">For the table</span>
                    <h3>Shareable Sides</h3>
                    <p>Pick any three sides and make it a feast.</p>
                    <p class="deal-price">From $11.99</p>
                    <a href="item.php?deal=shareable-sides">See the deal <span aria-hidden="true">&rarr;</span></a>
                </article>
            </div>
        </section>

        <div class="product-catalog">
            <section class="product-category" id="pizzas" aria-labelledby="pizzas-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">Hot from the oven</p>
                        <h2 id="pizzas-title">Pizzas</h2>
                    </div>
                </div>
                <div class="product-grid">
                    <a class="product-card" href="item.php?item=margherita">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Classic Margherita</strong><span>Tomato, mozzarella, and fresh basil.</span><b>$12.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=pepperoni">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Pepperoni Feast</strong><span>Our savory tomato sauce, cheese, and pepperoni.</span><b>$14.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=garden-veggie-pizza">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Garden Veggie</strong><span>Bell peppers, mushrooms, olives, and onion.</span><b>$13.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=bbq-chicken-pizza">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>BBQ Chicken</strong><span>Smoky barbecue sauce, chicken, and red onion.</span><b>$15.49</b></span>
                    </a>
                </div>
            </section>

            <section class="product-category" id="salads" aria-labelledby="salads-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">Crisp and colorful</p>
                        <h2 id="salads-title">Salads</h2>
                    </div>
                </div>
                <div class="product-grid">
                    <a class="product-card" href="item.php?item=garden-harvest-salad">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Garden Harvest</strong><span>Seasonal greens, tomato, cucumber, and house dressing.</span><b>$9.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=classic-caesar">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Classic Caesar</strong><span>Crisp romaine, parmesan, and garlic croutons.</span><b>$10.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=mediterranean-bowl">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Mediterranean Bowl</strong><span>Greens, olives, tomato, cucumber, and feta.</span><b>$11.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=southwest-chicken-salad">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Southwest Chicken</strong><span>Grilled chicken, corn, beans, and creamy lime dressing.</span><b>$12.49</b></span>
                    </a>
                </div>
            </section>

            <section class="product-category" id="burgers" aria-labelledby="burgers-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">Stacked with flavor</p>
                        <h2 id="burgers-title">Burgers</h2>
                    </div>
                </div>
                <div class="product-grid">
                    <a class="product-card" href="item.php?item=classic-cheeseburger">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Classic Cheeseburger</strong><span>Grilled beef, cheddar, lettuce, and house sauce.</span><b>$11.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=crispy-chicken-burger">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Crispy Chicken</strong><span>Golden chicken, crunchy slaw, and tangy mayo.</span><b>$11.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=smoky-bbq-burger">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Smoky BBQ Burger</strong><span>Beef, smoky sauce, onion, and melted cheese.</span><b>$13.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=veggie-stack">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Veggie Stack</strong><span>Our hearty veggie patty with greens and tomato.</span><b>$10.99</b></span>
                    </a>
                </div>
            </section>

            <section class="product-category" id="sides" aria-labelledby="sides-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">The perfect pairing</p>
                        <h2 id="sides-title">Sides</h2>
                    </div>
                </div>
                <div class="product-grid">
                    <a class="product-card" href="item.php?item=parmesan-fries">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Parmesan Fries</strong><span>Crispy fries finished with parmesan and herbs.</span><b>$4.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=garlic-bread">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Toasty Garlic Bread</strong><span>Warm, buttery bread with a hint of garlic.</span><b>$4.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=crispy-wings">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Crispy Wings</strong><span>Tender wings tossed in your choice of sauce.</span><b>$8.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=mozzarella-sticks">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Mozzarella Sticks</strong><span>Melted cheese in a crisp golden coating.</span><b>$6.49</b></span>
                    </a>
                </div>
            </section>

            <section class="product-category" id="desserts" aria-labelledby="desserts-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">Save room for something sweet</p>
                        <h2 id="desserts-title">Desserts</h2>
                    </div>
                </div>
                <div class="product-grid">
                    <a class="product-card" href="item.php?item=chocolate-brownie">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Chocolate Brownie</strong><span>Rich, fudgy chocolate with a soft center.</span><b>$5.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=cheesecake">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>New York Cheesecake</strong><span>Classic creamy cheesecake on a crumb crust.</span><b>$6.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=apple-pie">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Warm Apple Pie</strong><span>Spiced apples wrapped in a flaky pastry.</span><b>$5.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=vanilla-sundae">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Vanilla Sundae</strong><span>Vanilla ice cream with chocolate drizzle.</span><b>$4.99</b></span>
                    </a>
                </div>
            </section>

            <section class="product-category" id="drinks" aria-labelledby="drinks-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">Sip and enjoy</p>
                        <h2 id="drinks-title">Drinks</h2>
                    </div>
                </div>
                <div class="product-grid">
                    <a class="product-card" href="item.php?item=fresh-lemonade">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Fresh Lemonade</strong><span>Bright, refreshing, and made with real lemons.</span><b>$3.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=iced-tea">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Fresh-Brewed Iced Tea</strong><span>Chilled tea, served sweetened or unsweetened.</span><b>$2.99</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=sparkling-water">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>Sparkling Water</strong><span>Lightly fizzy and wonderfully refreshing.</span><b>$2.49</b></span>
                    </a>
                    <a class="product-card" href="item.php?item=house-cola">
                        <span class="product-image"><img src="../resources/images/restaurant-logo.jpg" alt="" loading="lazy"></span>
                        <span class="product-info"><strong>House Cola</strong><span>A chilled classic to go with any meal.</span><b>$2.99</b></span>
                    </a>
                </div>
            </section>
        </div>
    </main>

    <?php include 'footer.html'; ?>

    <script>
        const dealsTrack = document.querySelector('.deals-track');
        const previousDeals = document.querySelector('.deals-prev');
        const nextDeals = document.querySelector('.deals-next');

        previousDeals.addEventListener('click', () => {
            dealsTrack.scrollBy({ left: -dealsTrack.clientWidth, behavior: 'smooth' });
        });

        nextDeals.addEventListener('click', () => {
            dealsTrack.scrollBy({ left: dealsTrack.clientWidth, behavior: 'smooth' });
        });
    </script>
</body>
</html>