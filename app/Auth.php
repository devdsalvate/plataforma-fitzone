<?php
declare(strict_types=1);

function unique_username(string $name): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
    $slug = strtolower((string)preg_replace('/[^a-z0-9]+/i', '.', $s ?: $name));
    $slug = trim($slug, '.');
    $slug = substr($slug ?: 'aluno', 0, 30);
    $attempt = $slug;
    for ($n=0; $n<50; $n++) {
        if (!one('SELECT user_id FROM student_profiles WHERE username=?', [$attempt])) return $attempt;
        $attempt = $slug . '.' . random_int(1000, 999999);
    }
    throw new RuntimeException('Não foi possível criar um nome de usuário.');
}
function create_student_account(string $name, string $email, string $pass, ?string $birth, ?string $phone, ?string $goal, bool $consent, bool $mustChangePassword=false): int {
    must(mb_strlen($name) >= 3 && mb_strlen($name) <= 120, 'Informe o nome completo.');
    must(filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 190, 'E-mail inválido.');
    must(strlen($pass) >= 10 && strlen($pass) <= 200, 'A senha deve ter no mínimo 10 caracteres.');
    must(!$birth || valid_date($birth), 'Data de nascimento inválida.');
    must(!one('SELECT id FROM users WHERE email=?', [$email]), 'Este e-mail já está cadastrado.');
    db()->beginTransaction();
    try {
        q('INSERT INTO users (full_name,email,password_hash,role,birth_date,phone,must_change_password) VALUES (?,?,?,\'student\',?,?,?)', [
            $name, $email, password_hash($pass, PASSWORD_DEFAULT), $birth ?: null, $phone ?: null, $mustChangePassword ? 1 : 0
        ]);
        $uid = (int)db()->lastInsertId();
        q('INSERT INTO student_profiles (user_id,username,fitness_goal,privacy_accepted_at) VALUES (?,?,?,?)', [
            $uid, unique_username($name), $goal ?: null, $consent ? date('Y-m-d H:i:s') : null
        ]);
        db()->commit(); return $uid;
    } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
}
function action_register(): never {
    $name = post_string('full_name', 120);
    $email = strtolower(post_string('email', 190));
    $pass = (string)($_POST['password'] ?? '');
    must($pass === (string)($_POST['password_confirm'] ?? ''), 'As senhas não coincidem.');
    must(isset($_POST['privacy_accepted']), 'É necessário ler e aceitar a política de privacidade.');
    $uid = create_student_account($name, $email, $pass, post_string('birth_date', 10) ?: null, post_string('phone', 25), post_string('fitness_goal', 160), true);
    fitzone_switch_session('student');
    $_SESSION['user_id'] = $uid; $_SESSION['role'] = 'student';
    flash('success','Sua conta foi criada. Bem-vindo à Fit Zone!');
    redirect('onboarding');
}
function action_login(): never {
    $email = strtolower(post_string('email',190));
    $pass = (string)($_POST['password'] ?? '');
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'),0,45);
    must(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, 'E-mail inválido.');
    $failed = (int)scalar('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip_address=? AND attempted_at > NOW() - INTERVAL 15 MINUTE', [$email,$ip]);
    must($failed < 8, 'Muitas tentativas. Aguarde 15 minutos.');
    $user = one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
    if (!$user || !password_verify($pass, $user['password_hash'])) {
        q('INSERT INTO login_attempts (email, ip_address) VALUES (?,?)', [$email,$ip]);
        throw new RuntimeException('Credenciais inválidas.');
    }
    q('DELETE FROM login_attempts WHERE email=? AND ip_address=?', [$email,$ip]);
    fitzone_switch_session($user['role'] === 'admin' ? 'admin' : 'student');
    $_SESSION['user_id'] = (int)$user['id']; $_SESSION['role'] = $user['role'];
    redirect((int)$user['must_change_password']===1 ? 'settings' : ($user['role'] === 'admin' ? 'dashboard' : (has_onboard((int)$user['id']) ? 'feed' : 'onboarding')));
}
function action_logout(): never {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time()-3600, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
    header('Location: ' . url('home'), true, 303); exit;
}
function action_update_password(): void {
    must(user_id()>0, 'Faça login primeiro.');
    $user = one('SELECT password_hash FROM users WHERE id=?', [user_id()]);
    must($user && password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash']), 'Senha atual incorreta.');
    $new = (string)($_POST['new_password'] ?? '');
    must(strlen($new) >= 10 && strlen($new) <= 200, 'A nova senha deve ter pelo menos 10 caracteres.');
    must($new === (string)($_POST['confirm_new_password'] ?? ''), 'Confirmação de senha incorreta.');
    q('UPDATE users SET password_hash=?,must_change_password=0 WHERE id=?', [password_hash($new,PASSWORD_DEFAULT),user_id()]);
    audit('password.changed','user',user_id());
    flash('success','Senha atualizada.');
}
function action_accept_privacy(): void {
    require_role('student');
    must(isset($_POST['privacy_accepted']), 'É necessário aceitar a política para participar da comunidade.');
    q('UPDATE student_profiles SET privacy_accepted_at=NOW() WHERE user_id=?', [user_id()]);
    flash('success','Preferências de privacidade registradas.');
}

function action_update_contact(): void {
    require_role('student');
    $user=one('SELECT password_hash,email FROM users WHERE id=?',[user_id()]);
    must($user!==null && password_verify((string)($_POST['current_password']??''),$user['password_hash']),'Confirme sua senha atual.');
    $email=strtolower(post_string('email',190));
    must(filter_var($email,FILTER_VALIDATE_EMAIL)!==false,'E-mail inválido.');
    must(!one('SELECT id FROM users WHERE email=? AND id<>?',[$email,user_id()]),'E-mail indisponível.');
    q('UPDATE users SET email=?,phone=? WHERE id=?',[$email,post_string('phone',25),user_id()]);
    audit('student.contact_changed','user',user_id());
    flash('success','Dados de contato atualizados.');
}
