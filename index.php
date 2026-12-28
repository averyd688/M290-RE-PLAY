<?php
require __DIR__ . '/db.php';
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(16)); // Schutz gegen fremde Formulare (CSRF)

function h($wert): string
{
    return htmlspecialchars((string) $wert);
}
function q(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}
function spalten(string $tabelle): array
{
    return db()->query('SHOW COLUMNS FROM ' . q($tabelle))->fetchAll();
}

// 1. Tabelle wählen (nur Namen, die wirklich existieren)
$tabellen = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (!$tabellen) exit('Die Datenbank enthält noch keine Tabellen.');
$tabelle = $_GET['tabelle'] ?? 'product';
if (!in_array($tabelle, $tabellen, true)) $tabelle = $tabellen[0];

$spalten = spalten($tabelle);
$primaer = array_column(array_filter($spalten, fn($s) => $s['Key'] === 'PRI'), 'Field');

// 2. Fremdschlüssel auslesen
$stmt = db()->prepare(
    'SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL'
);
$stmt->execute([$tabelle]);
$fremd = $stmt->fetchAll();

// 3. INSERT, UPDATE, DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) exit('Ungültige Anfrage.');
    $aktion = $_POST['aktion'] ?? '';

    $werte = [];
    foreach ($spalten as $s) {
        if (str_contains($s['Extra'], 'auto_increment')) continue;
        $wert = $_POST['feld'][$s['Field']] ?? '';
        if ($wert === '') {
            // Leeres Feld: beim Einfügen gilt der Standardwert der Datenbank
            if ($aktion === 'insert' && $s['Default'] !== null) continue;
            if ($s['Null'] === 'YES') $wert = null;
        }
        $werte[$s['Field']] = $wert;
    }

    $where = implode(' AND ', array_map(fn($p) => q($p) . ' = ?', $primaer));
    $schluessel = array_map(fn($p) => $_POST['key'][$p] ?? null, $primaer);

    try {
        if ($aktion === 'insert') {
            $namen = implode(', ', array_map('q', array_keys($werte)));
            $platz = implode(', ', array_fill(0, count($werte), '?'));
            db()->prepare('INSERT INTO ' . q($tabelle) . " ($namen) VALUES ($platz)")
                ->execute(array_values($werte));
            $_SESSION['meldung'] = 'Datensatz hinzugefügt.';
        } elseif ($aktion === 'update' && $primaer) {
            $set = implode(', ', array_map(fn($n) => q($n) . ' = ?', array_keys($werte)));
            db()->prepare('UPDATE ' . q($tabelle) . " SET $set WHERE $where")
                ->execute([...array_values($werte), ...$schluessel]);
            $_SESSION['meldung'] = 'Änderungen gespeichert.';
        } elseif ($aktion === 'delete' && $primaer) {
            db()->prepare('DELETE FROM ' . q($tabelle) . " WHERE $where")->execute($schluessel);
            $_SESSION['meldung'] = 'Datensatz gelöscht.';
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['meldung'] = $e->getCode() === '23000'
            ? 'Nicht möglich: Der Datensatz ist noch verknüpft, doppelt oder ein Pflichtfeld fehlt.'
            : 'Speichern fehlgeschlagen. Bitte Eingaben prüfen.';
    }
    header('Location: ?tabelle=' . urlencode($tabelle));
    exit;
}

// 4. SELECT mit JOINs: statt nur der ID wird auch der Name angezeigt
$select = ['t.*'];
$joins = '';
$auswahl = []; // Dropdown-Werte für die Fremdschlüssel
foreach ($fremd as $i => $f) {
    $ziel = array_column(spalten($f['REFERENCED_TABLE_NAME']), 'Field');
    $namen = array_values(preg_grep('/name|titel|title|designation|bezeichnung|purchase_order_number/i', $ziel))
        ?: [$ziel[1] ?? $ziel[0]];
    $text = fn($alias) => "CONCAT_WS(' ', " . implode(', ', array_map(fn($n) => "$alias." . q($n), $namen)) . ')';
    $ref = q($f['REFERENCED_COLUMN_NAME']);

    $select[] = $text("j$i") . ' AS ' . q('join_' . $f['COLUMN_NAME']);
    $joins .= "\nLEFT JOIN " . q($f['REFERENCED_TABLE_NAME']) . " AS j$i ON t." . q($f['COLUMN_NAME']) . " = j$i.$ref";
    $auswahl[$f['COLUMN_NAME']] = db()->query(
        "SELECT r.$ref, " . $text('r') . ' FROM ' . q($f['REFERENCED_TABLE_NAME']) . ' AS r ORDER BY 2'
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}
$sql = 'SELECT ' . implode(', ', $select) . "\nFROM " . q($tabelle) . ' AS t' . $joins;
$zeilen = db()->query($sql)->fetchAll();

// 5. GET: Datensatz zum Bearbeiten laden
$bearbeiten = null;
if (isset($_GET['key']) && is_array($_GET['key']) && $primaer) {
    $stmt = db()->prepare('SELECT * FROM ' . q($tabelle) . ' WHERE '
        . implode(' AND ', array_map(fn($p) => q($p) . ' = ?', $primaer)));
    $stmt->execute(array_map(fn($p) => $_GET['key'][$p] ?? null, $primaer));
    $bearbeiten = $stmt->fetch() ?: null;
}
$meldung = $_SESSION['meldung'] ?? '';
unset($_SESSION['meldung']);
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RE:PLAY – Secondhand Dekor &amp; Kleinmöbel</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
</head>

<body>
    <header>
        <img src="media/Logo-REPLAY.webp" alt="RE:PLAY Logo" height="90">
    </header>

    <main>
        <h1>Willkommen bei RE:PLAY!</h1>
        <nav aria-label="Tabellen">
            <?php foreach ($tabellen as $t): ?>
                <a href="?tabelle=<?= urlencode($t) ?>" class="<?= $t === $tabelle ? 'aktiv' : '' ?>"><?= h($t) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($meldung): ?><p class="meldung" role="status"><?= h($meldung) ?></p><?php endif; ?>

        <h2><?= $bearbeiten ? 'Datensatz bearbeiten' : 'Neuer Datensatz' ?></h2>
        <form method="post" class="formular">
            <input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
            <input type="hidden" name="aktion" value="<?= $bearbeiten ? 'update' : 'insert' ?>">
            <?php if ($bearbeiten) foreach ($primaer as $p): ?>
                <input type="hidden" name="key[<?= h($p) ?>]" value="<?= h($bearbeiten[$p]) ?>">
            <?php endforeach; ?>

            <?php foreach ($spalten as $s):
                if (str_contains($s['Extra'], 'auto_increment')) continue;
                $feld = $s['Field'];
                $typ = $s['Type'];
                $wert = $bearbeiten[$feld] ?? '';
                $pflicht = $s['Null'] === 'NO' && $s['Default'] === null ? 'required' : '';
                $optionen = $auswahl[$feld] ?? null;
                if (str_starts_with($typ, 'enum(')) {
                    $enum = str_getcsv(substr($typ, 5, -1), ',', "'", '');
                    $optionen = array_combine($enum, $enum);
                }
                $input = match (true) {
                    $typ === 'date' => 'date',
                    str_starts_with($typ, 'datetime'), str_starts_with($typ, 'timestamp') => 'datetime-local',
                    (bool) preg_match('/int|decimal|float|double/', $typ) => 'number',
                    default => 'text',
                };
            ?>
                <label><?= h($feld) ?>
                    <?php if ($optionen !== null): ?>
                        <select name="feld[<?= h($feld) ?>]" <?= $pflicht ?>>
                            <option value="">Bitte wählen</option>
                            <?php foreach ($optionen as $id => $text): ?>
                                <option value="<?= h($id) ?>" <?= (string) $id === (string) $wert ? 'selected' : '' ?>><?= h($text) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif (str_contains($typ, 'text')): ?>
                        <textarea name="feld[<?= h($feld) ?>]" <?= $pflicht ?>><?= h($wert) ?></textarea>
                    <?php else: ?>
                        <input type="<?= $input ?>" <?= $input === 'number' ? 'step="any"' : '' ?>
                            name="feld[<?= h($feld) ?>]" value="<?= h($wert) ?>" <?= $pflicht ?>>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>

            <div class="aktionen">
                <button class="haupt"><?= $bearbeiten ? 'Speichern' : 'Hinzufügen' ?></button>
                <?php if ($bearbeiten): ?><a class="knopf" href="?tabelle=<?= urlencode($tabelle) ?>">Abbrechen</a><?php endif; ?>
            </div>
        </form>

        <h2><?= h($tabelle) ?> (<?= count($zeilen) ?>)</h2>
        <p><label>Suchen: <input type="search" id="suche"></label></p>
        <div class="scroll">
            <?php
            // Nur für die Anzeige: Bildspalte an den Anfang sortieren
            $tabellenSpalten = $spalten;
            usort($tabellenSpalten, fn($a, $b) =>
            preg_match('/bild|image|foto/i', $b['Field']) <=> preg_match('/bild|image|foto/i', $a['Field']));
            ?>
            <table>
                <thead>
                    <tr>
                        <?php foreach ($tabellenSpalten as $s): ?><th scope="col"><?= h($s['Field']) ?></th><?php endforeach; ?>
                        <th scope="col">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zeilen as $z):
                        $key = [];
                        foreach ($primaer as $p) $key[$p] = $z[$p];
                    ?>
                        <tr>
                            <?php foreach ($tabellenSpalten as $s): $feld = $s['Field'];
                                $wert = $z[$feld]; ?>
                                <td>
                                    <?php if ($wert && preg_match('/bild|image|foto/i', $feld) && !isset($auswahl[$feld])): ?>
                                        <img src="<?= h($wert) ?>" alt="Produktbild" loading="lazy">
                                    <?php else: ?>
                                        <?= h(isset($z["join_$feld"]) ? "$wert – " . $z["join_$feld"] : $wert) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td>
                                <?php if ($primaer): ?>
                                    <div class="aktionen">
                                        <a class="knopf" href="?<?= h(http_build_query(['tabelle' => $tabelle, 'key' => $key])) ?>">Bearbeiten</a>
                                        <form method="post" class="loesch-formular">
                                            <input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
                                            <input type="hidden" name="aktion" value="delete">
                                            <?php foreach ($key as $p => $v): ?>
                                                <input type="hidden" name="key[<?= h($p) ?>]" value="<?= h($v) ?>">
                                            <?php endforeach; ?>
                                            <button class="loeschen">Löschen</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <details>
            <summary>Verwendete SQL-Abfrage anzeigen</summary>
            <pre><?= h($sql) ?></pre>
        </details>
    </main>

    <footer>
        <p>Dezember 2026 | <span>RE:PLAY</span> – Secondhand Dekor &amp; Kleinmöbel |
            M290 | Joia Bucher, Sarah Schmidig, Emmanuelle Hinni, Avery Dober</p>
    </footer>
</body>

</html>