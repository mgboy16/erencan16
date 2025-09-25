<?php require_once __DIR__.'/inc/auth.php'; start_session();
if (current_user()) { header("Location: /dashboard.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (login($u, $p)) {
        flash("Hoş geldiniz, $u!", "success");
        header("Location: /dashboard.php"); exit;
    } else {
        flash("Kullanıcı adı veya şifre hatalı.", "danger");
    }
}
?>
<?php require_once __DIR__.'/inc/header.php'; ?>
<div class="row justify-content-center">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title mb-3">Yönetici Girişi</h5>
        <form method="post">
          <?php csrf_field(); ?>
          <div class="mb-3">
            <label class="form-label">Kullanıcı Adı</label>
            <input name="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Şifre</label>
            <input name="password" type="password" class="form-control" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">Giriş Yap</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/inc/footer.php'; ?>
