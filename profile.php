<?php require_once 'includes/auth.php';
$u = require_role('member');
$d = $u;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_post();
    $d = account_data();
    $errors = validate_account($d);
    if (!password_verify(password_input('current_password'), $u['password_hash'])) $errors[] = 'Current password is incorrect.';
    $p = password_input();
    if ($p !== '') $errors = array_merge($errors, password_errors($p));
    if (!$errors) {
        try {
            $s = $pdo->prepare('UPDATE users SET full_name=?,email=?,contact_number=?,delivery_address=?,postcode=?,city=?,state=?,password_hash=? WHERE user_id=?');
            $s->execute([...array_values($d), $p === '' ? $u['password_hash'] : password_hash($p, PASSWORD_DEFAULT), $u['user_id']]);
            go('profile.php?saved=1');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') $errors[] = 'Email already in use.';
            else throw $ex;
        }
    }
}
page_start('My profile / Profil saya', $errors);
if (isset($_GET['saved'])) echo '<p>Profile updated.</p>'; ?><form method="post"><?php token();
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        account_fields($d); ?><label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label><label>New password (optional)<input type="password" name="password" autocomplete="new-password"></label><button>Save / Simpan</button></form><?php page_end(); ?>