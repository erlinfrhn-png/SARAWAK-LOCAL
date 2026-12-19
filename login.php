<?php
require_once 'includes/auth.php';
require_once 'queries/cart.php';

if (user()) {
    go('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    if (($_SESSION['login_until'] ?? 0) > time()) {

        $errors[] = 'Please wait before trying again.';
    } else {

        $s = $pdo->prepare(
            'SELECT * FROM users WHERE email = ?'
        );

        $s->execute([field('email')]);
        $u = $s->fetch();

        if ($u && password_verify(
            password_input(),
            $u['password_hash']
        )) {

            // Preserve guest cart session
            $guestSessionId = session_id();

            $guestCartId = getCurrentCartId($pdo);

            // Check email verification first
            if (!(int) $u['email_verified']) {

                session_regenerate_id(true);

                // Rebind guest cart to the new session
                if ($guestCartId !== null) {

                    $stmt = $pdo->prepare("
            UPDATE carts
            SET session_id = ?
            WHERE cart_id = ?
            AND session_id = ?
            AND user_id IS NULL
        ");

                    $stmt->execute([
                        session_id(),
                        $guestCartId,
                        $guestSessionId
                    ]);
                }

                $_SESSION = [
                    'verify_user_id' => (int) $u['user_id'],
                    'last' => time()
                ];

                go('verify_otp.php');
            }


            // Merge guest cart after successful authentication
            $cartAdjusted = false;

            if ($u['role'] === 'member') {

                try {

                    $cartAdjusted = mergeGuestCart(
                        $pdo,
                        $guestSessionId,
                        (int) $u['user_id']
                    );
                } catch (Throwable $e) {

                    error_log($e->getMessage());

                    $errors[] =
                        'Unable to transfer shopping cart. Please try again.';

                    page_start('Login / Log masuk', $errors);

                    echo '<p><a href="login.php">Try again</a></p>';

                    page_end();

                    exit;
                }
            }


            // Regenerate session for security
            session_regenerate_id(true);

            // Login successful
            $_SESSION = [
                'uid' => $u['user_id'],
                'last' => time()
            ];

            if ($cartAdjusted) {

                $_SESSION['cart_error'] =
                    'Some cart items were adjusted or removed due to stock availability.';
            }


            // Redirect based on user role
            if ($u['role'] === 'admin') {

                go('admin/dashboard.php');
            } elseif (
                $u['role'] === 'member' &&
                $guestCartId !== null
            ) {

                go('cart.php');
            } else {

                go('index.php');
            }
        }

        $_SESSION['login_until'] = time() + 2;

        $errors[] = 'Invalid email or password.';
    }
}

page_start('Login / Log masuk', $errors);

if (isset($_GET['registered'])) {
    echo '<p>Registration successful. Please verify your email.</p>';
}

if (isset($_GET['verified'])) {
    echo '<p style="color:green;">
        Email verified successfully! You may now log in.
    </p>';
}

if (isset($_GET['reset'])) {
    echo '<p style="color:green;">
        Password reset successfully. Please log in with your new password.
    </p>';
}
?>

<form method="post">

    <?php token(); ?>

    <label>
        Email
        <input
            type="email"
            name="email"
            required
            autocomplete="username">
    </label>

    <label>
        Password
        <input
            type="password"
            name="password"
            required
            autocomplete="current-password">
    </label>

    <button>Login / Log masuk</button>

</form>

<p>
    <a href="forgot_password.php">Forgot Password?</a>
</p>

<p>
    <a href="register.php">Create account / Daftar</a>
</p>

<?php page_end(); ?>