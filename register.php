
<?php
require_once 'includes/auth.php';
require_once 'includes/email.php';

if (user()) {
    go('index.php');
}

$errors = [];
$d = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    $d = account_data();
    $p = password_input();

    $errors = array_merge(
        validate_account($d),
        password_errors($p)
    );

    if ($p !== password_input('confirm_password')) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {

        try {

            // Generate secure 6-digit OTP
            $otp = (string) random_int(100000, 999999);
            $otp_hash = password_hash($otp, PASSWORD_DEFAULT);

            // Register new customer
            $s = $pdo->prepare("
                INSERT INTO users (
                    full_name,
                    email,
                    contact_number,
                    delivery_address,
                    postcode,
                    city,
                    state,
                    password_hash,
                    role,
                    email_verified,
                    otp_hash,
                    otp_expires_at,
                    otp_attempts,
                    otp_sent_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    'member', 0, ?,
                    DATE_ADD(NOW(), INTERVAL 5 MINUTE),
                    0, NOW()
                )
            ");

            $s->execute([
                $d['full_name'],
                $d['email'],
                $d['contact_number'],
                $d['delivery_address'],
                $d['postcode'],
                $d['city'],
                $d['state'],
                password_hash($p, PASSWORD_DEFAULT),
                $otp_hash
            ]);

            // Store pending verification session
            $_SESSION['verify_user_id'] = (int) $pdo->lastInsertId();

            // Send OTP to customer
            if (!send_otp_email($d['email'], $otp)) {
                $_SESSION['otp_delivery_failed'] = true;
            } else {
                unset($_SESSION['otp_delivery_failed']);
            }

            // Redirect to OTP verification page
            go('verify_otp.php');

        } catch (PDOException $ex) {

            if ($ex->getCode() === '23000') {
                $errors[] = 'Email already registered.';
            } else {
                throw $ex;
            }
        }
    }
}

page_start('Create account / Daftar akaun', $errors);
?>

<form method="post">

    <?php token(); ?>
    <?php account_fields($d); ?>

    <label>
        Password / Kata laluan
        <input
            type="password"
            name="password"
            required
            minlength="10"
            autocomplete="new-password"
        >
    </label>

    <p>
        Minimum 10 characters, uppercase, lowercase,
        number and special character.
    </p>

    <label>
        Confirm password
        <input
            type="password"
            name="confirm_password"
            required
            autocomplete="new-password"
        >
    </label>

    <button>Register / Daftar</button>

</form>

<p>
    Already registered?
    <a href="login.php">Login</a>
</p>

<?php page_end(); ?>
