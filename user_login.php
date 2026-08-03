<?php
session_start();
require 'includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $result = mysqli_query($conn, "SELECT * FROM customer WHERE email='$email' AND password='$password'");
    $user   = mysqli_fetch_assoc($result);

    if ($user) {
        $_SESSION['user_id']   = $user['C_id'];
        $_SESSION['user_name'] = $user['username'];

        $redirect = 'index.php';
        if (!empty($_POST['redirect']))    $redirect = $_POST['redirect'];
        elseif (!empty($_GET['redirect'])) $redirect = $_GET['redirect'];

        header("Location: " . $redirect);
        exit();
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In — BVV LUXE</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    :root {
      --cream:#f9f7f4; --white:#ffffff; --dark:#1a1a1a;
      --muted:#888; --border:#e4e0da; --gold:#8b7355; --error:#c8405a;
    }
    html, body { height:100%; font-family:'Montserrat',sans-serif; background-color:var(--cream); color:var(--dark); }
    .page-wrap { min-height:100vh; display:flex; }

    /* ── LEFT PANEL ── */
    .panel-left {
      flex: 0 0 42%;
      background-color: #000000;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 60px 48px;
      position: relative;
      overflow: hidden;
    }

    /* Diagonal texture lines */
    .panel-left::before {
      content: '';
      position: absolute; inset: 0;
      background-image: repeating-linear-gradient(
        -45deg,
        rgba(255,255,255,0.025) 0px, rgba(255,255,255,0.025) 1px,
        transparent 1px, transparent 28px
      );
    }
    /* Hide browser's built-in password reveal button */
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear,
input::-webkit-credentials-auto-fill-button,
input[type="password"]::-webkit-textfield-decoration-container {
  display: none !important;
}

    /* Warm glow bottom-left */
    .panel-left::after {
      content: '';
      position: absolute;
      bottom: -100px; left: -100px;
      width: 420px; height: 420px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(139,115,85,0.18) 0%, transparent 70%);
    }

    .panel-content {
      position: relative;
      z-index: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
    }

    /* The logo — large, inverted to white, as-is */
    .panel-logo {
      width: 300px;
      height: auto;
      object-fit: contain;
      /* Invert black logo to white on dark background */
      filter: invert(1);
      opacity: 0.92;
    }

    /* ── RIGHT FORM ── */
    .panel-right {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 48px 32px;
      background: var(--cream);
    }

    .login-card {
      width: 100%;
      max-width: 420px;
      animation: fadeUp 0.5s ease both;
    }
    @keyframes fadeUp {
      from { opacity:0; transform:translateY(16px); }
      to   { opacity:1; transform:translateY(0); }
    }

    .back-link {
      display: inline-flex; align-items: center; gap: 6px;
      font-size: 11px; letter-spacing: 0.08em;
      color: var(--muted); text-decoration: none;
      margin-bottom: 40px; transition: color 0.2s;
    }
    .back-link:hover { color: var(--dark); }

    .form-title {
      font-family: 'Cormorant Garamond', serif;
      font-size: 38px; font-weight: 400;
      color: var(--dark); margin-bottom: 6px; line-height: 1.1;
    }
    .form-subtitle {
      font-size: 12px; color: var(--muted);
      letter-spacing: 0.04em; margin-bottom: 36px;
    }

    .error-msg {
      background: #fff0f3; border: 1px solid #f5c6ce;
      border-radius: 2px; padding: 12px 14px;
      font-size: 12px; color: var(--error);
      margin-bottom: 20px;
      display: flex; align-items: center; gap: 8px;
    }

    .field { margin-bottom: 20px; }
    .field label {
      display: block; font-size: 10px; font-weight: 600;
      letter-spacing: 0.14em; text-transform: uppercase;
      color: var(--dark); margin-bottom: 8px;
    }
    .field-wrap { position: relative; }
    .field-wrap .fi {
      position: absolute; left: 14px; top: 50%;
      transform: translateY(-50%); font-size: 13px;
      color: var(--muted); pointer-events: none;
      z-index: 1; transition: color 0.2s;
    }
    .field input {
      width: 100%;
      padding: 13px 42px 13px 40px;
      border: 1px solid var(--border);
      background: var(--white);
      font-family: 'Montserrat', sans-serif;
      font-size: 13px; color: var(--dark);
      border-radius: 2px; outline: none;
      transition: border-color 0.2s, box-shadow 0.2s;
    }
    .field input:focus {
      border-color: var(--dark);
      box-shadow: 0 0 0 3px rgba(26,26,26,0.06);
    }
    .field-wrap:focus-within .fi { color: var(--dark); }

    .toggle-pw {
      position: absolute; right: 14px; top: 50%;
      transform: translateY(-50%); font-size: 13px;
      color: var(--muted); cursor: pointer;
      z-index: 2; transition: color 0.2s;
    }
    .toggle-pw:hover { color: var(--dark); }

    .forgot-row {
      display: flex; justify-content: flex-end;
      margin-top: -10px; margin-bottom: 28px;
    }
    .forgot-link {
      font-size: 11px; color: var(--muted);
      text-decoration: none; letter-spacing: 0.04em;
      border-bottom: 1px solid transparent;
      transition: color 0.2s, border-color 0.2s;
    }
    .forgot-link:hover { color: var(--dark); border-bottom-color: var(--dark); }

    .btn-login {
      width: 100%; padding: 15px;
      background: var(--dark); color: #fff;
      font-family: 'Montserrat', sans-serif;
      font-size: 11px; font-weight: 600;
      letter-spacing: 0.16em; text-transform: uppercase;
      border: none; border-radius: 2px; cursor: pointer;
      display: flex; align-items: center;
      justify-content: center; gap: 10px;
      transition: background 0.2s, transform 0.1s;
    }
    .btn-login:hover  { background: var(--gold); }
    .btn-login:active { transform: scale(0.99); }

    .or-divider {
      display: flex; align-items: center;
      gap: 14px; margin: 24px 0;
      font-size: 11px; color: var(--muted); letter-spacing: 0.08em;
    }
    .or-divider::before, .or-divider::after {
      content: ''; flex: 1; height: 1px; background: var(--border);
    }

    .register-row { text-align: center; font-size: 12px; color: var(--muted); }
    .register-row a {
      color: var(--dark); font-weight: 600;
      text-decoration: none;
      border-bottom: 1px solid var(--dark);
      padding-bottom: 1px; transition: opacity 0.2s;
    }
    .register-row a:hover { opacity: 0.6; }

    @media (max-width: 700px) {
      .panel-left  { display: none; }
      .panel-right { padding: 32px 20px; }
    }
  </style>
</head>
<body>
<div class="page-wrap">

  <!-- LEFT PANEL — just the logo, large and white -->
  <aside class="panel-left">
    <div class="panel-content">
      <img src="image/LOGO.jpeg" alt="BVV LUXE" class="panel-logo"/>
    </div>
  </aside>

  <!-- RIGHT FORM -->
  <main class="panel-right">
    <div class="login-card">

      <a href="index.php" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to store
      </a>

      <h1 class="form-title">Welcome back</h1>
      <p class="form-subtitle">Sign in to your BVV LUXE account</p>

      <?php if ($error): ?>
        <div class="error-msg">
          <i class="fa-solid fa-circle-exclamation"></i>
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="redirect"
               value="<?php echo isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect']) : ''; ?>">

        <!-- Email -->
        <div class="field">
          <label for="email">Email Address</label>
          <div class="field-wrap">
            <i class="fa-regular fa-envelope fi"></i>
            <input type="email" id="email" name="email"
                   placeholder="you@example.com"
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                   required autocomplete="email"/>
          </div>
        </div>

        <!-- Password -->
        <div class="field">
          <label for="password">Password</label>
          <div class="field-wrap">
            <i class="fa-solid fa-lock fi"></i>
            <input type="password" id="password" name="password"
       placeholder="••••••••" required autocomplete="current-password"
       style="-webkit-appearance: none; appearance: none;"/>
            <span class="toggle-pw" onclick="togglePassword()">
              <i class="fa-regular fa-eye" id="eye-icon"></i>
            </span>
          </div>
        </div>

        <div class="forgot-row">
          <a href="#" class="forgot-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-login">
          <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
        </button>
      </form>

      <div class="or-divider">or</div>

      <p class="register-row">
        New to BVV LUXE?
        <a href="register.php<?php echo isset($_GET['redirect']) ? '?redirect='.urlencode($_GET['redirect']) : ''; ?>">
          Create an account
        </a>
      </p>

    </div>
  </main>
</div>

<script>
function togglePassword() {
  const input   = document.getElementById('password');
  const icon    = document.getElementById('eye-icon');
  const showing = input.type === 'text';
  input.type    = showing ? 'password' : 'text';
  icon.classList.toggle('fa-eye',       showing);
  icon.classList.toggle('fa-eye-slash', !showing);
}
</script>
</body>
</html>