
<?php
require_once 'includes/auth.php';
require_once 'includes/email.php';

$errors = [];

if (empty($_SESSION['verify_user_id'])) {
    go('login.php');
}

$id = (int) $_SESSION['verify_user_id'];

$s = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$s->execute([$id]);
$account = $s->fetch();

if (!$account || $account['email_verified']) {
    unset($_SESSION['verify_user_id']);
    go('login.php');
}

if (!empty($_SESSION['otp_delivery_failed'])) {
    $errors[] = 'Unable to send OTP. Please request a new code.';
    unset($_SESSION['otp_delivery_failed']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    $otp = field('otp');

    if (!preg_match('/^[0-9]{6}$/D', $otp)) {

        $errors[] = 'Please enter a valid 6-digit OTP.';

    } else {

        $pdo->beginTransaction();

        try {

            $s = $pdo->prepare("
                SELECT *,
                (otp_expires_at > NOW()) AS otp_valid
                FROM users
                WHERE user_id = ?
                FOR UPDATE
            ");

            $s->execute([$id]);
            $account = $s->fetch();

            if (!$account || $account['email_verified']) {

                $pdo->rollBack();
                unset($_SESSION['verify_user_id']);
                go('login.php');

            } elseif ((int)$account['otp_attempts'] >= 5) {

                $errors[] = 'Too many attempts. Please request a new OTP.';

            } elseif (!$account['otp_valid'] || empty($account['otp_hash'])) {

                $errors[] = 'OTP has expired. Please request a new code.';

            } elseif (!password_verify($otp, $account['otp_hash'])) {

                $s = $pdo->prepare("
                    UPDATE users
                    SET otp_attempts = otp_attempts + 1
                    WHERE user_id = ?
                ");

                $s->execute([$id]);

                $errors[] = 'Incorrect OTP. Please try again.';

            } else {

                $s = $pdo->prepare("
                    UPDATE users
                    SET email_verified = 1,
                        otp_hash = NULL,
                        otp_expires_at = NULL,
                        otp_attempts = 0
                    WHERE user_id = ?
                ");

                $s->execute([$id]);
                $pdo->commit();

                unset($_SESSION['verify_user_id']);
                unset($_SESSION['otp_delivery_failed']);

                send_welcome_email(
                    $account['email'],
                    $account['full_name']
                );

                go('login.php?verified=1');
            }

            $pdo->commit();

        } catch (Throwable $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('OTP verification failed.');
            $errors[] = 'Verification failed. Please try again.';
        }
    }
}

page_start('Verify Email / Sahkan Emel', $errors);
?>

<p>
    Enter the 6-digit verification code sent to
    <strong><?= e($account['email']) ?></strong>.
</p>

<p>The OTP is valid for 5 minutes.</p>

<form method="post">

    <?php token(); ?>

    <label>
        Verification Code
        <input
            type="text"
            name="otp"
            maxlength="6"
            pattern="[0-9]{6}"
            inputmode="numeric"
            autocomplete="one-time-code"
            placeholder="Enter 6-digit OTP"
            required
        >
    </label>

    <button>Verify Email</button>

</form>

<form method="post" action="resend_otp.php">

    <?php token(); ?>

    <button type="submit">Resend OTP</button>

</form>

<p><a href="login.php">Back to Login</a></p>

<?php page_end(); ?>
