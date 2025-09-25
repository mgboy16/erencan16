<?php
// Günlük cron ile çalıştırın: php /home/USER/public_html/send_reminders.php
require_once __DIR__ . '/inc/db.php';

$c = cfg();
$pdo = pdo();
$warn = (int)$c['warn_days'];

$sql = "SELECT
          plaka,
          sigorta_tarihi,
          muayene_tarihi,
          LEAST(
            COALESCE(DATEDIFF(sigorta_tarihi, CURDATE()), 99999),
            COALESCE(DATEDIFF(muayene_tarihi, CURDATE()), 99999)
          ) AS kalan_gun,
          DATEDIFF(sigorta_tarihi, CURDATE()) AS sig_kalan,
          DATEDIFF(muayene_tarihi, CURDATE()) AS mua_kalan
        FROM araclar
        WHERE
          (sigorta_tarihi IS NOT NULL AND DATEDIFF(sigorta_tarihi, CURDATE()) BETWEEN 0 AND :warn)
          OR (muayene_tarihi IS NOT NULL AND DATEDIFF(muayene_tarihi, CURDATE()) BETWEEN 0 AND :warn)
          OR (sigorta_tarihi IS NOT NULL AND DATEDIFF(sigorta_tarihi, CURDATE()) < 0)
          OR (muayene_tarihi IS NOT NULL AND DATEDIFF(muayene_tarihi, CURDATE()) < 0)
        ORDER BY kalan_gun ASC, plaka ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':warn' => $warn]);
$rows = $stmt->fetchAll();

if (!$rows) {
    echo "Uyarı gerektiren araç yok.\n";
    exit;
}

$lines = [];
$lines[] = "Aşağıdaki araçların sigorta/muayene tarihleri yaklaşıyor veya geçmiş durumda:";
$lines[] = "Uyarı eşiği: {$warn} gün";
$lines[] = str_repeat('-', 60);

foreach ($rows as $r) {
    $plaka = $r['plaka'];
    $sig = $r['sigorta_tarihi'] ?: '-';
    $mua = $r['muayene_tarihi'] ?: '-';
    $sigK = is_null($r['sig_kalan']) ? null : (int)$r['sig_kalan'];
    $muaK = is_null($r['mua_kalan']) ? null : (int)$r['mua_kalan'];

    $sigStatus = $sigK===null ? '-' : ($sigK < 0 ? "SÜRESİ GEÇTİ " . abs($sigK) . "g" : $sigK . "g kaldı");
    $muaStatus = $muaK===null ? '-' : ($muaK < 0 ? "SÜRESİ GEÇTİ " . abs($muaK) . "g" : $muaK . "g kaldı");

    $lines[] = sprintf("%-12s | Sigorta: %-10s (%s) | Muayene: %-10s (%s)",
        $plaka, $sig, $sigStatus, $mua, $muaStatus
    );
}

$body_text = implode("\n", $lines);
$subject = $c['notify_subject'] . ' — ' . date('Y-m-d');
$headers = [];
$headers[] = "From: " . $c['from_email'];
$headers[] = "MIME-Version: 1.0";
$headers[] = "Content-Type: text/plain; charset=UTF-8";

$ok_all = true;
foreach ($c['notify_to'] as $to) {
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body_text, implode("\r\n", $headers));
    if (!$ok) { $ok_all = false; }
}

echo $ok_all ? "Bildirim(ler) gönderildi.\n" : "Bazı e-postalar gönderilemedi.\n";
