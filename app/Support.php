<?php
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

function load_env(string $path): void {
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $key)) continue;
        $value = trim($value);
        if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true) && substr($value, -1) === $value[0]) $value = substr($value, 1, -1);
        // No XAMPP, uma variável externa vazia não deve impedir a leitura do .env local.
        $existing = getenv($key);
        if ($existing === false || trim((string)$existing) === '') putenv($key . '=' . $value);
    }
}
load_env(dirname(__DIR__) . '/.env');

function env(string $key, string $default = ''): string {
    $val = getenv($key);
    return $val === false ? $default : $val;
}

// Sessões independentes para a área administrativa e a área do aluno.
// Evita que o login em uma aba substitua o login da outra no mesmo navegador.
function fitzone_request_scope(): string {
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    if ($script === 'media.php') return ($_GET['scope'] ?? '') === 'admin' ? 'admin' : 'student';
    $page = (string)($_GET['page'] ?? 'home');
    if ($page === 'submit') {
        $posted = (string)($_POST['_session_scope'] ?? 'guest');
        return in_array($posted, ['admin','student'], true) ? $posted : 'guest';
    }
    if ($page === 'settings') return ($_GET['scope'] ?? '') === 'admin' ? 'admin' : 'student';
    if (in_array($page, ['dashboard','students','student_detail','finance','plans','personal_plus','notifications','notification_count'], true)) return 'admin';
    if (in_array($page, ['feed','workouts','progress','meals','profile','member_profile','membership','onboarding','ai'], true)) return 'student';
    return 'guest';
}
function fitzone_session_name(string $scope): string {
    return ['admin'=>'FZADMINSESSID','student'=>'FZSTUDENTSESSID','guest'=>'FZGUESTSESSID'][$scope] ?? 'FZGUESTSESSID';
}
$GLOBALS['fz_scope'] = PHP_SAPI === 'cli' ? 'guest' : fitzone_request_scope();
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(fitzone_session_name($GLOBALS['fz_scope']));
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax',
    ]);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
function fitzone_session_scope(): string { return (string)($GLOBALS['fz_scope'] ?? 'guest'); }
function fitzone_switch_session(string $scope): void {
    if (!in_array($scope, ['admin','student'], true)) throw new InvalidArgumentException('Escopo inválido.');
    if (PHP_SAPI === 'cli') return;
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $GLOBALS['fz_scope'] = $scope;
    session_name(fitzone_session_name($scope));
    session_start();
    session_regenerate_id(true);
}

function db(): PDO {
    static $connection = null;
    if ($connection instanceof PDO) return $connection;
    $dsn = 'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306') . ';dbname=' . env('DB_DATABASE', 'fitzone_db') . ';charset=utf8mb4';
    $connection = new PDO($dsn, env('DB_USERNAME', 'root'), env('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $connection->exec("SET time_zone = '-03:00'");
    return $connection;
}
function q(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql); $stmt->execute($params); return $stmt;
}
function one(string $sql, array $params = []): ?array {
    $row = q($sql, $params)->fetch(); return $row === false ? null : $row;
}
function all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function scalar(string $sql, array $params = []): mixed { return q($sql, $params)->fetchColumn(); }
function e(?string $val): string { return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(mixed $val): string { return 'R$ ' . number_format((float)$val, 2, ',', '.'); }
function date_br(?string $val): string { if (!$val) return '—'; return date('d/m/Y', strtotime($val)); }
function datetime_br(?string $val): string { if (!$val) return '—'; return date('d/m/Y H:i', strtotime($val)); }
function base_path(): string {
    $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/public/index.php'));
    return $path === '/' ? '' : rtrim($path, '/');
}
function asset(string $path): string { return base_path() . '/assets/' . ltrim($path, '/'); }
function url(string $page = 'home', array $params = []): string {
    if ($page === 'settings' && !isset($params['scope'])) $params['scope'] = fitzone_session_scope() === 'admin' ? 'admin' : 'student';
    return base_path() . '/index.php?' . http_build_query(['page'=>$page] + $params);
}
function redirect(string $page, array $params = []): never {
    header('Location: ' . url($page, $params), true, 303); exit;
}
function flash(string $kind, string $message): void { $_SESSION['flash'][] = [$kind, $message]; }
function display_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as [$kind, $message]) echo '<div class="flash ' . ($kind === 'error' ? 'bad' : 'ok') . '">' . e($message) . '</div>';
    unset($_SESSION['flash']);
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): void { echo '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function assert_csrf(): void {
    if (!hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) throw new RuntimeException('Sessão de formulário inválida. Atualize a página e tente novamente.');
}
function post_string(string $key, int $max = 1000): string { return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max); }
function post_int(string $key): int { return filter_var($_POST[$key] ?? 0, FILTER_VALIDATE_INT) ?: 0; }
function must(bool $check, string $message): void { if (!$check) throw new RuntimeException($message); }
function valid_date(string $s): bool { $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s); return $d !== false && $d->format('Y-m-d') === $s; }
function role(): string { return (string)($_SESSION['role'] ?? 'guest'); }
function user_id(): int { return (int)($_SESSION['user_id'] ?? 0); }
function current_user(): ?array { return user_id() ? one('SELECT id, full_name, email, role, birth_date, must_change_password, created_at FROM users WHERE id=? AND active=1', [user_id()]) : null; }
function require_role(string $required): array {
    if (!user_id()) redirect('login');
    $user = current_user();
    if (!$user || $user['role'] !== $required) {
        http_response_code(403); echo '<h1>403 — Acesso não autorizado</h1><p>Você não tem permissão para acessar esta página.</p><a href="' . e(url('home')) . '">Página inicial</a>'; exit;
    }
    if ((int)$user['must_change_password'] === 1 && (string)($_GET['page'] ?? '') !== 'settings' && (string)($_GET['page'] ?? '') !== 'submit') {
        redirect('settings');
    }
    return $user;
}
function audit(string $action, string $entity, ?int $entityId = null, array $details = []): void {
    q('INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details_json, created_at) VALUES (?,?,?,?,?,NOW())', [
        user_id() ?: null, $action, $entity, $entityId, json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    ]);
}
function invoice_status(array $inv): string {
    if ($inv['status'] === 'canceled') return 'cancelada';
    if ($inv['status'] === 'paid') return 'paga';
    return $inv['due_date'] < date('Y-m-d') ? 'vencida' : 'pendente';
}
function money_input(string $key): string {
    $s = post_string($key, 30);
    $s = str_replace(['R$', ' '], '', $s);
    if (str_contains($s, ',')) $s = str_replace(',', '.', str_replace('.', '', $s));
    must((bool)preg_match('/^\d{1,8}(\.\d{1,2})?$/', $s), 'Informe um valor monetário válido.');
    return number_format((float)$s, 2, '.', '');
}
function upload_image(string $key): ?string {
    if (!isset($_FILES[$key]) || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $file = $_FILES[$key];
    must($file['error'] === UPLOAD_ERR_OK, 'Falha ao enviar a imagem.');
    must((int)$file['size'] <= 4 * 1024 * 1024 && (int)$file['size'] > 0, 'Imagem deve ter até 4 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
    must($ext !== null, 'Envie uma imagem JPG, PNG ou WEBP.');
    $target = '/uploads/' . bin2hex(random_bytes(20)) . '.' . $ext;
    $dest = dirname(__DIR__) . '/storage' . $target;
    must(move_uploaded_file($file['tmp_name'], $dest), 'Não foi possível salvar a imagem.');
    chmod($dest, 0644);
    return $target;
}
function image_src(?string $path): string {
    return $path && preg_match('~^/uploads/[a-f0-9]{40}\.(?:jpg|png|webp)$~', $path) ? base_path() . '/media.php?file=' . rawurlencode(basename($path)) . '&scope=' . (fitzone_session_scope() === 'admin' ? 'admin' : 'student') : asset('img/avatar.svg');
}
function image_markup(?string $path, string $class = 'avatar'): string {
    return '<img class="' . e($class) . '" src="' . e(image_src($path)) . '" loading="lazy" alt="Foto de perfil">';
}
function pagination(int $page, int $count, string $screen, array $params = []): void {
    if ($count <= 20) return;
    echo '<div class="pagination">';
    if ($page > 1) echo '<a class="btn ghost" href="' . e(url($screen, $params + ['p'=>$page - 1])) . '">Anterior</a>';
    echo '<span>Página ' . $page . ' de ' . (int)ceil($count / 20) . '</span>';
    if ($page * 20 < $count) echo '<a class="btn ghost" href="' . e(url($screen, $params + ['p'=>$page + 1])) . '">Próxima</a>';
    echo '</div>';
}
