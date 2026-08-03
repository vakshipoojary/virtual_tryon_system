<?php
session_start();
require '../includes/db.php';

// ── AUTH CHECK ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['admin_id'])) {
    header("Location: /virtual_tryon_system/admin/login.php");
    exit();
}

// ── FETCH STATS ───────────────────────────────────────────────────────────────
$total_products   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM product"))['c'];
$total_customers  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM customer"))['c'];
$total_categories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM category"))['c'];
$total_orders     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders"))['c'];
$total_revenue    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS c FROM orders WHERE status != 'Cancelled'"))['c'];

// Orders by status
$orders_pending   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE status='Pending'"))['c'];
$orders_delivered = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE status='Delivered'"))['c'];
$orders_cancelled = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE status='Cancelled'"))['c'];

// Recent orders
$recent_orders = mysqli_query($conn, "
    SELECT o.order_id, o.full_name, o.total_amount, o.status, o.payment_method,
           o.city, o.created_at,
           COUNT(oi.item_id) AS item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    GROUP BY o.order_id
    ORDER BY o.created_at DESC
    LIMIT 6
");

// Recent customers
$recent_customers = mysqli_query($conn, "SELECT username, email FROM customer ORDER BY C_id DESC LIMIT 5");

// Top products by price
$top_products = mysqli_query($conn, "
    SELECT p.P_name, p.Price, p.Height_cm, p.Width_cm, c.Cat_name
    FROM product p
    JOIN category c ON p.Cat_id = c.Cat_id
    ORDER BY p.Price DESC
    LIMIT 5
");

// Products per category
$cat_breakdown = mysqli_query($conn, "
    SELECT c.Cat_name, COUNT(p.P_id) AS total
    FROM category c
    LEFT JOIN product p ON p.Cat_id = c.Cat_id
    GROUP BY c.Cat_id
    ORDER BY total DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Dashboard &mdash; BVV Luxe</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Syne:wght@600;700;800&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg:        #f0f2f5;
    --sidebar:   #111827;
    --sidebar-h: #1f2937;
    --surface:   #ffffff;
    --border:    #e5e7eb;
    --text:      #111827;
    --muted:     #6b7280;
    --accent:    #2563eb;
    --green:     #059669;
    --orange:    #d97706;
    --red:       #dc2626;
    --purple:    #7c3aed;
    --font:      'DM Sans', sans-serif;
    --display:   'Syne', sans-serif;
    --sidebar-w: 240px;
}

html, body { height: 100%; }
body { font-family: var(--font); background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

/* ── SIDEBAR ─────────────────────────────────────────────────────────────── */
.sidebar { width: var(--sidebar-w); background: var(--sidebar); min-height: 100vh; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; z-index: 100; }
.sidebar-brand { padding: 24px 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.07); }
.brand-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
.brand-img { width: 44px; height: 44px; object-fit: contain; border-radius: 10px; background: #fff; padding: 3px; flex-shrink: 0; }
.brand-text { font-family: var(--display); font-size: 15px; font-weight: 700; color: #fff; line-height: 1.2; }
.brand-text span { display: block; font-family: var(--font); font-size: 10px; font-weight: 400; color: rgba(255,255,255,0.4); letter-spacing: 0.1em; text-transform: uppercase; }
.sidebar-nav { flex: 1; padding: 16px 12px; }
.nav-label { font-size: 10px; font-weight: 600; letter-spacing: 0.12em; text-transform: uppercase; color: rgba(255,255,255,0.3); padding: 0 8px; margin: 16px 0 6px; }
.nav-label:first-child { margin-top: 0; }
.nav-item { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 8px; text-decoration: none; color: rgba(255,255,255,0.6); font-size: 14px; font-weight: 500; transition: background 0.15s, color 0.15s; margin-bottom: 2px; }
.nav-item:hover { background: var(--sidebar-h); color: #fff; }
.nav-item.active { background: var(--accent); color: #fff; }
.nav-icon { font-size: 16px; width: 20px; text-align: center; flex-shrink: 0; }
.sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.07); }
.admin-info { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 8px; margin-bottom: 8px; }
.admin-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; color: #fff; flex-shrink: 0; }
.admin-name { font-size: 13px; font-weight: 600; color: #fff; line-height: 1.2; }
.admin-role { font-size: 11px; color: rgba(255,255,255,0.4); }
.logout-btn { display: flex; align-items: center; gap: 8px; width: 100%; padding: 9px 12px; background: rgba(220,38,38,0.1); border: 1px solid rgba(220,38,38,0.2); border-radius: 8px; color: #fca5a5; font-family: var(--font); font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none; transition: background 0.15s; }
.logout-btn:hover { background: rgba(220,38,38,0.2); }

/* ── MAIN ─────────────────────────────────────────────────────────────────── */
.main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

/* ── TOPBAR ──────────────────────────────────────────────────────────────── */
.topbar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 28px; height: 64px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
.topbar-left h1 { font-family: var(--display); font-size: 20px; font-weight: 700; color: var(--text); }
.topbar-left p { font-size: 13px; color: var(--muted); margin-top: 1px; }
.topbar-right { display: flex; align-items: center; gap: 12px; }
.topbar-time { font-size: 13px; color: var(--muted); font-variant-numeric: tabular-nums; }
.badge-live { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 600; color: var(--green); background: rgba(5,150,105,0.1); border: 1px solid rgba(5,150,105,0.2); border-radius: 100px; padding: 4px 10px; }
.live-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--green); animation: pulse 2s infinite; }
@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }

/* ── CONTENT ─────────────────────────────────────────────────────────────── */
.content { padding: 28px; flex: 1; }

/* ── STAT CARDS ──────────────────────────────────────────────────────────── */
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
.stats-grid-rev { display: grid; grid-template-columns: 1fr; gap: 16px; margin-bottom: 24px; }

.stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 20px; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; transition: box-shadow 0.2s, transform 0.2s; animation: fadeUp 0.4s both; }
.stat-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.08); transform: translateY(-2px); }
.stat-card:nth-child(1) { animation-delay: 0.05s; }
.stat-card:nth-child(2) { animation-delay: 0.10s; }
.stat-card:nth-child(3) { animation-delay: 0.15s; }
.stat-card:nth-child(4) { animation-delay: 0.20s; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }

.stat-info { flex: 1; }
.stat-label { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.07em; margin-bottom: 8px; }
.stat-value { font-family: var(--display); font-size: 32px; font-weight: 800; line-height: 1; color: var(--text); }
.stat-sub { font-size: 12px; color: var(--muted); margin-top: 6px; }
.stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.icon-blue   { background: rgba(37,99,235,0.1);  }
.icon-green  { background: rgba(5,150,105,0.1);  }
.icon-orange { background: rgba(217,119,6,0.1);  }
.icon-purple { background: rgba(124,58,237,0.1); }

/* ── PANELS ──────────────────────────────────────────────────────────────── */
.bottom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }

.panel { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; animation: fadeUp 0.4s 0.25s both; }
.panel-head { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
.panel-title { font-family: var(--display); font-size: 14px; font-weight: 700; color: var(--text); }
.panel-count { font-size: 12px; color: var(--muted); background: var(--bg); border: 1px solid var(--border); border-radius: 100px; padding: 2px 10px; }

/* ── TABLE ───────────────────────────────────────────────────────────────── */
table { width: 100%; border-collapse: collapse; }
th { font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.07em; padding: 10px 20px; text-align: left; background: #fafafa; border-bottom: 1px solid var(--border); }
td { padding: 12px 20px; font-size: 13.5px; color: var(--text); border-bottom: 1px solid var(--border); }
tr:last-child td { border-bottom: none; }
tr:hover td { background: #fafafa; }
.td-muted { color: var(--muted); font-size: 12.5px; }
.tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 100px; padding: 2px 10px; background: rgba(37,99,235,0.08); color: var(--accent); }
.price-val { font-family: var(--display); font-weight: 700; color: var(--green); }
.empty-row td { text-align: center; color: var(--muted); padding: 28px; font-size: 13px; }

/* ── FULL WIDTH PANEL ────────────────────────────────────────────────────── */
.full-panel { animation: fadeUp 0.4s 0.3s both; }

/* ── QUICK LINKS ─────────────────────────────────────────────────────────── */
.quick-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 16px; }
.quick-link { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 16px 12px; border-radius: 10px; border: 1px solid var(--border); text-decoration: none; color: var(--text); font-size: 13px; font-weight: 500; transition: background 0.15s, border-color 0.15s, transform 0.15s; }
.quick-link:hover { background: var(--accent); border-color: var(--accent); color: #fff; transform: translateY(-2px); }
.quick-link .ql-icon { font-size: 22px; }
</style>
</head>
<body>

<!-- ── SIDEBAR ──────────────────────────────────────────────────────────── -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <a href="/virtual_tryon_system/admin/dashboard.php" class="brand-logo">
            <img src="/virtual_tryon_system/image/LOGO.jpeg" alt="BVV Luxe Logo" class="brand-img"/>
            <div class="brand-text">BVV Luxe <span>Admin Panel</span></div>
        </a>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Main</div>
        <a href="/virtual_tryon_system/admin/dashboard.php" class="nav-item active">
            <span class="nav-icon">&#x1F3E0;</span> Dashboard
        </a>
        <div class="nav-label">Manage</div>
        <a href="/virtual_tryon_system/admin/category.php" class="nav-item">
            <span class="nav-icon">&#x1F4C2;</span> Categories
        </a>
        <a href="/virtual_tryon_system/admin/product.php" class="nav-item">
            <span class="nav-icon">&#x1F6CD;</span> Products
        </a>
        <a href="/virtual_tryon_system/admin/customer.php" class="nav-item">
            <span class="nav-icon">&#x1F465;</span> Customers
        </a>
        <a href="/virtual_tryon_system/admin/orders.php" class="nav-item">
            <span class="nav-icon">&#x1F4E6;</span> Orders
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?></div>
            <div>
                <div class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></div>
                <div class="admin-role">Administrator</div>
            </div>
        </div>
        <a href="/virtual_tryon_system/admin/logout.php" class="logout-btn">&#x1F6AA; Sign Out</a>
    </div>
</aside>

<!-- ── MAIN ─────────────────────────────────────────────────────────────── -->
<div class="main">

    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-left">
            <h1>Dashboard</h1>
            <p>Overview of your store</p>
        </div>
        <div class="topbar-right">
            <span class="topbar-time" id="clock">--:--:--</span>
            <span class="badge-live"><span class="live-dot"></span> Live</span>
        </div>
    </div>

    <div class="content">

        <!-- Stat Cards Row 1 — 4 main KPIs -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Total Products</div>
                    <div class="stat-value"><?php echo $total_products; ?></div>
                    <div class="stat-sub">Across all categories</div>
                </div>
                <div class="stat-icon icon-blue">&#x1F6CD;</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Customers</div>
                    <div class="stat-value"><?php echo $total_customers; ?></div>
                    <div class="stat-sub">Registered users</div>
                </div>
                <div class="stat-icon icon-green">&#x1F465;</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Categories</div>
                    <div class="stat-value"><?php echo $total_categories; ?></div>
                    <div class="stat-sub">Product categories</div>
                </div>
                <div class="stat-icon icon-orange">&#x1F4C2;</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-value"><?php echo $total_orders; ?></div>
                    <div class="stat-sub">
                        <span style="color:var(--orange)">&#x23F3; <?php echo $orders_pending; ?> Pending</span> &nbsp;
                        <span style="color:var(--green)">&#x2713; <?php echo $orders_delivered; ?> Done</span>
                    </div>
                </div>
                <div class="stat-icon icon-purple">&#x1F4E6;</div>
            </div>
        </div>

        <!-- Revenue Card — full width -->
        <div class="stats-grid-rev">
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value" style="font-size:28px;">&#8377;<?php echo number_format($total_revenue, 0); ?></div>
                    <div class="stat-sub">From non-cancelled orders &nbsp;·&nbsp;
                        <span style="color:var(--red);">&#x2715; <?php echo $orders_cancelled; ?> cancelled</span>
                    </div>
                </div>
                <div class="stat-icon icon-green">&#x1F4B0;</div>
            </div>
        </div>

        <!-- Recent Orders — full width -->
        <div class="panel full-panel" style="margin-bottom:16px;">
            <div class="panel-head">
                <div class="panel-title">&#x1F4E6; Recent Orders</div>
                <span class="panel-count">Last 6</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>City</th>
                        <th>Payment</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($recent_orders) > 0):
                        while ($row = mysqli_fetch_assoc($recent_orders)):
                            $scolor = $row['status'] === 'Delivered' ? 'var(--green)' :
                                     ($row['status'] === 'Cancelled'  ? 'var(--red)'   : 'var(--orange)');
                    ?>
                    <tr>
                        <td class="td-muted">#<?php echo $row['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><span class="tag"><?php echo $row['item_count']; ?> item<?php echo $row['item_count'] != 1 ? 's' : ''; ?></span></td>
                        <td class="td-muted"><?php echo htmlspecialchars($row['city']); ?></td>
                        <td class="td-muted"><?php echo htmlspecialchars($row['payment_method']); ?></td>
                        <td class="price-val">&#8377;<?php echo number_format($row['total_amount'], 0); ?></td>
                        <td><span style="color:<?php echo $scolor; ?>;font-weight:600;font-size:12px;">&#x25CF; <?php echo $row['status']; ?></span></td>
                        <td class="td-muted"><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr class="empty-row"><td colspan="8">No orders yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Bottom Grid: Recent Customers + Top Products -->
        <div class="bottom-grid">

            <!-- Recent Customers -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title">&#x1F465; Recent Customers</div>
                    <span class="panel-count">Last 5</span>
                </div>
                <table>
                    <thead><tr><th>Username</th><th>Email</th></tr></thead>
                    <tbody>
                        <?php if (mysqli_num_rows($recent_customers) > 0):
                            while ($row = mysqli_fetch_assoc($recent_customers)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td class="td-muted"><?php echo htmlspecialchars($row['email']); ?></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr class="empty-row"><td colspan="2">No customers yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Top Products by Price -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title">&#x1F3C6; Top Products by Price</div>
                    <span class="panel-count">Top 5</span>
                </div>
                <table>
                    <thead><tr><th>Product</th><th>Category</th><th>Size (H×W)</th><th>Price</th></tr></thead>
                    <tbody>
                        <?php if (mysqli_num_rows($top_products) > 0):
                            while ($row = mysqli_fetch_assoc($top_products)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['P_name']); ?></td>
                            <td><span class="tag"><?php echo htmlspecialchars($row['Cat_name']); ?></span></td>
                            <td class="td-muted"><?php echo $row['Height_cm'].'×'.$row['Width_cm']; ?> cm</td>
                            <td class="price-val">&#8377;<?php echo number_format($row['Price'], 0); ?></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr class="empty-row"><td colspan="4">No products yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- Bottom Grid: Category Breakdown + Quick Actions -->
        <div class="bottom-grid" style="margin-bottom:16px;">

            <!-- Products per Category -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title">&#x1F4CA; Products by Category</div>
                </div>
                <table>
                    <thead><tr><th>Category</th><th>Products</th></tr></thead>
                    <tbody>
                        <?php if (mysqli_num_rows($cat_breakdown) > 0):
                            while ($row = mysqli_fetch_assoc($cat_breakdown)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['Cat_name']); ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div style="flex:1;background:#f0f2f5;border-radius:100px;height:6px;overflow:hidden;">
                                        <div style="width:<?php echo min(100, $row['total'] * 10); ?>%;background:var(--accent);height:100%;border-radius:100px;"></div>
                                    </div>
                                    <span style="font-weight:600;font-size:13px;"><?php echo $row['total']; ?></span>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr class="empty-row"><td colspan="2">No categories yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Quick Actions -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title">&#x26A1; Quick Actions</div>
                </div>
                <div class="quick-grid">
                    <a href="/virtual_tryon_system/admin/category.php" class="quick-link">
                        <span class="ql-icon">&#x1F4C2;</span> Categories
                    </a>
                    <a href="/virtual_tryon_system/admin/product.php" class="quick-link">
                        <span class="ql-icon">&#x1F6CD;</span> Products
                    </a>
                    <a href="/virtual_tryon_system/admin/customer.php" class="quick-link">
                        <span class="ql-icon">&#x1F465;</span> Customers
                    </a>
                    <a href="/virtual_tryon_system/admin/orders.php" class="quick-link">
                        <span class="ql-icon">&#x1F4E6;</span> Orders
                    </a>
                </div>
            </div>

        </div>

    </div><!-- /content -->
</div><!-- /main -->

<script>
function tick() {
    const now = new Date();
    document.getElementById('clock').textContent =
        now.toLocaleTimeString('en-GB', { hour12: false });
}
tick();
setInterval(tick, 1000);
</script>
</body>
</html>