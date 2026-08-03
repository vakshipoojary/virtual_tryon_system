<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: /virtual_tryon_system/admin/login.php");
    exit();
}

// Update order status
if (isset($_POST['update_status'])) {
    $oid    = (int)$_POST['order_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE order_id='$oid'");
    header("Location: orders.php?updated=1");
    exit();
}

// Delete order
if (isset($_POST['delete_order'])) {
    $oid = (int)$_POST['order_id'];
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id='$oid'");
    mysqli_query($conn, "DELETE FROM orders WHERE order_id='$oid'");
    header("Location: orders.php?deleted=1");
    exit();
}

$orders = mysqli_query($conn, "
    SELECT o.*, cu.email
    FROM orders o
    JOIN customer cu ON o.C_id = cu.C_id
    ORDER BY o.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Orders — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Syne:wght@600;700;800&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg:#f0f2f5; --sidebar:#111827; --sidebar-h:#1f2937;
    --surface:#ffffff; --border:#e5e7eb; --text:#111827;
    --muted:#6b7280; --accent:#2563eb; --green:#059669;
    --orange:#d97706; --red:#dc2626; --purple:#7c3aed;
    --font:'DM Sans',sans-serif; --display:'Syne',sans-serif;
    --sidebar-w:240px;
}
html,body{height:100%;}
body{font-family:var(--font);background:var(--bg);color:var(--text);display:flex;min-height:100vh;}

/* SIDEBAR — same as dashboard */
.sidebar{width:var(--sidebar-w);background:var(--sidebar);min-height:100vh;position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:100;}
.sidebar-brand{padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,0.07);}
.brand-logo{display:flex;align-items:center;gap:10px;text-decoration:none;}
.brand-img{width:44px;height:44px;object-fit:contain;border-radius:10px;background:#fff;padding:3px;}
.brand-text{font-family:var(--display);font-size:15px;font-weight:700;color:#fff;line-height:1.2;}
.brand-text span{display:block;font-family:var(--font);font-size:10px;font-weight:400;color:rgba(255,255,255,0.4);letter-spacing:0.1em;text-transform:uppercase;}
.sidebar-nav{flex:1;padding:16px 12px;}
.nav-label{font-size:10px;font-weight:600;letter-spacing:0.12em;text-transform:uppercase;color:rgba(255,255,255,0.3);padding:0 8px;margin:16px 0 6px;}
.nav-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;text-decoration:none;color:rgba(255,255,255,0.6);font-size:14px;font-weight:500;transition:background 0.15s,color 0.15s;margin-bottom:2px;}
.nav-item:hover{background:var(--sidebar-h);color:#fff;}
.nav-item.active{background:var(--accent);color:#fff;}
.nav-icon{font-size:16px;width:20px;text-align:center;}
.sidebar-footer{padding:16px 12px;border-top:1px solid rgba(255,255,255,0.07);}
.admin-info{display:flex;align-items:center;gap:10px;padding:8px;border-radius:8px;margin-bottom:8px;}
.admin-avatar{width:34px;height:34px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;}
.admin-name{font-size:13px;font-weight:600;color:#fff;}
.admin-role{font-size:11px;color:rgba(255,255,255,0.4);}
.logout-btn{display:flex;align-items:center;gap:8px;width:100%;padding:9px 12px;background:rgba(220,38,38,0.1);border:1px solid rgba(220,38,38,0.2);border-radius:8px;color:#fca5a5;font-family:var(--font);font-size:13px;font-weight:500;cursor:pointer;text-decoration:none;transition:background 0.15s;}
.logout-btn:hover{background:rgba(220,38,38,0.2);}

/* MAIN */
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;}
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:0 28px;height:64px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.topbar h1{font-family:var(--display);font-size:20px;font-weight:700;}
.topbar p{font-size:13px;color:var(--muted);margin-top:1px;}
.content{padding:28px;}

/* ALERT */
.alert{padding:12px 16px;border-radius:8px;font-size:13px;margin-bottom:20px;background:rgba(5,150,105,0.1);border:1px solid rgba(5,150,105,0.2);color:var(--green);}

/* CARD */
.card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.card-head{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.card-title{font-family:var(--display);font-size:16px;font-weight:700;}

/* TABLE */
table{width:100%;border-collapse:collapse;}
th{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:0.07em;padding:10px 20px;text-align:left;background:#fafafa;border-bottom:1px solid var(--border);}
td{padding:13px 20px;font-size:13.5px;border-bottom:1px solid var(--border);vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#fafafa;}

/* STATUS BADGES */
.badge{display:inline-block;font-size:11px;font-weight:600;border-radius:100px;padding:3px 12px;}
.badge-pending  {background:rgba(217,119,6,0.1); color:var(--orange);}
.badge-confirmed{background:rgba(37,99,235,0.1); color:var(--accent);}
.badge-shipped  {background:rgba(124,58,237,0.1);color:var(--purple);}
.badge-delivered{background:rgba(5,150,105,0.1); color:var(--green);}
.badge-cancelled{background:rgba(220,38,38,0.1); color:var(--red);}

/* STATUS FORM */
.status-form{display:flex;align-items:center;gap:8px;}
.status-select{padding:6px 10px;border:1px solid var(--border);border-radius:6px;font-family:var(--font);font-size:12px;color:var(--text);background:#fff;outline:none;cursor:pointer;}
.btn-update{padding:6px 14px;background:var(--accent);color:#fff;border:none;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;font-family:var(--font);transition:background 0.15s;}
.btn-update:hover{background:#1d4ed8;}

/* VIEW BTN */
.btn-view{padding:6px 14px;background:rgba(37,99,235,0.08);color:var(--accent);border:1px solid rgba(37,99,235,0.2);border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;transition:background 0.15s;}
.btn-view:hover{background:rgba(37,99,235,0.15);}

.price-val{font-weight:700;color:var(--green);}
.empty-row td{text-align:center;color:var(--muted);padding:32px;font-size:13px;}

/* DELETE BTN */
.btn-delete{padding:6px 14px;background:rgba(220,38,38,0.08);color:var(--red);border:1px solid rgba(220,38,38,0.2);border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;font-family:var(--font);transition:background 0.15s;}
.btn-delete:hover{background:rgba(220,38,38,0.18);}

/* CONFIRM MODAL */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);backdrop-filter:blur(3px);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#fff;border-radius:14px;padding:32px;max-width:380px;width:100%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.15);}
.modal-icon{width:56px;height:56px;border-radius:50%;background:rgba(220,38,38,0.1);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:24px;}
.modal-title{font-family:var(--display);font-size:18px;font-weight:700;margin-bottom:8px;color:var(--text);}
.modal-sub{font-size:13px;color:var(--muted);margin-bottom:24px;line-height:1.6;}
.modal-actions{display:flex;gap:10px;}
.modal-cancel{flex:1;padding:11px;border:1px solid var(--border);border-radius:8px;background:#fff;font-family:var(--font);font-size:13px;font-weight:600;cursor:pointer;color:var(--muted);transition:background 0.15s;}
.modal-cancel:hover{background:#f9fafb;}
.modal-confirm{flex:1;padding:11px;border:none;border-radius:8px;background:var(--red);font-family:var(--font);font-size:13px;font-weight:600;cursor:pointer;color:#fff;transition:background 0.15s;}
.modal-confirm:hover{background:#b91c1c;}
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
        <a href="/virtual_tryon_system/admin/dashboard.php" class="nav-item">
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
        
        <a href="/virtual_tryon_system/admin/orders.php" class="nav-item active">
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

<div class="main">
    <div class="topbar">
        <div>
            <h1>Orders</h1>
            <p>Manage all customer orders</p>
        </div>
    </div>
    <div class="content">

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert">✅ Order status updated successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert" style="background:rgba(220,38,38,0.08);border-color:rgba(220,38,38,0.2);color:var(--red);">🗑️ Order deleted successfully.</div>
        <?php endif; ?>

        <div class="card">
            <div class="card-head">
                <div class="card-title">&#x1F4E6; All Orders</div>
                <span style="font-size:13px;color:var(--muted);">
                    <?php echo mysqli_num_rows($orders); ?> total
                </span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Location</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Update</th>
                        <th>Delete</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($orders) > 0):
                    while ($o = mysqli_fetch_assoc($orders)):
                        $badge = match($o['status']) {
                            'Confirmed' => 'badge-confirmed',
                            'Shipped'   => 'badge-shipped',
                            'Delivered' => 'badge-delivered',
                            'Cancelled' => 'badge-cancelled',
                            default     => 'badge-pending'
                        };
                ?>
                <tr>
                    <td style="font-weight:600;color:var(--accent);">
                        #<?php echo str_pad($o['order_id'], 6, '0', STR_PAD_LEFT); ?>
                    </td>
                    <td>
                        <div style="font-weight:500;"><?php echo htmlspecialchars($o['full_name']); ?></div>
                        <div style="font-size:12px;color:var(--muted);"><?php echo htmlspecialchars($o['email']); ?></div>
                    </td>
                    <td style="color:var(--muted);"><?php echo htmlspecialchars($o['phone']); ?></td>
                    <td style="color:var(--muted);">
                        <?php echo htmlspecialchars($o['city'] . ', ' . $o['state']); ?>
                        <div style="font-size:11px;"><?php echo $o['pincode']; ?></div>
                    </td>
                    <td class="price-val">&#8377;<?php echo number_format($o['total_amount'], 2); ?></td>
                    <td style="color:var(--muted);font-size:12px;">
                        <?php echo date('d M Y', strtotime($o['created_at'])); ?><br/>
                        <?php echo date('h:i A', strtotime($o['created_at'])); ?>
                    </td>
                    <td><span class="badge <?php echo $badge; ?>"><?php echo $o['status']; ?></span></td>
                    <td>
                        <form method="POST" class="status-form">
                            <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>"/>
                            <select name="status" class="status-select">
                                <?php foreach (['Pending','Confirmed','Shipped','Delivered','Cancelled'] as $s): ?>
                                <option value="<?php echo $s; ?>"
                                    <?php echo $o['status'] === $s ? 'selected' : ''; ?>>
                                    <?php echo $s; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="update_status" class="btn-update">
                                &#x2713; Save
                            </button>
                        </form>
                    </td>
                    <td>
                        <button class="btn-delete"
                            onclick="confirmDelete(<?php echo $o['order_id']; ?>, '<?php echo str_pad($o['order_id'],6,'0',STR_PAD_LEFT); ?>')">
                            &#x1F5D1; Delete
                        </button>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr class="empty-row"><td colspan="9">No orders yet</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box">
        <div class="modal-icon">🗑️</div>
        <div class="modal-title">Delete Order?</div>
        <div class="modal-sub">
            Are you sure you want to delete order <strong id="modalOrderNum"></strong>?<br/>
            This will also remove all order items and cannot be undone.
        </div>
        <form method="POST" id="deleteForm">
            <input type="hidden" name="order_id" id="deleteOrderId"/>
            <div class="modal-actions">
                <button type="button" class="modal-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" name="delete_order" class="modal-confirm">Yes, Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(orderId, orderNum) {
    document.getElementById('deleteOrderId').value  = orderId;
    document.getElementById('modalOrderNum').textContent = '#' + orderNum;
    document.getElementById('deleteModal').classList.add('open');
}
function closeModal() {
    document.getElementById('deleteModal').classList.remove('open');
}
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
</body>
</html>