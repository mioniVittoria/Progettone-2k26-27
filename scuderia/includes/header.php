<?php
require_once __DIR__ . '/auth.php';
$utenteCorrente = utente_loggato();
$ruoliCorrenti = ($utenteCorrente && $utenteCorrente['id_scuderia'] !== null)
    ? ruoli_utente((int) $utenteCorrente['id_utente'])
    : [];
$isProprietarioMenu = in_array('ProprietarioScuderia', $ruoliCorrenti, true);
$isIstruttoreMenu = in_array('Istruttore', $ruoliCorrenti, true);
$isPrivatoMenu = in_array('ProprietarioPrivato', $ruoliCorrenti, true);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titoloPagina ?? 'Gestione Scuderia') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        nav { display: flex; gap: 1rem; justify-content: space-between; border-bottom: 1px solid #ddd; padding-bottom: .5rem; margin-bottom: 1.5rem; }
        label { display: block; margin-top: .8rem; }
        input { width: 100%; padding: .5rem; box-sizing: border-box; }
        button { margin-top: 1rem; padding: .6rem 1.2rem; cursor: pointer; }
        .errore { background: #fdecea; color: #b71c1c; padding: .6rem 1rem; border-radius: 4px; margin: .5rem 0; }
        .ok { background: #e8f5e9; color: #1b5e20; padding: .6rem 1rem; border-radius: 4px; }
        .inline { display: inline; }
        .inline button { margin: 0; }
    </style>
</head>
<body>
<nav>
    <span>
        <strong>🐴 Gestione Scuderia</strong>
        <?php if ($utenteCorrente && $utenteCorrente['id_scuderia'] !== null): ?>
            · <a href="index.php">Home</a>
            <?php if ($isProprietarioMenu || $isIstruttoreMenu): ?>
    · <a href="box.php">Box</a>
<?php endif; ?>
<?php if ($isProprietarioMenu || $isIstruttoreMenu || $isPrivatoMenu): ?>
    · <a href="cavalli.php">Cavalli</a>
<?php endif; ?>
            <?php if ($isProprietarioMenu): ?>
                · <a href="utenti.php">Utenti</a>
            <?php endif; ?>
        <?php endif; ?>
    </span>
    <span>
    <?php if ($utenteCorrente): ?>
        <?= e($utenteCorrente['nome'] . ' ' . $utenteCorrente['cognome']) ?>
        <form class="inline" method="post" action="logout.php">
            <?= csrf_campo() ?>
            <button type="submit">Esci</button>
        </form>
    <?php else: ?>
        <a href="login.php">Accedi</a> · <a href="register.php">Registrati</a>
    <?php endif; ?>
    </span>
</nav>