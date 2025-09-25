<?php require_once __DIR__.'/inc/header.php'; require_login(); ?>
<?php
$pdo = pdo();
$is_edit = false;
$item = ['plaka'=>'', 'sigorta_tarihi'=>'', 'muayene_tarihi'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['plaka'])) {
    $is_edit = true;
    $plaka = $_GET['plaka'];
    $stmt = $pdo->prepare("SELECT * FROM araclar WHERE plaka = ?");
    $stmt->execute([$plaka]);
    $item = $stmt->fetch();
    if (!$item) {
        flash("Araç bulunamadı.", "danger");
        header("Location: /index.php"); exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $is_edit = isset($_POST['is_edit']) && $_POST['is_edit'] === '1';
    $plaka = tr_upper(preg_replace('/\s+/', '', $_POST['plaka'] ?? ''));
    $sigorta = $_POST['sigorta_tarihi'] ?? '';
    $muayene = $_POST['muayene_tarihi'] ?? '';

    if (!preg_match('/^[0-9]{2}[A-ZÇĞİÖŞÜ]{1,3}[0-9]{2,4}$/u', $plaka)) {
        flash("Hatalı plaka formatı! Örn: 34ABC123 veya 34AB1234", "danger");
    } else {
        if ($is_edit) {
            $stmt = $pdo->prepare("UPDATE araclar SET sigorta_tarihi=?, muayene_tarihi=? WHERE plaka=?");
            $stmt->execute([($sigorta !== '' ? $sigorta : null), ($muayene !== '' ? $muayene : null), $plaka]);
            flash("Bilgiler güncellendi.", "success");
            header("Location: /index.php"); exit;
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM araclar WHERE plaka=?");
            $stmt->execute([$plaka]);
            if ($stmt->fetchColumn() > 0) {
                flash("$plaka plakalı araç zaten kayıtlı.", "danger");
            } else {
                $stmt = $pdo->prepare("INSERT INTO araclar (plaka, sigorta_tarihi, muayene_tarihi) VALUES (?,?,?)");
                $stmt->execute([$plaka, ($sigorta !== '' ? $sigorta : null), ($muayene !== '' ? $muayene : null)]);
                flash("Yeni araç eklendi.", "success");
                header("Location: /index.php"); exit;
            }
        }
    }
    $item = ['plaka'=>$plaka, 'sigorta_tarihi'=>$sigorta, 'muayene_tarihi'=>$muayene];
}
?>
<div class="card shadow-sm">
  <div class="card-body">
    <h5 class="card-title mb-3"><?php echo $is_edit ? htmlspecialchars($item['plaka'])." – Düzenle" : "Yeni Araç"; ?></h5>
    <form method="post" class="row g-3">
      <?php csrf_field(); ?>
      <input type="hidden" name="is_edit" value="<?php echo $is_edit ? '1' : '0'; ?>">
      <div class="col-md-4">
        <label class="form-label">Plaka</label>
        <input name="plaka" class="form-control" value="<?php echo htmlspecialchars($item['plaka']); ?>" <?php echo $is_edit ? 'readonly' : ''; ?> placeholder="34ABC123 / 34AB1234">
        <div class="form-text">Türk plaka formatı: 34ABC123 veya 34AB1234</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Sigorta Bitiş (YYYY-MM-DD)</label>
        <input name="sigorta_tarihi" class="form-control" value="<?php echo htmlspecialchars($item['sigorta_tarihi']); ?>" placeholder="2025-12-31">
      </div>
      <div class="col-md-4">
        <label class="form-label">Muayene Tarihi (YYYY-MM-DD)</label>
        <input name="muayene_tarihi" class="form-control" value="<?php echo htmlspecialchars($item['muayene_tarihi']); ?>" placeholder="2026-06-15">
      </div>
      <div class="col-12">
        <button class="btn btn-primary" type="submit"><?php echo $is_edit ? "Güncelle" : "Kaydet"; ?></button>
        <a class="btn btn-secondary" href="/index.php">Vazgeç</a>
      </div>
    </form>
  </div>
</div>
<?php require_once __DIR__.'/inc/footer.php'; ?>
