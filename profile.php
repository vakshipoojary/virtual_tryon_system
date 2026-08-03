<?php
session_start();
require 'includes/db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php?redirect=profile.php");
    exit();
}

$C_id = (int)$_SESSION['user_id'];

// Fetch customer details
$user = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM customer WHERE C_id='$C_id'"));

// Fetch order count & total spent
$order_stats = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount),0) as total_spent
     FROM orders WHERE C_id='$C_id'"));

// Fetch wishlist count
$wish_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM wishlist WHERE C_id='$C_id'"))['n'];

// Fetch cart count
$cart_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM cart WHERE C_id='$C_id'"))['n'];

// Fetch recent orders (last 5)
$orders_res = mysqli_query($conn,
    "SELECT * FROM orders WHERE C_id='$C_id' ORDER BY created_at DESC LIMIT 5");

// Fetch wishlist items (last 4)
$wish_res = mysqli_query($conn,
    "SELECT w.*, p.P_name, p.Thumbnail, p.Price
     FROM wishlist w
     JOIN product p ON w.P_id = p.P_id
     WHERE w.C_id='$C_id'
     ORDER BY w.added_at DESC LIMIT 4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Profile — BVV LUXE</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --cream: #f9f7f4;
      --white: #ffffff;
      --dark: #1a1a1a;
      --muted: #888;
      --border: #e4e0da;
      --gold: #8b7355;
      --red: #c8405a;
      --light-gold: #f5f0e8;
    }
    body {
      font-family: 'Montserrat', sans-serif;
      background: var(--cream);
      color: var(--dark);
      min-height: 100vh;
    }

    /* ── HEADER ── */
    header {
      background: var(--white);
      border-bottom: 1px solid var(--border);
      padding: 0 40px;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .header-logo {
      font-family: 'Cormorant Garamond', serif;
      font-size: 22px;
      font-weight: 500;
      letter-spacing: 0.12em;
      text-decoration: none;
      color: var(--dark);
    }
    .header-nav { display: flex; align-items: center; gap: 22px; }
    .header-nav a {
      font-size: 11px;
      letter-spacing: 0.1em;
      text-decoration: none;
      color: var(--muted);
      transition: color 0.2s;
    }
    .header-nav a:hover, .header-nav a.active { color: var(--dark); }
    .header-nav a.active { font-weight: 600; }
    .nav-badge-wrap { position: relative; display: inline-flex; }
    .nav-badge {
      position: absolute; top: -7px; right: -9px;
      background: var(--red); color: #fff;
      font-size: 9px; width: 15px; height: 15px;
      border-radius: 50%; display: flex;
      align-items: center; justify-content: center; font-weight: 700;
    }

    /* ── PAGE LAYOUT ── */
    .page { max-width: 1100px; margin: 0 auto; padding: 40px 24px 80px; }

    /* ── PROFILE HERO ── */
    .profile-hero {
      background: var(--dark);
      border-radius: 4px;
      padding: 36px 40px;
      display: flex;
      align-items: center;
      gap: 32px;
      margin-bottom: 32px;
      position: relative;
      overflow: hidden;
    }
    .profile-hero::before {
      content: '';
      position: absolute; inset: 0;
      background-image: repeating-linear-gradient(
        -45deg,
        rgba(255,255,255,0.02) 0px, rgba(255,255,255,0.02) 1px,
        transparent 1px, transparent 28px
      );
    }
    .profile-hero::after {
      content: '';
      position: absolute;
      bottom: -80px; right: -80px;
      width: 300px; height: 300px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(139,115,85,0.2) 0%, transparent 70%);
    }
    .avatar {
      width: 80px; height: 80px;
      border-radius: 50%;
      background: var(--gold);
      display: flex; align-items: center; justify-content: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: 34px; font-weight: 500;
      color: #fff;
      flex-shrink: 0;
      position: relative; z-index: 1;
      border: 2px solid rgba(255,255,255,0.15);
    }
    .profile-info { position: relative; z-index: 1; }
    .profile-info h1 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 30px; font-weight: 400;
      color: #fff; margin-bottom: 4px;
    }
    .profile-info .email {
      font-size: 12px; color: rgba(255,255,255,0.5);
      letter-spacing: 0.04em;
    }
    .profile-info .member-since {
      font-size: 10px; color: var(--gold);
      letter-spacing: 0.1em; text-transform: uppercase;
      margin-top: 8px;
    }

    /* ── STAT CARDS ── */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 32px;
    }
    .stat-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 4px;
      padding: 24px 20px;
      text-align: center;
      transition: box-shadow 0.2s;
    }
    .stat-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.07); }
    .stat-icon {
      font-size: 20px;
      color: var(--gold);
      margin-bottom: 10px;
    }
    .stat-value {
      font-family: 'Cormorant Garamond', serif;
      font-size: 28px; font-weight: 500;
      color: var(--dark);
      line-height: 1;
      margin-bottom: 4px;
    }
    .stat-label {
      font-size: 10px;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--muted);
    }

    /* ── SECTION ── */
    .section { margin-bottom: 36px; }
    .section-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border);
    }
    .section-title {
      font-family: 'Cormorant Garamond', serif;
      font-size: 22px; font-weight: 400;
      color: var(--dark);
    }
    .section-link {
      font-size: 10px;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--gold);
      text-decoration: none;
      transition: opacity 0.2s;
    }
    .section-link:hover { opacity: 0.7; }

    /* ── ACCOUNT DETAILS ── */
    .details-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }
    .detail-item {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 4px;
      padding: 18px 20px;
    }
    .detail-label {
      font-size: 10px;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 6px;
    }
    .detail-value {
      font-size: 14px;
      color: var(--dark);
      font-weight: 500;
    }

    /* ── ORDERS TABLE ── */
    .orders-table { width: 100%; border-collapse: collapse; }
    .orders-table th {
      font-size: 10px;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--muted);
      text-align: left;
      padding: 10px 14px;
      background: var(--light-gold);
      border-bottom: 1px solid var(--border);
    }
    .orders-table td {
      padding: 14px;
      font-size: 12px;
      border-bottom: 1px solid var(--border);
      background: var(--white);
    }
    .orders-table tr:last-child td { border-bottom: none; }
    .orders-table tr:hover td { background: #fdfcfb; }
    .status-badge {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 20px;
      font-size: 10px;
      font-weight: 600;
      letter-spacing: 0.06em;
    }
    .status-pending  { background: #fff7e6; color: #b07d2a; }
    .status-shipped  { background: #e6f4ff; color: #1a6fa8; }
    .status-delivered{ background: #eaffea; color: #2a7a2a; }
    .status-cancelled{ background: #ffe6e6; color: #a82a2a; }
    .empty-state {
      text-align: center;
      padding: 40px 20px;
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 4px;
      color: var(--muted);
    }
    .empty-state i { font-size: 32px; margin-bottom: 12px; display: block; color: var(--border); }
    .empty-state p { font-size: 12px; letter-spacing: 0.04em; }

    /* ── WISHLIST GRID ── */
    .wish-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
    }
    .wish-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 4px;
      overflow: hidden;
      transition: box-shadow 0.2s;
      text-decoration: none;
      color: var(--dark);
      display: block;
    }
    .wish-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.09); }
    .wish-card img {
      width: 100%; aspect-ratio: 1;
      object-fit: cover;
      display: block;
    }
    .wish-card-body { padding: 12px; }
    .wish-card-name {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.04em;
      margin-bottom: 4px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .wish-card-price {
      font-size: 12px;
      color: var(--gold);
    }

    /* ── LOGOUT BTN ── */
    .logout-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 11px 24px;
      border: 1px solid var(--border);
      background: var(--white);
      color: var(--dark);
      font-family: 'Montserrat', sans-serif;
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      text-decoration: none;
      border-radius: 2px;
      transition: background 0.2s, color 0.2s;
      cursor: pointer;
    }
    .logout-btn:hover { background: var(--red); color: #fff; border-color: var(--red); }

    @media (max-width: 768px) {
      .stats-row { grid-template-columns: repeat(2, 1fr); }
      .details-grid { grid-template-columns: 1fr; }
      .wish-grid { grid-template-columns: repeat(2, 1fr); }
      .profile-hero { flex-direction: column; text-align: center; padding: 28px 20px; }
      header { padding: 0 16px; }
    }
  </style>
</head>
<body>

<!-- ── HEADER ── -->
<header>
  <a href="index.php" class="header-logo">BVV LUXE</a>
  <nav class="header-nav">
    <a href="index.php">Home</a>
    <a href="wishlist.php">
      <span class="nav-badge-wrap">
        <i class="fa-regular fa-heart"></i>
        <?php if ($wish_count > 0): ?>
          <span class="nav-badge"><?php echo $wish_count; ?></span>
        <?php endif; ?>
      </span>
    </a>
    <a href="cart_handler.php">
      <span class="nav-badge-wrap">
        <i class="fa-solid fa-bag-shopping"></i>
        <?php if ($cart_count > 0): ?>
          <span class="nav-badge"><?php echo $cart_count; ?></span>
        <?php endif; ?>
      </span>
    </a>
    <a href="profile.php" class="active"><i class="fa-solid fa-user"></i></a>
  </nav>
</header>

<!-- ── PAGE ── -->
<div class="page">

  <!-- PROFILE HERO -->
  <div class="profile-hero">
    <div class="avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
    <div class="profile-info">
      <h1><?php echo htmlspecialchars($user['username']); ?></h1>
      <p class="email"><?php echo htmlspecialchars($user['email']); ?></p>
      <p class="member-since"><i class="fa-regular fa-star"></i> &nbsp;BVV LUXE Member</p>
    </div>
  </div>

  <!-- STAT CARDS -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-box"></i></div>
      <div class="stat-value"><?php echo $order_stats['total_orders']; ?></div>
      <div class="stat-label">Orders Placed</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-indian-rupee-sign"></i></div>
      <div class="stat-value">₹<?php echo number_format($order_stats['total_spent'], 0); ?></div>
      <div class="stat-label">Total Spent</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-regular fa-heart"></i></div>
      <div class="stat-value"><?php echo $wish_count; ?></div>
      <div class="stat-label">Wishlist Items</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-bag-shopping"></i></div>
      <div class="stat-value"><?php echo $cart_count; ?></div>
      <div class="stat-label">Items in Cart</div>
    </div>
  </div>

  <!-- ACCOUNT DETAILS -->
  <div class="section">
    <div class="section-header">
      <h2 class="section-title">Account Details</h2>
    </div>
    <div class="details-grid">
      <div class="detail-item">
        <div class="detail-label"><i class="fa-regular fa-user"></i> &nbsp;Username</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['username']); ?></div>
      </div>
      <div class="detail-item">
        <div class="detail-label"><i class="fa-regular fa-envelope"></i> &nbsp;Email Address</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['email']); ?></div>
      </div>
      <div class="detail-item">
        <div class="detail-label"><i class="fa-solid fa-box"></i> &nbsp;Total Orders</div>
        <div class="detail-value"><?php echo $order_stats['total_orders']; ?> order<?php echo $order_stats['total_orders'] != 1 ? 's' : ''; ?></div>
      </div>
      <div class="detail-item">
        <div class="detail-label"><i class="fa-solid fa-indian-rupee-sign"></i> &nbsp;Total Spent</div>
        <div class="detail-value">₹<?php echo number_format($order_stats['total_spent'], 2); ?></div>
      </div>
    </div>
  </div>

 
  <!-- WISHLIST PREVIEW -->
  <div class="section">
    <div class="section-header">
      <h2 class="section-title">Wishlist</h2>
      <a href="wishlist.php" class="section-link">View All &rarr;</a>
    </div>
    <?php
    $wish_items = [];
    while ($w = mysqli_fetch_assoc($wish_res)) $wish_items[] = $w;
    ?>
    <?php if (count($wish_items) > 0): ?>
    <div class="wish-grid">
      <?php foreach ($wish_items as $w): ?>
      <a href="product_detail.php?id=<?php echo $w['P_id']; ?>" class="wish-card">
        <img src="image/<?php echo htmlspecialchars($w['Thumbnail']); ?>"
             alt="<?php echo htmlspecialchars($w['P_name']); ?>"
             onerror="this.src='image/LOGO.jpeg'"/>
        <div class="wish-card-body">
          <div class="wish-card-name"><?php echo htmlspecialchars($w['P_name']); ?></div>
          <div class="wish-card-price">₹<?php echo number_format($w['Price'], 0); ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <i class="fa-regular fa-heart"></i>
      <p>Your wishlist is empty.</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- LOGOUT -->
  <a href="logout.php" class="logout-btn">
    <i class="fa-solid fa-right-from-bracket"></i> Sign Out
  </a>

</div>
</body>
</html>