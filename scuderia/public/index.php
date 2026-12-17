<?php
require_once __DIR__ . '/../includes/auth.php';

$utente = richiedi_login();

// Senza scuderia si va a sceglierne una
if ($utente['id_scuderia'] === null) {
    header('Location: scuderia.php');
    exit;
}

$stmt = db()->prepare(
    'SELECT nome_scuderia, codice_invito FROM Scuderia WHERE id_scuderia = :id'
);
$stmt->execute(['id' => $utente['id_scuderia']]);
$scuderia = $stmt->fetch();

$ruoli = ruoli_utente((int) $utente['id_utente']);
$isProprietario = in_array('ProprietarioScuderia', $ruoli, true);

$titoloPagina = 'Home';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($scuderia['nome_scuderia']) ?></h1>
<p>Ciao, <?= e($utente['nome']) ?>!</p>
<p>I tuoi ruoli: <strong><?= e(implode(', ', $ruoli)) ?></strong></p>

<?php if ($isProprietario): ?>
    <div class="ok">
        Codice invito da dare ai tuoi collaboratori e clienti:
        <strong><?= e($scuderia['codice_invito']) ?></strong>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>