<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: index.php"); exit();
}

$order_id = (int)$_GET['order_id'];
$order = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM orders WHERE order_id='$order_id' AND C_id='{$_SESSION['user_id']}'"));

if (!$order) { header("Location: index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <title>Order Confirmed — BVV LUXE</title>
    <link rel="stylesheet" href="style.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
    <style>
        body { background: #f5f3ef; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .success-box {
            background: #fff;
            border: 1px solid #e8e4de;
            border-radius: 2px;
            padding: 56px 48px;
            text-align: center;
            max-width: 480px;
            width: 100%;
        }
        .success-icon {
            width: 68px; height: 68px;
            border-radius: 50%;
            background: #f0faf5;
            border: 2px solid #059669;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 24px;
            font-size: 28px; color: #059669;
        }
        h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px; font-weight: 400;
            color: #1a1a1a; margin-bottom: 10px;
        }
        p { font-size: 13px; color: #888; line-height: 1.7; margin-bottom: 6px; }
        .order-num {
            font-size: 13px; font-weight: 600;
            color: #1a1a1a; margin: 20px 0;
            padding: 12px 20px;
            background: #faf9f7;
            border: 1px solid #e8e4de;
            border-radius: 2px;
            letter-spacing: 0.06em;
        }
        .btn-home {
            display: inline-block;
            margin-top: 24px;
            padding: 14px 32px;
            background: #1a1a1a; color: #fff;
            font-family: 'Montserrat', sans-serif;
            font-size: 11px; font-weight: 700;
            letter-spacing: 0.14em; text-transform: uppercase;
            text-decoration: none; border-radius: 2px;
            transition: background 0.2s;
        }
        .btn-home:hover { background: #8b7355; }
    </style>
</head>
<body>
<div class="success-box">
    <div class="success-icon"><i class="fa-solid fa-check"></i></div>
    <h1>Order Confirmed!</h1>
    <p>Thank you, <?php echo htmlspecialchars($order['full_name']); ?>.</p>
    <p>Your order has been placed successfully.<br/>Our team will contact you before delivery.</p>
    <div class="order-num">Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></div>
    <p style="font-size:12px;">Delivering to: <?php echo htmlspecialchars($order['city'] . ', ' . $order['state']); ?></p>
    <a href="index.php" class="btn-home"><i class="fa-solid fa-arrow-left"></i> Continue Shopping</a>
</div>
</body>
</html>