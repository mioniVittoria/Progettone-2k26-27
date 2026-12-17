<?php
require_once __DIR__ . '/../includes/auth.php';

if (utente_loggato()) {
    header('Location: index.php');
    exit;
}

$errori = [];
$dati = ['nome' => '', 'cognome' => '', 'email' => '', 'n_telefono' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifica();

    $dati['nome']       = trim($_POST['nome'] ?? '');
    $dati['cognome']    = trim($_POST['cognome'] ?? '');
    $dati['email']      = trim(strtolower($_POST['email'] ?? ''));
    $dati['n_telefono'] = trim($_POST['n_telefono'] ?? '');
    $password           = $_POST['password'] ?? '';
    $password2          = $_POST['password2'] ?? '';

    if ($dati['nome'] === '' || $dati['cognome'] === '') {
        $errori[] = 'Nome e cognome sono obbligatori.';
    }
    if (!filter_var($dati['email'], FILTER_VALIDATE_EMAIL)) {
        $errori[] = 'Inserisci un indirizzo email valido.';
    }
    if ($dati['n_telefono'] !== '' && !preg_match('/^[0-9+\s\-]{6,20}$/', $dati['n_telefono'])) {
        $errori[] = 'Numero di telefono non valido.';
    }
    if (strlen($password) < 8) {
        $errori[] = 'La password deve avere almeno 8 caratteri.';
    }
    if ($password !== $password2) {
        $errori[] = 'Le due password non coincidono.';
    }

    if (!$errori) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO Utente (nome, cognome, email, n_telefono, password_hash)
                 VALUES (:nome, :cognome, :email, :tel, :hash)'
            );
            $stmt->execute([
                'nome'    => $dati['nome'],
                'cognome' => $dati['cognome'],
                'email'   => $dati['email'],
                'tel'     => $dati['n_telefono'] !== '' ? $dati['n_telefono'] : null,
                'hash'    => password_hash($password, PASSWORD_DEFAULT),
            ]);

            $_SESSION['messaggio'] = 'Registrazione completata, ora puoi accedere.';
            header('Location: login.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {          // violazione UNIQUE su email
                $errori[] = 'Esiste già un account con questa email.';
            } else {
                throw $ex;
            }
        }
    }
}

$titoloPagina = 'Registrazione';
require __DIR__ . '/../includes/header.php';
?>
<h1>Registrati</h1>

<?php foreach ($errori as $err): ?>
    <div class="errore"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" novalidate>
    <?= csrf_campo() ?>
    <label>Nome
        <input name="nome" value="<?= e($dati['nome']) ?>" required>
    </label>
    <label>Cognome
        <input name="cognome" value="<?= e($dati['cognome']) ?>" required>
    </label>
    <label>Email
        <input type="email" name="email" value="<?= e($dati['email']) ?>" required>
    </label>
    <label>Telefono (facoltativo)
        <input name="n_telefono" value="<?= e($dati['n_telefono']) ?>">
    </label>
    <label>Password (minimo 8 caratteri)
        <input type="password" name="password" required>
    </label>
    <label>Ripeti password
        <input type="password" name="password2" required>
    </label>
    <button type="submit">Crea account</button>
</form>
<p>Hai già un account? <a href="login.php">Accedi</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>