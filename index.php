<?php
session_start();
require 'includes/db.php';

$wishlisted_ids = [];
$cart_count     = 0;
$wish_count     = 0;

if (isset($_SESSION['user_id'])) {
    $C_id = (int)$_SESSION['user_id'];
    $wres = mysqli_query($conn, "SELECT P_id FROM wishlist WHERE C_id='$C_id'");
    while ($w = mysqli_fetch_assoc($wres)) $wishlisted_ids[] = $w['P_id'];
    $cart_count = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as n FROM cart WHERE C_id='$C_id'"))['n'];
    $wish_count = count($wishlisted_ids);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BVV LUXE</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
    <style>
      /* ── BADGE ── */
      .icon-wrap { position:relative; display:inline-flex; align-items:center; }
      .nav-badge { position:absolute; top:-8px; right:-8px; background:#c8405a; color:#fff; font-size:9px; width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; }

      /* ── SEARCH OVERLAY ── */
      #searchOverlay {
        display: none;
        position: fixed; inset: 0;
        background: rgba(26,26,26,0.6);
        backdrop-filter: blur(4px);
        z-index: 500;
        align-items: flex-start;
        justify-content: center;
        padding-top: 100px;
      }
      #searchOverlay.open { display: flex; }
      .search-box {
        background: #fff;
        width: 100%; max-width: 620px;
        padding: 0 20px;
        display: flex; align-items: center;
        border-bottom: 2px solid #1a1a1a;
        animation: slideDown 0.25s ease;
      }
      @keyframes slideDown {
        from { opacity:0; transform:translateY(-12px); }
        to   { opacity:1; transform:translateY(0); }
      }
      .search-box i { font-size: 16px; color: #888; }
      .search-box input {
        flex: 1; padding: 18px 14px;
        border: none; outline: none;
        font-family: 'Montserrat', sans-serif;
        font-size: 15px; color: #1a1a1a;
        background: transparent;
        letter-spacing: 0.02em;
      }
      .search-box input::placeholder { color: #bbb; }
      .search-close {
        background: none; border: none; cursor: pointer;
        font-size: 18px; color: #888; padding: 4px;
        transition: color 0.2s;
      }
      .search-close:hover { color: #1a1a1a; }

      /* ── MENU DRAWER ── */
      #menuDrawer {
        position: fixed; top: 0; left: -340px;
        width: 320px; height: 100vh;
        background: #fff;
        z-index: 600;
        box-shadow: 4px 0 30px rgba(0,0,0,0.12);
        transition: left 0.35s cubic-bezier(0.4,0,0.2,1);
        display: flex; flex-direction: column;
        overflow-y: auto;
      }
      #menuDrawer.open { left: 0; }
      #menuOverlay {
        display: none; position: fixed; inset: 0;
        background: rgba(26,26,26,0.45);
        backdrop-filter: blur(2px);
        z-index: 599;
      }
      #menuOverlay.open { display: block; }
      .drawer-header {
        display: flex; align-items: center;
        justify-content: space-between;
        padding: 24px 28px 20px;
        border-bottom: 1px solid #f0ece6;
      }
      .drawer-logo {
        font-family: 'Cormorant Garamond', serif;
        font-size: 20px; letter-spacing: 0.2em;
        text-transform: uppercase; color: #1a1a1a;
      }
      .drawer-close {
        background: none; border: none; cursor: pointer;
        font-size: 18px; color: #888;
        transition: color 0.2s; padding: 4px;
      }
      .drawer-close:hover { color: #1a1a1a; }
      .drawer-nav { padding: 12px 0; flex: 1; }
      .drawer-nav a {
        display: flex; align-items: center;
        justify-content: space-between;
        padding: 14px 28px;
        font-size: 12px; font-weight: 500;
        letter-spacing: 0.12em; text-transform: uppercase;
        color: #1a1a1a; text-decoration: none;
        border-bottom: 1px solid #f8f6f3;
        transition: background 0.15s, padding-left 0.2s;
      }
      .drawer-nav a:hover {
        background: #faf9f7; padding-left: 34px;
      }
      .drawer-nav a i { font-size: 10px; color: #aaa; }
      .drawer-footer {
        padding: 24px 28px;
        border-top: 1px solid #f0ece6;
      }
      .drawer-footer a {
        display: flex; align-items: center; gap: 10px;
        font-size: 12px; color: #888; text-decoration: none;
        margin-bottom: 14px; letter-spacing: 0.06em;
        transition: color 0.2s;
      }
      .drawer-footer a:hover { color: #1a1a1a; }
      .drawer-footer a:last-child { margin-bottom: 0; }

      /* ── FILTER PANEL ── */
      #filterPanel {
        position: fixed; top: 0; right: -400px;
        width: 360px; height: 100vh;
        background: #fff;
        z-index: 600;
        box-shadow: -4px 0 30px rgba(0,0,0,0.12);
        transition: right 0.35s cubic-bezier(0.4,0,0.2,1);
        display: flex; flex-direction: column;
        overflow-y: auto;
      }
      #filterPanel.open { right: 0; }
      #filterOverlay {
        display: none; position: fixed; inset: 0;
        background: rgba(26,26,26,0.45);
        backdrop-filter: blur(2px); z-index: 599;
      }
      #filterOverlay.open { display: block; }

      .filter-panel-header {
        display: flex; align-items: center;
        justify-content: space-between;
        padding: 24px 28px 20px;
        border-bottom: 1px solid #f0ece6;
      }
      .filter-panel-header h2 {
        font-family: 'Cormorant Garamond', serif;
        font-size: 22px; font-weight: 400; color: #1a1a1a;
        letter-spacing: 0.04em;
      }
      .filter-panel-close {
        background: none; border: none; cursor: pointer;
        font-size: 18px; color: #888;
        transition: color 0.2s; padding: 4px;
      }
      .filter-panel-close:hover { color: #1a1a1a; }

      .filter-section {
        padding: 22px 28px;
        border-bottom: 1px solid #f0ece6;
      }
      .filter-section-title {
        font-size: 10px; font-weight: 600;
        letter-spacing: 0.16em; text-transform: uppercase;
        color: #1a1a1a; margin-bottom: 18px;
        display: flex; align-items: center;
        justify-content: space-between; cursor: pointer;
      }
      .filter-section-title i { font-size: 10px; color: #aaa; transition: transform 0.2s; }
      .filter-section-title.collapsed i { transform: rotate(-90deg); }
      .filter-section-body { }
      .filter-section-body.hidden { display: none; }

      /* Price range */
      .price-display {
        display: flex; justify-content: space-between;
        margin-bottom: 14px;
        font-size: 13px; color: #1a1a1a; font-weight: 500;
      }
      .range-track { position: relative; height: 3px; background: #e8e4de; border-radius: 2px; margin: 6px 0 18px; }
      .range-fill { position: absolute; height: 100%; background: #1a1a1a; border-radius: 2px; }
      .range-input {
        position: absolute; width: 100%; top: -6px;
        -webkit-appearance: none; appearance: none;
        background: transparent; pointer-events: none;
      }
      .range-input::-webkit-slider-thumb {
        -webkit-appearance: none; appearance: none;
        width: 16px; height: 16px; border-radius: 50%;
        background: #1a1a1a; cursor: pointer;
        pointer-events: all; border: 2px solid #fff;
        box-shadow: 0 1px 4px rgba(0,0,0,0.2);
        transition: transform 0.15s;
      }
      .range-input::-webkit-slider-thumb:hover { transform: scale(1.2); }
      #rangeMin { z-index: 2; }
      #rangeMax { z-index: 1; }

      /* Sort options */
      .sort-options { display: flex; flex-direction: column; gap: 2px; }
      .sort-option {
        display: flex; align-items: center; gap: 12px;
        padding: 10px 12px; border-radius: 2px;
        cursor: pointer; transition: background 0.15s;
        font-size: 13px; color: #444; letter-spacing: 0.02em;
      }
      .sort-option:hover { background: #faf9f7; }
      .sort-option.active { background: #f5f3ef; color: #1a1a1a; font-weight: 500; }
      .sort-radio {
        width: 14px; height: 14px; border-radius: 50%;
        border: 1.5px solid #ccc; display: flex;
        align-items: center; justify-content: center;
        flex-shrink: 0; transition: border-color 0.2s;
      }
      .sort-option.active .sort-radio { border-color: #1a1a1a; }
      .sort-radio-dot {
        width: 6px; height: 6px; border-radius: 50%;
        background: #1a1a1a; display: none;
      }
      .sort-option.active .sort-radio-dot { display: block; }

      /* Category checkboxes */
      .cat-options { display: flex; flex-direction: column; gap: 2px; }
      .cat-option {
        display: flex; align-items: center; gap: 12px;
        padding: 10px 12px; border-radius: 2px;
        cursor: pointer; transition: background 0.15s;
        font-size: 13px; color: #444;
      }
      .cat-option:hover { background: #faf9f7; }
      .cat-checkbox {
        width: 14px; height: 14px; border: 1.5px solid #ccc;
        border-radius: 2px; display: flex; align-items: center;
        justify-content: center; flex-shrink: 0;
        transition: background 0.15s, border-color 0.15s;
      }
      .cat-option.checked .cat-checkbox {
        background: #1a1a1a; border-color: #1a1a1a;
      }
      .cat-option.checked .cat-checkbox::after {
        content: ''; width: 8px; height: 5px;
        border-left: 1.5px solid #fff; border-bottom: 1.5px solid #fff;
        transform: rotate(-45deg) translateY(-1px);
        display: block;
      }

      /* Filter footer */
      .filter-footer {
        padding: 20px 28px;
        border-top: 1px solid #f0ece6;
        display: flex; gap: 12px; margin-top: auto;
      }
      .btn-filter-clear {
        flex: 1; padding: 13px;
        border: 1px solid #1a1a1a;
        background: #fff; color: #1a1a1a;
        font-family: 'Montserrat', sans-serif;
        font-size: 11px; font-weight: 600;
        letter-spacing: 0.12em; text-transform: uppercase;
        cursor: pointer; border-radius: 2px;
        transition: background 0.2s, color 0.2s;
      }
      .btn-filter-clear:hover { background: #f5f3ef; }
      .btn-filter-apply {
        flex: 2; padding: 13px;
        background: #1a1a1a; color: #fff;
        font-family: 'Montserrat', sans-serif;
        font-size: 11px; font-weight: 600;
        letter-spacing: 0.12em; text-transform: uppercase;
        border: none; cursor: pointer; border-radius: 2px;
        transition: background 0.2s;
      }
      .btn-filter-apply:hover { background: #8b7355; }

      /* ── UPDATED FILTER BAR (no All Handbags btn) ── */
      .filter-bar {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 14px 32px 10px 32px;
        border-bottom: 1px solid #e8e8e8;
        background-color: #ffffff;
      }
      .filter-right {
        font-size: 12px; font-weight: 500;
        letter-spacing: 0.1em; text-transform: uppercase;
        color: #1a1a1a; cursor: pointer;
        display: flex; align-items: center; gap: 8px;
        padding: 8px 16px; border: 1px solid #c8b89a;
        border-radius: 2px; transition: background 0.2s, color 0.2s;
      }
      .filter-right:hover { background: #1a1a1a; color: #fff; }
      .filter-right i { font-size: 13px; 
    }
      /* ── CATEGORY CAROUSEL ARROWS ── */
.category-thumbnails {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0;
  padding: 24px 48px 16px 48px;
}

.category-track {
  display: flex;
  align-items: flex-start;
  gap: 0;
  overflow-x: hidden;
  scroll-behavior: smooth;
  flex: 1;
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.category-track::-webkit-scrollbar { display: none; }

.category-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  flex: 0 0 25%; /* exactly 4 per view */
  min-width: 0;
  cursor: pointer;
  transition: opacity 0.2s;
  padding: 0 8px;
  text-decoration: none;
}

.cat-arrow {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid #d4c9b8;
  background: #fff;
  color: #1a1a1a;
  font-size: 13px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: background 0.2s, color 0.2s, border-color 0.2s;
  box-shadow: 0 1px 6px rgba(0,0,0,0.08);
  z-index: 2;
}

.cat-arrow:hover {
  background: #1a1a1a;
  color: #fff;
  border-color: #1a1a1a;
}

.cat-prev { margin-right: 10px; }
.cat-next { margin-left: 10px; }


    </style>
</head>
<body>

  <!-- ── SEARCH OVERLAY ── -->
  <div id="searchOverlay">
    <div class="search-box">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="text" id="searchInput" placeholder="Search for bags, styles…" autocomplete="off"/>
      <button class="search-close" onclick="closeSearch()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
  </div>

  <!-- ── MENU OVERLAY + DRAWER ── -->
  <div id="menuOverlay" onclick="closeMenu()"></div>
  <nav id="menuDrawer">
    <div class="drawer-header">
      <span class="drawer-logo">BVV LUXE</span>
      <button class="drawer-close" onclick="closeMenu()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <div class="drawer-nav">
      <a href="index.php">All Handbags <i class="fa-solid fa-chevron-right"></i></a>
      <a href="index.php?cat=1">Tote Bags <i class="fa-solid fa-chevron-right"></i></a>
      <a href="index.php?cat=2">Crossbody Bags <i class="fa-solid fa-chevron-right"></i></a>
      <a href="index.php?cat=3">Shoulder Bags <i class="fa-solid fa-chevron-right"></i></a>
      <a href="index.php?cat=4">Backpacks <i class="fa-solid fa-chevron-right"></i></a>
      <a href="index.php?cat=5">Mini Bags <i class="fa-solid fa-chevron-right"></i></a>
      <a href="wishlist.php">Wishlist <i class="fa-solid fa-chevron-right"></i></a>
      <a href="cart_handler.php">Cart <i class="fa-solid fa-chevron-right"></i></a>
    </div>
    <div class="drawer-footer">
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      <?php else: ?>
        <a href="user_login.php"><i class="fa-regular fa-user"></i> Sign In</a>
        <a href="register.php"><i class="fa-solid fa-user-plus"></i> Create Account</a>
      <?php endif; ?>
    </div>
  </nav>

  <!-- ── FILTER OVERLAY + PANEL ── -->
  <div id="filterOverlay" onclick="closeFilter()"></div>
  <aside id="filterPanel">
    <div class="filter-panel-header">
      <h2>Refine</h2>
      <button class="filter-panel-close" onclick="closeFilter()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <!-- Sort By -->
    <div class="filter-section">
      <div class="filter-section-title" onclick="toggleSection(this)">
        Sort By <i class="fa-solid fa-chevron-down"></i>
      </div>
      <div class="filter-section-body sort-options">
        <div class="sort-option active" data-sort="featured" onclick="selectSort(this)">
          <div class="sort-radio"><div class="sort-radio-dot"></div></div>
          Featured
        </div>
        <div class="sort-option" data-sort="price_asc" onclick="selectSort(this)">
          <div class="sort-radio"><div class="sort-radio-dot"></div></div>
          Price: Low to High
        </div>
        <div class="sort-option" data-sort="price_desc" onclick="selectSort(this)">
          <div class="sort-radio"><div class="sort-radio-dot"></div></div>
          Price: High to Low
        </div>
        <div class="sort-option" data-sort="name_asc" onclick="selectSort(this)">
          <div class="sort-radio"><div class="sort-radio-dot"></div></div>
          Name: A → Z
        </div>
        <div class="sort-option" data-sort="name_desc" onclick="selectSort(this)">
          <div class="sort-radio"><div class="sort-radio-dot"></div></div>
          Name: Z → A
        </div>
      </div>
    </div>

    <!-- Price Range -->
    <div class="filter-section">
      <div class="filter-section-title" onclick="toggleSection(this)">
        Price Range <i class="fa-solid fa-chevron-down"></i>
      </div>
      <div class="filter-section-body">
        <div class="price-display">
          <span>₹<span id="priceMinDisplay">10000</span></span>
          <span>₹<span id="priceMaxDisplay">500000</span></span>
        </div>
        <div class="range-track">
          <div class="range-fill" id="rangeFill"></div>
          <input type="range" class="range-input" id="rangeMin" min="10000" max="500000" step="5000" value="10000">
          <input type="range" class="range-input" id="rangeMax" min="10000" max="500000" step="5000" value="500000">
        </div>
      </div>
    </div>

    <!-- Category -->
    <div class="filter-section">
      <div class="filter-section-title" onclick="toggleSection(this)">
        Category <i class="fa-solid fa-chevron-down"></i>
      </div>
      <div class="filter-section-body cat-options" id="catOptions">
        <div class="cat-option" data-cat="1" onclick="toggleCat(this)">
          <div class="cat-checkbox"></div> Tote Bags
        </div>
        <div class="cat-option" data-cat="2" onclick="toggleCat(this)">
          <div class="cat-checkbox"></div> Crossbody Bags
        </div>
        <div class="cat-option" data-cat="3" onclick="toggleCat(this)">
          <div class="cat-checkbox"></div> Shoulder Bags
        </div>
        <div class="cat-option" data-cat="4" onclick="toggleCat(this)">
          <div class="cat-checkbox"></div> Backpacks
        </div>
        <div class="cat-option" data-cat="5" onclick="toggleCat(this)">
          <div class="cat-checkbox"></div> Mini Bags
        </div>
      </div>
    </div>


    <div class="filter-footer">
      <button class="btn-filter-clear" onclick="clearFilters()">Clear All</button>
      <button class="btn-filter-apply" onclick="applyFilters()">
        <i class="fa-solid fa-check"></i> Apply Filters
      </button>
    </div>
  </aside>

  <!-- ── NAVBAR ── -->
  <header class="navbar">
    <div class="nav-left">
      <button class="menu-btn" onclick="openMenu()"><i class="fa-solid fa-bars"></i></button>
      <span class="menu-label" onclick="openMenu()">Menu</span>
      <button class="search-btn" onclick="openSearch()"><i class="fa-solid fa-magnifying-glass"></i></button>
      <span class="search-label" onclick="openSearch()">Search</span>
    </div>
    <div class="nav-center">
      <a href="index.php">
        <img src="image/LOGO.jpeg" alt="BVV LUXE" class="brand-logo"/>
        BVV LUXE
      </a>
    </div>
    <div class="nav-right">
      <!-- Cart -->
      <a href="cart_handler.php" class="icon-wrap" style="color:#1a1a1a;">
        <i class="fa-solid fa-bag-shopping"></i>
        <?php if ($cart_count > 0): ?>
          <span class="nav-badge" id="cart-badge"><?php echo $cart_count; ?></span>
        <?php else: ?>
          <span class="nav-badge" id="cart-badge" style="display:none;">0</span>
        <?php endif; ?>
      </a>
      <!-- Wishlist -->
      <a href="wishlist.php" class="icon-wrap" style="color:#1a1a1a;">
        <i class="fa-<?php echo $wish_count > 0 ? 'solid' : 'regular'; ?> fa-heart"
           id="nav-wish-icon"
           <?php echo $wish_count > 0 ? 'style="color:#c8405a;"' : ''; ?>></i>
        <span class="nav-badge" id="wish-badge"
              style="<?php echo $wish_count > 0 ? '' : 'display:none;'; ?>">
          <?php echo $wish_count; ?>
        </span>
      </a>
      <!-- User -->
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="profile.php" style="color:#1a1a1a;" title="My Profile">
          <i class="fa-solid fa-user"></i>
        </a>
      <?php else: ?>
        <a href="user_login.php" style="color:#1a1a1a;">
          <i class="fa-regular fa-user"></i>
        </a>
      <?php endif; ?>
    </div>
  </header>

  <!-- ── FILTER BAR (no All Handbags dropdown) ── -->
  <div class="filter-bar">
    <div class="filter-right" onclick="openFilter()">
      filter <i class="fa-solid fa-sliders"></i>
    </div>
  </div>

<!-- Category Thumbnails -->
<section class="category-thumbnails">
  <button class="cat-arrow cat-prev" onclick="scrollCat(-1)">
    <i class="fa-solid fa-chevron-left"></i>
  </button>
  <div class="category-track" id="categoryTrack">
    <?php
    $categories = mysqli_query($conn, "SELECT * FROM category");
    while ($cat = mysqli_fetch_assoc($categories)):
    ?>
      <a href="index.php?cat=<?php echo $cat['Cat_id']; ?>"
         class="category-item <?php echo (isset($_GET['cat']) && $_GET['cat'] == $cat['Cat_id']) ? 'active-cat' : ''; ?>">
        <div class="category-img-wrap">
          <img src="image/<?php echo $cat['thumbnail']; ?>" alt="<?php echo $cat['Cat_name']; ?>"/>
        </div>
        <p class="category-name"><?php echo ucwords(strtolower($cat['Cat_name'])); ?></p>
      </a>
    <?php endwhile; ?>
  </div>
  <button class="cat-arrow cat-next" onclick="scrollCat(1)">
    <i class="fa-solid fa-chevron-right"></i>
  </button>
</section>


  <!-- Hero Banner -->
  <section class="hero-banner">
    <img src="image/home.jpg" alt="bags" class="hero-img"/>
    <div class="hero-overlay"></div>
  </section>

  <!-- Product Grid -->
  <section class="product-grid" id="productGrid">
  <?php
  if (isset($_GET['cat']) && !empty($_GET['cat'])) {
      $cat_id = mysqli_real_escape_string($conn, $_GET['cat']);
      $result = mysqli_query($conn,
          "SELECT p.*, c.Cat_name FROM product p JOIN category c ON p.Cat_id = c.Cat_id WHERE p.Cat_id='$cat_id'");
  } else {
      $result = mysqli_query($conn,
          "SELECT p.*, c.Cat_name FROM product p JOIN category c ON p.Cat_id = c.Cat_id");
  }

  if (mysqli_num_rows($result) == 0)
      echo "<p style='padding:40px;font-size:13px;color:#888;'>No products found in this category.</p>";

  while ($product = mysqli_fetch_assoc($result)):
      $is_wishlisted = in_array($product['P_id'], $wishlisted_ids);
  ?>
    <div class="product-card"
         data-name="<?php echo strtolower(htmlspecialchars($product['P_name'])); ?>"
         data-price="<?php echo $product['Price']; ?>"
         data-cat="<?php echo $product['Cat_id']; ?>"
         onclick="window.location='product_detail.php?id=<?php echo $product['P_id']; ?>'">
      <div class="product-img-wrap">
        <button class="wishlist-btn"
                onclick="event.stopPropagation(); toggleWishlist(<?php echo $product['P_id']; ?>, this)">
          <i class="fa-<?php echo $is_wishlisted ? 'solid' : 'regular'; ?> fa-heart"
             style="color:<?php echo $is_wishlisted ? '#c8405a' : '#555'; ?>;"></i>
        </button>
        <img src="image/<?php echo $product['Thumbnail']; ?>"
             alt="<?php echo $product['P_name']; ?>" class="product-img"/>
      </div>
      <div class="product-info">
        <p class="product-name"><?php echo $product['P_name']; ?></p>
        <p class="product-price">&#8377;<?php echo number_format($product['Price'], 2); ?></p>
      </div>
    </div>
  <?php endwhile; ?>
  </section>

  <!-- Login modal for guests clicking wishlist -->
  <div id="wishLoginModal" style="display:none; position:fixed; inset:0; background:rgba(26,26,26,0.55); backdrop-filter:blur(3px); z-index:999; align-items:center; justify-content:center;">
    <div style="background:#fff; max-width:380px; width:100%; padding:40px; text-align:center; position:relative;">
      <span onclick="document.getElementById('wishLoginModal').style.display='none'"
            style="position:absolute;top:14px;right:18px;font-size:18px;color:#aaa;cursor:pointer;">
        <i class="fa-solid fa-xmark"></i>
      </span>
      <div style="width:52px;height:52px;border-radius:50%;background:#fff0f3;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:22px;color:#c8405a;">
        <i class="fa-regular fa-heart"></i>
      </div>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:24px;font-weight:400;margin-bottom:10px;">Save to Wishlist</h2>
      <p style="font-size:13px;color:#888;margin-bottom:24px;">Sign in to save your favourite pieces.</p>
      <a href="user_login.php?redirect=index.php"
         style="display:block;padding:14px;background:#1a1a1a;color:#fff;font-size:11px;font-weight:600;letter-spacing:0.14em;text-transform:uppercase;text-decoration:none;margin-bottom:12px;">
        <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
      </a>
      <button onclick="document.getElementById('wishLoginModal').style.display='none'"
              style="font-size:12px;color:#aaa;background:none;border:none;cursor:pointer;">
        Continue browsing
      </button>
    </div>
  </div>

<script>
const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

/* ── MENU ── */
function openMenu()  { document.getElementById('menuDrawer').classList.add('open'); document.getElementById('menuOverlay').classList.add('open'); }
function closeMenu() { document.getElementById('menuDrawer').classList.remove('open'); document.getElementById('menuOverlay').classList.remove('open'); }

/* ── SEARCH ── */
function openSearch() {
  document.getElementById('searchOverlay').classList.add('open');
  setTimeout(() => document.getElementById('searchInput').focus(), 100);
}
function closeSearch() {
  const q = document.getElementById('searchInput').value.toLowerCase().trim();
  if (q) filterProducts({ search: q });
  document.getElementById('searchOverlay').classList.remove('open');
}

document.getElementById('searchOverlay').addEventListener('click', function(e) {
  if (e.target === this) closeSearch();
});

document.getElementById('searchInput').addEventListener('input', function() {
  const q = this.value.toLowerCase().trim();
  filterProducts({ search: q });
});

document.getElementById('searchInput').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') {
    const q = this.value.toLowerCase().trim();
    filterProducts({ search: q });
    closeSearch();
  }
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeSearch(); closeMenu(); closeFilter(); }
});

/* ── FILTER PANEL ── */
function openFilter()  { document.getElementById('filterPanel').classList.add('open'); document.getElementById('filterOverlay').classList.add('open'); }
function closeFilter() { document.getElementById('filterPanel').classList.remove('open'); document.getElementById('filterOverlay').classList.remove('open'); }

function toggleSection(titleEl) {
  titleEl.classList.toggle('collapsed');
  titleEl.nextElementSibling.classList.toggle('hidden');
}

let activeSort = 'featured';
function selectSort(el) {
  document.querySelectorAll('.sort-option').forEach(o => o.classList.remove('active'));
  el.classList.add('active');
  activeSort = el.dataset.sort;
}

function toggleCat(el) { el.classList.toggle('checked'); }

/* Price range slider */
const rangeMin = document.getElementById('rangeMin');
const rangeMax = document.getElementById('rangeMax');
const fill     = document.getElementById('rangeFill');

function updateRange() {
  let lo = parseInt(rangeMin.value), hi = parseInt(rangeMax.value);
  if (lo > hi) { [lo, hi] = [hi, lo]; rangeMin.value = lo; rangeMax.value = hi; }
const pct = v => (v / 500000) * 100;
  fill.style.left  = pct(lo) + '%';
  fill.style.width = (pct(hi) - pct(lo)) + '%';
  document.getElementById('priceMinDisplay').textContent = lo.toLocaleString('en-IN');
  document.getElementById('priceMaxDisplay').textContent = hi.toLocaleString('en-IN');
}
rangeMin.addEventListener('input', updateRange);
rangeMax.addEventListener('input', updateRange);
updateRange();

function clearFilters() {
  rangeMin.value = 10000; rangeMax.value = 500000; updateRange();
  document.querySelectorAll('.sort-option').forEach((o,i) => o.classList.toggle('active', i===0));
  activeSort = 'featured';
  document.querySelectorAll('.cat-option').forEach(o => o.classList.remove('checked'));
  document.querySelectorAll('#productGrid .product-card').forEach(c => c.style.display = '');
}

function applyFilters() {
  const minPrice = parseInt(rangeMin.value);
  const maxPrice = parseInt(rangeMax.value);
  const checkedCats = [...document.querySelectorAll('.cat-option.checked[data-cat]')]
                        .map(o => o.dataset.cat);

  let cards = [...document.querySelectorAll('#productGrid .product-card')];

  // Filter visibility
  cards.forEach(card => {
    const price = parseFloat(card.dataset.price);
    const cat   = card.dataset.cat;
    const inPrice = price >= minPrice && price <= maxPrice;
    const inCat   = checkedCats.length === 0 || checkedCats.includes(cat);
    card.style.display = (inPrice && inCat) ? '' : 'none';
  });

  // Sort visible cards
  const grid    = document.getElementById('productGrid');
  const visible = cards.filter(c => c.style.display !== 'none');

  if (activeSort === 'price_asc')  visible.sort((a,b) => a.dataset.price - b.dataset.price);
  if (activeSort === 'price_desc') visible.sort((a,b) => b.dataset.price - a.dataset.price);
  if (activeSort === 'name_asc')   visible.sort((a,b) => a.dataset.name.localeCompare(b.dataset.name));
  if (activeSort === 'name_desc')  visible.sort((a,b) => b.dataset.name.localeCompare(a.dataset.name));

  visible.forEach(c => grid.appendChild(c));
  closeFilter();
}

function filterProducts({ search }) {
  document.querySelectorAll('#productGrid .product-card').forEach(card => {
    card.style.display = card.dataset.name.includes(search) ? '' : 'none';
  });
}

/* ── WISHLIST ── */
function toggleWishlist(pId, btn) {
  if (!isLoggedIn) {
    document.getElementById('wishLoginModal').style.display = 'flex';
    return;
  }
  fetch('wishlist.php?action=toggle&id=' + pId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        const icon = btn.querySelector('i');
        if (data.wishlisted) {
          icon.className   = 'fa-solid fa-heart';
          icon.style.color = '#c8405a';
        } else {
          icon.className   = 'fa-regular fa-heart';
          icon.style.color = '#555';
        }
        updateWishBadge(data.count);
      }
    });
}

function updateWishBadge(count) {
  const badge = document.getElementById('wish-badge');
  const icon  = document.getElementById('nav-wish-icon');
  if (count > 0) {
    badge.textContent   = count;
    badge.style.display = 'flex';
    icon.className      = 'fa-solid fa-heart';
    icon.style.color    = '#c8405a';
  } else {
    badge.style.display = 'none';
    icon.className      = 'fa-regular fa-heart';
    icon.style.color    = '';
  }
}

/* ── CATEGORY SCROLL ── */
function scrollCat(dir) {
  const track = document.getElementById('categoryTrack');
  const itemWidth = track.offsetWidth / 4; // exactly 1 item width
  track.scrollBy({ left: dir * itemWidth, behavior: 'smooth' });
}
</script>
</body>
</html>