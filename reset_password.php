
<?php
require_once 'includes/auth.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$errors = [];

$reset_token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? field('reset_token')
    : ($_GET['token'] ?? '');

$valid = false;

if (is_string($reset_token) &&
    preg_match('/^[a-f0-9]{64}$/D', $reset_token)) {

    $token_hash = hash('sha256', $reset_token);

    $s = $pdo->prepare("
        SELECT user_id
        FROM users
        WHERE reset_token_hash = ?
        AND reset_expires_at > NOW()
        AND email_verified = 1
    ");

    $s->execute([$token_hash]);
    $account = $s->fetch();

    $valid = (bool)$account;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    if ($valid) {

        $p = password_input();

        $errors = password_errors($p);

        if ($p !== password_input('confirm_password')) {
            $errors[] = 'Passwords do not match.';
        }

        if (!$errors) {

            try {

                $s = $pdo->prepare("
                    UPDATE users
                    SET password_hash = ?,
                        reset_token_hash = NULL,
                        reset_expires_at = NULL
                    WHERE user_id = ?
                    AND reset_token_hash = ?
                    AND reset_expires_at > NOW()
                    AND email_verified = 1
                ");

                $s->execute([
                    password_hash($p, PASSWORD_DEFAULT),
                    $account['user_id'],
                    $token_hash
                ]);

                if ($s->rowCount() === 1) {

                    session_regenerate_id(true);
                    $_SESSION = [];

                    go('login.php?reset=1');

                } else {

                    $valid = false;
                }

            } catch (Throwable $ex) {

                error_log('Password reset failed.');

                $errors[] =
                    'Unable to reset password. Please try again.';
            }
        }
    }
}

if (!$valid) {
    $errors[] = 'Invalid or expired password reset link.';
}

page_start('Reset Password / Tetapkan Kata Laluan', $errors);
?>

<?php if ($valid): ?>

    <p>Enter your new password below.</p>

    <form method="post" action="reset_password.php">

        <?php token(); ?>

        <input
            type="hidden"
            name="reset_token"
            value="<?= e($reset_token) ?>"
        >

        <label>
            New Password
            <input
                type="password"
                name="password"
                minlength="10"
                autocomplete="new-password"
                required
            >
        </label>

        <p>
            Minimum 10 characters, uppercase,
            lowercase, number and special character.
        </p>

        <label>
            Confirm New Password
            <input
                type="password"
                name="confirm_password"
                autocomplete="new-password"
                required
            >
        </label>

        <button>Reset Password</button>

    </form>

<?php else: ?>

    <p>
        <a href="forgot_password.php">
            Request a New Reset Link
        </a>
    </p>

<?php endif; ?>

<p>
    <a href="login.php">Back to Login</a>
</p>

<?php page_end(); ?>
