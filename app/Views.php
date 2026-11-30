<?php
declare(strict_types=1);

function nav_item(string $page,string $label,string $icon,string $current): void {
    echo '<a class="nav-link ' . ($page===$current?'selected':'') . '" href="' . e(url($page)) . '"><span class="nav-icon">' . $icon . '</span><span>' . e($label) . '</span></a>';
}
function layout_start(string $title,string $page,string $mode='public'): void {
    $logged=user_id()>0;
    $name=$logged ? (current_user()['full_name'] ?? 'Usuário') : '';
    $appTitle='Fit Zone';
    ?><!doctype html><html lang="pt-BR"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0a1220" id="theme-color-meta"><meta name="description" content="Fit Zone: sua academia e sua evolução em um só lugar.">
    <title><?=e($title)?> | <?=$appTitle?></title>
    <script>(function(){try{document.documentElement.dataset.theme=localStorage.getItem('fitzone-theme')==='light'?'light':'dark';}catch(e){document.documentElement.dataset.theme='dark';}})();</script>
    <link rel="stylesheet" href="<?=e(asset('css/app.css'))?>?v=6">
    <link rel="stylesheet" href="<?=e(asset('css/themes.css'))?>?v=6">
    <script src="<?=e(asset('js/app.js'))?>?v=6" defer></script></head>
    <body class="<?=e($mode)?>">
    <?php if ($mode==='public'): ?>
      <header class="public-head"><a class="brand" href="<?=e(url('home'))?>"><img class="brand-logo" src="<?=e(asset('img/logo.svg'))?>" alt="Logo Fit Zone" width="44" height="44"><span>FIT<span class="green">ZONE</span></span></a>
      <nav><button class="theme-toggle" type="button" data-theme-toggle aria-label="Ativar modo claro" title="Alternar tema"><span class="theme-glyph" aria-hidden="true">☀</span><span class="theme-label">Modo claro</span></button><a href="<?=e(url('home'))?>">Início</a><a href="<?=e(url('login'))?>">Entrar</a><a class="btn small primary" href="<?=e(url('register'))?>">Criar conta</a><a class="small-utility-link" href="<?=e(url('dashboard'))?>">Painel ADM</a><a class="small-utility-link" href="<?=e(url('feed'))?>">Área do aluno</a></nav></header>
      <main class="public-container"><?php display_flash(); ?>
    <?php else: ?>
    <div class="shell">
      <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?=e(url($mode==='admin'?'dashboard':'feed'))?>"><img class="brand-logo" src="<?=e(asset('img/logo.svg'))?>" alt="Logo Fit Zone" width="44" height="44"><span>FIT<span class="green">ZONE</span></span></a>
        <div class="tiny-kicker"><?= $mode==='admin'?'GESTÃO DA ACADEMIA':'ESPAÇO DO ALUNO' ?></div>
        <nav class="side-nav">
          <?php if ($mode==='admin'):
            nav_item('dashboard','Visão geral','▦',$page);
            nav_item('notifications','Solicitações','🔔',$page); nav_item('students','Alunos','♙',$page);
            nav_item('finance','Financeiro','◈',$page); nav_item('plans','Planos','▤',$page); nav_item('personal_plus','Personal Plus','♙',$page);
            nav_item('settings','Configurações','⚙',$page);
          else:
            nav_item('feed','Comunidade','⌂',$page); nav_item('workouts','Meus treinos','◉',$page);
            nav_item('progress','Minha evolução','↗',$page); nav_item('meals','Alimentação','♧',$page); nav_item('profile','Meu perfil','◎',$page);
            nav_item('membership','Minha matrícula','▤',$page); nav_item('onboarding','Minhas estatísticas','◷',$page); nav_item('ai','Fit Zone AI','✧',$page);
            nav_item('settings','Configurações','⚙',$page);
          endif; ?>
        </nav>
        <div class="side-bottom"><div class="small muted">Conectado como</div><strong><?=e($name)?></strong><span class="tag"><?= $mode==='admin'?'Administrador':'Aluno'?></span>
          <?php form_open('logout',$page); ?><button class="nav-link logout" type="submit">↪ Sair da conta</button></form>
        </div>
      </aside>
      <div class="workspace"><header class="topbar"><button class="hamburger" type="button" data-toggle-sidebar aria-label="Abrir menu">☰</button><span class="topbar-path">FIT ZONE <span> / <?=e($title)?></span></span><div class="topbar-tools"><a class="cross-area-link" href="<?=e(url($mode==='admin'?'feed':'dashboard'))?>" target="_blank" rel="noopener" title="Abrir a outra área em nova aba"><?= $mode==='admin'?'↗ Área do aluno':'↗ Painel ADM' ?></a><button class="theme-toggle" type="button" data-theme-toggle aria-label="Ativar modo claro" title="Alternar tema"><span class="theme-glyph" aria-hidden="true">☀</span><span class="theme-label">Modo claro</span></button><?php if($mode==='admin'): $pendingCount=(int)scalar("SELECT COUNT(*) FROM membership_requests WHERE status='pending'"); ?>
          <a class="notification-link" href="<?=e(url('notifications'))?>" data-pending-widget data-count-url="<?=e(url('notification_count'))?>" data-initial-count="<?=$pendingCount?>" aria-label="Solicitações de planos pendentes">🔔 <span class="notification-count" data-pending-count <?=$pendingCount===0?'hidden':''?>><?=$pendingCount?></span></a>
          <?php endif; ?>
          <span class="topbar-right">● <span>ÁREA <?= $mode==='admin'?'ADMIN':'ALUNO'?></span></span></div></header>
      <main class="content"><div class="content-head"><div><p class="eyebrow">FIT ZONE / <?= $mode==='admin'?'PAINEL ADMINISTRATIVO':'SEU ESPAÇO'?></p><h1><?=e($title)?></h1></div><div class="date-now"><?=e(date('d/m/Y'))?></div></div>
      <?php display_flash(); ?>
    <?php endif; ?>
    <?php
}
function layout_end(string $mode='public'): void {
    if ($mode==='public') echo '</main><footer class="public-footer">© '.date('Y').' Fit Zone • Sua academia, sua evolução.</footer>';
    else echo '</main></div></div>';
    echo '</body></html>';
}
function form_open(string $action,string $returnPage='',?int $returnId=null, string $extra=''): void {
    echo '<form method="post" action="' . e(url('submit')) . '" ' . $extra . '>';
    csrf_field();
    echo '<input type="hidden" name="_session_scope" value="' . e(fitzone_session_scope()) . '">';
    echo '<input type="hidden" name="action" value="' . e($action) . '">';
    if ($returnPage) echo '<input type="hidden" name="return_page" value="' . e($returnPage) . '">';
    if ($returnId) echo '<input type="hidden" name="return_id" value="' . $returnId . '">';
}
function stat_card(string $label,string $value,string $icon='✦',string $footer=''): void {
    echo '<div class="stat-card"><div class="stat-top"><span>'.e($label).'</span><span class="stat-icon">'.$icon.'</span></div><strong>'.e($value).'</strong><div class="small muted">'.e($footer).'</div></div>';
}
function status_badge(string $status): string {
    $type=in_array($status,['paga','active','ativo','confirmado','em dia'],true)?'success':(in_array($status,['vencida','suspended','suspensa','cancelada','ended'],true)?'danger':'warning');
    $label=['active'=>'Ativa','suspended'=>'Suspensa','ended'=>'Encerrada','paga'=>'Paga','pendente'=>'Pendente','vencida'=>'Vencida','cancelada'=>'Cancelada'][$status]??ucfirst($status);
    return '<span class="status '.$type.'">'.e($label).'</span>';
}
function empty_state(string $title,string $message): void {
    echo '<div class="empty"><div class="empty-icon">◌</div><h3>'.e($title).'</h3><p>'.e($message).'</p></div>';
}
function render_home(): void {
    layout_start('Sua evolução começa aqui','home');
    ?><section class="hero"><div class="hero-copy"><div class="eyebrow"><span class="pulse-dot"></span> MUITO MAIS QUE UMA ACADEMIA</div>
      <h1>SUA ACADEMIA.<br>SUA <em>EVOLUÇÃO.</em><br>UM SÓ LUGAR.</h1>
      <p>Treinos, comunidade, alimentação e acompanhamento da sua jornada — conectados em uma única plataforma.</p>
      <div class="hero-actions"><a class="btn primary large" href="<?=e(url('register'))?>">COMEÇAR AGORA <span>↗</span></a><a class="btn outline large" href="<?=e(url('login'))?>">JÁ TENHO CONTA</a></div>
      <div class="hero-mini"><div><strong>01</strong><span>TREINE</span></div><div><strong>02</strong><span>REGISTRE</span></div><div><strong>03</strong><span>EVOLUA</span></div></div></div>
      <div class="hero-visual"><div class="orbit orbit-a"></div><div class="orbit orbit-b"></div><div class="visual-main"><div class="visual-mark">F<span>✦</span></div><div class="visual-name">FIT<span>ZONE</span></div><div class="visual-sub">LEVEL UP YOUR GAME</div></div><div class="float-chip chip-top"><small>ATIVIDADE</small><b>FORÇA + FOCO</b></div><div class="float-chip chip-bottom"><b>+ SUA MELHOR VERSÃO</b><small>TODO DIA CONTA.</small></div></div>
      </section>
      <section class="features"><p class="eyebrow">UMA EXPERIÊNCIA COMPLETA</p><h2>Tudo o que você precisa.<br><span class="green">No mesmo ritmo.</span></h2><div class="feature-grid">
        <?php foreach ([['◉','TREINOS','Organize seus exercícios e acompanhe o histórico.'],['⌂','COMUNIDADE','Compartilhe conquistas, comente e motive a galera.'],['▥','EVOLUÇÃO','Visualize sua frequência e seus registros.'],['♧','ALIMENTAÇÃO','Registre refeições e água com privacidade.'],['✧','FIT ZONE AI','Converse com um assistente educativo quando configurado.'],['▦','ADMINISTRAÇÃO','Planos, matrículas e financeiro centralizados.']] as $feature): ?>
        <article class="feature-card"><span class="feature-ico"><?=$feature[0]?></span><h3><?=$feature[1]?></h3><p><?=$feature[2]?></p></article>
        <?php endforeach; ?></div></section>
      <?php layout_end();
}
function render_login(): void {
    layout_start('Entrar','login'); ?>
      <section class="auth-wrap"><div class="auth-info"><p class="eyebrow">BEM-VINDO DE VOLTA</p><h1>ACENDA O SEU <span class="green">FOCO.</span></h1><p>Entre para acompanhar seus treinos, conversar com a comunidade ou gerenciar sua academia.</p></div><div class="auth-card"><div class="auth-symbol">F<span>✦</span></div><h2>Entrar na Fit Zone</h2><p class="muted">Use seu e-mail e senha. Você pode manter o aluno e o ADM abertos em abas diferentes.</p>
      <?php form_open('login','login'); ?><label>E-mail<input type="email" name="email" autocomplete="username" required placeholder="voce@exemplo.com"></label><label>Senha<input type="password" name="password" autocomplete="current-password" required></label><button class="btn primary full">ENTRAR NA CONTA →</button></form>
      <p class="form-foot">Ainda não tem conta? <a href="<?=e(url('register'))?>">Criar conta de aluno</a></p></div></section>
    <?php layout_end();
}
function render_register(): void {
    layout_start('Criar conta','register'); ?>
    <section class="auth-wrap"><div class="auth-info"><p class="eyebrow">FAÇA PARTE DO TIME</p><h1>A SUA PRÓXIMA <span class="green">CONQUISTA</span> COMEÇA AQUI.</h1><p>Crie sua conta e conecte-se à comunidade. Sua matrícula e seu plano serão administrados pela academia.</p></div><div class="auth-card register-card"><h2>Crie sua conta</h2><p class="muted">Cadastro exclusivo para alunos.</p>
      <?php form_open('register','register'); ?><div class="form-grid"><label class="span2">Nome completo<input name="full_name" required minlength="3" maxlength="120" placeholder="Seu nome"></label><label>E-mail<input name="email" type="email" required maxlength="190"></label><label>Data de nascimento<input name="birth_date" type="date" max="<?=date('Y-m-d')?>"></label><label>Telefone (opcional)<input name="phone" maxlength="25" placeholder="(00) 00000-0000"></label><label>Objetivo (opcional)<input name="fitness_goal" maxlength="160" placeholder="Ex.: melhorar condicionamento"></label><label>Senha<input name="password" type="password" required minlength="10" autocomplete="new-password"></label><label>Confirmar senha<input name="password_confirm" type="password" required minlength="10" autocomplete="new-password"></label></div><label class="checkbox-line"><input type="checkbox" name="privacy_accepted" required>Li e aceito a <a href="<?=e(url('privacy'))?>" target="_blank">política de privacidade</a>.</label><button class="btn primary full">CRIAR MINHA CONTA →</button></form>
      <p class="form-foot">Já é aluno? <a href="<?=e(url('login'))?>">Entrar</a></p></div></section>
    <?php layout_end();
}
function render_privacy(): void {
    layout_start('Privacidade','privacy'); ?>
    <section class="prose-page"><p class="eyebrow">POLÍTICA DE PRIVACIDADE • MODELO ACADÊMICO</p><h1>Privacidade na Fit Zone</h1><p>Este projeto acadêmico registra nome, e-mail, senha protegida por hash, data de nascimento, matrícula, pagamentos administrativos, estatísticas físicas (peso, altura e estimativa de metabolismo basal) e dados de comunidade. Informações de treinos, alimentação, água e conversas com IA são tratadas como conteúdo privado do aluno, salvo publicação explícita no feed.</p><p>Senhas não são armazenadas em texto puro. O conteúdo marcado como privado não fica disponível na comunidade. A administração acessa apenas os dados necessários à gestão de matrículas e finanças. Se a integração de inteligência artificial for habilitada, perguntas e contexto mínimo de objetivo/idade/atividade serão transmitidos à Groq quando o aluno Plus solicitar explicitamente geração ou chat. Estatísticas de peso e altura ficam armazenadas no aplicativo e não são incluídas nos prompts de geração. Dados de saúde exigem proteção reforçada; evite informações clínicas no chat.</p><p>Para uso real, a academia responsável deverá adaptar esta política, definir controlador, canais de contato, bases legais, retenção, segurança, direitos dos titulares e regras específicas para menores de idade, conforme a LGPD. Não utilize dados pessoais reais em um ambiente de demonstração não protegido.</p><a class="btn outline" href="<?=e(url('register'))?>">Voltar ao cadastro</a></section>
    <?php layout_end();
}
function render_settings(string $mode): void {
    $u=require_role($mode==='admin'?'admin':'student');
    layout_start('Configurações','settings',$mode);
    ?><?php if ((int)$u['must_change_password']===1): ?><div class="notice"><b>ALTERAÇÃO OBRIGATÓRIA</b> — Esta conta recebeu uma senha temporária ou de demonstração. Troque-a para liberar as demais funcionalidades.</div><?php endif; ?>
    <div class="two-column"><section class="panel"><h2>Segurança da conta</h2><p class="muted">Altere sua senha periodicamente.</p>
      <?php form_open('update_password','settings'); ?><label>Senha atual<input type="password" name="current_password" required></label><label>Nova senha<input type="password" name="new_password" minlength="10" required></label><label>Confirmar nova senha<input type="password" name="confirm_new_password" minlength="10" required></label><button class="btn primary">Atualizar senha</button></form></section>
      <section class="panel"><h2>Dados da conta</h2><div class="details"><div><span>Nome</span><b><?=e($u['full_name'])?></b></div><div><span>E-mail</span><b><?=e($u['email'])?></b></div><div><span>Perfil</span><b><?=e($u['role'])?></b></div></div><hr><p class="muted small">Seus dados são armazenados no MySQL local. Para usar a plataforma publicamente, configure HTTPS, backups, políticas de retenção e avaliação de segurança.</p>
      <?php if ($mode==='student'): ?>
      <?php form_open('update_contact','settings'); ?><h3>Dados de contato</h3><p class="muted small">Altere seu e-mail de acesso ou telefone, confirmando sua senha.</p><label>E-mail<input type="email" name="email" value="<?=e($u['email'])?>" required></label><label>Telefone<input name="phone" maxlength="25" value="<?=e((string)scalar('SELECT phone FROM users WHERE id=?', [user_id()]))?>"></label><label>Senha atual<input type="password" name="current_password" required></label><button class="btn outline">Salvar contato</button></form><hr>
      <?php endif; ?>
      <?php if ($mode==='student' && !student_has_consent()): ?>
      <h3>Ative sua participação na comunidade</h3><p class="muted">Leia a política antes de usar o feed ou o assistente.</p>
      <?php form_open('accept_privacy','settings'); ?><label class="checkbox-line"><input type="checkbox" name="privacy_accepted" required>Li e aceito a <a href="<?=e(url('privacy'))?>" target="_blank">política de privacidade</a>.</label><button class="btn primary">Confirmar</button></form>
      <?php endif; ?></section></div>
    <?php layout_end($mode);
}
