<?php require_once __DIR__.'/inc/header.php'; require_login(); check_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['plaka'])) {
    $plaka = $_POST['plaka'];
    $stmt = pdo()->prepare("DELETE FROM araclar WHERE plaka=?");
    $stmt->execute([$plaka]);
    flash("$plaka silindi.", "success");
}
header("Location: /index.php");
