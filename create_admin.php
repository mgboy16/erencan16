<?php require_once __DIR__.'/inc/db.php'; start_session();
$pdo = pdo();
$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($count > 0) {
    die("Admin zaten tanımlı. Bu sayfayı silin.");
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (strlen($u) < 3 || strlen($p) < 6) {
        echo "Kullanıcı adı en az 3, şifre en az 6 karakter olmalı.";
    } else {
        $hash = password_hash($p, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?,?, 'admin')");
        $stmt->execute([$u, $hash]);
        echo "Admin oluşturuldu. <a href='/login.php'>Giriş yap</a>. Bu dosyayı (create_admin.php) güvenlik için silin.";
        exit;
    }
}
?>
<!doctype html>
<html lang="tr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Oluştur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <main class="container my-4">
      <div class="row justify-content-center">
        <div class="col-md-5">
          <div class="card shadow-sm">
            <div class="card-body">
              <h5 class="card-title mb-3">İlk Admin Kullanıcı</h5>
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
                <button class="btn btn-primary w-100" type="submit">Oluştur</button>
                <p class="form-text mt-2">Bu sayfa, yalnızca hiç kullanıcı yokken çalışır. Admin oluşturduktan sonra dosyayı silin.</p>
              </form>
            </div>
          </div>
        </div>
      </div>
    </main>
  </body>
</html>
