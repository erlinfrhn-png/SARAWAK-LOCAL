
<?php
require_once 'includes/auth.php';
require_once 'includes/email.php';

$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    $email = field('email');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $errors[] = 'Please enter a valid email address.';

    } else {

        try {

            $pdo->beginTransaction();

            $s = $pdo->prepare("
                SELECT *,
                TIMESTAMPDIFF(
                    SECOND, reset_sent_at, NOW()
                ) AS elapsed
                FROM users
                WHERE email = ?
                AND email_verified = 1
                FOR UPDATE
            ");

            $s->execute([$email]);
            $account = $s->fetch();

            $can_send = $account && (
                $account['reset_sent_at'] === null ||
                (int)$account['elapsed'] >= 60
            );

            if ($can_send) {

                // Generate secure reset token
                $reset_token = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $reset_token);

                $s = $pdo->prepare("
                    UPDATE users
                    SET reset_token_hash = ?,
                        reset_expires_at =
                            DATE_ADD(NOW(), INTERVAL 15 MINUTE),
                        reset_sent_at = NOW()
                    WHERE user_id = ?
                ");

                $s->execute([
                    $token_hash,
                    $account['user_id']
                ]);

                $pdo->commit();

                // Password reset link
                $reset_link =
                    'http://localhost/sarawak-lokal-member3/' .
                    'sarawak-lokal/reset_password.php?token=' .
                    urlencode($reset_token);

                send_reset_email(
                    $account['email'],
                    $reset_link
                );

            } else {

                $pdo->commit();
            }

            $message =
                'If your verified email is registered, ' .
                'a password reset link will be sent to you.';

        } catch (Throwable $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Password reset request failed.');

            $errors[] =
                'Unable to process your request. Please try again.';
        }
    }
}

page_start('Forgot Password / Lupa Kata Laluan', $errors);

if ($message !== '') {
    echo '<p style="color:green;">' .
        e($message) . '</p>';
}
?>

<p>
    Enter your registered email address to receive
    a password reset link.
</p>

<form method="post">

    <?php token(); ?>

    <label>
        Email
        <input
            type="email"
            name="email"
            placeholder="Enter your email"
            autocomplete="email"
            required
        >
    </label>

    <button>Send Reset Link</button>

</form>

<p>
    <a href="login.php">Back to Login</a>
</p>

<?php page_end(); ?>
