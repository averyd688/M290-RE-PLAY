<?php
require __DIR__ . '/db.php';
$tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>RE:PLAY – Secondhand Dekor & Kleinmöbel</title>

    <style>
        /* Farbvariablen passend zum RE:PLAY Logo */
        :root {
            --dunkelviolett: #24072b;
            --pink: #ff2a85;
            --orange: #ff7b00;
            --gelb: #ffd500;
            --blau: #6ba4e8;
            --cremeweiss: #fffdf9;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            /* Sanfter Retro-Sonnenuntergangs-Verlauf im Hintergrund (Mit Hilfe von KI (Gemini)) */
            background: linear-gradient(180deg,
                    #e8f1fc 0%,
                    #ffe6f0 50%,
                    #fff4cc 100%);
            color: var(--dunkelviolett);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* HEADER */
        header {
            background-color: var(--dunkelviolett);
            color: white;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Bunter Retro-Streifen am unteren Rand des Headers (Mit Hilfe von KI(Gemini)) */
            border-bottom: 6px solid transparent;
            border-image: linear-gradient(90deg,
                    var(--blau),
                    var(--pink),
                    var(--orange),
                    var(--gelb)) 1;
        }

        .logo-titel {
            margin: 0;
            font-size: 32px;
            font-weight: 900;
            letter-spacing: 2px;
            /* Farbverlauf im Text wie beim RE:PLAY Schriftzug (mit Hilfe von KI(Gemini))*/
            background: linear-gradient(180deg,
                    var(--blau) 0%,
                    var(--pink) 50%,
                    var(--gelb) 100%);
        }

        /* HAUPTBEREICH */
        main {
            flex: 1;
            max-width: 850px;
            width: 90%;
            margin: 50px auto;
            padding: 40px;
            background-color: var(--cremeweiss);
            border: 4px solid var(--dunkelviolett);
            border-radius: 18px;
            /* Typischer harter Retro-Schatten in Pink/Orange (Mit Hilfe von KI)*/
            box-shadow: 10px 10px 0px var(--pink);
        }

        main h2 {
            color: var(--dunkelviolett);
            font-size: 28px;
            margin-top: 0;
            border-bottom: 3px solid var(--gelb);
            display: inline-block;
            padding-bottom: 5px;
        }

        /* FOOTER (Fusszeile) */
        footer {
            background-color: var(--dunkelviolett);
            color: white;
            text-align: center;
            padding: 20px;
            font-size: 14px;
            border-top: 6px solid transparent;
            /* Rand mit Farbverlauf (Mit Hilfe von KI (Gemini))*/
            border-image: linear-gradient(90deg,
                    var(--gelb),
                    var(--orange),
                    var(--pink),
                    var(--blau)) 1;
        }

        /* Span für die Schriftfarbe von RE:PLAY im Footer*/
        footer span {
            color: var(--pink);
            font-weight: bold;
        }
    </style>
</head>

<body>
    <header>
        <div class="logo-bereich">
            <img src="media/Logo-REPLAY.webp" alt="RE:PLAY Logo" height="90" />
        </div>
    </header>

    <main>
        <h2>Willkommen bei RE:PLAY!</h2>
        <ul>
            <?php foreach ($tables as $t): ?>
                <li><?= htmlspecialchars($t) ?></li>
            <?php endforeach; ?>
        </ul>
    </main>
    <!-- FUSSZEILE -->
    <footer>
        <p>
            Dezember 2026 | <span>RE:PLAY</span> – Secondhand Dekor & Kleinmöbel |
            M290 | Joia Bucher, Sarah Schmidig, Emmanuelle Hinni, Avery Dober
        </p>
    </footer>
</body>

</html>