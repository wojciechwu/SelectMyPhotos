<?php
// Użycie w terminalu: php app/reset-hasla.php
// Kasuje hasło administratora; nowe ustawisz przy następnym wejściu do panelu. Galerie zostają bez zmian.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/bootstrap.php';
q("DELETE FROM settings WHERE name = 'admin_hash'");
echo "Hasło skasowane. Wejdź od razu na /admin i ustaw nowe.\n";
