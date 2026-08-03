<?php
session_start();
require '../includes/db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT * FROM admin WHERE username = '$username'";
    $result = mysqli_query($conn, $query);
    $admin = mysqli_fetch_assoc($result);

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['A_id'];
        $_SESSION['admin_name'] = $admin['username'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login — BVV LUXE</title>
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

    .panel-logo {
      width: 300px;
      height: auto;
      object-fit: contain;
      filter: invert(1);
      opacity: 0.92;
    }

    /* Admin badge below logo */
    .admin-badge {
      margin-top: 28px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 7px 18px;
      border: 1px solid rgba(139,115,85,0.5);
      border-radius: 1px;
      color: rgba(255,255,255,0.55);
      font-size: 9px;
      font-weight: 600;
      letter-spacing: 0.22em;
      text-transform: uppercase;
    }
    .admin-badge i { color: var(--gold); font-size: 10px; }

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
    /* Hide browser's built-in password reveal button */
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear,
input::-webkit-credentials-auto-fill-button,
input[type="password"]::-webkit-textfield-decoration-container {
  display: none !important;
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

    .btn-login {
      width: 100%; padding: 15px;
      background: var(--dark); color: #fff;
      font-family: 'Montserrat', sans-serif;
      font-size: 11px; font-weight: 600;
      letter-spacing: 0.16em; text-transform: uppercase;
      border: none; border-radius: 2px; cursor: pointer;
      display: flex; align-items: center;
      justify-content: center; gap: 10px;
      margin-top: 28px;
      transition: background 0.2s, transform 0.1s;
    }
    .btn-login:hover  { background: var(--gold); }
    .btn-login:active { transform: scale(0.99); }

    .secure-note {
      display: flex; align-items: center; justify-content: center;
      gap: 6px; margin-top: 20px;
      font-size: 10px; color: var(--muted);
      letter-spacing: 0.06em;
    }
    .secure-note i { color: var(--gold); font-size: 10px; }

    @media (max-width: 700px) {
      .panel-left  { display: none; }
      .panel-right { padding: 32px 20px; }
    }
  </style>
</head>
<body>
<div class="page-wrap">

  <!-- LEFT PANEL -->
  <aside class="panel-left">
    <div class="panel-content">
      <img src="../image/LOGO.jpeg" alt="BVV LUXE" class="panel-logo"/>
      <div class="admin-badge">
        <i class="fa-solid fa-shield-halved"></i>
        Administration Portal
      </div>
    </div>
  </aside>

  <!-- RIGHT FORM -->
  <main class="panel-right">
    <div class="login-card">

      <a href="../index.php" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to store
      </a>

      <h1 class="form-title">Admin Access</h1>
      <p class="form-subtitle">Sign in to the BVV LUXE admin panel</p>

      <?php if ($error): ?>
        <div class="error-msg">
          <i class="fa-solid fa-circle-exclamation"></i>
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">

        <!-- Username -->
        <div class="field">
          <label for="username">Username</label>
          <div class="field-wrap">
            <i class="fa-regular fa-user fi"></i>
            <input type="text" id="username" name="username"
                   placeholder="Admin username"
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                   required autocomplete="username"/>
          </div>
        </div>

        <!-- Password -->
        <div class="field">
          <label for="password">Password</label>
          <div class="field-wrap">
            <i class="fa-solid fa-lock fi"></i>
            <input type="password" id="password" name="password"
                   placeholder="••••••••" required autocomplete="current-password"/>
            <span class="toggle-pw" onclick="togglePassword()">
              <i class="fa-regular fa-eye" id="eye-icon"></i>
            </span>
          </div>
        </div>

        <button type="submit" class="btn-login">
          <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
        </button>

      </form>

      <p class="secure-note">
        <i class="fa-solid fa-lock"></i>
        Restricted access — authorised personnel only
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