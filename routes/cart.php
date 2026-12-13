<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Review your Food Chain Varnaship order before checkout.">
    <link rel="stylesheet" href="../resources/css/header.css">
    <link rel="stylesheet" href="../resources/css/cart.css">
    <link rel="stylesheet" href="../resources/css/footer.css">
    <title>Your Cart</title>
</head>
<body>
    <?php include 'header.html'; ?>

    <main class="cart-main">
        <div class="cart-container">

            <div class="cart-heading">
                <div>
                    <h1>Your cart <span class="cart-count">3 items</span></h1>
                </div>
                <a class="continue-link" href="menu.php"><span aria-hidden="true">&larr;</span> Continue shopping</a>
            </div>

            <div class="cart-layout">
                <section class="cart-items" aria-labelledby="items-title">
                    <h2 class="visually-hidden" id="items-title">Items in your cart</h2>
                    <div class="cart-table-wrap">
                        <table class="cart-table">
                            <caption class="visually-hidden">Products, prices, quantities, and line totals</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Quantity</th>
                                    <th scope="col">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td data-label="Product">
                                        <div class="cart-product">
                                            <span class="product-art art-pizza" aria-hidden="true">🍕</span>
                                            <span class="product-copy">
                                                <strong>Classic Margherita</strong>
                                                <span>Tomato, mozzarella &amp; fresh basil</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Price">$12.99</td>
                                    <td data-label="Quantity"><span class="quantity-value">1</span></td>
                                    <td class="line-total" data-label="Total">$12.99</td>
                                </tr>
                                <tr>
                                    <td data-label="Product">
                                        <div class="cart-product">
                                            <span class="product-art art-burger" aria-hidden="true">🍔</span>
                                            <span class="product-copy">
                                                <strong>Classic Cheeseburger</strong>
                                                <span>Grilled beef, cheddar &amp; house sauce</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Price">$11.99</td>
                                    <td data-label="Quantity"><span class="quantity-value">2</span></td>
                                    <td class="line-total" data-label="Total">$23.98</td>
                                </tr>
                                <tr>
                                    <td data-label="Product">
                                        <div class="cart-product">
                                            <span class="product-art art-fries" aria-hidden="true">🍟</span>
                                            <span class="product-copy">
                                                <strong>Parmesan Fries</strong>
                                                <span>Crispy fries with parmesan &amp; herbs</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Price">$4.99</td>
                                    <td data-label="Quantity"><span class="quantity-value">1</span></td>
                                    <td class="line-total" data-label="Total">$4.99</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <aside class="order-summary" aria-labelledby="summary-title">
                    <h2 id="summary-title">Order summary</h2>
                    <br>
</br>
                    <div class="summary-lines">
                        <div><span>Subtotal</span><span>$41.96</span></div>
                        <div><span>Delivery</span><span>$3.99</span></div>
                    </div>
                    <div class="summary-total">
                        <span>Total</span>
                        <strong>$45.95</strong>
                    </div>
                    <button class="buy-button" type="button">Continue to checkout <span aria-hidden="true">&rarr;</span></button>
                    <a class="summary-menu-link" href="menu.php">Add something else</a>
                </aside>
            </div>
        </div>
    </main>

    <?php include 'footer.html'; ?>
</body>
</html>