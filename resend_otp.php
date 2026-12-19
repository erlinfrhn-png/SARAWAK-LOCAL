
<?php
require_once 'includes/auth.php';
require_once 'includes/email.php';

check_post();

if (empty($_SESSION['verify_user_id'])) {
    go('login.php');
}

$id = (int) $_SESSION['verify_user_id'];

try {

    $pdo->beginTransaction();

    $s = $pdo->prepare("
        SELECT *,
        TIMESTAMPDIFF(SECOND, otp_sent_at, NOW()) AS elapsed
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
    }

    // Prevent repeated OTP requests within 60 seconds
    if ($account['otp_sent_at'] !== null &&
        (int)$account['elapsed'] < 60) {

        $pdo->rollBack();

        page_start('Resend OTP', [
            'Please wait 60 seconds before requesting a new OTP.'
        ]);

        echo '<p><a href="verify_otp.php">Back to Verification</a></p>';

        page_end();
        exit;
    }

    // Generate a new OTP
    $otp = (string) random_int(100000, 999999);
    $otp_hash = password_hash($otp, PASSWORD_DEFAULT);

    $s = $pdo->prepare("
        UPDATE users
        SET otp_hash = ?,
            otp_expires_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE),
            otp_attempts = 0,
            otp_sent_at = NOW()
        WHERE user_id = ?
    ");

    $s->execute([$otp_hash, $id]);

    $pdo->commit();

    // Send the new OTP
    if (!send_otp_email($account['email'], $otp)) {
        $_SESSION['otp_delivery_failed'] = true;
    } else {
        unset($_SESSION['otp_delivery_failed']);
    }

    go('verify_otp.php');

} catch (Throwable $ex) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('OTP resend failed.');

    $_SESSION['otp_delivery_failed'] = true;

    go('verify_otp.php');
}
