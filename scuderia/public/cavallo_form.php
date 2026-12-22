<?php
require_once __DIR__ . '/../includes/auth.php';

$utente = richiedi_ruolo('ProprietarioScuderia');
$idScuderia = (int) $utente['id_scuderia'];
$pdo = db();

$idCavallo = (int) ($_GET['id'] ?? $_POST['id_cavallo'] ?? 0);
$errori = [];

$c = [
    'nome' => '', 'razza' => '', 'data_nascita' => '', 'id_box' => '',
    'proprietario_id' => '', 'descrizione' => '', 'note_pasti' => '', 'gestione_movimento' => '',
];

// Modifica: carica il cavallo (solo se è della mia scuderia)
if ($idCavallo > 0) {
    $stmt = $pdo->prepare('SELECT * FROM Cavallo WHERE id_cavallo = :c AND id_scuderia = :s');
    $stmt->execute(['c' => $idCavallo, 's' => $idScuderia]);
    $riga = $stmt->fetch();
    if (!$riga) {
        http_response_code(404);
        exit('Cavallo non trovato.');
    }
    foreach ($c as $k => $_) {
        $c[$k] = (string) ($riga[$k] ?? '');
    }
}

// Box liberi (più quello già occupato da questo cavallo)
$stmt = $pdo->prepare(
    'SELECT b.id_box, b.numero_box
     FROM Box b
     WHERE b.id_scuderia = :s
       AND NOT EXISTS (SELECT 1 FROM Cavallo x WHERE x.id_box = b.id_box AND x.id_cavallo <> :c)
     ORDER BY LENGTH(b.numero_box), b.numero_box'
);
$stmt->execute(['s' => $idScuderia, 'c' => $idCavallo]);
$boxLiberi = $stmt->fetchAll();
$idBoxLiberi = array_map('intval', array_column($boxLiberi, 'id_box'));

// Possibili proprietari: gli utenti della scuderia
$stmt = $pdo->prepare('SELECT id_utente, nome, cognome FROM Utente WHERE id_scuderia = :s ORDER BY cognome, nome');
$stmt->execute(['s' => $idScuderia]);
$utentiScuderia = $stmt->fetchAll();
$idUtenti = array_map('intval', array_column($utentiScuderia, 'id_utente'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifica();

    foreach (array_keys($c) as $k) {
        $c[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    if ($c['nome'] === '' || mb_strlen($c['nome']) > 100) {
        $errori[] = 'Il nome è obbligatorio (massimo 100 caratteri).';
    }
    if (mb_strlen($c['razza']) > 100) {
        $errori[] = 'La razza è troppo lunga (massimo 100 caratteri).';
    }
    if ($c['data_nascita'] !== '') {
        if (!data_valida($c['data_nascita']) || $c['data_nascita'] > date('Y-m-d')) {
            $errori[] = 'Data di nascita non valida.';
        }
    }
    if ($c['id_box'] !== '' && !in_array((int) $c['id_box'], $idBoxLiberi, true)) {
        $errori[] = 'Il box scelto non è disponibile.';
    }
    if ($c['proprietario_id'] !== '' && !in_array((int) $c['proprietario_id'], $idUtenti, true)) {
        $errori[] = 'Proprietario non valido.';
    }
    if (mb_strlen($c['gestione_movimento']) > 255) {
        $errori[] = 'La gestione del movimento è troppo lunga (massimo 255 caratteri).';
    }

    if (!$errori) {
        $nn = fn(string $v) => $v === '' ? null : $v;
        $params = [
            'nome'  => $c['nome'],
            'razza' => $nn($c['razza']),
            'dn'    => $nn($c['data_nascita']),
            'box'   => $c['id_box'] !== '' ? (int) $c['id_box'] : null,
            'prop'  => $c['proprietario_id'] !== '' ? (int) $c['proprietario_id'] : null,
            'descr' => $nn($c['descrizione']),
            'pasti' => $nn($c['note_pasti']),
            'mov'   => $nn($c['gestione_movimento']),
            's'     => $idScuderia,
        ];

        try {
            if ($idCavallo > 0) {
                $params['id'] = $idCavallo;
                $stmt = $pdo->prepare(
                    'UPDATE Cavallo
                     SET nome = :nome, razza = :razza, data_nascita = :dn, id_box = :box,
                         proprietario_id = :prop, descrizione = :descr, note_pasti = :pasti,
                         gestione_movimento = :mov
                     WHERE id_cavallo = :id AND id_scuderia = :s'
                );
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO Cavallo
                        (id_scuderia, id_box, proprietario_id, nome, razza, data_nascita,
                         descrizione, note_pasti, gestione_movimento)
                     VALUES (:s, :box, :prop, :nome, :razza, :dn, :descr, :pasti, :mov)'
                );
            }
            $stmt->execute($params);
            header('Location: cavalli.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {      // box già occupato (vincolo UNIQUE)
                $errori[] = 'Quel box è appena stato assegnato a un altro cavallo.';
            } else {
                throw $ex;
            }
        }
    }
}

$titoloPagina = $idCavallo > 0 ? 'Modifica cavallo' : 'Nuovo cavallo';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($titoloPagina) ?></h1>

<?php foreach ($errori as $err): ?><div class="errore"><?= e($err) ?></div><?php endforeach; ?>

<form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="id_cavallo" value="<?= $idCavallo ?>">

    <label>Nome
        <input name="nome" value="<?= e($c['nome']) ?>" maxlength="100" required>
    </label>
    <label>Razza
        <input name="razza" value="<?= e($c['razza']) ?>" maxlength="100">
    </label>
    <label>Data di nascita
        <input type="date" name="data_nascita" value="<?= e($c['data_nascita']) ?>" max="<?= date('Y-m-d') ?>">
    </label>

    <label>Box
        <select name="id_box">
            <option value="">— nessun box —</option>
            <?php foreach ($boxLiberi as $b): ?>
                <option value="<?= (int) $b['id_box'] ?>"
                    <?= (string) $b['id_box'] === $c['id_box'] ? 'selected' : '' ?>>
                    Box <?= e($b['numero_box']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Proprietario
        <select name="proprietario_id">
            <option value="">— nessuno —</option>
            <?php foreach ($utentiScuderia as $u): ?>
                <option value="<?= (int) $u['id_utente'] ?>"
                    <?= (string) $u['id_utente'] === $c['proprietario_id'] ? 'selected' : '' ?>>
                    <?= e($u['cognome'] . ' ' . $u['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Descrizione
        <textarea name="descrizione" rows="3" style="width:100%"><?= e($c['descrizione']) ?></textarea>
    </label>
    <label>Note sui pasti
        <textarea name="note_pasti" rows="3" style="width:100%"><?= e($c['note_pasti']) ?></textarea>
    </label>
    <label>Gestione del movimento (es. "paddock 2 ore al giorno")
        <input name="gestione_movimento" value="<?= e($c['gestione_movimento']) ?>" maxlength="255">
    </label>

    <button type="submit">Salva</button>
    <a href="cavalli.php">Annulla</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>