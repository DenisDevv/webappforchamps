<?php
session_start();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['password'] !== $_POST['confirm_password']) {
        $error = 'Le password non corrispondono.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $passwordPlain = $_POST['password'] ?? '';
        if ($username === '' || $passwordPlain === '') {
            $error = 'Compila tutti i campi.';
        } else {
            $password = password_hash($passwordPlain, PASSWORD_BCRYPT);
            $file = 'users.json';
            $users = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
            $exists = false;
            foreach ($users as $user) {
                if (isset($user['username']) && $user['username'] === $username) {
                    $exists = true;
                    break;
                }
            }
            if ($exists) {
                $error = 'Username già esistente. Scegli un altro username.';
            } else {
                $users[] = ['username' => $username, 'password' => $password];
                file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
                header('Location: login.php?msg=registered');
                exit();
            }
        }
    }
    if (isset($_COOKIE['blocked'])) {
        if ($_COOKIE['blocked'] > 0) {
            header('Location: blocked.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione</title>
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
    </style>
</head>
<body>
<div class="glass-container">
    <h2>Registrazione</h2>
    <?php if ($error !== ''): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required autofocus>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
        <label for="confirm_password">Conferma Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
        <input type="submit" value="Registrati">
    </form>
</div>
</body>
</html>
