<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in or create a Food Chain Varnaship account.">
    <link rel="stylesheet" href="../resources/css/header.css">
    <link rel="stylesheet" href="../resources/css/account.css">
    <link rel="stylesheet" href="../resources/css/footer.css">
    <title>Login or Register | Food Chain Varnaship</title>
</head>
<body>
    <?php include 'header.html'; ?>

    <main class="account-main">
        <div class="account-layout">
            <section class="account-card" aria-labelledby="account-title">
                <h1 class="account-title" id="account-title">Account</h1>
                <div class="account-tabs" role="tablist" aria-label="Choose an account option">
                    <button class="account-tab is-active" id="login-tab" type="button" role="tab" aria-selected="true" aria-controls="login-panel" data-account-tab="login">
                        Sign in
                    </button>
                    <button class="account-tab" id="register-tab" type="button" role="tab" aria-selected="false" aria-controls="register-panel" data-account-tab="register" tabindex="-1">
                        Create account
                    </button>
                </div>

                <div class="account-panel" id="login-panel" role="tabpanel" aria-labelledby="login-tab" data-account-panel="login">
                    <h2 class="visually-hidden">Sign in</h2>
                    <form>
                        <label for="login-email">Email address</label>
                        <input id="login-email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>

                        <label for="login-password">Password</label>
                        <input id="login-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>

                        <button class="account-submit" type="button">Sign in</button>
                    </form>
                </div>

                <div class="account-panel" id="register-panel" role="tabpanel" aria-labelledby="register-tab" data-account-panel="register" hidden>
                    <h2 class="visually-hidden">Create account</h2>
                    <form>
                        <label for="register-name">Full name</label>
                        <input id="register-name" name="name" type="text" placeholder="Your name" autocomplete="name" required>

                        <label for="register-email">Email address</label>
                        <input id="register-email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>

                        <label for="register-password">Password</label>
                        <input id="register-password" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" minlength="8" required>

                        <button class="account-submit" type="button">Create account</button>
                    </form>
                </div>
            </section>
        </div>
    </main>

    <?php include 'footer.html'; ?>
    <script src="../resources/js/account.js"></script>
</body>
</html>
