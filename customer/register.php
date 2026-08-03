<?php
session_start();
require 'includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $email    = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $password = trim(mysqli_real_escape_string($conn, $_POST['password']));
    $confirm  = $_POST['confirm_password'];

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $check = mysqli_query($conn, "SELECT C_id FROM customer WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = 'An account with this email already exists.';
        } else {
            // Store plain text password
            mysqli_query($conn,
                "INSERT INTO customer (username, email, password)
                 VALUES ('$username', '$email', '$password')");

            if (mysqli_affected_rows($conn) > 0) {
                // Auto login after register
                $new_user = mysqli_fetch_assoc(
                    mysqli_query($conn, "SELECT * FROM customer WHERE email='$email'")
                );
                $_SESSION['user_id']   = $new_user['C_id'];
                $_SESSION['user_name'] = $new_user['username'];

                $redirect = 'index.php';
                if (!empty($_POST['redirect'])) {
                    $redirect = $_POST['redirect'];
                } elseif (!empty($_GET['redirect'])) {
                    $redirect = $_GET['redirect'];
                }

                header("Location: " . $redirect);
                exit();
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Create Account — BVV LUXE</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --cream:#f9f7f4; --white:#ffffff; --dark:#1a1a1a;
      --muted:#888; --border:#e4e0da; --gold:#8b7355; --error:#c8405a;
    }
    html, body { height:100%; font-family:'Montserrat',sans-serif; background-color:var(--cream); color:var(--dark); }
    .page-wrap { min-height:100vh; display:flex; }

    .panel-left {
      flex:0 0 42%; background-color:#1a1a1a;
      display:flex; flex-direction:column; align-items:center; justify-content:center;
      padding:60px 48px; position:relative; overflow:hidden;
    }
    .panel-left::before { content:''; position:absolute; inset:0; background-image:repeating-linear-gradient(-45deg,rgba(255,255,255,0.03) 0px,rgba(255,255,255,0.03) 1px,transparent 1px,transparent 28px); }
    .panel-left::after  { content:''; position:absolute; top:-80px; right:-80px; width:360px; height:360px; border-radius:50%; background:radial-gradient(circle,rgba(139,115,85,0.18) 0%,transparent 70%); }
    .panel-quote   { position:relative; z-index:1; text-align:center; }
    .panel-logo    { width:72px; height:72px; object-fit:contain; margin-bottom:28px; opacity:0.92; }
    .panel-brand   { font-family:'Cormorant Garamond',serif; font-size:28px; font-weight:400; letter-spacing:0.3em; color:#fff; text-transform:uppercase; margin-bottom:32px; }
    .panel-divider { width:40px; height:1px; background:var(--gold); margin:0 auto 28px auto; }

    .panel-steps { display:flex; flex-direction:column; gap:20px; text-align:left; }
    .panel-step  { display:flex; align-items:flex-start; gap:14px; }
    .step-icon   { width:32px; height:32px; border-radius:50%; border:1px solid rgba(139,115,85,0.5); display:flex; align-items:center; justify-content:center; font-size:13px; color:var(--gold); flex-shrink:0; }
    .step-text strong { display:block; font-size:12px; font-weight:600; letter-spacing:0.08em; color:rgba(255,255,255,0.85); margin-bottom:3px; }
    .step-text span   { font-size:11px; color:rgba(255,255,255,0.4); line-height:1.5; }

    .panel-right   { flex:1; display:flex; align-items:center; justify-content:center; padding:40px 24px; }
    .register-card { width:100%; max-width:420px; animation:fadeUp 0.5s ease both; }
    @keyframes fadeUp { from{opacity:0;transform:translateY(18px);} to{opacity:1;transform:translateY(0);} }

    .back-link { display:inline-flex; align-items:center; gap:6px; font-size:11px; letter-spacing:0.08em; color:var(--muted); text-decoration:none; margin-bottom:36px; transition:color 0.2s; }
    .back-link:hover { color:var(--dark); }

    .form-title    { font-family:'Cormorant Garamond',serif; font-size:34px; font-weight:400; color:var(--dark); margin-bottom:6px; }
    .form-subtitle { font-size:12px; color:var(--muted); letter-spacing:0.04em; margin-bottom:32px; }

    .error-msg { background:#fff0f3; border:1px solid #f5c6ce; border-radius:2px; padding:12px 14px; font-size:12px; color:var(--error); margin-bottom:20px; display:flex; align-items:center; gap:8px; }

    .field { margin-bottom:18px; }
    .field label { display:block; font-size:10px; font-weight:600; letter-spacing:0.13em; text-transform:uppercase; color:var(--dark); margin-bottom:8px; }
    .field-wrap { position:relative; }
    .field-wrap .fi { position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:13px; color:var(--muted); pointer-events:none; z-index:1; transition:color 0.2s; }
    .field input { width:100%; padding:13px 14px 13px 40px; border:1px solid var(--border); background:var(--white); font-family:'Montserrat',sans-serif; font-size:13px; color:var(--dark); border-radius:2px; outline:none; transition:border-color 0.2s,box-shadow 0.2s; }
    .field input:focus { border-color:var(--dark); box-shadow:0 0 0 3px rgba(26,26,26,0.06); }
    .field-wrap:focus-within .fi { color:var(--dark); }

    .toggle-pw { position:absolute; right:14px; top:50%; transform:translateY(-50%); font-size:13px; color:var(--muted); cursor:pointer; z-index:2; transition:color 0.2s; }
    .toggle-pw:hover { color:var(--dark); }

    .strength-bar { display:flex; gap:4px; margin-top:8px; }
    .strength-bar span { flex:1; height:3px; background:var(--border); border-radius:2px; transition:background-color 0.3s; }
    .strength-label { font-size:10px; color:var(--muted); margin-top:4px; letter-spacing:0.06em; }

    .btn-register { width:100%; padding:15px; background-color:var(--dark); color:#fff; font-family:'Montserrat',sans-serif; font-size:11px; font-weight:600; letter-spacing:0.15em; text-transform:uppercase; border:none; border-radius:2px; cursor:pointer; transition:background-color 0.2s,transform 0.1s; display:flex; align-items:center; justify-content:center; gap:10px; margin-top:8px; }
    .btn-register:hover  { background-color:var(--gold); }
    .btn-register:active { transform:scale(0.99); }

    .terms-note { font-size:10.5px; color:var(--muted); text-align:center; margin-top:14px; line-height:1.6; }
    .terms-note a { color:var(--dark); text-decoration:underline; text-underline-offset:2px; }

    .or-divider { display:flex; align-items:center; gap:14px; margin:22px 0; font-size:11px; color:var(--muted); letter-spacing:0.08em; }
    .or-divider::before,.or-divider::after { content:''; flex:1; height:1px; background:var(--border); }

    .login-row { text-align:center; font-size:12px; color:var(--muted); }
    .login-row a { color:var(--dark); font-weight:500; text-decoration:none; border-bottom:1px solid var(--dark); padding-bottom:1px; transition:opacity 0.2s; }
    .login-row a:hover { opacity:0.6; }

    @media (max-width:700px) { .panel-left{display:none;} .panel-right{padding:32px 20px;} }
  </style>
</head>
<body>
<div class="page-wrap">

  <aside class="panel-left">
    <div class="panel-quote">
      <img src="image/LOGO.jpeg" alt="BVV LUXE" class="panel-logo"/>
      <p class="panel-brand">BVV Luxe</p>
      <div class="panel-divider"></div>
      <div class="panel-steps">
        <div class="panel-step">
          <div class="step-icon"><i class="fa-solid fa-bag-shopping"></i></div>
          <div class="step-text"><strong>Add to Cart</strong><span>Save your favourite luxury pieces</span></div>
        </div>
        <div class="panel-step">
          <div class="step-icon"><i class="fa-regular fa-heart"></i></div>
          <div class="step-text"><strong>Wishlist</strong><span>Keep track of items you love</span></div>
        </div>
        <div class="panel-step">
          <div class="step-icon"><i class="fa-solid fa-box"></i></div>
          <div class="step-text"><strong>Order History</strong><span>Track all your past purchases</span></div>
        </div>
      </div>
    </div>
  </aside>

  <main class="panel-right">
    <div class="register-card">

      <a href="index.php" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to store
      </a>

      <h1 class="form-title">Create account</h1>
      <p class="form-subtitle">Join BVV LUXE — it's free</p>

      <?php if ($error): ?>
        <div class="error-msg">
          <i class="fa-solid fa-circle-exclamation"></i>
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <!-- Pass redirect value through hidden field -->
        <input type="hidden" name="redirect" value="<?php echo isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect']) : ''; ?>">

        <div class="field">
          <label for="username">Username</label>
          <div class="field-wrap">
            <i class="fa-regular fa-user fi"></i>
            <input type="text" id="username" name="username" placeholder="johndoe"
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                   required autocomplete="username"/>
          </div>
        </div>

        <div class="field">
          <label for="email">Email Address</label>
          <div class="field-wrap">
            <i class="fa-regular fa-envelope fi"></i>
            <input type="email" id="email" name="email" placeholder="you@example.com"
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                   required autocomplete="email"/>
          </div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="field-wrap">
            <i class="fa-solid fa-lock fi"></i>
            <input type="password" id="password" name="password"
                   placeholder="Min. 6 characters" required autocomplete="new-password"
                   oninput="checkStrength(this.value)"/>
            <span class="toggle-pw" onclick="togglePw('password','eye1')">
              <i class="fa-regular fa-eye" id="eye1"></i>
            </span>
          </div>
          <div class="strength-bar">
            <span id="s1"></span><span id="s2"></span><span id="s3"></span><span id="s4"></span>
          </div>
          <p class="strength-label" id="strengthLabel"></p>
        </div>

        <div class="field">
          <label for="confirm_password">Confirm Password</label>
          <div class="field-wrap">
            <i class="fa-solid fa-lock fi"></i>
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Re-enter password" required autocomplete="new-password"/>
            <span class="toggle-pw" onclick="togglePw('confirm_password','eye2')">
              <i class="fa-regular fa-eye" id="eye2"></i>
            </span>
          </div>
        </div>

        <button type="submit" class="btn-register">
          <i class="fa-solid fa-user-plus"></i> Create Account
        </button>

        <p class="terms-note">
          By creating an account you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
        </p>
      </form>

      <div class="or-divider">already a member?</div>

      <p class="login-row">
        <a href="user_login.php<?php echo isset($_GET['redirect']) ? '?redirect='.urlencode($_GET['redirect']) : ''; ?>">
          Sign in to your account
        </a>
      </p>

    </div>
  </main>
</div>

<script>
function togglePw(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon  = document.getElementById(iconId);
  const show  = input.type === 'text';
  input.type  = show ? 'password' : 'text';
  icon.classList.toggle('fa-eye',       show);
  icon.classList.toggle('fa-eye-slash', !show);
}

function checkStrength(val) {
  const bars  = ['s1','s2','s3','s4'].map(id => document.getElementById(id));
  const label = document.getElementById('strengthLabel');
  const colors = ['#c8405a','#e8943a','#f0b429','#4a7c59'];
  const labels = ['Weak','Fair','Good','Strong'];
  let score = 0;
  if (val.length >= 6)  score++;
  if (val.length >= 10) score++;
  if (/[A-Z]/.test(val) && /[0-9]/.test(val)) score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;
  bars.forEach((b,i) => b.style.backgroundColor = i < score ? colors[score-1] : '#e4e0da');
  label.textContent = val.length ? (labels[score-1] || '') : '';
  label.style.color = val.length ? colors[score-1] : '#888';
}
</script>
</body>
</html>