<?php
session_start();
require 'includes/db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// ── ADD TO CART ──────────────────────────────────────────
if ($action === 'add') {
    if (!isset($_SESSION['user_id'])) {
        header("Location: user_login.php");
        exit();
    }
    if (!isset($_GET['id'])) { header("Location: index.php"); exit(); }

    $C_id = (int)$_SESSION['user_id'];
    $P_id = (int)$_GET['id'];

    $check = mysqli_query($conn,
        "SELECT cart_id, quantity FROM cart WHERE C_id='$C_id' AND P_id='$P_id'");

    if (mysqli_num_rows($check) > 0) {
        $row     = mysqli_fetch_assoc($check);
        $new_qty = $row['quantity'] + 1;
        mysqli_query($conn,
            "UPDATE cart SET quantity='$new_qty' WHERE cart_id='{$row['cart_id']}'");
    } else {
        mysqli_query($conn,
            "INSERT INTO cart (C_id, P_id, quantity) VALUES ('$C_id', '$P_id', 1)");
    }

    header("Location: product_detail.php?id=$P_id&added=1");
    exit();
}

// ── UPDATE QUANTITY (AJAX) ───────────────────────────────
if ($action === 'update') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit(); }

    $cart_id = (int)$_GET['cart_id'];
    $qty     = (int)$_GET['qty'];
    $C_id    = (int)$_SESSION['user_id'];
    if ($qty < 1) $qty = 1;

    mysqli_query($conn,
        "UPDATE cart SET quantity='$qty' WHERE cart_id='$cart_id' AND C_id='$C_id'");
    echo json_encode(['success' => true]);
    exit();
}

// ── REMOVE ITEM (AJAX) ───────────────────────────────────
if ($action === 'remove') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit(); }

    $cart_id = (int)$_GET['cart_id'];
    $C_id    = (int)$_SESSION['user_id'];

    mysqli_query($conn,
        "DELETE FROM cart WHERE cart_id='$cart_id' AND C_id='$C_id'");
    echo json_encode(['success' => mysqli_affected_rows($conn) > 0]);
    exit();
}

// ── VIEW CART PAGE ───────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php?redirect=cart_handler.php");
    exit();
}

$C_id = (int)$_SESSION['user_id'];

$result = mysqli_query($conn,
    "SELECT c.cart_id, c.quantity, p.P_id, p.P_name, p.Price, p.Thumbnail
     FROM cart c
     JOIN product p ON c.P_id = p.P_id
     WHERE c.C_id = '$C_id'
     ORDER BY c.added_at DESC");

$items       = [];
$grand_total = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $row['subtotal'] = $row['Price'] * $row['quantity'];
    $grand_total    += $row['subtotal'];
    $items[]         = $row;
}

$cart_count = count($items);
$wish_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM wishlist WHERE C_id='$C_id'"))['n'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Cart — BVV LUXE</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    body { font-family:'Montserrat',sans-serif; background:#f9f7f4; color:#1a1a1a; }

    .cart-page { max-width:1100px; margin:0 auto; padding:48px 32px; display:flex; gap:40px; align-items:flex-start; }

    /* LEFT */
    .cart-items   { flex:1; }
    .cart-heading { font-family:'Cormorant Garamond',serif; font-size:32px; font-weight:400; margin-bottom:6px; }
    .cart-sub     { font-size:12px; color:#888; letter-spacing:0.05em; margin-bottom:32px; }

    /* Empty */
    .cart-empty    { text-align:center; padding:80px 20px; }
    .cart-empty i  { font-size:48px; color:#ddd; margin-bottom:20px; display:block; }
    .cart-empty p  { font-size:14px; color:#888; margin-bottom:24px; }
    .btn-shop      { display:inline-block; padding:13px 32px; background:#1a1a1a; color:#fff; font-size:11px; font-weight:600; letter-spacing:0.14em; text-transform:uppercase; text-decoration:none; transition:background 0.2s; }
    .btn-shop:hover { background:#8b7355; }

    /* Item row */
    .cart-item { display:flex; align-items:center; gap:20px; background:#fff; margin-bottom:2px; padding:18px 20px; }
    .cart-item-img { width:90px; height:90px; object-fit:contain; background:#f5f4f2; flex-shrink:0; padding:8px; }
    .cart-item-info { flex:1; }
    .cart-item-name  { font-size:14px; font-weight:500; color:#1a1a1a; margin-bottom:4px; text-decoration:none; display:block; }
    .cart-item-name:hover { color:#8b7355; }
    .cart-item-price { font-size:13px; color:#555; margin-bottom:10px; }

    .qty-wrap { display:flex; align-items:center; border:1px solid #e4e0da; width:fit-content; }
    .qty-btn  { width:30px; height:30px; background:#f5f4f2; border:none; font-size:14px; cursor:pointer; display:flex; align-items:center; justify-content:center; color:#1a1a1a; transition:background 0.2s; }
    .qty-btn:hover { background:#e8e5e0; }
    .qty-num  { width:36px; height:30px; text-align:center; font-size:13px; font-family:'Montserrat',sans-serif; border:none; border-left:1px solid #e4e0da; border-right:1px solid #e4e0da; outline:none; background:#fff; }

    .cart-item-subtotal { font-size:14px; font-weight:600; color:#1a1a1a; min-width:100px; text-align:right; }
    .btn-remove { background:none; border:none; font-size:16px; color:#ccc; cursor:pointer; transition:color 0.2s; padding:4px; }
    .btn-remove:hover { color:#c8405a; }

    /* RIGHT summary */
    .cart-summary  { width:320px; flex-shrink:0; background:#fff; padding:28px 24px; position:sticky; top:80px; }
    .summary-title { font-family:'Cormorant Garamond',serif; font-size:20px; font-weight:400; margin-bottom:24px; padding-bottom:16px; border-bottom:1px solid #eee; }
    .summary-row   { display:flex; justify-content:space-between; font-size:13px; color:#555; margin-bottom:12px; }
    .summary-divider { height:1px; background:#eee; margin:16px 0; }
    .summary-total { display:flex; justify-content:space-between; font-size:15px; font-weight:600; color:#1a1a1a; margin-bottom:24px; }

    .btn-checkout { display:flex; width:100%; padding:15px; background:#1a1a1a; color:#fff; font-family:'Montserrat',sans-serif; font-size:11px; font-weight:600; letter-spacing:0.15em; text-transform:uppercase; border:none; cursor:pointer; text-align:center; text-decoration:none; align-items:center; justify-content:center; gap:10px; transition:background 0.2s; }
    .btn-checkout:hover { background:#8b7355; }

    .btn-continue { display:block; text-align:center; font-size:11px; color:#888; text-decoration:none; margin-top:14px; letter-spacing:0.06em; transition:color 0.2s; }
    .btn-continue:hover { color:#1a1a1a; }
    .summary-note { font-size:11px; color:#aaa; text-align:center; margin-top:16px; line-height:1.6; }

    /* Nav */
    .icon-wrap { position:relative; display:inline-flex; }
    .nav-badge { position:absolute; top:-8px; right:-8px; background:#c8405a; color:#fff; font-size:9px; width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; }

    /* Toast */
    .toast { position:fixed; bottom:28px; right:28px; background:#1a1a1a; color:#fff; padding:14px 20px; font-size:12px; letter-spacing:0.06em; border-radius:2px; display:flex; align-items:center; gap:10px; transform:translateY(80px); opacity:0; transition:all 0.3s ease; z-index:999; }
    .toast.show { transform:translateY(0); opacity:1; }

    @media (max-width:768px) { .cart-page{flex-direction:column;padding:24px 16px;} .cart-summary{width:100%;position:static;} }
  </style>
</head>
<body>

<!-- Navbar -->
<header class="navbar">
  <div class="nav-left">
    <button class="menu-btn"><i class="fa-solid fa-bars"></i></button>
    <span class="menu-label">Menu</span>
    <button class="search-btn"><i class="fa-solid fa-magnifying-glass"></i></button>
    <span class="search-label">Search</span>
  </div>
  <div class="nav-center">
    <a href="index.php">
      <img src="image/LOGO.jpeg" alt="BVV LUXE" class="brand-logo"/>
      BVV LUXE
    </a>
  </div>
  <div class="nav-right">
    <a href="cart_handler.php" class="icon-wrap" style="color:#1a1a1a;">
      <i class="fa-solid fa-cart-shopping"></i>
      <?php if ($cart_count > 0): ?>
        <span class="nav-badge"><?php echo $cart_count; ?></span>
      <?php endif; ?>
    </a>
    <a href="wishlist.php" class="icon-wrap" style="color:#1a1a1a;">
      <i class="fa-<?php echo $wish_count > 0 ? 'solid' : 'regular'; ?> fa-heart"
         <?php echo $wish_count > 0 ? 'style="color:#c8405a;"' : ''; ?>></i>
      <?php if ($wish_count > 0): ?>
        <span class="nav-badge"><?php echo $wish_count; ?></span>
      <?php endif; ?>
    </a>
    <a href="profile.php" style="color:#1a1a1a;" title="My Profile">
      <i class="fa-solid fa-user"></i>
    </a>
  </div>
</header>

<div class="cart-page">

  <!-- LEFT: Items -->
  <div class="cart-items">
    <h1 class="cart-heading">My Cart</h1>
    <p class="cart-sub">
      <?php echo $cart_count; ?> item<?php echo $cart_count != 1 ? 's' : ''; ?>
      · Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
    </p>

    <?php if (empty($items)): ?>
      <div class="cart-empty">
        <i class="fa-solid fa-bag-shopping"></i>
        <p>Your cart is empty.<br/>Discover our luxury collection.</p>
        <a href="index.php" class="btn-shop">Browse Bags</a>
      </div>
    <?php else: ?>
      <?php foreach ($items as $item): ?>
        <div class="cart-item" id="item-<?php echo $item['cart_id']; ?>">
          <a href="product_detail.php?id=<?php echo $item['P_id']; ?>">
            <img src="image/<?php echo $item['Thumbnail']; ?>"
                 alt="<?php echo $item['P_name']; ?>" class="cart-item-img"/>
          </a>
          <div class="cart-item-info">
            <a href="product_detail.php?id=<?php echo $item['P_id']; ?>" class="cart-item-name">
              <?php echo $item['P_name']; ?>
            </a>
            <p class="cart-item-price">&#8377;<?php echo number_format($item['Price'], 2); ?> each</p>
            <div class="qty-wrap">
              <button class="qty-btn" onclick="changeQty(<?php echo $item['cart_id']; ?>, -1)">−</button>
              <input class="qty-num" type="text"
                     value="<?php echo $item['quantity']; ?>"
                     id="qty-<?php echo $item['cart_id']; ?>" readonly/>
              <button class="qty-btn" onclick="changeQty(<?php echo $item['cart_id']; ?>, 1)">+</button>
            </div>
          </div>
          <div class="cart-item-subtotal" id="sub-<?php echo $item['cart_id']; ?>">
            &#8377;<?php echo number_format($item['subtotal'], 2); ?>
          </div>
          <button class="btn-remove" onclick="removeItem(<?php echo $item['cart_id']; ?>)" title="Remove">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- RIGHT: Summary -->
  <?php if (!empty($items)): ?>
  <div class="cart-summary">
    <h2 class="summary-title">Order Summary</h2>
    <div class="summary-row">
      <span>Subtotal (<?php echo $cart_count; ?> items)</span>
      <span id="summary-subtotal">&#8377;<?php echo number_format($grand_total, 2); ?></span>
    </div>
    <div class="summary-row">
      <span>Shipping</span>
      <span style="color:#4a7c59;font-weight:500;">Free</span>
    </div>
    <div class="summary-divider"></div>
    <div class="summary-total">
      <span>Total</span>
      <span id="summary-total">&#8377;<?php echo number_format($grand_total, 2); ?></span>
    </div>
    <a href="checkout.php" class="btn-checkout">
      <i class="fa-solid fa-lock"></i> Proceed to Checkout
    </a>
    <a href="index.php" class="btn-continue">← Continue Shopping</a>
    <p class="summary-note">
      <i class="fa-solid fa-shield-halved" style="color:#8b7355;"></i>
      Secure checkout · Free returns
    </p>
  </div>
  <a href="checkout.php" style="display:block; ...">
  <i class="fa-solid fa-lock"></i> Proceed to Checkout
</a>
  <?php endif; ?>

</div>

<div class="toast" id="toast">
  <i class="fa-solid fa-check"></i>
  <span id="toast-msg">Cart updated</span>
</div>

<script>
const unitPrices = {
  <?php foreach ($items as $item): ?>
    <?php echo $item['cart_id']; ?>: <?php echo $item['Price']; ?>,
  <?php endforeach; ?>
};

function showToast(msg) {
  const t = document.getElementById('toast');
  document.getElementById('toast-msg').textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2500);
}

function changeQty(cartId, delta) {
  const qtyEl = document.getElementById('qty-' + cartId);
  let qty = parseInt(qtyEl.value) + delta;
  if (qty < 1) qty = 1;

  fetch('cart_handler.php?action=update&cart_id=' + cartId + '&qty=' + qty)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        qtyEl.value = qty;
        document.getElementById('sub-' + cartId).innerHTML =
          '&#8377;' + (unitPrices[cartId] * qty).toLocaleString('en-IN', {minimumFractionDigits:2});
        recalcTotal();
        showToast('Cart updated');
      }
    });
}

function removeItem(cartId) {
  fetch('cart_handler.php?action=remove&cart_id=' + cartId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        document.getElementById('item-' + cartId).remove();
        delete unitPrices[cartId];
        recalcTotal();
        showToast('Item removed from cart');
        if (Object.keys(unitPrices).length === 0) setTimeout(() => location.reload(), 800);
      }
    });
}

function recalcTotal() {
  let total = 0;
  document.querySelectorAll('.cart-item').forEach(item => {
    const cartId = item.id.replace('item-', '');
    const qty    = parseInt(document.getElementById('qty-' + cartId)?.value || 0);
    total += (unitPrices[cartId] || 0) * qty;
  });
  const fmt = total.toLocaleString('en-IN', {minimumFractionDigits:2});
  document.getElementById('summary-subtotal').innerHTML = '&#8377;' + fmt;
  document.getElementById('summary-total').innerHTML    = '&#8377;' + fmt;
}
</script>
</body>
</html>