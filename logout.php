<?php require_once __DIR__.'/inc/auth.php'; start_session();
logout();
flash("Çıkış yapıldı.", "info");
header("Location: /login.php");
