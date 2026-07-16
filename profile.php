<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$me = current_user();
$__page = 'profile'; $__title = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>My Profile</h1><p>Manage your personal information and password</p></div></div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-head"><h3>Personal Information</h3></div>
    <div class="card-body">
      <div class="field"><label>Full name</label><input type="text" id="name" value="<?= htmlspecialchars($me['name']) ?>"></div>
      <div class="field"><label>Email (read-only)</label><input type="email" value="<?= htmlspecialchars($me['email']) ?>" disabled></div>
      <div class="form-row">
        <div class="field"><label>Phone</label><input type="text" id="phone" value="<?= htmlspecialchars($me['phone']) ?>"></div>
        <div class="field"><label>Location</label><input type="text" id="location" value="<?= htmlspecialchars($me['location']) ?>"></div>
      </div>
      <div class="field"><label>Bio</label><textarea id="bio" rows="3"><?= htmlspecialchars($me['bio']) ?></textarea></div>
      <button class="btn btn-gold" id="saveInfo">Save changes</button>
    </div>
  </div>

  <div>
    <div class="card" style="margin-bottom:16px">
      <div class="card-head"><h3>Change Password</h3></div>
      <div class="card-body">
        <div class="field"><label>New password</label><input type="password" id="pw1"></div>
        <div class="field"><label>Confirm password</label><input type="password" id="pw2"></div>
        <button class="btn btn-gold" id="savePw">Update password</button>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h3>Account</h3></div>
      <div class="card-body">
        <div class="summary-box">
          <div class="row"><span class="muted">Role</span><span class="badge badge-<?= $me['role'] ?>"><?= ucfirst($me['role']) ?></span></div>
          <div class="row"><span class="muted">Member since</span><span class="mono"><?= date('d M Y', strtotime($me['created_at'])) ?></span></div>
          <div class="row"><span class="muted">Last seen</span><span class="mono"><?= $me['last_seen'] ? date('d M Y H:i', strtotime($me['last_seen'])) : '—' ?></span></div>
          <div class="row"><span class="muted">Status</span><span class="clr-up">● Active</span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('saveInfo').addEventListener('click', async () => {
  try{
    await api('/api/users.php',{method:'PUT',body:{
      name:document.getElementById('name').value,
      phone:document.getElementById('phone').value,
      location:document.getElementById('location').value,
      bio:document.getElementById('bio').value
    }});
    toast('Profile updated','ok');
  }catch(_){}
});
document.getElementById('savePw').addEventListener('click', async () => {
  const p1=document.getElementById('pw1').value, p2=document.getElementById('pw2').value;
  if(p1.length<6){ toast('Password must be at least 6 characters','err'); return; }
  if(p1!==p2){ toast('Passwords do not match','err'); return; }
  try{
    await api('/api/users.php',{method:'PUT',body:{password:p1, confirm:p2}});
    toast('Password updated','ok');
    document.getElementById('pw1').value=''; document.getElementById('pw2').value='';
  }catch(_){}
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
