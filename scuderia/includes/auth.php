<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}


function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verifica(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        exit('Richiesta non valida (CSRF).');
    }
}


function utente_loggato(): ?array
{
    if (empty($_SESSION['id_utente'])) {
        return null;
    }

    static $utente = false;
    if ($utente === false) {
        $stmt = db()->prepare(
            'SELECT id_utente, nome, cognome, email, n_telefono, id_scuderia
             FROM Utente
             WHERE id_utente = :id AND attivo = 1'
        );
        $stmt->execute(['id' => $_SESSION['id_utente']]);
        $utente = $stmt->fetch() ?: null;
    }

    return $utente;
}


function richiedi_login(): array
{
    $u = utente_loggato();
    if ($u === null) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

/** Elenco ruoli utente */
function ruoli_utente(int $idUtente): array
{
    $stmt = db()->prepare(
        'SELECT r.nome_ruolo
         FROM UtenteRuolo ur
         JOIN Ruolo r ON r.id_ruolo = ur.id_ruolo
         WHERE ur.id_utente = :id'
    );
    $stmt->execute(['id' => $idUtente]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function ha_ruolo(int $idUtente, string $ruolo): bool
{
    return in_array($ruolo, ruoli_utente($idUtente), true);
}

function richiedi_ruolo(string ...$ruoliAmmessi): array
{
    $u = richiedi_login();

    if ($u['id_scuderia'] === null) {
        header('Location: scuderia.php');
        exit;
    }

    $miei = ruoli_utente((int) $u['id_utente']);
    if (!array_intersect($ruoliAmmessi, $miei)) {
        http_response_code(403);
        exit('Accesso negato: non hai i permessi per questa pagina.');
    }

    return $u;
}

function data_valida(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d !== false && $d->format('Y-m-d') === $s;
}