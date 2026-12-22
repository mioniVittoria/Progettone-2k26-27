<?php
require_once __DIR__ . '/../includes/auth.php';

$utente = richiedi_ruolo('ProprietarioScuderia');
$idScuderia = (int) $utente['id_scuderia'];
$idMio = (int) $utente['id_utente'];
$pdo = db();

$messaggio = '';
$errore = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifica();

    $idTarget = (int) ($_POST['id_utente'] ?? 0);
    $azione = $_POST['azione'] ?? '';

    // L'utente da modificare deve essere della MIA scuderia e non essere io
    $stmt = $pdo->prepare(
        'SELECT id_utente FROM Utente
         WHERE id_utente = :u AND id_scuderia = :s AND id_utente <> :me'
    );
    $stmt->execute(['u' => $idTarget, 's' => $idScuderia, 'me' => $idMio]);

    if (!$stmt->fetch()) {
        $errore = 'Utente non valido.';
    } elseif ($azione === 'aggiungi_istruttore') {
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO UtenteRuolo (id_utente, id_ruolo)
             SELECT :u, id_ruolo FROM Ruolo WHERE nome_ruolo = 'Istruttore'"
        );
        $stmt->execute(['u' => $idTarget]);
        $messaggio = 'Ruolo Istruttore assegnato.';
    } elseif ($azione === 'rimuovi_istruttore') {
        $stmt = $pdo->prepare(
            "DELETE ur FROM UtenteRuolo ur
             JOIN Ruolo r ON r.id_ruolo = ur.id_ruolo
             WHERE ur.id_utente = :u AND r.nome_ruolo = 'Istruttore'"
        );
        $stmt->execute(['u' => $idTarget]);
        $messaggio = 'Ruolo Istruttore rimosso.';
    } elseif ($azione === 'rimuovi_utente') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM UtenteRuolo WHERE id_utente = :u');
            $stmt->execute(['u' => $idTarget]);
            $stmt = $pdo->prepare('UPDATE Utente SET id_scuderia = NULL WHERE id_utente = :u');
            $stmt->execute(['u' => $idTarget]);
            $pdo->commit();
            $messaggio = 'Utente rimosso dalla scuderia.';
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    } else {
        $errore = 'Azione non valida.';
    }
}

// Elenco utenti della scuderia con i loro ruoli
$stmt = $pdo->prepare(
    "SELECT u.id_utente, u.nome, u.cognome, u.email, u.n_telefono,
            GROUP_CONCAT(r.nome_ruolo ORDER BY r.nome_ruolo SEPARATOR ', ') AS ruoli
     FROM Utente u
     LEFT JOIN UtenteRuolo ur ON ur.id_utente = u.id_utente
     LEFT JOIN Ruolo r ON r.id_ruolo = ur.id_ruolo
     WHERE u.id_scuderia = :s
     GROUP BY u.id_utente, u.nome, u.cognome, u.email, u.n_telefono
     ORDER BY u.cognome, u.nome"
);
$stmt->execute(['s' => $idScuderia]);
$utenti = $stmt->fetchAll();

$titoloPagina = 'Utenti';
require __DIR__ . '/../includes/header.php';
?>
<h1>Utenti della scuderia</h1>

<?php if ($messaggio): ?><div class="ok"><?= e($messaggio) ?></div><?php endif; ?>
<?php if ($errore): ?><div class="errore"><?= e($errore) ?></div><?php endif; ?>

<table>
    <thead>
        <style>table { width: 100%; border-collapse: collapse; }
th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #ddd; vertical-align: top; }</style>
        <tr><th>Nome</th><th>Contatti</th><th>Ruoli</th><th>Azioni</th></tr>
    </thead>
    <tbody>
    <?php foreach ($utenti as $u): ?>
        <?php
            $ruoliStr = (string) $u['ruoli'];
            $eIstruttore = str_contains($ruoliStr, 'Istruttore');
            $sonoIo = (int) $u['id_utente'] === $idMio;
        ?>
        <tr>
            <td><?= e($u['cognome'] . ' ' . $u['nome']) ?></td>
            <td><?= e($u['email']) ?><br><?= e($u['n_telefono']) ?></td>
            <td><?= e($ruoliStr !== '' ? $ruoliStr : '—') ?></td>
            <td>
            <?php if ($sonoIo): ?>
                <em>(tu)</em>
            <?php else: ?>
                <form class="inline" method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id_utente" value="<?= (int) $u['id_utente'] ?>">
                    <input type="hidden" name="azione"
                           value="<?= $eIstruttore ? 'rimuovi_istruttore' : 'aggiungi_istruttore' ?>">
                    <button type="submit">
                        <?= $eIstruttore ? 'Togli istruttore' : 'Rendi istruttore' ?>
                    </button>
                </form>
                <form class="inline" method="post"
                      onsubmit="return confirm('Rimuovere questo utente dalla scuderia?');">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id_utente" value="<?= (int) $u['id_utente'] ?>">
                    <input type="hidden" name="azione" value="rimuovi_utente">
                    <button type="submit">Rimuovi</button>
                </form>
            <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>