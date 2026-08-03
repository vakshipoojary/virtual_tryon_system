<?php
session_start();
require 'includes/db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// ── TOGGLE WISHLIST (AJAX) ───────────────────────────────
if ($action === 'toggle') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success'=>false, 'login_required'=>true]);
        exit();
    }

    $C_id = (int)$_SESSION['user_id'];
    $P_id = (int)$_GET['id'];

    $check = mysqli_query($conn,
        "SELECT wishlist_id FROM wishlist WHERE C_id='$C_id' AND P_id='$P_id'");

    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn,
            "DELETE FROM wishlist WHERE C_id='$C_id' AND P_id='$P_id'");
        $wishlisted = false;
    } else {
        mysqli_query($conn,
            "INSERT INTO wishlist (C_id, P_id) VALUES ('$C_id', '$P_id')");
        $wishlisted = true;
    }

    $cnt = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as n FROM wishlist WHERE C_id='$C_id'"));

    echo json_encode([
        'success'    => true,
        'wishlisted' => $wishlisted,
        'count'      => (int)$cnt['n']
    ]);
    exit();
}

// ── REMOVE FROM WISHLIST (AJAX) ──────────────────────────
if ($action === 'remove') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success'=>false]);
        exit();
    }

    $C_id = (int)$_SESSION['user_id'];
    $P_id = (int)$_GET['id'];

    mysqli_query($conn,
        "DELETE FROM wishlist WHERE C_id='$C_id' AND P_id='$P_id'");

    $cnt = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as n FROM wishlist WHERE C_id='$C_id'"));

    echo json_encode([
        'success' => mysqli_affected_rows($conn) >= 0,
        'count'   => (int)$cnt['n']
    ]);
    exit();
}

// ── VIEW WISHLIST PAGE ───────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php?redirect=wishlist.php");
    exit();
}

$C_id = (int)$_SESSION['user_id'];

$result = mysqli_query($conn,
    "SELECT w.wishlist_id, w.P_id, p.P_name, p.Price, p.Thumbnail, c.Cat_name
     FROM wishlist w
     JOIN product p ON w.P_id = p.P_id
     JOIN category c ON p.Cat_id = c.Cat_id
     WHERE w.C_id = '$C_id'
     ORDER BY w.added_at DESC");

$items = [];
while ($row = mysqli_fetch_assoc($result)) $items[] = $row;

$wish_count = count($items);
$cart_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM cart WHERE C_id='$C_id'"))['n'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Wishlist — BVV LUXE</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    body { font-family:'Montserrat',sans-serif; background:#f9f7f4; color:#1a1a1a; }
    .wishlist-page { max-width:1100px; margin:0 auto; padding:48px 32px; }
    .page-heading  { font-family:'Cormorant Garamond',serif; font-size:32px; font-weight:400; margin-bottom:6px; }
    .page-sub      { font-size:12px; color:#888; letter-spacing:0.05em; margin-bottom:36px; }

    /* Empty */
    .empty-state   { text-align:center; padding:80px 20px; }
    .empty-state i { font-size:52px; color:#ddd; margin-bottom:20px; display:block; }
    .empty-state p { font-size:14px; color:#888; margin-bottom:24px; }
    .btn-browse    { display:inline-block; padding:13px 32px; background:#1a1a1a; color:#fff; font-size:11px; font-weight:600; letter-spacing:0.14em; text-transform:uppercase; text-decoration:none; transition:background 0.2s; }
    .btn-browse:hover { background:#8b7355; }

    /* Grid */
    .wishlist-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:0; }
    .wish-card { position:relative; background:#f5f4f2; border-right:1px solid #f0ece6; border-bottom:1px solid #f0ece6; cursor:pointer; transition:background 0.2s; }
    .wish-card:hover { background:#eeece9; }
    .wish-card:nth-child(4n) { border-right:none; }

    .wish-img-wrap { position:relative; width:100%; aspect-ratio:3/3.5; overflow:hidden; background:#f0ede8; display:flex; align-items:center; justify-content:center; }
    .wish-img { width:85%; height:85%; object-fit:contain; transition:transform 0.4s ease; }
    .wish-card:hover .wish-img { transform:scale(1.04); }

    .wish-remove-btn { position:absolute; top:14px; right:14px; width:36px; height:36px; border-radius:50%; background:#fff; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:16px; color:#c8405a; box-shadow:0 2px 8px rgba(0,0,0,0.12); transition:all 0.2s; z-index:2; }
    .wish-remove-btn:hover { transform:scale(1.1); background:#fff0f3; }

    .wish-info  { padding:14px 16px 20px 16px; background:#fff; }
    .wish-cat   { font-size:10px; letter-spacing:0.1em; text-transform:uppercase; color:#aaa; margin-bottom:5px; }
    .wish-name  { font-size:13px; font-weight:400; color:#1a1a1a; margin-bottom:5px; }
    .wish-price { font-size:12.5px; color:#444; margin-bottom:12px; }

    .btn-add-cart { width:100%; padding:10px; background:#1a1a1a; color:#fff; font-size:11px; font-weight:600; letter-spacing:0.1em; text-transform:uppercase; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:background 0.2s; }
    .btn-add-cart:hover { background:#8b7355; }

    /* Nav */
    .icon-wrap { position:relative; display:inline-flex; }
    .nav-badge { position:absolute; top:-8px; right:-8px; background:#c8405a; color:#fff; font-size:9px; width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; }

    /* Toast */
    .toast { position:fixed; bottom:28px; right:28px; background:#1a1a1a; color:#fff; padding:14px 20px; font-size:12px; letter-spacing:0.06em; border-radius:2px; display:flex; align-items:center; gap:10px; transform:translateY(80px); opacity:0; transition:all 0.3s ease; z-index:999; }
    .toast.show { transform:translateY(0); opacity:1; }

    @media (max-width:768px) { .wishlist-grid{grid-template-columns:repeat(2,1fr);} .wishlist-page{padding:24px 16px;} }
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
      <i class="fa-solid fa-heart" style="color:#c8405a;"></i>
      <?php if ($wish_count > 0): ?>
        <span class="nav-badge"><?php echo $wish_count; ?></span>
      <?php endif; ?>
    </a>
    <a href="profile.php" style="color:#1a1a1a;" title="My Profile">
      <i class="fa-solid fa-user"></i>
    </a>
  </div>
</header>

<div class="wishlist-page">
  <h1 class="page-heading">My Wishlist</h1>
  <p class="page-sub">
    <?php echo $wish_count; ?> saved item<?php echo $wish_count != 1 ? 's' : ''; ?>
    · <?php echo htmlspecialchars($_SESSION['user_name']); ?>
  </p>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <i class="fa-regular fa-heart"></i>
      <p>Your wishlist is empty.<br/>Save items you love by clicking the heart icon.</p>
      <a href="index.php" class="btn-browse">Browse Collection</a>
    </div>
  <?php else: ?>
    <div class="wishlist-grid">
      <?php foreach ($items as $item): ?>
        <div class="wish-card" id="wish-<?php echo $item['P_id']; ?>"
             onclick="window.location='product_detail.php?id=<?php echo $item['P_id']; ?>'">
          <div class="wish-img-wrap">
            <button class="wish-remove-btn"
                    onclick="event.stopPropagation(); removeWish(<?php echo $item['P_id']; ?>)"
                    title="Remove from wishlist">
              <i class="fa-solid fa-heart"></i>
            </button>
            <img src="image/<?php echo $item['Thumbnail']; ?>"
                 alt="<?php echo $item['P_name']; ?>" class="wish-img"/>
          </div>
          <div class="wish-info">
            <p class="wish-cat"><?php echo $item['Cat_name']; ?></p>
            <p class="wish-name"><?php echo $item['P_name']; ?></p>
            <p class="wish-price">&#8377;<?php echo number_format($item['Price'], 2); ?></p>
            <button class="btn-add-cart"
                    onclick="event.stopPropagation(); window.location='cart_handler.php?action=add&id=<?php echo $item['P_id']; ?>'">
              <i class="fa-solid fa-cart-shopping"></i> Add to Cart
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="toast" id="toast">
  <i class="fa-solid fa-heart-crack"></i>
  <span id="toast-msg">Removed from wishlist</span>
</div>

<script>
function showToast(msg) {
  const t = document.getElementById('toast');
  document.getElementById('toast-msg').textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2500);
}

function removeWish(pId) {
  fetch('wishlist.php?action=remove&id=' + pId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        document.getElementById('wish-' + pId).remove();
        showToast('Removed from wishlist');
        if (document.querySelectorAll('.wish-card').length === 0) {
          setTimeout(() => location.reload(), 800);
        }
      }
    });
}
</script>
</body>
</html>