<?php
require_once __DIR__ . '/../includes/auth.php';

$utente = richiedi_ruolo('ProprietarioScuderia', 'Istruttore', 'ProprietarioPrivato');
$idScuderia = (int) $utente['id_scuderia'];
$idMio = (int) $utente['id_utente'];
$ruoli = ruoli_utente($idMio);

$isProprietario = in_array('ProprietarioScuderia', $ruoli, true);
$vedeTutti = $isProprietario || in_array('Istruttore', $ruoli, true);
$pdo = db();
$messaggio = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isProprietario) {
        http_response_code(403);
        exit('Accesso negato.');
    }
    csrf_verifica();

    if (($_POST['azione'] ?? '') === 'elimina') {
        $stmt = $pdo->prepare('DELETE FROM Cavallo WHERE id_cavallo = :c AND id_scuderia = :s');
        $stmt->execute(['c' => (int) ($_POST['id_cavallo'] ?? 0), 's' => $idScuderia]);
        $messaggio = 'Cavallo eliminato.';
    }
}

$sql = 'SELECT c.id_cavallo, c.nome, c.razza, c.data_nascita,
               b.numero_box, u.nome AS prop_nome, u.cognome AS prop_cognome
        FROM Cavallo c
        LEFT JOIN Box b ON b.id_box = c.id_box
        LEFT JOIN Utente u ON u.id_utente = c.proprietario_id
        WHERE c.id_scuderia = :s';
$params = ['s' => $idScuderia];

// Chi non vede tutto, vede solo i propri cavalli
if (!$vedeTutti) {
    $sql .= ' AND c.proprietario_id = :me';
    $params['me'] = $idMio;
}
$sql .= ' ORDER BY c.nome';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cavalli = $stmt->fetchAll();

function eta(?string $dataNascita): string
{
    if ($dataNascita === null) {
        return '—';
    }
    return (new DateTime($dataNascita))->diff(new DateTime('today'))->y . ' anni';
}

$titoloPagina = 'Cavalli';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= $vedeTutti ? 'Cavalli della scuderia' : 'I miei cavalli' ?></h1>

<?php if ($messaggio): ?><div class="ok"><?= e($messaggio) ?></div><?php endif; ?>

<?php if ($isProprietario): ?>
    <p><a href="cavallo_form.php">➕ Nuovo cavallo</a></p>
<?php endif; ?>

<table>
    <thead>
        <tr><th>Nome</th><th>Razza</th><th>Età</th><th>Box</th><th>Proprietario</th><?php if ($isProprietario): ?><th></th><?php endif; ?></tr>
    </thead>
    <tbody>
    <?php foreach ($cavalli as $c): ?>
        <tr>
            <td><?= e($c['nome']) ?></td>
            <td><?= e($c['razza']) ?></td>
            <td><?= e(eta($c['data_nascita'])) ?></td>
            <td><?= $c['numero_box'] !== null ? e($c['numero_box']) : '—' ?></td>
            <td><?= $c['prop_nome'] !== null ? e($c['prop_cognome'] . ' ' . $c['prop_nome']) : '—' ?></td>
            <?php if ($isProprietario): ?>
            <td>
                <a href="cavallo_form.php?id=<?= (int) $c['id_cavallo'] ?>">Modifica</a>
                <form class="inline" method="post"
                      onsubmit="return confirm('Eliminare <?= e($c['nome']) ?>? Verranno cancellate anche le sue scadenze.');">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="azione" value="elimina">
                    <input type="hidden" name="id_cavallo" value="<?= (int) $c['id_cavallo'] ?>">
                    <button type="submit">Elimina</button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$cavalli): ?>
        <tr><td colspan="6"><em>Nessun cavallo da mostrare.</em></td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>