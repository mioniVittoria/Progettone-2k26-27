<?php
require_once __DIR__ . '/../includes/auth.php';

if (utente_loggato()) {
    header('Location: index.php');
    exit;
}

$errore = '';
$email = '';
$messaggio = $_SESSION['messaggio'] ?? '';
unset($_SESSION['messaggio']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifica();

    $email    = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare(
        'SELECT id_utente, password_hash FROM Utente WHERE email = :email AND attivo = 1'
    );
    $stmt->execute(['email' => $email]);
    $riga = $stmt->fetch();

    if ($riga && password_verify($password, $riga['password_hash'])) {
        session_regenerate_id(true);               // previene il session fixation
        $_SESSION['id_utente'] = (int) $riga['id_utente'];

        // Aggiorna l'hash se l'algoritmo di default è cambiato
        if (password_needs_rehash($riga['password_hash'], PASSWORD_DEFAULT)) {
            $upd = db()->prepare('UPDATE Utente SET password_hash = :h WHERE id_utente = :id');
            $upd->execute(['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => $riga['id_utente']]);
        }

        header('Location: index.php');
        exit;
    }

    // Messaggio generico: non riveli se l'email esiste o meno
    $errore = 'Email o password errate.';
}

$titoloPagina = 'Accedi';
require __DIR__ . '/../includes/header.php';
?>
<h1>Accedi</h1>

<?php if ($messaggio): ?><div class="ok"><?= e($messaggio) ?></div><?php endif; ?>
<?php if ($errore): ?><div class="errore"><?= e($errore) ?></div><?php endif; ?>

    
<form method="post">
    <?= csrf_campo() ?>
    <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" required autofocus>
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <button type="submit">Entra</button>
</form>
<p>Non hai un account? <a href="register.php">Registrati</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>