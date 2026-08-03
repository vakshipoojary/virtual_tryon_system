<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: /virtual_tryon_system/admin/login.php");
    exit();
}

// ── DELETE CART ENTRY ────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM cart WHERE cart_id='$id'");
    header("Location: cart.php?deleted=1");
    exit();
}

$msg = isset($_GET['deleted']) ? 'success:Cart entry removed.' : '';

// Search/filter
$search = '';
$where  = '';
if (!empty($_GET['q'])) {
    $search = mysqli_real_escape_string($conn, trim($_GET['q']));
    $where  = "WHERE cu.username LIKE '%$search%' OR p.P_name LIKE '%$search%'";
}

$cart_items = mysqli_query($conn,
    "SELECT ca.cart_id, ca.quantity, ca.added_at,
            cu.username, cu.email,
            p.P_name, p.Price, p.Thumbnail,
            c.Cat_name
     FROM cart ca
     JOIN customer cu ON ca.C_id = cu.C_id
     JOIN product p   ON ca.P_id = p.P_id
     JOIN category c  ON p.Cat_id = c.Cat_id
     $where
     ORDER BY ca.added_at DESC");

$total_entries  = mysqli_num_rows($cart_items);
$total_value_q  = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT SUM(ca.quantity * p.Price) as tv FROM cart ca JOIN product p ON ca.P_id = p.P_id"));
$total_value = $total_value_q['tv'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Cart / Orders — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Syne:wght@600;700;800&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #f0f2f5; --sidebar: #111827; --sidebar-h: #1f2937;
    --surface: #ffffff; --border: #e5e7eb; --text: #111827;
    --muted: #6b7280; --accent: #2563eb; --green: #059669;
    --red: #dc2626; --purple: #7c3aed; --font: 'DM Sans', sans-serif;
    --display: 'Syne', sans-serif; --sidebar-w: 240px;
}
html, body { height: 100%; }
body { font-family: var(--font); background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
.sidebar { width: var(--sidebar-w); background: var(--sidebar); min-height: 100vh; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; z-index: 100; }
.sidebar-brand { padding: 24px 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.07); }
.brand-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
.brand-img { width: 44px; height: 44px; object-fit: contain; border-radius: 10px; background: #fff; padding: 3px; }
.brand-text { font-family: var(--display); font-size: 15px; font-weight: 700; color: #fff; line-height: 1.2; }
.brand-text span { display: block; font-family: var(--font); font-size: 10px; font-weight: 400; color: rgba(255,255,255,0.4); letter-spacing: 0.1em; text-transform: uppercase; }
.sidebar-nav { flex: 1; padding: 16px 12px; }
.nav-label { font-size: 10px; font-weight: 600; letter-spacing: 0.12em; text-transform: uppercase; color: rgba(255,255,255,0.3); padding: 0 8px; margin: 16px 0 6px; }
.nav-label:first-child { margin-top: 0; }
.nav-item { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 8px; text-decoration: none; color: rgba(255,255,255,0.6); font-size: 14px; font-weight: 500; transition: background 0.15s, color 0.15s; margin-bottom: 2px; }
.nav-item:hover { background: var(--sidebar-h); color: #fff; }
.nav-item.active { background: var(--accent); color: #fff; }
.nav-icon { font-size: 16px; width: 20px; text-align: center; }
.sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.07); }
.admin-info { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 8px; margin-bottom: 8px; }
.admin-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; color: #fff; }
.admin-name { font-size: 13px; font-weight: 600; color: #fff; }
.admin-role { font-size: 11px; color: rgba(255,255,255,0.4); }
.logout-btn { display: flex; align-items: center; gap: 8px; width: 100%; padding: 9px 12px; background: rgba(220,38,38,0.1); border: 1px solid rgba(220,38,38,0.2); border-radius: 8px; color: #fca5a5; font-family: var(--font); font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none; transition: background 0.15s; }
.logout-btn:hover { background: rgba(220,38,38,0.2); }
.main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
.topbar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 28px; height: 64px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
.topbar h1 { font-family: var(--display); font-size: 20px; font-weight: 700; }
.topbar p { font-size: 13px; color: var(--muted); margin-top: 1px; }
.content { padding: 28px; }
.alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; }
.alert-success { background: rgba(5,150,105,0.1); border: 1px solid rgba(5,150,105,0.2); color: var(--green); }

/* STAT CARDS */
.stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 20px; display: flex; align-items: flex-start; justify-content: space-between; }
.stat-label { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.07em; margin-bottom: 8px; }
.stat-value { font-family: var(--display); font-size: 32px; font-weight: 800; line-height: 1; }
.stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
.icon-purple { background: rgba(124,58,237,0.1); }
.icon-green { background: rgba(5,150,105,0.1); }

.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; margin-bottom: 20px; }
.card-head { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.card-title { font-family: var(--display); font-size: 16px; font-weight: 700; }
.search-wrap { display: flex; align-items: center; gap: 8px; }
.search-wrap input { padding: 8px 14px; border: 1px solid var(--border); border-radius: 8px; font-family: var(--font); font-size: 13px; outline: none; width: 240px; }
.search-wrap input:focus { border-color: var(--accent); }
.search-wrap button { padding: 8px 16px; background: var(--accent); color: #fff; border: none; border-radius: 8px; font-family: var(--font); font-size: 13px; cursor: pointer; }
table { width: 100%; border-collapse: collapse; }
th { font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.07em; padding: 10px 20px; text-align: left; background: #fafafa; border-bottom: 1px solid var(--border); }
td { padding: 12px 20px; font-size: 13.5px; border-bottom: 1px solid var(--border); }
tr:last-child td { border-bottom: none; }
tr:hover td { background: #fafafa; }
.prod-thumb { width: 48px; height: 48px; object-fit: contain; border-radius: 6px; background: #f5f5f5; padding: 4px; }
.tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 100px; padding: 3px 10px; background: rgba(37,99,235,0.08); color: var(--accent); }
.price-val { font-weight: 700; color: var(--green); }
.btn-del { padding: 6px 14px; background: rgba(220,38,38,0.08); color: var(--red); border: 1px solid rgba(220,38,38,0.2); border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background 0.15s; }
.btn-del:hover { background: rgba(220,38,38,0.15); }
</style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-brand">
        <a href="/virtual_tryon_system/admin/dashboard.php" class="brand-logo">
            <img src="/virtual_tryon_system/image/LOGO.jpeg" alt="BVV Luxe" class="brand-img"/>
            <div class="brand-text">BVV Luxe <span>Admin Panel</span></div>
        </a>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Main</div>
        <a href="/virtual_tryon_system/admin/dashboard.php" class="nav-item"><span class="nav-icon">&#x1F3E0;</span> Dashboard</a>
        <div class="nav-label">Manage</div>
        <a href="/virtual_tryon_system/admin/category.php" class="nav-item"><span class="nav-icon">&#x1F4C2;</span> Categories</a>
        <a href="/virtual_tryon_system/admin/product.php" class="nav-item"><span class="nav-icon">&#x1F6CD;</span> Products</a>
        <a href="/virtual_tryon_system/admin/customer.php" class="nav-item"><span class="nav-icon">&#x1F465;</span> Customers</a>
        <a href="/virtual_tryon_system/admin/cart.php" class="nav-item active"><span class="nav-icon">&#x1F6D2;</span> Cart / Orders</a>
        <a href="/virtual_tryon_system/admin/wishlist.php" class="nav-item"><span class="nav-icon">&#x2764;</span> Wishlist</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?></div>
            <div><div class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></div><div class="admin-role">Administrator</div></div>
        </div>
        <a href="/virtual_tryon_system/admin/logout.php" class="logout-btn">&#x1F6AA; Sign Out</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div><h1>Cart / Orders</h1><p>View all cart activity</p></div>
    </div>
    <div class="content">

        <?php if ($msg):
            [$type, $text] = explode(':', $msg, 2); ?>
            <div class="alert alert-<?php echo $type; ?>">✅ <?php echo htmlspecialchars($text); ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div><div class="stat-label">Total Cart Entries</div><div class="stat-value"><?php echo $total_entries; ?></div></div>
                <div class="stat-icon icon-purple">&#x1F6D2;</div>
            </div>
            <div class="stat-card">
                <div><div class="stat-label">Total Cart Value</div><div class="stat-value" style="font-size:24px;">&#8377;<?php echo number_format($total_value, 2); ?></div></div>
                <div class="stat-icon icon-green">&#x1F4B0;</div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">&#x1F6D2; All Cart Items</div>
                <form method="GET" class="search-wrap">
                    <input type="text" name="q" placeholder="Search by customer or product…" value="<?php echo htmlspecialchars($search); ?>"/>
                    <button type="submit">Search</button>
                    <?php if ($search): ?><a href="cart.php" style="font-size:13px;color:var(--muted);text-decoration:none;">Clear</a><?php endif; ?>
                </form>
            </div>
            <table>
                <thead><tr><th>Product</th><th>Customer</th><th>Category</th><th>Qty</th><th>Subtotal</th><th>Added At</th><th>Action</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($cart_items) === 0): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px;">No cart items found.</td></tr>
                <?php else: while ($row = mysqli_fetch_assoc($cart_items)): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if ($row['Thumbnail']): ?>
                            <img src="/virtual_tryon_system/image/<?php echo $row['Thumbnail']; ?>" class="prod-thumb"/>
                            <?php endif; ?>
                            <span style="font-weight:600;"><?php echo htmlspecialchars($row['P_name']); ?></span>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;"><?php echo htmlspecialchars($row['username']); ?></div>
                        <div style="font-size:12px;color:var(--muted);"><?php echo htmlspecialchars($row['email']); ?></div>
                    </td>
                    <td><span class="tag"><?php echo htmlspecialchars($row['Cat_name']); ?></span></td>
                    <td><span class="tag">x<?php echo $row['quantity']; ?></span></td>
                    <td class="price-val">&#8377;<?php echo number_format($row['Price'] * $row['quantity'], 2); ?></td>
                    <td style="color:var(--muted);font-size:12px;"><?php echo date('d M Y, h:i A', strtotime($row['added_at'])); ?></td>
                    <td>
                        <a href="?delete=<?php echo $row['cart_id']; ?>" class="btn-del"
                           onclick="return confirm('Remove this cart entry?')">
                            &#x1F5D1; Remove
                        </a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
</body>
</html>