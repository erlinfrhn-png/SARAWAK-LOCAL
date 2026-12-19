<?php $navUser=user(); if(!$navUser): ?>
<a href="register.php">Register / Daftar</a> <a href="login.php">Login / Log masuk</a>
<?php else: ?>
<?php if($navUser['role']==='member'): ?><a href="profile.php">Profile / Profil</a> <a href="order_history.php">My orders / Pesanan</a><?php elseif($navUser['role']==='admin'): ?><a href="admin_orders.php">Manage orders</a><?php endif; ?>
<form class="account-logout" action="logout.php" method="post"><?php token(); ?><button type="submit">Logout / Keluar</button></form>
<?php endif; ?>

<?php if (!user() || user()['role'] === 'member'): ?>

    <a href="cart.php">
        Cart / Troli
    </a>

<?php endif; ?>