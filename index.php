<?php require_once __DIR__.'/inc/header.php'; require_login(); ?>
<?php
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$q_like = '%' . $q . '%';
$pdo = pdo();
$c = cfg();
$warn = (int)$c['warn_days'];

$sql = "SELECT
          plaka,
          sigorta_tarihi,
          muayene_tarihi,
          LEAST(
            COALESCE(DATEDIFF(sigorta_tarihi, CURDATE()), 99999),
            COALESCE(DATEDIFF(muayene_tarihi, CURDATE()), 99999)
          ) AS kalan_gun
        FROM araclar
        WHERE plaka LIKE ?
        ORDER BY kalan_gun ASC, plaka ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$q_like]);
$rows = $stmt->fetchAll();
?>
<div class="card shadow-sm">
  <div class="card-body">
    <form class="row g-2 mb-3" method="get">
      <div class="col-12 col-sm-6 col-md-4">
        <input name="q" value="<?php echo htmlspecialchars($q); ?>" class="form-control" placeholder="Plaka ara (örn: 34ABC123)">
      </div>
      <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">Ara</button>
      </div>
    </form>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Plaka</th>
            <th class="d-none d-sm-table-cell">Sigorta</th>
            <th class="d-none d-md-table-cell">Sigorta Durumu</th>
            <th class="d-none d-sm-table-cell">Muayene</th>
            <th class="d-none d-md-table-cell">Muayene Durumu</th>
            <th style="min-width:220px;">Kalan</th>
            <th style="width:160px;">İşlemler</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows): foreach ($rows as $r): $kg=(int)$r['kalan_gun']; ?>
          <?php list($sigText, $sigCls) = status_info($r['sigorta_tarihi']); ?>
          <?php list($muText, $muCls) = status_info($r['muayene_tarihi']); ?>
          <?php
            if ($kg < 0) { $statLbl = 'Geçmiş'; $statCls='danger'; $statIcon='bi-exclamation-octagon'; }
            elseif ($kg <= $warn) { $statLbl = 'Yaklaşıyor'; $statCls='warning'; $statIcon='bi-exclamation-triangle'; }
            else { $statLbl = 'Uzak'; $statCls='secondary'; $statIcon='bi-check-circle'; }
            $den= max($warn,1);
            $val= $kg<0? 0 : ($kg>$den? $den : $kg);
            $pct= intval(100 - ($val/$den*100));
            $barClass = $kg<0 ? 'bg-danger' : ($kg<=$warn?'bg-warning':'bg-secondary');
            $tooltip = $kg<0 ? ('Süre ' . abs($kg) . ' gün geçmiş') : ($kg . ' gün kaldı');
          ?>
          <tr class="<?php echo $kg<0?'row-gecmis':($kg<=$warn?'row-acil':''); ?>">
            <td class="fw-semibold">
              <?php echo htmlspecialchars($r['plaka']); ?>
              <div class="d-sm-none small mt-1">
                <div>
                  <span class="text-muted">Sigorta:</span>
                  <strong><?php echo htmlspecialchars($r['sigorta_tarihi'] ?: '-'); ?></strong>
                  <span class="badge text-bg-<?php echo $sigCls; ?> ms-1"><?php echo htmlspecialchars($sigText); ?></span>
                </div>
                <div class="mt-1">
                  <span class="text-muted">Muayene:</span>
                  <strong><?php echo htmlspecialchars($r['muayene_tarihi'] ?: '-'); ?></strong>
                  <span class="badge text-bg-<?php echo $muCls; ?> ms-1"><?php echo htmlspecialchars($muText); ?></span>
                </div>
              </div>
            </td>
            <td class="d-none d-sm-table-cell"><?php echo htmlspecialchars($r['sigorta_tarihi'] ?: '-'); ?></td>
            <td class="d-none d-md-table-cell"><span class="badge text-bg-<?php echo $sigCls; ?>"><?php echo htmlspecialchars($sigText); ?></span></td>
            <td class="d-none d-sm-table-cell"><?php echo htmlspecialchars($r['muayene_tarihi'] ?: '-'); ?></td>
            <td class="d-none d-md-table-cell"><span class="badge text-bg-<?php echo $muCls; ?>"><?php echo htmlspecialchars($muText); ?></span></td>
            <td>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge text-bg-<?php echo $statCls; ?>"><i class="bi <?php echo $statIcon; ?> me-1"></i><?php echo $statLbl; ?></span>
                <span class="small <?php echo $kg<0?'text-danger':($kg<=$warn?'text-warning':'text-muted'); ?>"><?php echo $kg; ?>g</span>
              </div>
              <div class="progress mt-1" title="<?php echo $tooltip; ?>" aria-label="<?php echo $tooltip; ?>">
                <div class="progress-bar <?php echo $barClass; ?>" style="width: <?php echo $pct; ?>%"></div>
              </div>
            </td>
            <td>
              <a href="/form.php?plaka=<?php echo urlencode($r['plaka']); ?>" class="btn btn-sm btn-outline-primary mb-1"><i class="bi bi-pencil-square me-1"></i>Düzenle</a>
              <form method="post" action="/sil.php" class="d-inline" onsubmit="return confirm('Silmek istediğinize emin misiniz?');">
                <?php csrf_field(); ?>
                <input type="hidden" name="plaka" value="<?php echo htmlspecialchars($r['plaka']); ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Sil</button>
              </form>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Kayıt bulunamadı.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/inc/footer.php'; ?>
