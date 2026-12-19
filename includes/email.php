
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

// Main email function
function send_email($email, $subject, $body)
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $config = require 'C:/xampp/sarawak_mail_config.php';

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $config['email'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($config['email'], 'Sarawak Lokal');
        $mail->addAddress($email);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();

        return true;

    } catch (\Throwable $e) {
    error_log('Sarawak Lokal email delivery failed: ' . $e->getMessage());
    return false;
}
}

// 1. Order status notification
function notify_order($email, $id, $status)
{
    $subject = 'Sarawak Lokal Order #' . (int)$id . ' Update';

    $body =
        "Dear Customer,\n\n" .
        "Your order #" . (int)$id . " is now: " . $status . ".\n\n" .
        "Thank you for shopping with Sarawak Lokal.";

    return send_email($email, $subject, $body);
}

// 2. Welcome email
function send_welcome_email($email, $name)
{
    $subject = 'Welcome to Sarawak Lokal!';

    $body =
        "Dear " . $name . ",\n\n" .
        "Welcome to Sarawak Lokal!\n\n" .
        "Your account has been successfully verified.\n" .
        "Thank you for joining our community.\n\n" .
        "Explore our local products and enjoy shopping with us!\n\n" .
        "Best regards,\n" .
        "Sarawak Lokal Team";

    return send_email($email, $subject, $body);
}

// 3. OTP verification email
function send_otp_email($email, $otp)
{
    $subject = 'Sarawak Lokal - Email Verification';

    $body =
        "Dear Customer,\n\n" .
        "Your email verification code is: " . $otp . "\n\n" .
        "This code is valid for 5 minutes.\n" .
        "Do not share this code with anyone.\n\n" .
        "If you did not register, please ignore this email.\n\n" .
        "Sarawak Lokal Team";

    return send_email($email, $subject, $body);
}

// 4. Password reset email
function send_reset_email($email, $reset_link)
{
    $subject = 'Sarawak Lokal - Reset Your Password';

    $body =
        "Dear Customer,\n\n" .
        "We received a request to reset your password.\n\n" .
        "Click the link below to reset your password:\n" .
        $reset_link . "\n\n" .
        "This link is valid for 15 minutes and can only be used once.\n\n" .
        "If you did not request a password reset, please ignore this email.\n\n" .
        "Sarawak Lokal Team";

    return send_email($email, $subject, $body);
}


 // 5. Successful payment confirmation email
function send_payment_confirmation_email(
    string $email,
    string $name,
    array $payment,
    array $items
): bool {

    // Only send confirmation for successful payments
    if ($payment['payment_status'] !== 'Successful') {
        return false;
    }

    $orderNumber = str_pad(
        (string) $payment['order_id'],
        6,
        '0',
        STR_PAD_LEFT
    );

    $subject = 'Sarawak Lokal - Payment Confirmation #' .
        $orderNumber;

    $body =
        "Dear " . $name . ",\n\n" .
        "Thank you for shopping with Sarawak Lokal.\n" .
        "Your simulated payment has been successfully processed.\n\n" .

        "PAYMENT DETAILS\n" .
        "----------------------------------------\n" .
        "Order ID: #" . $orderNumber . "\n" .
        "Transaction Reference: " .
            $payment['transaction_reference'] . "\n" .
        "Payment Method: " .
            $payment['payment_method'] . "\n" .
        "Payment Status: " .
            $payment['payment_status'] . "\n" .
        "Order Status: " .
            $payment['order_status'] . "\n" .
        "Payment Date: " .
            $payment['payment_date'] . "\n\n" .

        "PURCHASED ITEMS\n" .
        "----------------------------------------\n";

    foreach ($items as $item) {

        $body .=
            $item['product_name'] . "\n" .
            "Quantity: " . (int) $item['quantity'] . "\n" .
            "Unit Price: RM " .
                number_format(
                    (float) $item['unit_price'],
                    2
                ) . "\n" .
            "Subtotal: RM " .
                number_format(
                    (float) $item['subtotal'],
                    2
                ) . "\n\n";
    }

    $body .=
        "----------------------------------------\n" .
        "Simulated Amount Paid: RM " .
            number_format(
                (float) $payment['amount'],
                2
            ) . "\n\n" .

        "You may view and print your payment receipt " .
        "from the My Orders section of your account.\n\n" .

        "Demo transaction only. " .
        "No real money was collected.\n\n" .

        "Thank you for supporting local Sarawak products.\n\n" .
        "Best regards,\n" .
        "Sarawak Lokal Team";

    return send_email($email, $subject, $body);
}


// Send notification for a failed simulated payment
function send_failed_payment_email(
    string $email,
    string $name,
    array $payment
): bool {

    // Only notify customers about failed payments
    if ($payment['payment_status'] !== 'Failed') {
        return false;
    }

    $orderNumber = str_pad(
        (string) $payment['order_id'],
        6,
        '0',
        STR_PAD_LEFT
    );

    $subject = 'Sarawak Lokal - Payment Failed #'
        . $orderNumber;

    $body = "Dear " . $name . ",\n\n";

    $body .= "We regret to inform you that your ";
    $body .= "simulated payment could not be completed.\n\n";

    $body .= "PAYMENT DETAILS\n";
    $body .= "------------------------------\n";

    $body .= "Order ID: #" . $orderNumber . "\n";

    $body .= "Transaction Reference: "
        . $payment['transaction_reference'] . "\n";

    $body .= "Payment Method: "
        . $payment['payment_method'] . "\n";

    $body .= "Payment Status: "
        . $payment['payment_status'] . "\n";

    $body .= "Order Status: "
        . $payment['order_status'] . "\n";

    $body .= "Payment Date: "
        . $payment['payment_date'] . "\n";

    $body .= "Attempted Amount: RM"
        . number_format((float) $payment['amount'], 2)
        . "\n\n";

    $body .= "Your shopping cart items have been retained.\n";

    $body .= "You may return to your shopping cart ";
    $body .= "and create a new order to try again.\n\n";

    $body .= "Demo transaction only. ";
    $body .= "No real money was collected.\n\n";

    $body .= "Thank you,\n";
    $body .= "Sarawak Lokal Team";

    return send_email($email, $subject, $body);
}


