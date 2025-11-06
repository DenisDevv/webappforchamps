<?php
session_start();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usersJson = @file_get_contents('users.json');
    $users = json_decode($usersJson, true) ?? [];
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {
        $storedHash = null;
        if (isset($users[$username]) && is_string($users[$username])) {
            $storedHash = $users[$username];
        } else {
            foreach ($users as $entry) {
                if (is_array($entry) && isset($entry['username']) && $entry['username'] === $username) {
                    $storedHash = $entry['password'] ?? null;
                    break;
                }
            }
        }
        file_put_contents('log.txt', date('d-m-Y H:i:s') . " - Tentativo di login per utente: $username\n", FILE_APPEND | LOCK_EX);
        if ($storedHash && password_verify($password, $storedHash)) {
            $_SESSION['username'] = $username;
            $_SESSION['logged_in'] = true;
            setcookie('logged_in', '1', time() + 300, '/');
            setcookie('username', $username, time() + 300, '/');
            setcookie('attempts', 0, time() - 3600, '/');
            file_put_contents('log.txt', date('Y-m-d H:i:s') . " - Login effettuato per utente: $username\n", FILE_APPEND | LOCK_EX);
            header('Location: index.php');
            exit();
        } else {
            $attempts = intval($_COOKIE['attempts'] ?? 0) + 1;
            setcookie('attempts', $attempts, time() + 60, '/');
            if ($attempts >= 3) {
                setcookie('blocked', time() + 120, time() + 120, '/');
                setcookie('attempts', 0, time() - 5000, '/');
                header('Location: blocked.php');
                exit();
            }
            $error = 'Username o password non corretti.';
        }
    } else {
        $attempts = intval($_COOKIE['attempts'] ?? 0) + 1;
        setcookie('attempts', $attempts, time() + 60, '/');
        $error = 'Compila tutti i campi.';
    }
}
if (isset($_COOKIE['blocked'])) {
    if ($_COOKIE['blocked'] > 0) {
        header('Location: blocked.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(135deg, #bdbdbd 0%, #e0e0e0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .glass-container {
            background: rgba(255,255,255,0.25);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.18);
            padding: 2.5rem 2rem 2rem 2rem;
            min-width: 320px;
            max-width: 90vw;
        }
        h2 {
            color: #7c3aed;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        label {
            color: #7c3aed;
            font-weight: 500;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 0.75rem;
            margin: 0.5rem 0 1rem 0;
            border: none;
            border-radius: 8px;
            background: rgba(255,255,255,0.7);
            font-size: 1rem;
            color: #7c3aed;
            box-sizing: border-box;
        }
        input[type="submit"] {
            width: 100%;
            padding: 0.75rem;
            background: #7c3aed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }
        input[type="submit"]:hover {
            background: #a21caf;
        }
        .error {
            color: #e040fb;
            background: rgba(255,0,128,0.08);
            border-left: 4px solid #e040fb;
            padding: 0.5rem 1rem;
            margin-bottom: 1rem;
            border-radius: 6px;
            font-weight: 500;
        }
        .small-link { display:block; margin-top:12px; text-align:center; }
    </style>
</head>
<body>
    <div class="glass-container">
        <h2>Login</h2>
        <?php if ($error !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="on">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            <input type="submit" value="Accedi">
        </form>
        <div class="small-link">
            <a href="registrazione.php">Non hai un account? Registrati</a>
        </div>
    </div>
</body>
</html>
