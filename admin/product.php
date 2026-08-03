<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: /virtual_tryon_system/admin/login.php");
    exit();
}

$msg = '';

// ── ADD PRODUCT ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name        = trim(mysqli_real_escape_string($conn, $_POST['p_name']));
    $price       = (float)$_POST['price'];
    $cat_id      = (int)$_POST['cat_id'];
    $desc        = trim(mysqli_real_escape_string($conn, $_POST['desc']));
    $height      = trim(mysqli_real_escape_string($conn, $_POST['height']));
    $width       = trim(mysqli_real_escape_string($conn, $_POST['width']));
    $spin_prefix = trim(mysqli_real_escape_string($conn, $_POST['spin_prefix'] ?? ''));
    $spin_frames = !empty($_POST['spin_frames']) ? (int)$_POST['spin_frames'] : 37;
    $thumb       = '';
    $tryon_image = '';

    // Upload thumbnail
    if (!empty($_FILES['thumbnail']['name'])) {
        $ext   = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $thumb = 'prod_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../image/' . $thumb);
    }

    // Upload try-on image
    if (!empty($_FILES['tryon_image']['name'])) {
        $ext         = pathinfo($_FILES['tryon_image']['name'], PATHINFO_EXTENSION);
        $tryon_image = 'tryon_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['tryon_image']['tmp_name'], '../image/' . $tryon_image);
    }

    // Upload 360/180 spin frames (multiple files)
    $uploaded_spin_count = 0;
    if (!empty($_FILES['spin_frames_upload']['name'][0])) {
        // Use provided prefix or auto-generate from product name
        if (empty($spin_prefix)) {
            $spin_prefix = 'spin_' . strtolower(preg_replace('/[^a-z0-9]/i', '', $name)) . '_' . time();
        }
        $total_files = count($_FILES['spin_frames_upload']['name']);
        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['spin_frames_upload']['error'][$i] === UPLOAD_ERR_OK) {
                $ext      = pathinfo($_FILES['spin_frames_upload']['name'][$i], PATHINFO_EXTENSION);
                $filename = $spin_prefix . '_' . ($i + 1) . '.' . $ext;
                move_uploaded_file($_FILES['spin_frames_upload']['tmp_name'][$i], '../image/' . $filename);
                $uploaded_spin_count++;
            }
        }
        // Update spin_frames count to actual uploaded count
        if ($uploaded_spin_count > 0) {
            $spin_frames = $uploaded_spin_count;
        }
    }

    $spin_prefix_sql = $spin_prefix ? "'$spin_prefix'" : 'NULL';
    $tryon_sql       = $tryon_image ? "'$tryon_image'" : 'NULL';

    if ($name && $price && $cat_id) {
        $admin_id = (int)$_SESSION['admin_id'];
        mysqli_query($conn,
            "INSERT INTO product (P_name, Price, Cat_id, `Desc`, Height_cm, Width_cm, Thumbnail, A_id, TryOnImage, SpinPrefix, SpinFrames)
             VALUES ('$name', '$price', '$cat_id', '$desc', '$height', '$width', '$thumb', '$admin_id', $tryon_sql, $spin_prefix_sql, '$spin_frames')"
        );
        $new_id = mysqli_insert_id($conn);
        $extra  = $uploaded_spin_count > 0 ? " + $uploaded_spin_count spin frames uploaded." : '';
        header("Location: product.php?added=1&spin=$uploaded_spin_count");
        exit();
    } else {
        $msg = 'error:Name, price and category are required.';
    }
}

// ── DELETE PRODUCT ───────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM product WHERE P_id='$id'");
    header("Location: product.php?deleted=1");
    exit();
}

if (isset($_GET['added'])) {
    $spin_note = isset($_GET['spin']) && (int)$_GET['spin'] > 0
        ? ' + ' . (int)$_GET['spin'] . ' spin frames uploaded.'
        : '';
    $msg = 'success:Product added successfully.' . $spin_note;
}
if (isset($_GET['deleted'])) $msg = 'success:Product deleted.';

$categories = mysqli_query($conn, "SELECT * FROM category ORDER BY Cat_name");
$products   = mysqli_query($conn,
    "SELECT p.*, c.Cat_name FROM product p JOIN category c ON p.Cat_id = c.Cat_id ORDER BY p.P_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Products — Admin</title>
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
.alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.alert-success { background: rgba(5,150,105,0.1); border: 1px solid rgba(5,150,105,0.2); color: var(--green); }
.alert-error { background: rgba(220,38,38,0.1); border: 1px solid rgba(220,38,38,0.2); color: var(--red); }
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; margin-bottom: 20px; }
.card-head { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
.card-title { font-family: var(--display); font-size: 16px; font-weight: 700; }
.card-body { padding: 22px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.form-full { grid-column: 1 / -1; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.06em; }
.form-group input, .form-group select, .form-group textarea { padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-family: var(--font); font-size: 14px; color: var(--text); outline: none; transition: border-color 0.2s; background: #fafafa; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--accent); background: #fff; }
.form-group textarea { resize: vertical; min-height: 80px; }
.form-hint { font-size: 11px; color: var(--muted); margin-top: 3px; line-height: 1.4; }

/* ── Section divider inside form ── */
.form-section { grid-column: 1 / -1; margin: 8px 0 4px; }
.form-section-title {
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase;
    color: var(--accent); display: flex; align-items: center; gap: 8px;
    padding-bottom: 8px; border-bottom: 1px solid var(--border);
}
.form-section-title::before { content: ''; display:block; width:3px; height:14px; background:var(--accent); border-radius:2px; }

/* ── Spin upload zone ── */
.spin-upload-zone {
    border: 2px dashed var(--border); border-radius: 10px; padding: 20px;
    text-align: center; cursor: pointer; transition: border-color 0.2s, background 0.2s;
    background: #fafafa;
}
.spin-upload-zone:hover, .spin-upload-zone.dragover { border-color: var(--accent); background: rgba(37,99,235,0.03); }
.spin-upload-zone input[type=file] { display:none; }
.spin-upload-zone .spin-icon { font-size: 28px; margin-bottom: 6px; }
.spin-upload-zone .spin-label { font-size: 13px; font-weight: 600; color: var(--text); }
.spin-upload-zone .spin-sub { font-size: 11px; color: var(--muted); margin-top: 3px; }
.spin-count-badge { display:none; margin-top: 10px; padding: 6px 12px; background: rgba(5,150,105,0.1); color: var(--green); border-radius: 6px; font-size: 12px; font-weight: 600; }

.btn-submit { padding: 11px 24px; background: var(--accent); color: #fff; border: none; border-radius: 8px; font-family: var(--font); font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.15s; }
.btn-submit:hover { background: #1d4ed8; }

table { width: 100%; border-collapse: collapse; }
th { font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.07em; padding: 10px 20px; text-align: left; background: #fafafa; border-bottom: 1px solid var(--border); }
td { padding: 12px 20px; font-size: 13.5px; border-bottom: 1px solid var(--border); }
tr:last-child td { border-bottom: none; }
tr:hover td { background: #fafafa; }
.prod-thumb { width: 54px; height: 54px; object-fit: contain; border-radius: 6px; background: #f5f5f5; padding: 4px; }
.tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 100px; padding: 3px 10px; background: rgba(37,99,235,0.08); color: var(--accent); }
.tag-green { background: rgba(5,150,105,0.08); color: var(--green); }
.tag-purple { background: rgba(124,58,237,0.08); color: #7c3aed; }
.price-val { font-weight: 700; color: var(--green); }
.btn-del { padding: 6px 14px; background: rgba(220,38,38,0.08); color: var(--red); border: 1px solid rgba(220,38,38,0.2); border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background 0.15s; }
.btn-del:hover { background: rgba(220,38,38,0.15); }
.feature-pill { display:inline-flex; align-items:center; gap:4px; font-size:10px; font-weight:600; border-radius:100px; padding:2px 8px; margin: 1px; }
.pill-tryon { background:rgba(124,58,237,0.09); color:#7c3aed; }
.pill-spin { background:rgba(37,99,235,0.09); color:var(--accent); }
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
        <a href="/virtual_tryon_system/admin/product.php" class="nav-item active"><span class="nav-icon">&#x1F6CD;</span> Products</a>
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
        <div><h1>Products</h1><p>Add, view and delete products</p></div>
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
            <div class="card-head"><div class="card-title">&#x2795; Add New Product</div></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add"/>
                    <div class="form-grid">

                        <!-- ── Basic Info ── -->
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="p_name" placeholder="e.g. Classic Tote" required/>
                        </div>
                        <div class="form-group">
                            <label>Price (₹) *</label>
                            <input type="number" name="price" placeholder="e.g. 12999" min="0" step="0.01" required/>
                        </div>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="cat_id" required>
                                <option value="">Select category</option>
                                <?php
                                $cats_tmp = mysqli_query($conn, "SELECT * FROM category ORDER BY Cat_name");
                                while ($c = mysqli_fetch_assoc($cats_tmp)):
                                ?>
                                <option value="<?php echo $c['Cat_id']; ?>"><?php echo htmlspecialchars($c['Cat_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Thumbnail Image</label>
                            <input type="file" name="thumbnail" accept="image/*"/>
                            <span class="form-hint">Main product listing image (any format)</span>
                        </div>
                        <div class="form-group">
                            <label>Height (cm)</label>
                            <input type="text" name="height" placeholder="e.g. 30"/>
                        </div>
                        <div class="form-group">
                            <label>Width (cm)</label>
                            <input type="text" name="width" placeholder="e.g. 25"/>
                        </div>
                        <div class="form-group form-full">
                            <label>Description</label>
                            <textarea name="desc" placeholder="Product description..."></textarea>
                        </div>

                        <!-- ── Virtual Try-On ── -->
                        <div class="form-section">
                            <div class="form-section-title">🎭 Virtual Try-On Image</div>
                        </div>
                        <div class="form-group form-full">
                            <label>Try-On Image (PNG with transparent background)</label>
                            <input type="file" name="tryon_image" accept="image/png,image/webp"/>
                            <span class="form-hint">
                                Upload a <strong>PNG</strong> of the bag cut out on a transparent background.
                                This is the image overlaid on the customer's photo during Virtual Try-On.
                                Recommended: at least 600×600 px, transparent BG.
                            </span>
                        </div>

                        <!-- ── 180 / 360 Spin Viewer ── -->
                        <div class="form-section">
                            <div class="form-section-title">🔄 180° / 360° Spin Viewer</div>
                        </div>
                        <div class="form-group">
                            <label>Spin Prefix (optional)</label>
                            <input type="text" name="spin_prefix" placeholder="e.g. bag6" id="spinPrefixInput"/>
                            <span class="form-hint">
                                Leave blank — it will be auto-generated from the product name.<br>
                                If you set it manually, frames must be named <code>prefix_1.jpeg</code>, <code>prefix_2.jpeg</code>, …
                            </span>
                        </div>
                        <div class="form-group">
                            <label>Number of Spin Frames</label>
                            <input type="number" name="spin_frames" placeholder="e.g. 37" min="1" max="200" id="spinFramesInput" value="37"/>
                            <span class="form-hint">
                                Auto-filled when you upload frames below. Change only if uploading frames separately via FTP.
                            </span>
                        </div>
                        <div class="form-group form-full">
                            <label>Upload Spin Frames (select all frames at once)</label>
                            <div class="spin-upload-zone" id="spinDropZone" onclick="document.getElementById('spinFilesInput').click()">
                                <input type="file" name="spin_frames_upload[]" id="spinFilesInput" accept="image/*" multiple/>
                                <div class="spin-icon">🔄</div>
                                <div class="spin-label">Click to select spin frames</div>
                                <div class="spin-sub">Select all frames at once (e.g. bag6_1.jpeg → bag6_37.jpeg)<br>They will be renamed automatically using the prefix above.</div>
                                <div class="spin-count-badge" id="spinCountBadge"></div>
                            </div>
                            <span class="form-hint">
                                ⚠️ Files are renamed to <code>prefix_1.jpeg</code>, <code>prefix_2.jpeg</code> … in the order selected.
                                Sort your files by name before selecting so the order is correct.
                            </span>
                        </div>

                    </div>
                    <button type="submit" class="btn-submit">&#x1F4BE; Save Product</button>
                </form>
            </div>
        </div>

        <!-- LIST -->
        <div class="card">
            <div class="card-head">
                <div class="card-title">&#x1F6CD; All Products</div>
                <span style="font-size:13px;color:var(--muted);"><?php echo mysqli_num_rows($products); ?> total</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Image</th><th>ID</th><th>Name</th><th>Category</th>
                        <th>Price</th><th>Dimensions</th><th>Features</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($p = mysqli_fetch_assoc($products)): ?>
                <tr>
                    <td><?php if ($p['Thumbnail']): ?><img src="/virtual_tryon_system/image/<?php echo trim($p['Thumbnail']); ?>" class="prod-thumb"/><?php else: ?>—<?php endif; ?></td>
                    <td style="color:var(--muted);">#<?php echo $p['P_id']; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($p['P_name']); ?></td>
                    <td><span class="tag"><?php echo htmlspecialchars($p['Cat_name']); ?></span></td>
                    <td class="price-val">&#8377;<?php echo number_format($p['Price'], 2); ?></td>
                    <td style="color:var(--muted);font-size:12px;"><?php echo $p['Height_cm'] ? $p['Height_cm'].'H × '.$p['Width_cm'].'W cm' : '—'; ?></td>
                    <td>
                        <?php if (!empty($p['TryOnImage'])): ?>
                            <span class="feature-pill pill-tryon">🎭 Try-On</span>
                        <?php endif; ?>
                        <?php if (!empty($p['SpinPrefix'])): ?>
                            <span class="feature-pill pill-spin">🔄 <?php echo (int)$p['SpinFrames']; ?> frames</span>
                        <?php endif; ?>
                        <?php if (empty($p['TryOnImage']) && empty($p['SpinPrefix'])): ?>
                            <span style="color:var(--muted);font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $p['P_id']; ?>" class="btn-del"
                           onclick="return confirm('Delete this product?')">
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

<script>
// ── Spin frame upload UX ──────────────────────────────────
const spinInput  = document.getElementById('spinFilesInput');
const spinBadge  = document.getElementById('spinCountBadge');
const spinFrames = document.getElementById('spinFramesInput');
const dropZone   = document.getElementById('spinDropZone');

spinInput.addEventListener('change', function () {
    const n = this.files.length;
    if (n > 0) {
        spinBadge.style.display = 'block';
        spinBadge.textContent   = '✅ ' + n + ' frame' + (n > 1 ? 's' : '') + ' selected';
        spinFrames.value        = n;   // auto-fill frame count
    } else {
        spinBadge.style.display = 'none';
    }
});

// Drag-and-drop support
dropZone.addEventListener('dragover', (e) => { e.preventDefault(); dropZone.classList.add('dragover'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('dragover');
    // Transfer files to input
    const dt = new DataTransfer();
    [...e.dataTransfer.files].forEach(f => dt.items.add(f));
    spinInput.files = dt.files;
    spinInput.dispatchEvent(new Event('change'));
});
</script>
</body>
</html>