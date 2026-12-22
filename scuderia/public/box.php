<?php
require_once __DIR__ . '/../includes/auth.php';

$utente = richiedi_ruolo('ProprietarioScuderia', 'Istruttore');
$idScuderia = (int) $utente['id_scuderia'];
$isProprietario = ha_ruolo((int) $utente['id_utente'], 'ProprietarioScuderia');
$pdo = db();

$messaggio = '';
$errori = [];
$form = ['numero_box' => '', 'posizione' => '', 'data_scadenza_pagamento' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Solo il proprietario può modificare
    if (!$isProprietario) {
        http_response_code(403);
        exit('Accesso negato.');
    }
    csrf_verifica();
    $azione = $_POST['azione'] ?? '';

    if ($azione === 'crea') {
        $form['numero_box'] = trim($_POST['numero_box'] ?? '');
        $form['posizione'] = trim($_POST['posizione'] ?? '');
        $form['data_scadenza_pagamento'] = trim($_POST['data_scadenza_pagamento'] ?? '');

        if ($form['numero_box'] === '' || mb_strlen($form['numero_box']) > 20) {
            $errori[] = 'Il numero del box è obbligatorio (massimo 20 caratteri).';
        }
        if (mb_strlen($form['posizione']) > 100) {
            $errori[] = 'La posizione è troppo lunga (massimo 100 caratteri).';
        }
        if ($form['data_scadenza_pagamento'] !== '' && !data_valida($form['data_scadenza_pagamento'])) {
            $errori[] = 'Data di scadenza pagamento non valida.';
        }

        if (!$errori) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO Box (id_scuderia, numero_box, posizione, data_scadenza_pagamento)
                     VALUES (:s, :n, :p, :d)'
                );
                $stmt->execute([
                    's' => $idScuderia,
                    'n' => $form['numero_box'],
                    'p' => $form['posizione'] !== '' ? $form['posizione'] : null,
                    'd' => $form['data_scadenza_pagamento'] !== '' ? $form['data_scadenza_pagamento'] : null,
                ]);
                $messaggio = 'Box creato.';
                $form = ['numero_box' => '', 'posizione' => '', 'data_scadenza_pagamento' => ''];
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errori[] = 'Esiste già un box con questo numero.';
                } else {
                    throw $ex;
                }
            }
        }
    } elseif ($azione === 'elimina') {
        $stmt = $pdo->prepare('DELETE FROM Box WHERE id_box = :b AND id_scuderia = :s');
        $stmt->execute(['b' => (int) ($_POST['id_box'] ?? 0), 's' => $idScuderia]);
        $messaggio = 'Box eliminato. Il cavallo che lo occupava resta senza box.';
    }
}

$stmt = $pdo->prepare(
    'SELECT b.id_box, b.numero_box, b.posizione, b.data_scadenza_pagamento,
            c.id_cavallo, c.nome AS nome_cavallo
     FROM Box b
     LEFT JOIN Cavallo c ON c.id_box = b.id_box
     WHERE b.id_scuderia = :s
     ORDER BY LENGTH(b.numero_box), b.numero_box'
);
$stmt->execute(['s' => $idScuderia]);
$box = $stmt->fetchAll();
$oggi = date('Y-m-d');

$titoloPagina = 'Box';
require __DIR__ . '/../includes/header.php';
?>
<h1>Box</h1>

<?php if ($messaggio): ?><div class="ok"><?= e($messaggio) ?></div><?php endif; ?>
<?php foreach ($errori as $err): ?><div class="errore"><?= e($err) ?></div><?php endforeach; ?>

<table>
    <thead>
        <tr><th>Box</th><th>Posizione</th><th>Cavallo</th><th>Pagamento fino al</th><?php if ($isProprietario): ?><th></th><?php endif; ?></tr>
    </thead>
    <tbody>
    <?php foreach ($box as $b): ?>
        <tr>
            <td><?= e($b['numero_box']) ?></td>
            <td><?= e($b['posizione']) ?></td>
            <td><?= $b['nome_cavallo'] !== null ? e($b['nome_cavallo']) : '<em>libero</em>' ?></td>
            <td>
                <?php if ($b['data_scadenza_pagamento'] === null): ?>
                    —
                <?php elseif ($b['data_scadenza_pagamento'] < $oggi): ?>
                    <span style="color:#b71c1c"><?= e($b['data_scadenza_pagamento']) ?> (scaduto)</span>
                <?php else: ?>
                    <?= e($b['data_scadenza_pagamento']) ?>
                <?php endif; ?>
            </td>
            <?php if ($isProprietario): ?>
            <td>
                <form class="inline" method="post"
                      onsubmit="return confirm('Eliminare il box <?= e($b['numero_box']) ?>?');">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="azione" value="elimina">
                    <input type="hidden" name="id_box" value="<?= (int) $b['id_box'] ?>">
                    <button type="submit">Elimina</button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$box): ?>
        <tr><td colspan="5"><em>Nessun box ancora.</em></td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php if ($isProprietario): ?>
<h2>Nuovo box</h2>
<form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="azione" value="crea">
    <label>Numero box
        <input name="numero_box" value="<?= e($form['numero_box']) ?>" maxlength="20" required>
    </label>
    <label>Posizione (es. "Corridoio A")
        <input name="posizione" value="<?= e($form['posizione']) ?>" maxlength="100">
    </label>
    <label>Pagamento coperto fino al
        <input type="date" name="data_scadenza_pagamento" value="<?= e($form['data_scadenza_pagamento']) ?>">
    </label>
    <button type="submit">Aggiungi box</button>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>