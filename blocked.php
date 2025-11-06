<?php
session_start();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accesso Bloccato</title>
    <link rel="stylesheet" href="/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e3e6ec 100%);
            color: #b400ff;
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .blocked-container {
            background: rgba(255,255,255,0.7);
            box-shadow: 0 8px 32px 0 rgba(180, 0, 255, 0.10);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-radius: 20px;
            border: 1px solid rgba(180,0,255,0.10);
            padding: 40px 60px;
            text-align: center;
        }
        .blocked-container h1 {
            color: #b400ff;
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        .blocked-container p {
            color: #ff4fd8;
            font-size: 1.2rem;
        }
        .blocked-container a {
            display: inline-block;
            margin-top: 30px;
            padding: 10px 30px;
            background: #b400ff;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.2s;
        }
        .blocked-container a:hover {
            background: #ff4fd8;
        }
    </style>
</head>
<body>
    <div class="blocked-container">
        <h1>Accesso Bloccato</h1>
        <p>Non hai i permessi per accedere a questa pagina.<br>
            <script>
                setInterval(() => {
                    location.reload();
                }, 1000);
            <?php
            if (isset($_COOKIE['blocked'])) {
                $remaining = intval($_COOKIE['blocked']) - time();
                if ($remaining > 0) {
                    echo "Tempo rimanente: " . gmdate("i\:s", $remaining) . " minuti.";
                } else {
                    setcookie('blocked', '', time() - 3600, "/");
                    echo "Il blocco è scaduto. Riprova ad accedere.";
                }
            }
            ?>
            </script>
        </p>
    </div>
</body>
</html>
