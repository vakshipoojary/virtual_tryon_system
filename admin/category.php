<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: /virtual_tryon_system/admin/login.php");
    exit();
}

$msg = '';

// ── ADD CATEGORY ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim(mysqli_real_escape_string($conn, $_POST['cat_name']));
    $thumb = '';

    if (!empty($_FILES['thumbnail']['name'])) {
        $ext   = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $thumb = 'cat_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../image/' . $thumb);
    }

    if ($name) {
        mysqli_query($conn, "INSERT INTO category (Cat_name, thumbnail) VALUES ('$name', '$thumb')");
        $msg = 'success:Category added successfully.';
    } else {
        $msg = 'error:Category name is required.';
    }
}

// ── DELETE CATEGORY ──────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // First delete cart and wishlist entries for products in this category
    $products = mysqli_query($conn, "SELECT P_id FROM product WHERE Cat_id='$id'");
    while ($p = mysqli_fetch_assoc($products)) {
        $pid = $p['P_id'];
        mysqli_query($conn, "DELETE FROM cart WHERE P_id='$pid'");
        mysqli_query($conn, "DELETE FROM wishlist WHERE P_id='$pid'");
    }

    // Then delete the products in this category
    mysqli_query($conn, "DELETE FROM product WHERE Cat_id='$id'");

    // Now safe to delete the category
    mysqli_query($conn, "DELETE FROM category WHERE Cat_id='$id'");

    header("Location: category.php?deleted=1");
    exit();
}
if (isset($_GET['deleted'])) $msg = 'success:Category deleted.';

$categories = mysqli_query($conn, "SELECT c.*, COUNT(p.P_id) as product_count FROM category c LEFT JOIN product p ON c.Cat_id = p.Cat_id GROUP BY c.Cat_id ORDER BY c.Cat_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Categories — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Syne:wght@600;700;800&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #f0f2f5; --sidebar: #111827; --sidebar-h: #1f2937;
    --surface: #ffffff; --border: #e5e7eb; --text: #111827;
    --muted: #6b7280; --accent: #2563eb; --green: #059669;
    --red: #dc2626; --font: 'DM Sans', sans-serif;
    --display: 'Syne', sans-serif; --sidebar-w: 240px;
}
html, body { height: 100%; }
body { font-family: var(--font); background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

/* SIDEBAR */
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

/* MAIN */
.main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
.topbar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 28px; height: 64px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
.topbar h1 { font-family: var(--display); font-size: 20px; font-weight: 700; }
.topbar p { font-size: 13px; color: var(--muted); margin-top: 1px; }
.content { padding: 28px; }

/* ALERT */
.alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.alert-success { background: rgba(5,150,105,0.1); border: 1px solid rgba(5,150,105,0.2); color: var(--green); }
.alert-error { background: rgba(220,38,38,0.1); border: 1px solid rgba(220,38,38,0.2); color: var(--red); }

/* CARD */
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; margin-bottom: 20px; }
.card-head { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
.card-title { font-family: var(--display); font-size: 16px; font-weight: 700; }
.card-body { padding: 22px; }

/* FORM */
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.06em; }
.form-group input { padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-family: var(--font); font-size: 14px; color: var(--text); outline: none; transition: border-color 0.2s; background: #fafafa; }
.form-group input:focus { border-color: var(--accent); background: #fff; }
.btn-submit { padding: 11px 24px; background: var(--accent); color: #fff; border: none; border-radius: 8px; font-family: var(--font); font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.15s; }
.btn-submit:hover { background: #1d4ed8; }

/* TABLE */
table { width: 100%; border-collapse: collapse; }
th { font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.07em; padding: 10px 20px; text-align: left; background: #fafafa; border-bottom: 1px solid var(--border); }
td { padding: 14px 20px; font-size: 14px; border-bottom: 1px solid var(--border); }
tr:last-child td { border-bottom: none; }
tr:hover td { background: #fafafa; }
.cat-thumb { width: 50px; height: 50px; object-fit: contain; border-radius: 6px; background: #f5f5f5; padding: 4px; }
.tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 100px; padding: 3px 10px; background: rgba(37,99,235,0.08); color: var(--accent); }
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
        <a href="/virtual_tryon_system/admin/category.php" class="nav-item active"><span class="nav-icon">&#x1F4C2;</span> Categories</a>
        <a href="/virtual_tryon_system/admin/product.php" class="nav-item"><span class="nav-icon">&#x1F6CD;</span> Products</a>
        <a href="/virtual_tryon_system/admin/customer.php" class="nav-item"><span class="nav-icon">&#x1F465;</span> Customers</a>
<a href="/virtual_tryon_system/admin/orders.php" class="nav-item"><span class="nav-icon">&#x1F4E6;</span> Orders</a>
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
        <div><h1>Categories</h1><p>Manage product categories</p></div>
    </div>
    <div class="content">

        <?php if ($msg): 
            [$type, $text] = explode(':', $msg, 2); ?>
            <div class="alert alert-<?php echo $type; ?>">
                <?php echo $type === 'success' ? '✅' : '❌'; ?> <?php echo htmlspecialchars($text); ?>
            </div>
        <?php endif; ?>

        <!-- ADD FORM -->
        <div class="card">
            <div class="card-head"><div class="card-title">&#x2795; Add New Category</div></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add"/>
                    <div class="form-grid" style="margin-bottom:16px;">
                        <div class="form-group">
                            <label>Category Name *</label>
                            <input type="text" name="cat_name" placeholder="e.g. Tote Bags" required/>
                        </div>
                        <div class="form-group">
                            <label>Thumbnail Image</label>
                            <input type="file" name="thumbnail" accept="image/*"/>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">&#x1F4BE; Save Category</button>
                </form>
            </div>
        </div>

        <!-- LIST -->
        <div class="card">
            <div class="card-head">
                <div class="card-title">&#x1F4C2; All Categories</div>
                <span style="font-size:13px;color:var(--muted);"><?php echo mysqli_num_rows($categories); ?> total</span>
            </div>
            <table>
                <thead><tr><th>Thumbnail</th><th>ID</th><th>Name</th><th>Products</th><th>Action</th></tr></thead>
                <tbody>
                <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                <tr>
                    <td><?php if ($cat['thumbnail']): ?><img src="/virtual_tryon_system/image/<?php echo $cat['thumbnail']; ?>" class="cat-thumb"/><?php else: ?>—<?php endif; ?></td>
                    <td style="color:var(--muted);">#<?php echo $cat['Cat_id']; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($cat['Cat_name']); ?></td>
                    <td><span class="tag"><?php echo $cat['product_count']; ?> products</span></td>
                    <td>
                        <a href="?delete=<?php echo $cat['Cat_id']; ?>"
   class="btn-del"
   onclick="return confirm('Delete this category? All products inside it will also be permanently deleted.')">
    &#x1F5D1; Delete
</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
</body>
</html>