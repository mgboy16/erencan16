<?php require_once __DIR__.'/inc/header.php'; require_login(); ?>
<?php
// Dashboard (patched): mobile-friendly "Kalan" + which field (Sigorta/Muayene)
$pdo = pdo();
$c  = cfg();
$warn = (int)$c['warn_days'];

$total = (int)$pdo->query("SELECT COUNT(*) FROM araclar")->fetchColumn();

$overdue = (int)$pdo->query("SELECT COUNT(*) FROM araclar
  WHERE (sigorta_tarihi IS NOT NULL AND DATEDIFF(sigorta_tarihi, CURDATE()) < 0)
     OR (muayene_tarihi IS NOT NULL AND DATEDIFF(muayene_tarihi, CURDATE()) < 0)")->fetchColumn();

$dueSoonStmt = $pdo->prepare("SELECT COUNT(*) FROM araclar
  WHERE (sigorta_tarihi IS NOT NULL AND DATEDIFF(sigorta_tarihi, CURDATE()) BETWEEN 0 AND :w)
     OR (muayene_tarihi IS NOT NULL AND DATEDIFF(muayene_tarihi, CURDATE()) BETWEEN 0 AND :w)");
$dueSoonStmt->execute([':w' => $warn]);
$dueSoon = (int)$dueSoonStmt->fetchColumn();

$noDate = (int)$pdo->query("SELECT COUNT(*) FROM araclar
  WHERE sigorta_tarihi IS NULL AND muayene_tarihi IS NULL")->fetchColumn();

// En acil 5 araç (kalan hangi alandan?)
$urgent = $pdo->prepare("SELECT plaka, sigorta_tarihi, muayene_tarihi,
  DATEDIFF(sigorta_tarihi, CURDATE()) AS sig_kalan,
  DATEDIFF(muayene_tarihi, CURDATE()) AS mua_kalan,
  LEAST(
    COALESCE(DATEDIFF(sigorta_tarihi, CURDATE()), 99999),
    COALESCE(DATEDIFF(muayene_tarihi, CURDATE()), 99999)
  ) AS kalan_gun
  FROM araclar ORDER BY kalan_gun ASC, plaka ASC LIMIT 5");
$urgent->execute();
$top5 = $urgent->fetchAll();
?>
<div class="container-fluid px-0">
  <div class="row g-3">
    <div class="col-6 col-md-3">
      <div class="card kpi h-100">
        <div class="card-body text-center">
          <div class="small-muted"><i class="bi bi-truck me-1"></i>Toplam Araç</div>
          <div class="h3 mb-0"><?php echo $total; ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card kpi kpi-danger h-100">
        <div class="card-body text-center">
          <div class="small-muted"><i class="bi bi-x-octagon me-1"></i>Süresi Geçmiş</div>
          <div class="h3 mb-0 text-danger"><?php echo $overdue; ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card kpi h-100">
        <div class="card-body text-center">
          <div class="small-muted"><i class="bi bi-exclamation-triangle me-1"></i>Yaklaşan (≤ <?php echo $warn; ?>g)</div>
          <div class="h3 mb-0 text-warning"><?php echo $dueSoon; ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card kpi h-100">
        <div class="card-body text-center">
          <div class="small-muted"><i class="bi bi-calendar-x me-1"></i>Tarihi Yok</div>
          <div class="h3 mb-0"><?php echo $noDate; ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mt-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="mb-0"><i class="bi bi-lightning-charge me-1"></i>En Acil 5 Araç</h5>
        <a class="btn btn-sm btn-outline-secondary" href="/index.php">Listeye Git</a>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Plaka</th>
              <th class="text-end d-none d-sm-table-cell" style="min-width:260px;">Kalan</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($top5): foreach ($top5 as $r):
                $kg = (int)$r['kalan_gun'];
                $sigK = isset($r['sig_kalan']) ? (int)$r['sig_kalan'] : 99999;
                $muaK = isset($r['mua_kalan']) ? (int)$r['mua_kalan'] : 99999;
                $isSig = ($sigK <= $muaK);
                $whichLbl = $isSig ? 'Sigorta' : 'Muayene';
                $whichIcon = $isSig ? 'bi-shield-check' : 'bi-wrench-adjustable-circle';
                $whichDate = $isSig ? ($r['sigorta_tarihi'] ?: '-') : ($r['muayene_tarihi'] ?: '-');
                if ($kg < 0) { $statLbl = 'Geçmiş'; $statCls='danger'; $statIcon='bi-exclamation-octagon'; }
                elseif ($kg <= $warn) { $statLbl = 'Yaklaşıyor'; $statCls='warning'; $statIcon='bi-exclamation-triangle'; }
                else { $statLbl = 'Uzak'; $statCls='secondary'; $statIcon='bi-check-circle'; }
                $den= max($warn,1);
                $val= $kg<0? 0 : ($kg>$den? $den : $kg);
                $pct= intval(100 - ($val/$den*100));
                $barClass = $kg<0 ? 'bg-danger' : ($kg<=$warn?'bg-warning':'bg-secondary');
                $tooltip = ($isSig ? 'Sigorta' : 'Muayene') . ' — ' . ($kg<0 ? ('Süre ' . abs($kg) . ' gün geçmiş') : ($kg . ' gün kaldı')) . ' (Tarih: ' . $whichDate . ')';
              ?>
              <tr class="<?php echo $kg<0?'row-gecmis':($kg<=$warn?'row-acil':''); ?>">
                <td class="fw-semibold">
                  <?php echo htmlspecialchars($r['plaka']); ?>
                  <!-- Mobile stacked "Kalan" info -->
                  <div class="d-sm-none mt-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                      <span class="badge text-bg-<?php echo $statCls; ?>"><i class="bi <?php echo $statIcon; ?> me-1"></i><?php echo $statLbl; ?></span>
                      <span class="badge text-bg-info"><i class="bi <?php echo $whichIcon; ?> me-1"></i><?php echo $whichLbl; ?></span>
                      <span class="small <?php echo $kg<0?'text-danger':($kg<=$warn?'text-warning':'text-muted'); ?>"><?php echo $kg; ?>g</span>
                    </div>
                    <div class="small-muted mt-1">Tarih: <?php echo htmlspecialchars($whichDate); ?></div>
                    <div class="progress mt-1" title="<?php echo $tooltip; ?>" aria-label="<?php echo $tooltip; ?>">
                      <div class="progress-bar <?php echo $barClass; ?>" style="width: <?php echo $pct; ?>%"></div>
                    </div>
                  </div>
                </td>
                <!-- Desktop/Tablet "Kalan" cell -->
                <td class="text-end d-none d-sm-table-cell">
                  <div class="d-flex align-items-center gap-2 justify-content-end flex-wrap">
                    <span class="badge text-bg-<?php echo $statCls; ?>"><i class="bi <?php echo $statIcon; ?> me-1"></i><?php echo $statLbl; ?></span>
                    <span class="badge text-bg-info"><i class="bi <?php echo $whichIcon; ?> me-1"></i><?php echo $whichLbl; ?></span>
                    <span class="small <?php echo $kg<0?'text-danger':($kg<=$warn?'text-warning':'text-muted'); ?>"><?php echo $kg; ?>g</span>
                  </div>
                  <div class="small-muted mt-1">Tarih: <?php echo htmlspecialchars($whichDate); ?></div>
                  <div class="progress mt-1" title="<?php echo $tooltip; ?>" aria-label="<?php echo $tooltip; ?>">
                    <div class="progress-bar <?php echo $barClass; ?>" style="width: <?php echo $pct; ?>%"></div>
                  </div>
                </td>
              </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="2" class="text-center text-muted py-3">Kayıt bulunamadı.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/inc/footer.php'; ?>
