<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php?redirect=checkout.php");
    exit();
}

$C_id = (int)$_SESSION['user_id'];

// Fetch cart items
$cart = mysqli_query($conn, "
    SELECT c.*, p.P_name, p.Price, p.Thumbnail 
    FROM cart c 
    JOIN product p ON c.P_id = p.P_id 
    WHERE c.C_id = '$C_id'
");

$items = [];
$subtotal = 0;
while ($row = mysqli_fetch_assoc($cart)) {
    $items[] = $row;
    $subtotal += $row['Price'] * $row['quantity'];
}

if (empty($items)) {
    header("Location: cart_handler.php");
    exit();
}

// Fetch user details
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM customer WHERE C_id='$C_id'"));

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone     = mysqli_real_escape_string($conn, $_POST['phone']);
    $address   = mysqli_real_escape_string($conn, $_POST['address']);
    $city      = mysqli_real_escape_string($conn, $_POST['city']);
    $state     = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode   = mysqli_real_escape_string($conn, $_POST['pincode']);

    // Insert order
    mysqli_query($conn, "
        INSERT INTO orders (C_id, full_name, phone, address, city, state, pincode, total_amount, payment_method)
        VALUES ('$C_id','$full_name','$phone','$address','$city','$state','$pincode','$subtotal','COD')
    ");
    $order_id = mysqli_insert_id($conn);

    // Insert order items
    foreach ($items as $item) {
        $pid = $item['P_id'];
        $qty = $item['quantity'];
        $price = $item['Price'];
        mysqli_query($conn, "
            INSERT INTO order_items (order_id, P_id, quantity, price)
            VALUES ('$order_id','$pid','$qty','$price')
        ");
    }

    // Clear cart
    mysqli_query($conn, "DELETE FROM cart WHERE C_id='$C_id'");

    header("Location: order_success.php?order_id=$order_id");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Checkout — BVV LUXE</title>
    <link rel="stylesheet" href="style.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
    <style>
        body { background: #f5f3ef; }

        .checkout-wrap {
            max-width: 1100px;
            margin: 48px auto;
            padding: 0 24px;
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 32px;
            align-items: flex-start;
        }

        /* ── LEFT: FORM ── */
        .checkout-form-box {
            background: #fff;
            border: 1px solid #e8e4de;
            border-radius: 2px;
            padding: 36px 40px;
        }

        .checkout-section-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 400;
            color: #1a1a1a;
            margin-bottom: 24px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f0ece6;
            letter-spacing: 0.03em;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-row.full { grid-template-columns: 1fr; }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #888;
        }

        .form-group input,
        .form-group select {
            padding: 12px 14px;
            border: 1px solid #e0dbd3;
            border-radius: 2px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            color: #1a1a1a;
            outline: none;
            background: #faf9f7;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #1a1a1a;
            background: #fff;
        }

        /* Payment method */
        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 8px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            border: 1px solid #e0dbd3;
            border-radius: 2px;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
        }

        .payment-option.selected {
            border-color: #1a1a1a;
            background: #faf9f7;
        }

        .pay-radio {
            width: 16px; height: 16px;
            border-radius: 50%;
            border: 1.5px solid #ccc;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: border-color 0.2s;
        }

        .payment-option.selected .pay-radio { border-color: #1a1a1a; }

        .pay-radio-dot {
            width: 7px; height: 7px;
            border-radius: 50%; background: #1a1a1a;
            display: none;
        }

        .payment-option.selected .pay-radio-dot { display: block; }

        .pay-label {
            font-size: 13px; font-weight: 500; color: #1a1a1a;
        }

        .pay-sub {
            font-size: 11px; color: #aaa; margin-top: 2px;
        }

        .pay-icon { font-size: 20px; color: #8b7355; margin-left: auto; }

        /* COD notice */
        .cod-notice {
            margin-top: 16px;
            padding: 12px 16px;
            background: #fdf8f0;
            border: 1px solid #e8d9b8;
            border-radius: 2px;
            font-size: 12px;
            color: #8b6914;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── RIGHT: SUMMARY ── */
        .order-summary-box {
            background: #fff;
            border: 1px solid #e8e4de;
            border-radius: 2px;
            padding: 28px 28px;
            position: sticky;
            top: 80px;
        }

        .summary-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 20px;
            font-weight: 400;
            color: #1a1a1a;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f0ece6;
        }

        .summary-items {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .summary-item img {
            width: 52px; height: 52px;
            object-fit: contain;
            background: #f5f3ef;
            border-radius: 2px;
            padding: 4px;
            flex-shrink: 0;
        }

        .summary-item-name {
            font-size: 12px; font-weight: 500;
            color: #1a1a1a; flex: 1;
            line-height: 1.4;
        }

        .summary-item-qty {
            font-size: 11px; color: #aaa;
        }

        .summary-item-price {
            font-size: 13px; font-weight: 500;
            color: #1a1a1a; white-space: nowrap;
        }

        .summary-divider {
            border: none; border-top: 1px solid #f0ece6;
            margin: 16px 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #444;
            margin-bottom: 10px;
        }

        .summary-row.total {
            font-size: 15px;
            font-weight: 600;
            color: #1a1a1a;
            margin-top: 4px;
        }

        .summary-row .free { color: #059669; font-weight: 500; }

        .btn-place-order {
            width: 100%;
            padding: 15px;
            background: #1a1a1a;
            color: #fff;
            font-family: 'Montserrat', sans-serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            margin-top: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background 0.2s;
            border-radius: 2px;
        }

        .btn-place-order:hover { background: #8b7355; }

        .summary-secure {
            text-align: center;
            font-size: 11px;
            color: #aaa;
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #888;
            margin-bottom: 24px;
            text-decoration: none;
            transition: color 0.2s;
        }

        .back-link:hover { color: #1a1a1a; }

        @media (max-width: 768px) {
            .checkout-wrap { grid-template-columns: 1fr; }
            .checkout-form-box { padding: 24px 20px; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- NAVBAR (same as your existing navbar) -->
<header class="navbar">
    <div class="nav-left">
        <button class="menu-btn"><i class="fa-solid fa-bars"></i></button>
        <span class="menu-label">Menu</span>
    </div>
    <div class="nav-center">
        <a href="index.php">
            <img src="image/LOGO.jpeg" alt="BVV LUXE" class="brand-logo"/> BVV LUXE
        </a>
    </div>
    <div class="nav-right">
        <a href="cart_handler.php" style="color:#1a1a1a;"><i class="fa-solid fa-bag-shopping"></i></a>
        <?php if (isset($_SESSION['user_id'])): ?>
          <a href="profile.php" style="color:#1a1a1a;" title="My Profile"><i class="fa-solid fa-user"></i></a>
        <?php else: ?>
          <a href="user_login.php" style="color:#1a1a1a;" title="Sign in"><i class="fa-regular fa-user"></i></a>
        <?php endif; ?>
    </div>
</header>

<div class="checkout-wrap">

    <!-- LEFT: FORM -->
    <div>
        <a href="cart_handler.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Cart
        </a>

        <form method="POST" id="checkoutForm">

            <!-- Shipping Address -->
            <div class="checkout-form-box" style="margin-bottom:20px;">
                <div class="checkout-section-title">
                    <i class="fa-solid fa-location-dot" style="font-size:16px;margin-right:10px;color:#8b7355;"></i>
                    Shipping Address
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name"
                               value="<?php echo htmlspecialchars($user['C_name'] ?? ''); ?>"
                               placeholder="Your full name" required/>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone"
                               value="<?php echo htmlspecialchars($user['Phone'] ?? ''); ?>"
                               placeholder="10-digit mobile number" required/>
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label>Street Address *</label>
                        <input type="text" name="address"
                               placeholder="House no., building, street, area" required/>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" placeholder="City" required/>
                    </div>
                    <div class="form-group">
                        <label>State *</label>
                        <input type="text" name="state" placeholder="State" required/>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Pincode *</label>
                        <input type="text" name="pincode" placeholder="6-digit pincode"
                               maxlength="6" required/>
                    </div>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="checkout-form-box">
                <div class="checkout-section-title">
                    <i class="fa-solid fa-credit-card" style="font-size:16px;margin-right:10px;color:#8b7355;"></i>
                    Payment Method
                </div>

                <div class="payment-options">
                    <div class="payment-option selected" onclick="selectPayment(this)">
                        <div class="pay-radio"><div class="pay-radio-dot"></div></div>
                        <div>
                            <div class="pay-label">Cash on Delivery</div>
                            <div class="pay-sub">Pay when your order arrives</div>
                        </div>
                        <i class="fa-solid fa-money-bill-wave pay-icon"></i>
                    </div>
                </div>

                <div class="cod-notice">
                    <i class="fa-solid fa-circle-info"></i>
                    Please keep the exact amount ready at the time of delivery.
                </div>
            </div>

        </form>
    </div>

    <!-- RIGHT: ORDER SUMMARY -->
    <div class="order-summary-box">
        <div class="summary-title">Order Summary</div>

        <div class="summary-items">
            <?php foreach ($items as $item): ?>
            <div class="summary-item">
                <img src="image/<?php echo $item['Thumbnail']; ?>"
                     alt="<?php echo $item['P_name']; ?>"/>
                <div style="flex:1;">
                    <div class="summary-item-name"><?php echo $item['P_name']; ?></div>
                    <div class="summary-item-qty">Qty: <?php echo $item['quantity']; ?></div>
                </div>
                <div class="summary-item-price">
                    ₹<?php echo number_format($item['Price'] * $item['quantity'], 2); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <hr class="summary-divider"/>

        <div class="summary-row">
            <span>Subtotal (<?php echo count($items); ?> item<?php echo count($items) > 1 ? 's' : ''; ?>)</span>
            <span>₹<?php echo number_format($subtotal, 2); ?></span>
        </div>
        <div class="summary-row">
            <span>Shipping</span>
            <span class="free">Free</span>
        </div>
        <hr class="summary-divider"/>
        <div class="summary-row total">
            <span>Total</span>
            <span>₹<?php echo number_format($subtotal, 2); ?></span>
        </div>

        <button class="btn-place-order" onclick="document.getElementById('checkoutForm').submit()">
            <i class="fa-solid fa-lock"></i> Place Order
        </button>

        <div class="summary-secure">
            <i class="fa-solid fa-shield-halved"></i>
            Secure checkout · Free returns
        </div>
    </div>

</div>

<script>
function selectPayment(el) {
    document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
}
</script>
</body>
</html>