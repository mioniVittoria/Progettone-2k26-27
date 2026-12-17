<?php
require_once __DIR__ . '/../includes/auth.php';

$utente = richiedi_login();

// Chi ha già una scuderia non deve stare qui
if ($utente['id_scuderia'] !== null) {
    header('Location: index.php');
    exit;
}

$errori = [];
$nomeScuderia = '';
$codice = '';
$idUtente = (int) $utente['id_utente'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifica();
    $azione = $_POST['azione'] ?? '';
    $pdo = db();

    // ---------- CREA UNA NUOVA SCUDERIA ----------
    if ($azione === 'crea') {
        $nomeScuderia = trim($_POST['nome_scuderia'] ?? '');

        if ($nomeScuderia === '' || mb_strlen($nomeScuderia) > 150) {
            $errori[] = 'Inserisci un nome per la scuderia (massimo 150 caratteri).';
        }

        if (!$errori) {
            try {
                $pdo->beginTransaction();

                // Genera un codice invito univoco (riprova se capita un duplicato)
                $idScuderia = null;
                for ($i = 0; $i < 5 && $idScuderia === null; $i++) {
                    $codiceNuovo = strtoupper(bin2hex(random_bytes(4)));   // es. 9F3A1C7B
                    try {
                        $stmt = $pdo->prepare(
                            'INSERT INTO Scuderia (nome_scuderia, codice_invito, proprietario_id)
                             VALUES (:nome, :codice, :prop)'
                        );
                        $stmt->execute([
                            'nome'   => $nomeScuderia,
                            'codice' => $codiceNuovo,
                            'prop'   => $idUtente,
                        ]);
                        $idScuderia = (int) $pdo->lastInsertId();
                    } catch (PDOException $ex) {
                        if ($ex->getCode() !== '23000') {
                            throw $ex;
                        }
                    }
                }
                if ($idScuderia === null) {
                    throw new RuntimeException('Impossibile generare un codice invito.');
                }

                // Collega l'utente alla scuderia
                $stmt = $pdo->prepare('UPDATE Utente SET id_scuderia = :s WHERE id_utente = :u');
                $stmt->execute(['s' => $idScuderia, 'u' => $idUtente]);

                // Assegna il ruolo ProprietarioScuderia
                $stmt = $pdo->prepare(
                    "INSERT INTO UtenteRuolo (id_utente, id_ruolo)
                     SELECT :u, id_ruolo FROM Ruolo WHERE nome_ruolo = 'ProprietarioScuderia'"
                );
                $stmt->execute(['u' => $idUtente]);

                $pdo->commit();
                header('Location: index.php');
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }
        }
    }

    // ---------- ENTRA CON CODICE INVITO ----------
    if ($azione === 'entra') {
        $codice = strtoupper(trim($_POST['codice'] ?? ''));
        $ruoloScelto = $_POST['ruolo'] ?? 'Allievo';

        if (!in_array($ruoloScelto, ['Allievo', 'ProprietarioPrivato'], true)) {
            $errori[] = 'Ruolo non valido.';
        }

        $idScuderia = null;
        if (!$errori) {
            $stmt = $pdo->prepare('SELECT id_scuderia FROM Scuderia WHERE codice_invito = :c');
            $stmt->execute(['c' => $codice]);
            $riga = $stmt->fetch();
            if (!$riga) {
                $errori[] = 'Codice invito non valido.';
            } else {
                $idScuderia = (int) $riga['id_scuderia'];
            }
        }

        if (!$errori) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('UPDATE Utente SET id_scuderia = :s WHERE id_utente = :u');
                $stmt->execute(['s' => $idScuderia, 'u' => $idUtente]);

                $stmt = $pdo->prepare(
                    'INSERT INTO UtenteRuolo (id_utente, id_ruolo)
                     SELECT :u, id_ruolo FROM Ruolo WHERE nome_ruolo = :r'
                );
                $stmt->execute(['u' => $idUtente, 'r' => $ruoloScelto]);

                $pdo->commit();
                header('Location: index.php');
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }
        }
    }
}

$titoloPagina = 'La tua scuderia';
require __DIR__ . '/../includes/header.php';
?>
<h1>Scegli la tua scuderia</h1>

<?php foreach ($errori as $err): ?>
    <div class="errore"><?= e($err) ?></div>
<?php endforeach; ?>

<h2>Crea una nuova scuderia</h2>
<form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="azione" value="crea">
    <label>Nome della scuderia
        <input name="nome_scuderia" value="<?= e($nomeScuderia) ?>" maxlength="150" required>
    </label>
    <button type="submit">Crea scuderia</button>
</form>

<hr style="margin: 2rem 0">

<h2>Entra in una scuderia esistente</h2>
<form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="azione" value="entra">
    <label>Codice invito
        <input name="codice" value="<?= e($codice) ?>" maxlength="50" required>
    </label>
    <label>Il tuo ruolo
        <select name="ruolo">
            <option value="Allievo">Allievo</option>
            <option value="ProprietarioPrivato">Proprietario privato (ho un cavallo in pensione)</option>
        </select>
    </label>
    <button type="submit">Entra</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>