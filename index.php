<?php
session_start();
$sessionLogged = $_SESSION['logged_in'] ?? false;
$cookieLogged = isset($_COOKIE['logged_in']) && $_COOKIE['logged_in'] === '1';
if (!$sessionLogged && !$cookieLogged) {
    header('Location: login.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username'] ?? $_COOKIE['username'] ?? 'Utente');

define('PEOPLE_FILE', __DIR__ . '/people.json');

function readPeople() {
    if (!file_exists(PEOPLE_FILE)) {
        return [];
    }
    $json = @file_get_contents(PEOPLE_FILE);
    $data = json_decode($json, true);
    if (!is_array($data)) return [];
    return $data;
}

function writePeople(array $people) {
    $json = json_encode($people, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents(PEOPLE_FILE, $json, LOCK_EX);
}

if (!file_exists(PEOPLE_FILE)) {
    writePeople([]);
}

$accessKey = 'accessi_' . ($username ?: 'anonimo');
$_SESSION[$accessKey] = ($_SESSION[$accessKey] ?? 0) + 1;

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = trim($_POST['id'] ?? '');
        $codice = strtoupper(trim($_POST['codice_fiscale'] ?? ''));
        $nome = trim($_POST['nome'] ?? '');
        $cognome = trim($_POST['cognome'] ?? '');
        $data_nascita = trim($_POST['data_nascita'] ?? '');

        if ($codice === '' || $nome === '' || $cognome === '' || $data_nascita === '') {
            $errors[] = 'Compila tutti i campi.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_nascita)) {
            $errors[] = 'Formato data non valido. Usa YYYY-MM-DD.';
        } else {
            $people = readPeople();
            if ($id === '') {
                foreach ($people as $p) {
                    if (isset($p['codice_fiscale']) && strtoupper($p['codice_fiscale']) === $codice) {
                        $errors[] = 'Esiste già una persona con lo stesso codice fiscale.';
                        break;
                    }
                }
                if (empty($errors)) {
                    $new = [
                        'id' => uniqid('', true),
                        'codice_fiscale' => $codice,
                        'nome' => $nome,
                        'cognome' => $cognome,
                        'data_nascita' => $data_nascita
                    ];
                    $people[] = $new;
                    writePeople($people);
                    $success = 'Persona aggiunta con successo.';
                }
            } else {
                $found = false;
                foreach ($people as &$p) {
                    if (($p['id'] ?? '') === $id) {
                        $p['codice_fiscale'] = $codice;
                        $p['nome'] = $nome;
                        $p['cognome'] = $cognome;
                        $p['data_nascita'] = $data_nascita;
                        $found = true;
                        break;
                    }
                }
                unset($p);
                if ($found) {
                    writePeople($people);
                    $success = 'Dati della persona aggiornati.';
                    header('Location: index.php');
                    exit();
                } else {
                    $errors[] = 'Persona non trovata per la modifica.';
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        if ($id === '') {
            $errors[] = 'ID mancante per cancellazione.';
        } else {
            $people = readPeople();
            $new = [];
            $deleted = false;
            foreach ($people as $p) {
                if (($p['id'] ?? '') === $id) {
                    $deleted = true;
                    continue;
                }
                $new[] = $p;
            }
            if ($deleted) {
                writePeople($new);
                $success = 'Persona cancellata.';
            } else {
                $errors[] = 'Persona da cancellare non trovata.';
            }
        }
    }
}

$filter_cognome = trim($_GET['filter_cognome'] ?? '');
$filter_after = trim($_GET['filter_after'] ?? '');

$people = readPeople();
$filtered = [];
foreach ($people as $p) {
    $include = true;
    if ($filter_cognome !== '') {
        if (stripos($p['cognome'] ?? '', $filter_cognome) === false) $include = false;
    }
    if ($filter_after !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_after) || ($p['data_nascita'] ?? '') <= $filter_after) $include = false;
    }
    if ($include) $filtered[] = $p;
}

$editPerson = null;
if (isset($_GET['edit'])) {
    $editId = $_GET['edit'];
    foreach ($people as $p) {
        if (($p['id'] ?? '') === $editId) {
            $editPerson = $p;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Anagrafica Persone</title>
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
            text-align: center;
        }
        h2 {
            color: #7c3aed;
            margin-bottom: 1.5rem;
        }
        p {
            color: #7c3aed;
            margin-bottom: 2rem;
        }
        .button {
            display: inline-block;
            padding: 0.75rem 2rem;
            background: #7c3aed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
        }
        .button:hover {
            background: #a21caf;
        }
        .container { max-width: 900px; margin: 28px auto; padding: 0 18px; }
        .topbar { display:flex; justify-content:space-between; align-items:center; gap:12px; }
        .actions { display:flex; gap:10px; align-items:center; }
        table { width:100%; border-collapse: collapse; margin-top: 12px; }
        th, td { text-align:left; padding: 10px; border-bottom: 1px solid #eee; }
        .small { font-size:0.9rem; color:#6b5fb3; }
        .danger { background:#ffdde6; color:#a21caf; border-radius:8px; padding:6px 10px; }
        .muted { color:#666; font-size:0.95rem; }
        .filters { display:flex; gap:10px; flex-wrap:wrap; margin-top:12px; }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h2>Benvenuto, <?php echo $username; ?></h2>
        <div class="actions">
            <a class="button" href="logout.php">Esci</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
        </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="risultati-container">
            <div class="risultato-card" style="border-left-color: #2bbf7e;">
                <?php echo htmlspecialchars($success); ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <h3><?php echo $editPerson ? 'Modifica persona' : 'Aggiungi nuova persona'; ?></h3>
        <form method="post" autocomplete="off">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($editPerson['id'] ?? ''); ?>">

            <label for="codice_fiscale">Codice Fiscale</label>
            <input type="text" id="codice_fiscale" name="codice_fiscale" required maxlength="16" value="<?php echo htmlspecialchars($editPerson['codice_fiscale'] ?? ''); ?>">

            <label for="nome">Nome</label>
            <input type="text" id="nome" name="nome" required value="<?php echo htmlspecialchars($editPerson['nome'] ?? ''); ?>">

            <label for="cognome">Cognome</label>
            <input type="text" id="cognome" name="cognome" required value="<?php echo htmlspecialchars($editPerson['cognome'] ?? ''); ?>">

            <label for="data_nascita">Data di nascita</label>
            <input type="text" id="data_nascita" name="data_nascita" placeholder="YYYY-MM-DD" required value="<?php echo htmlspecialchars($editPerson['data_nascita'] ?? ''); ?>">

            <input type="submit" value="<?php echo $editPerson ? 'Salva modifiche' : 'Aggiungi persona'; ?>">
            <?php if ($editPerson): ?>
                <a class="button" href="index.php" style="background:#ccc;color:#222;padding:8px 12px;border-radius:10px;text-decoration:none;">Annulla</a>
            <?php endif; ?>
        </form>
    </div>

    <div style="margin-top:18px;">
        <h3>Filtri</h3>
        <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="text" name="filter_cognome" placeholder="Cognome contiene..." value="<?php echo htmlspecialchars($filter_cognome); ?>">
            <input type="text" name="filter_after" placeholder="Nati dopo (YYYY-MM-DD)" value="<?php echo htmlspecialchars($filter_after); ?>">
            <input type="submit" value="Applica">
            <a href="index.php" class="button" style="background:#ccc;color:#222;padding:8px 12px;border-radius:10px;text-decoration:none;">Azzera</a>
        </form>
    </div>

    <div style="margin-top:22px;">
        <h3>Elenco persone (<?php echo count($filtered); ?>)</h3>
        <?php if (count($filtered) === 0): ?>
            <p class="muted">Nessuna persona trovata.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Codice Fiscale</th>
                        <th>Nome</th>
                        <th>Cognome</th>
                        <th>Data di nascita</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($filtered as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['codice_fiscale'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($p['nome'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($p['cognome'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($p['data_nascita'] ?? ''); ?></td>
                        <td style="text-align:right;">
                            <a class="button" href="index.php?edit=<?php echo urlencode($p['id'] ?? ''); ?>" style="padding:6px 10px;">Modifica</a>
                            <form method="post" style="display:inline-block;margin-left:8px;" onsubmit="return confirm('Confermi cancellazione?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($p['id'] ?? ''); ?>">
                                <input type="submit" class="danger" value="Cancella">
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <footer style="margin-top:26px; text-align:center; color:#666;">
        <small>File dati: <code>people.json</code> — salvati in formato JSON</small>
    </footer>
</div>
</body>
</html>
