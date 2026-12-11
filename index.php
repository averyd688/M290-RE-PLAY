<?php
require __DIR__ . '/db.php';
$pdo = db();

// 1. Alle erlaubten Tabellennamen aus der Datenbank holen (Sicherheit!)
$erlaubteTabellen = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

// 2. Prüfen, ob über die URL (?tabelle=...) eine Tabelle gewählt wurde, sonst die erste nehmen
$aktuelleTabelle = $_GET['tabelle'] ?? ($erlaubteTabellen[0] ?? '');

$zeilen = [];
$spalten = [];

// 3. Nur abfragen, wenn der Tabellenname wirklich in der Datenbank existiert
if (in_array($aktuelleTabelle, $erlaubteTabellen, true)) {
    // Backticks (`) schützen den Tabellennamen
    $stmt = $pdo->query("SELECT * FROM `$aktuelleTabelle`");
    $zeilen = $stmt->fetchAll();
    
    // Spaltenüberschriften aus der ersten Zeile auslesen
    if (!empty($zeilen)) {
        $spalten = array_keys($zeilen[0]);
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Datenbank-Inhalt</title>
    <style>
        body { font-family: sans-serif; margin: 2rem; }
        table { border-collapse: collapse; width: 100%; margin-top: 1rem; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; }
        nav a { margin-right: 15px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <h1>Tabellen-Übersicht</h1>
    
    <!-- Navigation zum Wechseln zwischen den Tabellen -->
    <nav>
        <?php foreach ($erlaubteTabellen as $t): ?>
            <a href="?tabelle=<?= urlencode($t) ?>">
                <?= htmlspecialchars($t) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <h2>Inhalt der Tabelle: <?= htmlspecialchars($aktuelleTabelle) ?></h2>

    <?php if (empty($zeilen)): ?>
        <p>Diese Tabelle ist aktuell noch leer.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <!-- Spaltennamen dynamisch als Tabellenkopf ausgeben -->
                    <?php foreach ($spalten as $spalte): ?>
                        <th><?= htmlspecialchars($spalte) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <!-- Jede Datenbank-Zeile als HTML-Tabellenzeile (<tr>) ausgeben -->
                <?php foreach ($zeilen as $zeile): ?>
                    <tr>
                        <?php foreach ($zeile as $wert): ?>
                            <!-- ?? '' verhindert Fehler, falls ein Feld in der DB NULL ist -->
                            <td><?= htmlspecialchars((string)($wert ?? '')) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</body>
</html>

