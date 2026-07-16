<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { header('Location: ' . u('dashboard.php')); exit; }
$__page = 'register'; $__title = 'Register'; $__public = true;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card card">
    <div class="card-body">
      <div class="brand"><span class="brand-mark">◆</span> Agri<span class="gold">Market</span></div>
      <h2 class="center" style="margin-bottom:6px">Create account</h2>
      <p class="center muted" style="margin-bottom:20px">Join the marketplace</p>

      <div class="field"><label>Full name</label><input type="text" id="name"></div>
      <div class="field"><label>Email</label><input type="email" id="email"></div>
      <div class="form-row">
        <div class="field"><label>Phone</label><input type="text" id="phone"></div>
        <div class="field"><label>Location</label><input type="text" id="location"></div>
      </div>
      <div class="field">
        <label>I am a…</label>
        <select id="role">
          <option value="farmer">Farmer (I sell produce)</option>
          <option value="trader">Trader (I buy produce)</option>
        </select>
      </div>
      <div class="field"><label>Password (min 6 chars)</label><input type="password" id="password"></div>
      <button class="btn btn-gold btn-block" id="regBtn">Create Account</button>
      <p class="center muted" style="margin-top:18px">Already registered? <a href="login.php">Sign in</a></p>
    </div>
  </div>
</div>

<script>
async function reg(){
  const btn = document.getElementById('regBtn');
  btn.disabled = true;
  try{
    await api('/api/auth.php?action=register', {method:'POST', body:{
      name: document.getElementById('name').value,
      email: document.getElementById('email').value,
      phone: document.getElementById('phone').value,
      location: document.getElementById('location').value,
      role: document.getElementById('role').value,
      password: document.getElementById('password').value
    }});
    location.href = (window.__BASE||'/').replace(/\/$/,'') + '/dashboard.php';
  }catch(e){ btn.disabled = false; }
}
document.getElementById('regBtn').addEventListener('click', reg);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
