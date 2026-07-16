<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { header('Location: ' . u('dashboard.php')); exit; }
$__page = 'login'; $__title = 'Login'; $__public = true;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card card">
    <div class="card-body">
      <div class="brand"><span class="brand-mark">◆</span> Agri<span class="gold">Market</span></div>
      <h2 class="center" style="margin-bottom:6px">Welcome back</h2>
      <p class="center muted" style="margin-bottom:20px">Sign in to your account</p>

      <div class="field">
        <label>Email</label>
        <input type="email" id="email" value="admin@agrimarket.cm" autocomplete="username">
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" id="password" value="Admin123!" autocomplete="current-password">
      </div>
      <button class="btn btn-gold btn-block" id="loginBtn">Sign In</button>

      <p class="center muted" style="margin-top:18px">No account? <a href="register.php">Register here</a></p>
      <div class="divider"></div>
      <p class="center muted3" style="font-size:.78rem">
        Demo: admin@agrimarket.cm / Admin123!<br>
        trader@agrimarket.cm / Trader123! · farmer@agrimarket.cm / Farmer123!
      </p>
    </div>
  </div>
</div>

<script>
async function login(){
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  try{
    await api('/api/auth.php?action=login', {method:'POST', body:{
      email: document.getElementById('email').value,
      password: document.getElementById('password').value
    }});
    location.href = (window.__BASE||'/').replace(/\/$/,'') + '/dashboard.php';
  }catch(e){ btn.disabled = false; }
}
document.getElementById('loginBtn').addEventListener('click', login);
document.getElementById('password').addEventListener('keydown', e => { if(e.key==='Enter') login(); });
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
