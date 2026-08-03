<?php
session_start();
require 'includes/db.php';

if (!isset($_GET['id'])) { 
    header("Location: index.php"); 
    exit(); 
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

$result = mysqli_query($conn,
    "SELECT p.*, c.Cat_name 
     FROM product p 
     JOIN category c ON p.Cat_id = c.Cat_id 
     WHERE p.P_id='$id'"
);

$product = mysqli_fetch_assoc($result);

if (!$product) { 
    header("Location: index.php"); 
    exit(); 
}

$spinPrefix = !empty($product['SpinPrefix']) 
    ? $product['SpinPrefix'] 
    : preg_replace('/_\d+$/', '', pathinfo($product['Thumbnail'], PATHINFO_FILENAME));

$spinFrames = !empty($product['SpinFrames']) 
    ? (int)$product['SpinFrames'] 
    : 37;

$cart_count    = 0;
$wish_count    = 0;
$is_wishlisted = false;

if (isset($_SESSION['user_id'])) {

    $C_id = (int)$_SESSION['user_id'];

    $cart_count = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as n FROM cart WHERE C_id='$C_id'")
    )['n'];

    $wish_count = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as n FROM wishlist WHERE C_id='$C_id'")
    )['n'];

    $wcheck = mysqli_query(
        $conn,
        "SELECT wishlist_id FROM wishlist WHERE C_id='$C_id' AND P_id='{$product['P_id']}'"
    );

    $is_wishlisted = mysqli_num_rows($wcheck) > 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['P_name']; ?> - BVV LUXE</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/spritespin@4.0.11/release/spritespin.min.js"></script>

    <style>
        /* ── Image Zoom ── */
        .zoom-container { position:relative; overflow:hidden; cursor:zoom-in; }
        .zoom-container img { transition:transform 0.25s ease; }
        .zoom-container:hover img { transform:scale(2); }

        .detail-container  { display:flex; gap:60px; padding:50px 80px; min-height:80vh; background:#fff; }
        .detail-img-wrap   { flex:1; background-color:#f5f4f2; display:flex; align-items:center; justify-content:center; padding:40px; min-height:500px; position:relative; }
        .detail-img-wrap img { max-width:100%; max-height:500px; object-fit:contain; }
        .detail-info       { flex:1; display:flex; flex-direction:column; justify-content:center; gap:20px; }
        .detail-category   { font-size:11px; letter-spacing:0.15em; text-transform:uppercase; color:#888; }
        .detail-name       { font-size:28px; font-weight:400; font-family:'Cormorant Garamond',serif; color:#1a1a1a; }
        .detail-price      { font-size:18px; font-weight:500; color:#1a1a1a; }
        .detail-desc       { font-size:13px; color:#666; line-height:1.8; border-top:1px solid #eee; padding-top:20px; }
        .detail-dimensions { font-size:12px; color:#888; display:flex; gap:20px; }
        .detail-dimensions span { background:#f5f4f2; padding:6px 14px; border-radius:2px; }
        .detail-actions    { display:flex; flex-direction:column; gap:12px; margin-top:10px; }

        /* ── All 4 action buttons — unified black style ── */
        .btn-tryon,
        .btn-cart,
        .btn-compare,
        .size-compare-btn {
            padding: 16px;
            background: #1a1a1a;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background 0.2s;
        }
        .btn-tryon:hover,
        .btn-cart:hover,
        .btn-compare:hover,
        .size-compare-btn:hover {
            background: #3a3a3a;
        }
        /* Special state: when this product is already added to compare */
        .btn-compare.compared {
            background: #8b7355;
            color: #fff;
            border: none;
        }
        .btn-compare.compared:hover { background: #7a6245; }

        /* ── Size Compare Overlay ── */
        .sc-overlay { display:none; position:fixed; inset:0; background:#f5f4f2; z-index:1001; flex-direction:column; }
        .sc-overlay.show { display:flex; }
        .sc-header { display:flex; align-items:center; justify-content:space-between; padding:18px 28px; background:#fff; border-bottom:1px solid #e8e2da; flex-shrink:0; }
        .sc-header-title { font-family:'Cormorant Garamond',serif; font-size:20px; font-weight:400; color:#1a1a1a; }
        .sc-header-sub { font-size:11px; color:#aaa; letter-spacing:0.08em; margin-top:2px; }
        .sc-close-btn { width:36px; height:36px; border-radius:50%; background:#f5f4f2; border:none; cursor:pointer; font-size:16px; color:#555; display:flex; align-items:center; justify-content:center; transition:all 0.2s; }
        .sc-close-btn:hover { background:#1a1a1a; color:#fff; }
        .sc-body { display:flex; flex:1; overflow:hidden; }
        .sc-canvas-wrap { flex:1; position:relative; overflow:hidden; background:#ffffff; }
        .sc-canvas { position:relative; width:100%; height:100%; background:#ffffff; }
        .sc-bag-img { position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); max-height:75%; max-width:55%; object-fit:contain; pointer-events:none; user-select:none; }
        .sc-hint { position:absolute; bottom:18px; left:50%; transform:translateX(-50%); font-size:11px; color:#bbb; letter-spacing:0.08em; white-space:nowrap; }
        .sc-item { position:absolute; cursor:grab; user-select:none; touch-action:none; }
        .sc-item:active { cursor:grabbing; }
        .sc-item img { display:block; pointer-events:none; filter:drop-shadow(0 3px 8px rgba(0,0,0,0.2)); }
        .sc-item .sc-item-label { text-align:center; font-size:10px; color:#888; letter-spacing:0.06em; margin-top:4px; text-transform:uppercase; }
        .sc-item-frame { position:relative; }
        .sc-item.selected .sc-item-frame { outline:1.5px solid #8b7355; outline-offset:3px; border-radius:3px; }
        .sc-rotate-handle { position:absolute; bottom:-24px; left:50%; transform:translateX(-50%); width:22px; height:22px; background:#1a1a1a; border:none; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:10px; cursor:grab; color:#fff; box-shadow:0 1px 4px rgba(0,0,0,0.25); }
        .sc-rotate-handle:active { cursor:grabbing; }
        .sc-item-remove { position:absolute; top:-10px; right:-10px; width:20px; height:20px; background:#c8405a; border:none; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:10px; cursor:pointer; color:#fff; box-shadow:0 1px 4px rgba(0,0,0,0.2); z-index:10; line-height:1; }
        .sc-item-remove:hover { background:#a0304a; }
        .sc-sidebar { width:200px; background:#fff; border-left:1px solid #e8e2da; display:flex; flex-direction:column; flex-shrink:0; overflow-y:auto; }
        .sc-sidebar-title { font-size:10px; letter-spacing:0.12em; text-transform:uppercase; color:#aaa; padding:18px 18px 8px; }
        .sc-obj-card { display:flex; flex-direction:column; align-items:center; gap:6px; padding:14px 12px; cursor:pointer; border-bottom:0.5px solid #f0ece8; transition:background 0.15s; }
        .sc-obj-card:hover { background:#fafaf9; }
        .sc-obj-card.active { background:#f5f4f2; border-left:2px solid #8b7355; }
        .sc-obj-card img { width:54px; height:54px; object-fit:contain; filter:drop-shadow(0 2px 4px rgba(0,0,0,0.12)); }
        .sc-obj-card span { font-size:11px; color:#555; letter-spacing:0.05em; text-align:center; }
        .sc-obj-card .sc-obj-size { font-size:10px; color:#bbb; }
        .sc-reset-btn { margin:12px; padding:10px; font-size:11px; letter-spacing:0.08em; text-transform:uppercase; background:none; border:1px solid #e0dbd4; cursor:pointer; color:#888; border-radius:2px; transition:all 0.2s; }
        .sc-reset-btn:hover { background:#1a1a1a; color:#fff; border-color:#1a1a1a; }

        /* Compare tray */
        .compare-tray { position:fixed; bottom:0; left:0; right:0; background:#fff; border-top:1.5px solid #e8e2da; box-shadow:0 -4px 20px rgba(0,0,0,0.08); padding:16px 80px; display:flex; align-items:center; gap:20px; z-index:997; transform:translateY(100%); transition:transform 0.3s ease; }
        .compare-tray.show { transform:translateY(0); }
        .compare-tray-label { font-size:11px; letter-spacing:0.12em; text-transform:uppercase; color:#888; white-space:nowrap; }
        .compare-slots { display:flex; gap:16px; flex:1; }
        .compare-slot { width:80px; height:80px; border:1.5px dashed #d0c8be; border-radius:2px; display:flex; align-items:center; justify-content:center; position:relative; background:#fafaf9; overflow:hidden; }
        .compare-slot img { width:100%; height:100%; object-fit:cover; }
        .compare-slot .slot-remove { position:absolute; top:2px; right:2px; width:18px; height:18px; background:#1a1a1a; border-radius:50%; border:none; cursor:pointer; font-size:9px; color:#fff; display:flex; align-items:center; justify-content:center; }
        .compare-slot-empty { font-size:10px; color:#bbb; text-align:center; line-height:1.4; padding:4px; }
        .btn-compare-now { padding:12px 28px; background:#1a1a1a; color:#fff; font-size:11px; font-weight:600; letter-spacing:0.12em; text-transform:uppercase; border:none; cursor:pointer; white-space:nowrap; transition:background 0.2s; }
        .btn-compare-now:hover { background:#8b7355; }
        .btn-compare-now:disabled { background:#ccc; cursor:not-allowed; }
        .compare-tray-close { font-size:16px; color:#aaa; cursor:pointer; margin-left:8px; background:none; border:none; }
        .compare-tray-close:hover { color:#1a1a1a; }

        /* Compare modal */
        .compare-modal-overlay { display:none; position:fixed; inset:0; background:rgba(26,26,26,0.6); backdrop-filter:blur(4px); z-index:1000; align-items:flex-start; justify-content:center; overflow-y:auto; padding:40px 20px; }
        .compare-modal-overlay.show { display:flex; }
        .compare-modal { background:#fff; width:100%; max-width:860px; margin:auto; position:relative; animation:modalIn 0.28s ease both; }
        .compare-modal-header { padding:28px 36px 0; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:20px; }
        .compare-modal-header h2 { font-family:'Cormorant Garamond',serif; font-size:24px; font-weight:400; color:#1a1a1a; }
        .compare-modal-close { font-size:18px; color:#aaa; cursor:pointer; background:none; border:none; }
        .compare-modal-close:hover { color:#1a1a1a; }
        .compare-table { width:100%; border-collapse:collapse; }
        .compare-table th, .compare-table td { padding:14px 20px; text-align:left; border-bottom:1px solid #f0ece8; font-size:13px; }
        .compare-table th { background:#fafaf9; font-size:10px; letter-spacing:0.12em; text-transform:uppercase; color:#888; font-weight:600; width:33%; }
        .compare-table td { color:#1a1a1a; vertical-align:top; }
        .compare-table tr:last-child td, .compare-table tr:last-child th { border-bottom:none; }
        .compare-product-img { width:100%; max-height:160px; object-fit:contain; background:#f5f4f2; padding:12px; margin-bottom:10px; }
        .compare-product-name { font-family:'Cormorant Garamond',serif; font-size:17px; font-weight:500; color:#1a1a1a; }
        .compare-product-price { font-size:14px; color:#8b7355; font-weight:600; margin-top:4px; }
        .compare-na { color:#ccc; font-style:italic; }

        .back-link { display:inline-flex; align-items:center; gap:6px; font-size:12px; letter-spacing:0.08em; color:#888; margin-bottom:10px; text-decoration:none; }
        .back-link:hover { color:#1a1a1a; }
        .detail-wishlist-btn { position:absolute; top:16px; right:16px; width:40px; height:40px; border-radius:50%; background:#fff; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:18px; box-shadow:0 2px 8px rgba(0,0,0,0.12); transition:all 0.2s; z-index:2; }
        .detail-wishlist-btn:hover { transform:scale(1.1); }
        .icon-wrap { position:relative; display:inline-flex; align-items:center; }
        .nav-badge { position:absolute; top:-8px; right:-8px; background:#c8405a; color:#fff; font-size:9px; width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; }
        .added-banner { background:#f0fff4; border:1px solid #b7e4c7; color:#4a7c59; padding:12px 20px; font-size:12px; display:flex; align-items:center; gap:10px; }
        .toast { position:fixed; bottom:28px; right:28px; background:#1a1a1a; color:#fff; padding:14px 20px; font-size:12px; letter-spacing:0.06em; border-radius:2px; display:flex; align-items:center; gap:10px; transform:translateY(80px); opacity:0; transition:all 0.3s ease; z-index:998; }
        .toast.show { transform:translateY(0); opacity:1; }
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(26,26,26,0.55); backdrop-filter:blur(3px); z-index:999; align-items:center; justify-content:center; }
        .modal-overlay.show { display:flex; }
        .modal-box { background:#fff; width:100%; max-width:420px; padding:48px 40px; text-align:center; position:relative; animation:modalIn 0.28s ease both; }
        @keyframes modalIn { from{opacity:0;transform:scale(0.95) translateY(12px);}to{opacity:1;transform:scale(1) translateY(0);} }
        .modal-close { position:absolute; top:16px; right:20px; font-size:18px; color:#aaa; cursor:pointer; }
        .modal-close:hover { color:#1a1a1a; }
        .modal-icon { width:56px; height:56px; border-radius:50%; background:#f5f4f2; display:flex; align-items:center; justify-content:center; margin:0 auto 20px auto; font-size:22px; color:#8b7355; }
        .modal-title { font-family:'Cormorant Garamond',serif; font-size:26px; font-weight:400; color:#1a1a1a; margin-bottom:10px; }
        .modal-text { font-size:13px; color:#888; line-height:1.7; margin-bottom:28px; }
        .modal-btn-login { display:block; width:100%; padding:14px; background:#1a1a1a; color:#fff; font-size:11px; font-weight:600; letter-spacing:0.14em; text-transform:uppercase; text-decoration:none; text-align:center; transition:background 0.2s; margin-bottom:12px; }
        .modal-btn-login:hover { background:#8b7355; }
        .modal-btn-cancel { font-size:12px; color:#aaa; cursor:pointer; background:none; border:none; letter-spacing:0.06em; }
        .modal-btn-cancel:hover { color:#1a1a1a; }
    </style>
</head>
<body>

<?php if (isset($_GET['added'])): ?>
<div class="added-banner">
  <i class="fa-solid fa-circle-check"></i>
  Item added to your cart!
  <a href="cart_handler.php" style="color:#4a7c59;font-weight:600;margin-left:6px;">View Cart →</a>
</div>
<?php endif; ?>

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
      <span class="nav-badge" id="cart-badge" style="<?php echo $cart_count > 0 ? '' : 'display:none;'; ?>"><?php echo $cart_count; ?></span>
    </a>
    <a href="wishlist.php" class="icon-wrap" style="color:#1a1a1a;">
      <i class="fa-<?php echo $wish_count > 0 ? 'solid' : 'regular'; ?> fa-heart" id="nav-wish-icon" <?php echo $wish_count > 0 ? 'style="color:#c8405a;"' : ''; ?>></i>
      <span class="nav-badge" id="wish-badge" style="<?php echo $wish_count > 0 ? '' : 'display:none;'; ?>"><?php echo $wish_count; ?></span>
    </a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="profile.php" style="color:#1a1a1a;" title="My Profile"><i class="fa-solid fa-user"></i></a>
    <?php else: ?>
      <a href="user_login.php" style="color:#1a1a1a;" title="Sign in"><i class="fa-regular fa-user"></i></a>
    <?php endif; ?>
  </div>
</header>

<div class="detail-container">
  <div class="detail-img-wrap">
    <button class="detail-wishlist-btn" id="wish-btn" onclick="toggleWishlist()">
      <i class="fa-<?php echo $is_wishlisted ? 'solid' : 'regular'; ?> fa-heart" style="color:<?php echo $is_wishlisted ? '#c8405a' : '#555'; ?>;"></i>
    </button>

    <div class="zoom-container">
      <img id="main-image"
           src="image/<?php echo $product['Thumbnail']; ?>"
           style="max-width:100%; max-height:500px; object-fit:contain;" />
    </div>

    <div id="360-view" style="width:100%; height:500px; display:none;"></div>
    <button id="btn-360" 
        style="position:absolute;bottom:20px;left:50%;transform:translateX(-50%);
               padding:10px 18px;background:#1a1a1a;color:#fff;border:none;
               cursor:pointer;font-size:12px;letter-spacing:0.1em;">
      🔄 180 VIEW
    </button>
    <button id="btn-back-image" 
        style="display:none;position:absolute;bottom:20px;left:50%;
               transform:translateX(-50%);padding:10px 18px;background:#8b7355;
               color:#fff;border:none;cursor:pointer;font-size:12px;letter-spacing:0.1em;">
      ← BACK TO IMAGE
    </button>
  </div>

  <div class="detail-info">
    <a href="index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to all bags</a>
    <p class="detail-category"><?php echo $product['Cat_name']; ?></p>
    <h1 class="detail-name"><?php echo $product['P_name']; ?></h1>
    <p class="detail-price">&#8377;<?php echo number_format($product['Price'], 2); ?></p>
    <p class="detail-desc"><?php echo $product['Desc']; ?></p>
    <div class="detail-dimensions">
      <span>Height: <?php echo $product['Height_cm']; ?> cm</span>
      <span>Width: <?php echo $product['Width_cm']; ?> cm</span>
    </div>
    <div class="detail-actions">
      <button class="btn-tryon" onclick="window.location='tryon.php?id=<?php echo $product['P_id']; ?>'">
        <i class="fa-solid fa-camera"></i> Try-On
      </button>
      <button class="btn-cart" onclick="handleAddToCart()">
        <i class="fa-solid fa-cart-shopping"></i> Add to Cart
      </button>
      <button class="btn-compare" id="btn-compare" onclick="handleCompare()">
        <i class="fa-solid fa-code-compare"></i> Compare product
      </button>
      <button class="size-compare-btn" onclick="openSizeCompare()">
        <i class="fa-solid fa-ruler-combined"></i> Compare with Objects
      </button>
    </div>
  </div>
</div>

<!-- Size Compare Overlay -->
<div class="sc-overlay" id="scOverlay">
  <div class="sc-header">
    <div>
      <div class="sc-header-title">Size Comparison</div>
      <div class="sc-header-sub">Drag &amp; rotate objects — <span id="sc-bag-dims"></span></div>
    </div>
    <button class="sc-close-btn" onclick="closeSizeCompare()"><i class="fa-solid fa-xmark"></i></button>
  </div>
  <div class="sc-body">
    <div class="sc-canvas-wrap" id="scCanvasWrap">
      <div class="sc-canvas" id="scCanvas">
        <img class="sc-bag-img" id="scBagImg" src="" alt="bag"/>
        <div class="sc-hint">Click an object to add · Drag to move · Use handle to rotate · ✕ to remove</div>
      </div>
    </div>
    <div class="sc-sidebar">
      <div class="sc-sidebar-title">Objects</div>
      <div id="scObjList"></div>
      <button class="sc-reset-btn" onclick="scReset()"><i class="fa-solid fa-rotate-left"></i> Clear all</button>
    </div>
  </div>
</div>

<!-- Compare Tray -->
<div class="compare-tray" id="compareTray">
  <span class="compare-tray-label">Compare</span>
  <div class="compare-slots" id="compareSlots">
    <div class="compare-slot" id="slot-0"><div class="compare-slot-empty">Add a<br/>product</div></div>
    <div class="compare-slot" id="slot-1"><div class="compare-slot-empty">Add a<br/>product</div></div>
  </div>
  <button class="btn-compare-now" id="btnCompareNow" disabled onclick="openCompareModal()">
    <i class="fa-solid fa-code-compare"></i>&nbsp; Compare Now
  </button>
  <button class="compare-tray-close" onclick="closeTray()" title="Clear compare"><i class="fa-solid fa-xmark"></i></button>
</div>

<!-- Compare Modal -->
<div class="compare-modal-overlay" id="compareModal">
  <div class="compare-modal">
    <div class="compare-modal-header">
      <h2>Product Comparison</h2>
      <button class="compare-modal-close" onclick="closeCompareModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <table class="compare-table" id="compareTable"></table>
  </div>
</div>

<!-- Login Modal -->
<div class="modal-overlay" id="loginModal">
  <div class="modal-box">
    <span class="modal-close" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></span>
    <div class="modal-icon"><i class="fa-solid fa-bag-shopping" id="modal-icon"></i></div>
    <h2 class="modal-title" id="modal-title">Sign in to continue</h2>
    <p class="modal-text" id="modal-text">Please sign in to your BVV LUXE account<br/>to add items to your cart.</p>
    <a href="user_login.php?redirect=product_detail.php?id=<?php echo $product['P_id']; ?>" class="modal-btn-login" id="modal-login-btn">
      <i class="fa-solid fa-arrow-right-to-bracket"></i>&nbsp; Sign In
    </a>
    <button class="modal-btn-cancel" onclick="closeModal()">Continue browsing</button>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast">
  <i class="fa-solid fa-heart" id="toast-icon" style="color:#c8405a;"></i>
  <span id="toast-msg">Added to wishlist</span>
</div>

<script>
const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
const productId  = <?php echo $product['P_id']; ?>;

function toggleWishlist() {
  if (!isLoggedIn) {
    document.getElementById('modal-icon').className = 'fa-regular fa-heart';
    document.getElementById('modal-icon').style.color = '#c8405a';
    document.querySelector('.modal-icon').style.background = '#fff0f3';
    document.getElementById('modal-title').textContent = 'Save to Wishlist';
    document.getElementById('modal-text').innerHTML = 'Sign in to save your favourite pieces.';
    document.getElementById('loginModal').classList.add('show');
    return;
  }
  fetch('wishlist.php?action=toggle&id=' + productId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        const icon = document.querySelector('#wish-btn i');
        if (data.wishlisted) { icon.className = 'fa-solid fa-heart'; icon.style.color = '#c8405a'; showToast('Added to wishlist', 'fa-heart'); }
        else { icon.className = 'fa-regular fa-heart'; icon.style.color = '#555'; showToast('Removed from wishlist', 'fa-heart-crack'); }
        updateWishBadge(data.count);
      }
    });
}

function handleAddToCart() {
  if (!isLoggedIn) {
    document.getElementById('modal-icon').className = 'fa-solid fa-bag-shopping';
    document.getElementById('modal-icon').style.color = '#8b7355';
    document.querySelector('.modal-icon').style.background = '#f5f4f2';
    document.getElementById('modal-title').textContent = 'Sign in to continue';
    document.getElementById('modal-text').innerHTML = 'Please sign in to your BVV LUXE account<br/>to add items to your cart.';
    document.getElementById('loginModal').classList.add('show');
  } else {
    window.location = 'cart_handler.php?action=add&id=' + productId;
  }
}

function closeModal() { document.getElementById('loginModal').classList.remove('show'); }
document.getElementById('loginModal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });

function updateWishBadge(count) {
  const badge = document.getElementById('wish-badge');
  const icon  = document.getElementById('nav-wish-icon');
  if (count > 0) { badge.textContent = count; badge.style.display = 'flex'; icon.className = 'fa-solid fa-heart'; icon.style.color = '#c8405a'; }
  else { badge.style.display = 'none'; icon.className = 'fa-regular fa-heart'; icon.style.color = ''; }
}

function showToast(msg, iconClass) {
  const t = document.getElementById('toast');
  document.getElementById('toast-msg').textContent = msg;
  document.getElementById('toast-icon').className = 'fa-solid ' + iconClass;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2500);
}
</script>

<script>
/* ── Dynamic Product 180 Viewer ── */
const spinPrefix = "<?php echo addslashes($spinPrefix); ?>";
const totalFrames = <?php echo (int)$spinFrames; ?>;
let viewerLoaded = false;

$("#btn-360").click(function () {
    $("#main-image").hide();
    $("#360-view").show();
    $("#btn-360").hide();
    $("#btn-back-image").show();
    setTimeout(function () {
        if (viewerLoaded) return;
        const frames = [];
        for (let i = 1; i <= totalFrames; i++) {
            frames.push(`image/${spinPrefix}_${i}.jpeg`);
        }
        $("#360-view").spritespin({
            source: frames,
            width: 500,
            height: 500,
            animate: false,
            loop: false,
            sense: -1,
            frameTime: 60,
            interaction: "drag",
            onLoad: function () { console.log("Viewer loaded:", spinPrefix); }
        });
        viewerLoaded = true;
    }, 100);
});

$("#btn-back-image").click(function () {
    $("#360-view").hide();
    $("#main-image").show();
    $("#btn-back-image").hide();
    $("#btn-360").show();
});
</script>

<script>
// ── Compare bags ──
const CURRENT_PRODUCT = {
  id:       <?php echo $product['P_id']; ?>,
  name:     <?php echo json_encode($product['P_name']); ?>,
  category: <?php echo json_encode($product['Cat_name']); ?>,
  price:    '₹<?php echo number_format($product['Price'], 2); ?>',
  desc:     <?php echo json_encode($product['Desc']); ?>,
  height:   '<?php echo $product['Height_cm']; ?> cm',
  width:    '<?php echo $product['Width_cm']; ?> cm',
  image:    'image/<?php echo $product['Thumbnail']; ?>'
};

let compareList = JSON.parse(sessionStorage.getItem('compareList') || '[]');
function saveCompareList() { sessionStorage.setItem('compareList', JSON.stringify(compareList)); }

function handleCompare() {
  const btn = document.getElementById('btn-compare');
  const already = compareList.findIndex(p => p.id === CURRENT_PRODUCT.id);
  if (already !== -1) {
    compareList.splice(already, 1);
    btn.classList.remove('compared');
    btn.innerHTML = '<i class="fa-solid fa-code-compare"></i> Compare';
    showToast('Removed from compare', 'fa-code-compare');
  } else {
    if (compareList.length >= 2) { showToast('Max 2 products — remove one first', 'fa-triangle-exclamation'); return; }
    compareList.push(CURRENT_PRODUCT);
    btn.classList.add('compared');
    btn.innerHTML = '<i class="fa-solid fa-check"></i> Added to Compare';
    showToast('Added to compare', 'fa-code-compare');
  }
  saveCompareList(); renderTray();
}

function renderTray() {
  const tray = document.getElementById('compareTray');
  const btnNow = document.getElementById('btnCompareNow');
  for (let i = 0; i < 2; i++) {
    const slot = document.getElementById('slot-' + i);
    if (compareList[i]) {
      slot.innerHTML = `<img src="${compareList[i].image}" alt="${compareList[i].name}" title="${compareList[i].name}"><button class="slot-remove" onclick="removeFromSlot(${i})" title="Remove">×</button>`;
    } else {
      slot.innerHTML = '<div class="compare-slot-empty">Add a<br/>product</div>';
    }
  }
  compareList.length > 0 ? tray.classList.add('show') : tray.classList.remove('show');
  btnNow.disabled = compareList.length < 2;
}

function removeFromSlot(index) {
  const removed = compareList.splice(index, 1)[0];
  if (removed && removed.id === CURRENT_PRODUCT.id) {
    const btn = document.getElementById('btn-compare');
    btn.classList.remove('compared');
    btn.innerHTML = '<i class="fa-solid fa-code-compare"></i> Compare';
  }
  saveCompareList(); renderTray();
}

function closeTray() {
  compareList = []; saveCompareList(); renderTray();
  const btn = document.getElementById('btn-compare');
  btn.classList.remove('compared');
  btn.innerHTML = '<i class="fa-solid fa-code-compare"></i> Compare';
}

function openCompareModal() {
  if (compareList.length < 2) return;
  const [p1, p2] = compareList;
  const rows = [
    { label: 'Product',     v1: `<img class="compare-product-img" src="${p1.image}" alt="${p1.name}"><div class="compare-product-name">${p1.name}</div><div class="compare-product-price">${p1.price}</div>`, v2: `<img class="compare-product-img" src="${p2.image}" alt="${p2.name}"><div class="compare-product-name">${p2.name}</div><div class="compare-product-price">${p2.price}</div>` },
    { label: 'Category',    v1: p1.category || '<span class="compare-na">—</span>', v2: p2.category || '<span class="compare-na">—</span>' },
    { label: 'Price',       v1: p1.price,  v2: p2.price },
    { label: 'Height',      v1: p1.height || '<span class="compare-na">—</span>', v2: p2.height || '<span class="compare-na">—</span>' },
    { label: 'Width',       v1: p1.width  || '<span class="compare-na">—</span>', v2: p2.width  || '<span class="compare-na">—</span>' },
    { label: 'Description', v1: p1.desc   || '<span class="compare-na">—</span>', v2: p2.desc   || '<span class="compare-na">—</span>' },
  ];
  document.getElementById('compareTable').innerHTML = rows.map(r => `<tr><th>${r.label}</th><td>${r.v1}</td><td>${r.v2}</td></tr>`).join('');
  document.getElementById('compareModal').classList.add('show');
}

function closeCompareModal() { document.getElementById('compareModal').classList.remove('show'); }
document.getElementById('compareModal').addEventListener('click', function(e) { if (e.target === this) closeCompareModal(); });

(function init() {
  const inList = compareList.findIndex(p => p.id === CURRENT_PRODUCT.id) !== -1;
  if (inList) { const btn = document.getElementById('btn-compare'); btn.classList.add('compared'); btn.innerHTML = '<i class="fa-solid fa-check"></i> Added to Compare'; }
  renderTray();
})();
</script>

<script>
// ── Size Compare with Draggable + Rotatable + Removable Objects ──
const SC_BAG = {
  name:   '<?php echo addslashes($product['P_name']); ?>',
  image:  'image/<?php echo $product['Thumbnail']; ?>',
  height: <?php echo (float)$product['Height_cm']; ?>,
  width:  <?php echo (float)$product['Width_cm']; ?>
};

const SC_OBJECTS = [
  { id:'phone',   label:'Smartphone',   h:15, w:7,  img:'compare_images/phone.png'   },
  { id:'laptop',  label:'Laptop 13"',   h:21, w:30, img:'compare_images/laptop.png'  },
  { id:'wallet',  label:'Wallet',       h:9,  w:12, img:'compare_images/wallet.png'  },
  { id:'tab',     label:'Tablet',       h:24, w:17, img:'compare_images/tab.png'     },
  { id:'cam',     label:'Camera',       h:6,  w:10, img:'compare_images/cam.png'     },
  { id:'earpods', label:'Earpods Case', h:5,  w:7,  img:'compare_images/earpods.png' },
];

let SC_SCALE = 8;
let scItems = [];
let scDragging = null;
let scRotating = null;

function openSizeCompare() {
  document.getElementById('scBagImg').src = SC_BAG.image;
  document.getElementById('sc-bag-dims').textContent = SC_BAG.height + ' cm × ' + SC_BAG.width + ' cm';
  buildSidebar();
  document.getElementById('scOverlay').classList.add('show');
  document.body.style.overflow = 'hidden';
  calibrateScale();
}

function closeSizeCompare() {
  document.getElementById('scOverlay').classList.remove('show');
  document.body.style.overflow = '';
}

function calibrateScale() {
  const ch = document.getElementById('scCanvasWrap').clientHeight || 600;
  SC_SCALE = (ch * 0.55) / SC_BAG.height;
}

function buildSidebar() {
  const list = document.getElementById('scObjList');
  list.innerHTML = '';
  SC_OBJECTS.forEach(obj => {
    const card = document.createElement('div');
    card.className = 'sc-obj-card';
    card.id = 'scard-' + obj.id;
    card.innerHTML = `
      <img src="${obj.img}" alt="${obj.label}" style="width:54px;height:54px;object-fit:contain;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.12));">
      <span>${obj.label}</span>
      <span class="sc-obj-size">${obj.h} × ${obj.w} cm</span>
    `;
    card.onclick = () => addToCanvas(obj);
    list.appendChild(card);
  });
}

function addToCanvas(obj) {
  const canvas = document.getElementById('scCanvas');
  const cw = canvas.clientWidth, ch = canvas.clientHeight;
  const pxH = Math.round(obj.h * SC_SCALE);
  const pxW = Math.round(obj.w * SC_SCALE);
  const uid = 'sci-' + Date.now();

  const el = document.createElement('div');
  el.className = 'sc-item selected';
  el.id = uid;
  el.style.left = (cw / 2 - pxW / 2 + Math.random() * 60 - 30) + 'px';
  el.style.top  = (ch / 2 - pxH / 2 + Math.random() * 60 - 30) + 'px';

  el.innerHTML = `
    <div class="sc-item-frame">
      <button class="sc-item-remove" onclick="removeItem('${uid}')" title="Remove">✕</button>
      <img src="${obj.img}" alt="${obj.label}"
           style="width:${pxW}px;height:${pxH}px;object-fit:contain;display:block;pointer-events:none;filter:drop-shadow(0 3px 8px rgba(0,0,0,0.2));">
      <button class="sc-rotate-handle" title="Drag to rotate"><i class="fa-solid fa-rotate-right"></i></button>
    </div>
    <div class="sc-item-label">${obj.label}<br><span style="color:#aaa;">${obj.h}×${obj.w}cm</span></div>
  `;

  canvas.appendChild(el);
  selectItem(el);
  makeDraggable(el);
  makeRotatable(el);

  document.getElementById('scard-' + obj.id).classList.add('active');
  scItems.push({ uid, objId: obj.id, el });
}

function removeItem(uid) {
  const idx = scItems.findIndex(i => i.uid === uid);
  if (idx === -1) return;
  const item = scItems[idx];
  item.el.remove();
  scItems.splice(idx, 1);
  const stillHas = scItems.some(i => i.objId === item.objId);
  if (!stillHas) document.getElementById('scard-' + item.objId)?.classList.remove('active');
}

function selectItem(el) {
  scItems.forEach(i => i.el.classList.remove('selected'));
  el.classList.add('selected');
}

function makeDraggable(el) {
  let startX, startY, origLeft, origTop;
  const onDown = (e) => {
    if (e.target.closest('.sc-rotate-handle') || e.target.closest('.sc-item-remove')) return;
    e.preventDefault();
    selectItem(el);
    const pt = e.touches ? e.touches[0] : e;
    startX = pt.clientX; startY = pt.clientY;
    origLeft = parseInt(el.style.left) || 0;
    origTop  = parseInt(el.style.top)  || 0;
    scDragging = el;
  };
  const onMove = (e) => {
    if (scDragging !== el) return;
    e.preventDefault();
    const pt = e.touches ? e.touches[0] : e;
    el.style.left = (origLeft + pt.clientX - startX) + 'px';
    el.style.top  = (origTop  + pt.clientY - startY) + 'px';
  };
  const onUp = () => { scDragging = null; };
  el.addEventListener('mousedown',  onDown);
  el.addEventListener('touchstart', onDown, { passive: false });
  document.addEventListener('mousemove',  onMove);
  document.addEventListener('touchmove',  onMove, { passive: false });
  document.addEventListener('mouseup',  onUp);
  document.addEventListener('touchend', onUp);
}

function makeRotatable(el) {
  let angle = 0;
  const handle = el.querySelector('.sc-rotate-handle');
  let startAngle = 0, startMouse = 0;
  const getCenter = () => { const r = el.getBoundingClientRect(); return { x: r.left + r.width/2, y: r.top + r.height/2 }; };
  const onDown = (e) => {
    e.stopPropagation(); e.preventDefault();
    const pt = e.touches ? e.touches[0] : e;
    const c = getCenter();
    startMouse = Math.atan2(pt.clientY - c.y, pt.clientX - c.x) * 180 / Math.PI;
    startAngle = angle;
    scRotating = el;
  };
  const onMove = (e) => {
    if (scRotating !== el) return;
    e.preventDefault();
    const pt = e.touches ? e.touches[0] : e;
    const c = getCenter();
    const curr = Math.atan2(pt.clientY - c.y, pt.clientX - c.x) * 180 / Math.PI;
    angle = startAngle + (curr - startMouse);
    el.style.transform = `rotate(${angle}deg)`;
  };
  const onUp = () => { scRotating = null; };
  handle.addEventListener('mousedown',  onDown);
  handle.addEventListener('touchstart', onDown, { passive: false });
  document.addEventListener('mousemove',  onMove);
  document.addEventListener('touchmove',  onMove, { passive: false });
  document.addEventListener('mouseup',  onUp);
  document.addEventListener('touchend', onUp);
}

function scReset() {
  scItems.forEach(i => i.el.remove());
  scItems = [];
  document.querySelectorAll('.sc-obj-card').forEach(c => c.classList.remove('active'));
}

document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeSizeCompare(); });
</script>

<script>
const zoomContainer = document.querySelector('.zoom-container');
const zoomImage = document.getElementById('main-image');

zoomContainer.addEventListener('mousemove', (e) => {
    const rect = zoomContainer.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;
    zoomImage.style.transformOrigin = `${x}% ${y}%`;
});
zoomContainer.addEventListener('mouseenter', () => {
    zoomImage.style.transform = 'scale(2)';
});
zoomContainer.addEventListener('mouseleave', () => {
    zoomImage.style.transform = 'scale(1)';
    zoomImage.style.transformOrigin = 'center center';
});
</script>
</body>
</html>