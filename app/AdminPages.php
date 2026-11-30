<?php
declare(strict_types=1);

function render_dashboard(): void {
    require_role('admin');
    $active=(int)scalar("SELECT COUNT(DISTINCT user_id) FROM memberships WHERE status='active'");
    $memberships=(int)scalar('SELECT COUNT(*) FROM memberships');
    $pending=(int)scalar("SELECT COUNT(*) FROM invoices WHERE status='pending'");
    $overdue=(int)scalar("SELECT COUNT(DISTINCT m.user_id) FROM invoices i JOIN memberships m ON m.id=i.membership_id WHERE i.status='pending' AND i.due_date < CURDATE()");
    $revenue=(float)scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='confirmed'");
    $revenueMonth=(float)scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='confirmed' AND payment_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01') AND payment_date < DATE_FORMAT(CURDATE()+INTERVAL 1 MONTH,'%Y-%m-01')");
    $monthly=all("SELECT DATE_FORMAT(payment_date,'%Y-%m') AS period,SUM(amount) AS amount FROM payments WHERE status='confirmed' AND payment_date >= DATE_FORMAT(CURDATE()-INTERVAL 5 MONTH,'%Y-%m-01') GROUP BY period ORDER BY period");
    $bars=[];foreach ($monthly as $m) $bars[$m['period']]=(float)$m['amount'];
    $max=max(1.0, max($bars ?: [0.0]));
    $byPlans=all("SELECT p.name,COUNT(m.id) AS num FROM plans p LEFT JOIN memberships m ON p.id=m.plan_id AND m.status='active' GROUP BY p.id ORDER BY num DESC");
    $newStudents=all("SELECT id,full_name,email,created_at FROM users WHERE role='student' ORDER BY created_at DESC LIMIT 5");
    $due=all("SELECT i.*,u.full_name FROM invoices i JOIN memberships m ON m.id=i.membership_id JOIN users u ON u.id=m.user_id WHERE i.status='pending' ORDER BY i.due_date ASC LIMIT 7");
    $recent=all("SELECT p.*,u.full_name FROM payments p JOIN invoices i ON i.id=p.invoice_id JOIN memberships m ON m.id=i.membership_id JOIN users u ON u.id=m.user_id WHERE p.status='confirmed' ORDER BY p.payment_date DESC,p.id DESC LIMIT 5");
    $newRequests=(int)scalar("SELECT COUNT(*) FROM membership_requests WHERE status='pending'");
    layout_start('Visão geral','dashboard','admin'); ?>
    <div class="dashboard-intro"><div><span class="eyebrow">CONTROLE EM TEMPO REAL</span><h2>Uma visão completa da sua academia.</h2><p>Indicadores consultados diretamente do banco de dados.</p></div><a class="btn primary" href="<?=e(url('finance'))?>">VER FINANCEIRO ↗</a></div>
    <?php if($newRequests): ?><section class="panel urgent-request"><div><span class="eyebrow">NOVAS SOLICITAÇÕES</span><h2>🔔 <?=$newRequests?> <?= $newRequests===1?'aluno aguarda':'alunos aguardam' ?> sua análise</h2><p class="muted">Pedidos enviados no site. Aprove ou recuse pelo painel; a cobrança será criada após a aprovação.</p></div><a class="btn primary" href="<?=e(url('notifications'))?>">VER SOLICITAÇÕES →</a></section><?php endif; ?>
    <div class="stats-grid"><?php stat_card('Alunos ativos',(string)$active,'↗','Matrículas ativas'); stat_card('Total de matrículas',(string)$memberships,'▤','Histórico registrado'); stat_card('Mensalidades pendentes',(string)$pending,'◷','Inclui cobranças vencidas'); stat_card('Receita acumulada',money($revenue),'◈','Pagamentos confirmados'); stat_card('Receita do mês',money($revenueMonth),'▥','Competência por data de pagamento'); stat_card('Alunos inadimplentes',(string)$overdue,'!','Cobranças vencidas'); ?></div>
    <div class="two-column"><section class="panel"><div class="section-head"><h2>Recebimentos dos últimos 6 meses</h2><span class="pill">REALIZADO</span></div><div class="bar-chart">
      <?php for ($i=5;$i>=0;$i--): $period=date('Y-m',strtotime(date('Y-m-01')." -{$i} months")); $val=$bars[$period]??0; ?>
      <div class="bar-col"><span class="bar-value"><?=e(money($val))?></span><div class="bar-track"><div class="bar-fill" style="height:<?= max(2,round($val/$max*100))?>%"></div></div><small><?=e(date('m/Y',strtotime($period.'-01')))?></small></div>
      <?php endfor; ?></div></section><section class="panel"><div class="section-head"><h2>Distribuição por plano</h2><span class="pill">ATIVOS</span></div>
      <?php if (!$byPlans) empty_state('Nenhum plano','Crie planos para organizar os alunos.'); ?>
      <div class="plan-distribution"><?php foreach ($byPlans as $p): ?><div class="distribution-item"><div><b><?=e($p['name'])?></b><strong><?=e((string)$p['num'])?></strong></div><div class="progress-track"><span style="width:<?=max(1,round(100*(int)$p['num']/max(1,$active)))?>%"></span></div></div><?php endforeach; ?></div></section></div>
    <div class="two-column"><section class="panel"><div class="section-head"><h2>Próximos vencimentos / atrasos</h2><a href="<?=e(url('finance'))?>">Ver todos →</a></div><div class="table-scroll"><table><thead><tr><th>Aluno</th><th>Vencimento</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($due as $i): ?><tr><td><?=e($i['full_name'])?></td><td><?=date_br($i['due_date'])?></td><td><?=status_badge(invoice_status($i))?></td></tr><?php endforeach; ?>
      </tbody></table><?php if (!$due) empty_state('Sem cobranças em aberto','Gere as mensalidades na área Financeiro.'); ?></div></section>
      <section class="panel"><div class="section-head"><h2>Últimos cadastros</h2><a href="<?=e(url('students'))?>">Ver alunos →</a></div><div class="simple-list"><?php foreach ($newStudents as $s): ?><a class="list-item" href="<?=e(url('student_detail',['id'=>$s['id']]))?>"><span class="round-initial"><?=e(mb_substr($s['full_name'],0,1))?></span><span><b><?=e($s['full_name'])?></b><small><?=e($s['email'])?></small></span><span class="right muted"><?=date_br($s['created_at'])?></span></a><?php endforeach; ?><?php if (!$newStudents) empty_state('Sem alunos','Cadastre seu primeiro aluno.'); ?></div></section></div>
    <section class="panel"><div class="section-head"><h2>Pagamentos recentes</h2><a href="<?=e(url('finance'))?>">Ver histórico →</a></div><div class="table-scroll"><table><thead><tr><th>Aluno</th><th>Data</th><th>Forma</th><th>Valor</th></tr></thead><tbody>
    <?php foreach ($recent as $p): ?><tr><td><?=e($p['full_name'])?></td><td><?=date_br($p['payment_date'])?></td><td><?=e(strtoupper($p['payment_method']))?></td><td class="green bold"><?=money($p['amount'])?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php layout_end('admin');
}
function render_students(): void {
    require_role('admin');
    $term=trim((string)($_GET['q']??''));$plan=(int)($_GET['plan']??0);$state=(string)($_GET['state']??'');
    $where="u.role='student'";$args=[];
    if ($term!=='') { $where.=' AND (u.full_name LIKE ? OR u.email LIKE ?)';$args[]='%'.$term.'%';$args[]='%'.$term.'%'; }
    if ($plan>0) {$where.=' AND m.plan_id=?';$args[]=$plan;}
    if (in_array($state,['active','suspended','ended'],true)) {$where.=' AND m.status=?';$args[]=$state;}
    if ($state==='no_plan') $where.=' AND m.id IS NULL';
    $join=' LEFT JOIN memberships m ON m.id=(SELECT MAX(m2.id) FROM memberships m2 WHERE m2.user_id=u.id) LEFT JOIN plans p ON p.id=m.plan_id';
    $total=(int)scalar('SELECT COUNT(*) FROM users u'.$join.' WHERE '.$where,$args);
    $page=max(1,(int)($_GET['p']??1)); $offset=($page-1)*20;
    $rows=all('SELECT u.id,u.full_name,u.email,u.created_at,sp.avatar_path,p.name AS plan_name,m.status,m.start_date,m.monthly_price,(SELECT MIN(i.due_date) FROM invoices i WHERE i.membership_id=m.id AND i.status=\'pending\') AS next_due,(SELECT COUNT(*) FROM invoices i2 JOIN memberships m3 ON m3.id=i2.membership_id WHERE m3.user_id=u.id AND i2.status=\'pending\' AND i2.due_date<CURDATE()) AS overdue,(SELECT COUNT(*) FROM invoices i3 JOIN memberships m4 ON m4.id=i3.membership_id WHERE m4.user_id=u.id) AS issued_invoices FROM users u'.$join.' LEFT JOIN student_profiles sp ON sp.user_id=u.id WHERE '.$where.' ORDER BY u.created_at DESC LIMIT 20 OFFSET '.$offset,$args);
    $plans=all('SELECT id,name FROM plans ORDER BY name');
    layout_start('Alunos matriculados','students','admin'); ?>
    <div class="section-head header-actions"><p class="muted">Pesquise, acompanhe e administre matrículas de seus alunos.</p><button class="btn primary" data-open-modal="new-student">+ CADASTRAR ALUNO</button></div>
    <section class="panel"><form method="get" action="<?=e(base_path().'/index.php')?>" class="filters"><input type="hidden" name="page" value="students"><input type="search" name="q" value="<?=e($term)?>" placeholder="Buscar nome ou e-mail..."><select name="plan"><option value="0">Todos os planos</option><?php foreach ($plans as $p): ?><option value="<?=$p['id']?>" <?= $plan==(int)$p['id']?'selected':''?>><?=e($p['name'])?></option><?php endforeach; ?></select><select name="state"><option value="">Todos os status</option><option value="active" <?=$state==='active'?'selected':''?>>Ativas</option><option value="suspended" <?=$state==='suspended'?'selected':''?>>Suspensas</option><option value="ended" <?=$state==='ended'?'selected':''?>>Encerradas</option><option value="no_plan" <?=$state==='no_plan'?'selected':''?>>Sem plano</option></select><button class="btn outline">Filtrar</button></form>
    <div class="table-scroll"><table><thead><tr><th>Aluno</th><th>Plano</th><th>Mensalidade</th><th>Vencimento</th><th>Status</th><th>Financeiro</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><div class="user-cell"><?=image_markup($r['avatar_path'],'avatar sm')?><span><b><?=e($r['full_name'])?></b><small><?=e($r['email'])?></small></span></div></td><td><?=e($r['plan_name']??'Sem plano')?></td><td><?= $r['monthly_price']!==null?money($r['monthly_price']):'—'?></td><td><?=date_br($r['next_due'])?></td><td><?= $r['status']?status_badge($r['status']):'<span class="muted">Sem matrícula</span>'?></td><td><?=(int)$r['overdue']>0?status_badge('vencida'):status_badge('em dia')?></td><td><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><a class="table-link" href="<?=e(url('student_detail',['id'=>$r['id']]))?>">Ver ficha →</a><?php if (!(int)$r['issued_invoices']): ?><button type="button" class="btn danger tiny" data-open-modal="delete-student-<?=$r['id']?>">Excluir</button><?php else: ?><span class="muted small" title="Há cobranças emitidas; utilize Desativar conta na ficha.">Exclusão bloqueada</span><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div>
    <?php foreach ($rows as $r): if ((int)$r['issued_invoices']>0) continue; ?>
      <dialog class="modal" id="delete-student-<?=$r['id']?>"><div class="modal-head"><h2>Excluir conta definitivamente</h2><button type="button" data-close-modal="delete-student-<?=$r['id']?>">✕</button></div>
        <p><strong><?=e($r['full_name'])?></strong><br><span class="muted"><?=e($r['email'])?></span></p>
        <p class="muted">Apagará perfil, publicações, comentários, treinos, alimentação e demais dados do aluno. Não pode ser desfeito. Contas com cobranças emitidas não podem ser apagadas: devem ser desativadas.</p>
        <?php form_open('admin_delete_student','students',null,'data-confirm="Tem certeza? Esta exclusão é permanente e não pode ser desfeita."'); ?>
          <input type="hidden" name="student_id" value="<?=$r['id']?>">
          <label>Digite o e-mail completo do aluno para confirmar<input type="email" name="confirm_email" required autocomplete="off" placeholder="<?=e($r['email'])?>"></label>
          <label class="checkbox-line"><input type="checkbox" name="confirm_delete" value="yes" required> Entendo que a exclusão é permanente.</label>
          <button type="submit" class="btn danger full">Excluir conta permanentemente</button>
        </form>
      </dialog>
    <?php endforeach; ?>
    <?php if (!$rows) empty_state('Nenhum aluno encontrado','Tente outra busca ou cadastre um aluno.'); ?>
    <?php pagination($page,$total,'students',['q'=>$term,'plan'=>$plan,'state'=>$state]); ?></section>
    <dialog id="new-student" class="modal"><div class="modal-head"><h2>Novo aluno</h2><button type="button" data-close-modal="new-student">✕</button></div><p class="muted">Cadastro manual. Oriente o aluno a alterar a senha e aceitar a política de privacidade ao entrar.</p>
    <?php form_open('admin_add_student','students'); ?><label>Nome completo<input name="full_name" required minlength="3"></label><label>E-mail<input type="email" name="email" required></label><label>Senha temporária (10+ caracteres)<input type="password" name="password" required minlength="10"></label><label>Data de nascimento<input type="date" name="birth_date"></label><label>Telefone<input name="phone"></label><button class="btn primary full">Cadastrar aluno</button></form></dialog>
    <?php layout_end('admin');
}
function render_student_detail(): void {
    require_role('admin');$id=(int)($_GET['id']??0);
    $u=one("SELECT id,full_name,email,phone,active,created_at FROM users WHERE id=? AND role='student'",[$id]);
    if(!$u){http_response_code(404);layout_start('Aluno não localizado','students','admin');empty_state('Aluno não encontrado','Confira o código.');layout_end('admin');return;}
    $membership=one('SELECT m.*,p.name AS plan_name,o.term AS offer_term,t.full_name AS trainer_name FROM memberships m JOIN plans p ON p.id=m.plan_id LEFT JOIN plan_offers o ON o.id=m.offer_id LEFT JOIN personal_trainers t ON t.id=m.plus_trainer_id WHERE m.user_id=? ORDER BY m.id DESC LIMIT 1',[$id]);
    $offers=offers_available();$trainers=all('SELECT id,full_name FROM personal_trainers WHERE active=1 ORDER BY full_name');
    $invoices=all("SELECT i.*,py.payment_date FROM invoices i JOIN memberships m ON m.id=i.membership_id LEFT JOIN payments py ON py.invoice_id=i.id AND py.status='confirmed' WHERE m.user_id=? ORDER BY i.id DESC LIMIT 20",[$id]);
    $issuedInvoices=(int)scalar('SELECT COUNT(*) FROM invoices i JOIN memberships m ON m.id=i.membership_id WHERE m.user_id=?',[$id]);
    layout_start('Ficha do aluno','students','admin'); ?>
    <a href="<?=e(url('students'))?>" class="back-link">← Voltar aos alunos</a>
    <section class="panel"><div class="section-head"><div><p class="eyebrow">CADASTRO ADMINISTRATIVO</p><h2><?=e($u['full_name'])?></h2><p class="muted"><?=e($u['email'])?></p></div><span class="status <?=$u['active']?'success':'danger'?>"><?=$u['active']?'Conta ativa':'Conta desativada'?></span></div>
    <?php form_open('admin_update_student','student_detail',$id); ?><input type="hidden" name="student_id" value="<?=$id?>"><div class="form-grid"><label>Nome<input name="full_name" value="<?=e($u['full_name'])?>" required></label><label>E-mail<input type="email" name="email" value="<?=e($u['email'])?>" required></label><label>Telefone<input name="phone" value="<?=e($u['phone'])?>"></label></div><button class="btn outline">Salvar cadastro</button></form></section>
    <div class="two-column"><section class="panel"><h2>Segurança da conta</h2><p class="muted">Senhas são protegidas por hash irreversível: o administrador NÃO pode ver a senha antiga. Pode emitir uma senha temporária de uso único.</p>
       <?php form_open('admin_reset_student_password','student_detail',$id,'data-confirm="Redefinir a senha do aluno? A anterior deixará de funcionar."'); ?><input type="hidden" name="student_id" value="<?=$id?>"><button class="btn outline">Gerar nova senha temporária</button></form><hr>
       <?php form_open('admin_toggle_student','student_detail',$id,'data-confirm="Alterar acesso desta conta?"'); ?><input type="hidden" name="student_id" value="<?=$id?>"><button class="btn <?=$u['active']?'danger':'primary'?>"><?=$u['active']?'Desativar conta':'Reativar conta'?></button></form><hr>
       <h3>Excluir conta</h3>
       <?php if ($issuedInvoices > 0): ?>
         <p class="muted">A exclusão permanente está bloqueada: este aluno possui <?=$issuedInvoices?> cobrança(s) emitida(s). Para preservar o histórico financeiro, utilize <b>Desativar conta</b> acima.</p>
       <?php else: ?>
         <p class="muted">Exclui o cadastro e os dados vinculados (posts, treinos, refeições e mensagens). Esta ação não pode ser desfeita.</p>
         <button type="button" class="btn danger" data-open-modal="delete-student-detail">Excluir conta permanentemente</button>
       <?php endif; ?>
       </section>
       <section class="panel"><h2>Matrícula atual</h2><?php if($membership): ?><div class="details"><div><span>Plano</span><b><?=e($membership['plan_name'])?></b></div><div><span>Período</span><b><?=e($membership['offer_term']?term_label($membership['offer_term']):'Antigo')?></b></div><div><span>Valor cobrado</span><b><?=money($membership['monthly_price'])?></b></div><div><span>Status</span><b><?=e($membership['status'])?></b></div><div><span>Personal Plus</span><b><?=e($membership['trainer_name']??'Não contratado')?></b></div></div><?php form_open('admin_membership_status','student_detail',$id); ?><input type="hidden" name="membership_id" value="<?=$membership['id']?>"><label>Alterar situação<select name="status"><option value="active" <?=$membership['status']==='active'?'selected':''?>>Ativa</option><option value="suspended" <?=$membership['status']==='suspended'?'selected':''?>>Suspensa</option><option value="ended" <?=$membership['status']==='ended'?'selected':''?>>Encerrada</option></select></label><button class="btn outline">Salvar status</button></form><?php else: ?><p class="muted">Nenhuma matrícula atribuída.</p><?php endif; ?></section></div>
    <section class="panel"><h2>Atribuir / alterar plano presencialmente</h2><p class="muted small">O aluno só terá acesso após confirmação do pagamento no Financeiro. Os valores anteriores permanecem no histórico.</p>
      <?php form_open('admin_membership','student_detail',$id); ?><input type="hidden" name="student_id" value="<?=$id?>"><div class="form-grid"><label>Oferta<select name="offer_id" required><?php foreach($offers as $o): ?><option value="<?=$o['id']?>"><?=e($o['plan_name'].' — '.term_label($o['term']))?> — <?=money($o['price_total'])?></option><?php endforeach; ?></select></label><label>Vencimento (dia 1-28)<input name="billing_day" type="number" min="1" max="28" value="10" required></label><label>Data de início<input name="start_date" type="date" value="<?=date('Y-m-d')?>" required></label><label>Personal Plus (apenas plano Plus)<select name="trainer_id"><option value="">Sem personal</option><?php foreach($trainers as $t): ?><option value="<?=$t['id']?>"><?=e($t['full_name'])?></option><?php endforeach; ?></select></label></div><label class="checkbox-line"><input type="checkbox" name="plus_personal">Contratar adicional de R$ 40/mês (obrigatório selecionar um Personal Plus)</label><button class="btn primary">Salvar matrícula e emitir cobrança</button></form></section>
    <section class="panel"><h2>Histórico financeiro</h2><div class="table-scroll"><table><thead><tr><th>Competência</th><th>Valor</th><th>Vencimento</th><th>Pago em</th><th>Situação</th></tr></thead><tbody><?php foreach($invoices as $inv): ?><tr><td><?=e(date('m/Y',strtotime($inv['period_month'])))?></td><td><?=money($inv['amount'])?></td><td><?=date_br($inv['due_date'])?></td><td><?=date_br($inv['payment_date'])?></td><td><?=status_badge(invoice_status($inv))?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php if ($issuedInvoices === 0): ?>
    <dialog class="modal" id="delete-student-detail"><div class="modal-head"><h2>Excluir conta definitivamente</h2><button type="button" data-close-modal="delete-student-detail">✕</button></div>
      <p><b><?=e($u['full_name'])?></b> — <?=e($u['email'])?></p>
      <p class="muted">Isso exclui os dados sociais, de treino, alimentação, estatísticas e matrícula sem cobranças. Não há como desfazer.</p>
      <?php form_open('admin_delete_student','students',null,'data-confirm="Confirma a exclusão DEFINITIVA desta conta?"'); ?>
        <input type="hidden" name="student_id" value="<?=$id?>">
        <label>Digite o e-mail completo para confirmar<input type="email" name="confirm_email" required autocomplete="off" placeholder="<?=e($u['email'])?>"></label>
        <label class="checkbox-line"><input type="checkbox" name="confirm_delete" value="yes" required> Entendo que a exclusão é permanente.</label>
        <button type="submit" class="btn danger full">Sim, excluir a conta</button>
      </form>
    </dialog>
    <?php endif; ?>
    <?php layout_end('admin');
}
function render_plans(): void {
    require_role('admin');
    $offers=all("SELECT o.*,p.name AS plan_name,p.code AS plan_code,p.benefits,p.description FROM plan_offers o JOIN plans p ON p.id=o.plan_id WHERE p.code IN ('basic','pro','plus') ORDER BY FIELD(p.code,'basic','pro','plus'), FIELD(o.term,'monthly','semester','annual')");
    $plans=all("SELECT p.*,(SELECT COUNT(*) FROM memberships m WHERE m.plan_id=p.id AND m.status='active') AS active_students FROM plans p WHERE p.code IN ('basic','pro','plus') ORDER BY FIELD(p.code,'basic','pro','plus')");
    layout_start('Gerenciar planos','plans','admin'); ?>
    <div class="notice"><b>VALORES CONFIGURÁVEIS</b> — Mensal sem contrato: R$ 130 / 180 / 220. Semestral: R$ 599,40 / 720 / 900. Anual: R$ 1.198,80 / 1.100 / 1.300. Alguns valores são sugestões porque você ainda não definiu a tabela completa. Pagamentos já lançados não são modificados.</div>
    <div class="plan-grid"><?php foreach($plans as $p): ?><section class="plan-card"><p class="eyebrow">FIT ZONE</p><h2><?=e($p['name'])?></h2><p class="muted"><?=e($p['description'])?></p><div class="plan-benefits"><?=nl2br(e($p['benefits']))?></div><p class="muted small"><?=$p['active_students']?> matrículas ativas</p>
    <?php foreach($offers as $o): if($o['plan_id']!=$p['id'])continue; ?>
    <?php form_open('admin_update_offer','plans'); ?><input type="hidden" name="offer_id" value="<?=$o['id']?>"><label><?=e(term_label($o['term']))?> — total R$<input name="price_total" value="<?=e($o['price_total'])?>" required></label><label class="checkbox-line"><input type="checkbox" name="active" <?=$o['active']?'checked':''?>>Disponível</label><button class="btn outline small">Salvar preço</button></form><hr><?php endforeach; ?></section><?php endforeach; ?></div>
    <section class="panel"><div class="section-head"><h2>Solicitações dos alunos</h2><a class="btn primary small" href="<?=e(url('notifications'))?>">🔔 Abrir central de solicitações</a></div><p class="muted">Todos os pedidos feitos pelos alunos são analisados em uma única tela, separada dos preços.</p></section>
    <?php layout_end('admin');
}
function render_finance(): void {
    require_role('admin');
    $period=(string)($_GET['month']??date('Y-m'));$status=(string)($_GET['status']??'all');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$period)) $period=date('Y-m');
    $base=' FROM invoices i JOIN memberships m ON m.id=i.membership_id JOIN users u ON u.id=m.user_id JOIN plans pl ON pl.id=m.plan_id';
    $where=' WHERE i.period_month=?';$args=[$period.'-01'];
    if ($status==='paid') $where.=" AND i.status='paid'";
    elseif ($status==='overdue') $where.=" AND i.status='pending' AND i.due_date<CURDATE()";
    elseif ($status==='pending') $where.=" AND i.status='pending' AND i.due_date>=CURDATE()";
    elseif ($status==='canceled') $where.=" AND i.status='canceled'";
    $total=(int)scalar('SELECT COUNT(*)'.$base.$where,$args);
    $page=max(1,(int)($_GET['p']??1));$offset=($page-1)*20;
    $rows=all('SELECT i.*,u.full_name,m.user_id,pl.name AS plan_name,py.id AS payment_id,py.payment_date,py.payment_method'.$base." LEFT JOIN payments py ON py.invoice_id=i.id AND py.status='confirmed'".$where.' ORDER BY i.due_date DESC,i.id DESC LIMIT 20 OFFSET '.$offset,$args);
    $received=(float)scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='confirmed' AND payment_date>=? AND payment_date<?",[$period.'-01',date('Y-m-d',strtotime($period.'-01 +1 month'))]);
    $pending=(float)scalar("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status='pending' AND due_date>=CURDATE()");
    $overdue=(float)scalar("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status='pending' AND due_date<CURDATE()");
    $payments=all('SELECT py.*,i.period_month,u.full_name FROM payments py JOIN invoices i ON i.id=py.invoice_id JOIN memberships m ON m.id=i.membership_id JOIN users u ON u.id=m.user_id ORDER BY py.id DESC LIMIT 12');
    layout_start('Financeiro','finance','admin'); ?>
    <div class="section-head header-actions"><p class="muted">Mensalidades, recebimentos e registros de auditoria.</p><button class="btn primary" data-open-modal="gen-invoices">+ GERAR MENSALIDADES</button></div>
    <div class="stats-grid three"><?php stat_card('Recebido no mês selecionado',money($received),'↗','Pagamento efetivamente confirmado');stat_card('Total pendente',money($pending),'◷','Todas as competências, não vencidas');stat_card('Total vencido',money($overdue),'!','Todas as competências, em atraso');?></div>
    <section class="panel"><div class="section-head"><h2>Mensalidades</h2><span class="pill">MÊS <?=e($period)?></span></div><form method="get" action="<?=e(base_path().'/index.php')?>" class="filters"><input type="hidden" name="page" value="finance"><label class="filter-label">Competência<input type="month" name="month" value="<?=e($period)?>"></label><label class="filter-label">Situação<select name="status"><option value="all">Todas</option><?php foreach (['paid'=>'Pagas','pending'=>'Pendentes','overdue'=>'Vencidas','canceled'=>'Canceladas'] as $val=>$label): ?><option value="<?=$val?>" <?=$status===$val?'selected':''?>><?=$label?></option><?php endforeach; ?></select></label><button class="btn outline">Filtrar</button></form>
    <div class="table-scroll"><table><thead><tr><th>Aluno / Plano</th><th>Valor</th><th>Vencimento</th><th>Status</th><th>Gestão</th></tr></thead><tbody>
    <?php foreach ($rows as $i): ?><tr><td><b><?=e($i['full_name'])?></b><small class="table-sub"><?=e($i['plan_name'])?> • <?=date('m/Y',strtotime($i['period_month']))?></small></td><td><?=money($i['amount'])?></td><td><?=date_br($i['due_date'])?></td><td><?=status_badge(invoice_status($i))?></td><td><?php if ($i['status']==='pending'): ?><div class="inline-actions"><button class="btn primary tiny" data-open-modal="pay-<?=$i['id']?>">Receber</button><button class="btn ghost tiny" data-open-modal="edit-inv-<?=$i['id']?>">Corrigir</button>
    <?php form_open('admin_cancel_invoice','finance',null,'class="inline-form" data-confirm="Cancelar esta cobrança?"'); ?><input name="invoice_id" type="hidden" value="<?=$i['id']?>"><button class="btn danger tiny">Cancelar</button></form></div>
    <?php else: ?><span class="muted">—</span><?php endif; ?></td></tr>
    <?php if ($i['status']==='pending'): ob_start(); ?>
      <dialog class="modal" id="pay-<?=$i['id']?>"><div class="modal-head"><h2>Registrar recebimento</h2><button data-close-modal="pay-<?=$i['id']?>" type="button">✕</button></div><p><?=e($i['full_name'])?> • <?=money($i['amount'])?></p><?php form_open('admin_record_payment','finance'); ?><input name="invoice_id" type="hidden" value="<?=$i['id']?>"><label>Valor integral<input name="amount" value="<?=e($i['amount'])?>" required></label><label>Data do recebimento<input name="payment_date" type="date" value="<?=date('Y-m-d')?>" required></label><label>Forma<select name="payment_method"><option value="pix">Pix (registro manual)</option><option value="cash">Dinheiro</option><option value="card">Cartão</option><option value="transfer">Transferência</option><option value="other">Outra</option></select></label><label>Observações<input name="notes" maxlength="250"></label><button class="btn primary full">Confirmar pagamento registrado</button></form></dialog>
      <dialog class="modal" id="edit-inv-<?=$i['id']?>"><div class="modal-head"><h2>Corrigir lançamento</h2><button data-close-modal="edit-inv-<?=$i['id']?>" type="button">✕</button></div><?php form_open('admin_edit_invoice','finance'); ?><input name="invoice_id" type="hidden" value="<?=$i['id']?>"><label>Valor<input name="amount" value="<?=e($i['amount'])?>" required></label><label>Vencimento<input type="date" name="due_date" value="<?=e($i['due_date'])?>" required></label><button class="btn primary full">Salvar correção</button></form></dialog>
    <?php $financeModals = ($financeModals ?? '') . ob_get_clean(); endif; endforeach; ?></tbody></table></div><?= $financeModals ?? '' ?><?php if (!$rows) empty_state('Sem cobranças nesta seleção','Gere mensalidades ou selecione outro mês.'); ?><?php pagination($page,$total,'finance',['month'=>$period,'status'=>$status]); ?></section>
    <section class="panel"><div class="section-head"><h2>Últimas movimentações</h2><span class="pill">HISTÓRICO</span></div><div class="table-scroll"><table><thead><tr><th>Aluno</th><th>Data</th><th>Valor</th><th>Forma</th><th>Status</th><th>Ação</th></tr></thead><tbody>
    <?php foreach ($payments as $pay): ?><tr><td><?=e($pay['full_name'])?></td><td><?=date_br($pay['payment_date'])?></td><td><?=money($pay['amount'])?></td><td><?=e(ucfirst($pay['payment_method']))?></td><td><?=status_badge($pay['status']==='confirmed'?'confirmado':'cancelada')?></td><td><?php if ($pay['status']==='confirmed'): ?><?php form_open('admin_void_payment','finance',null,'data-confirm="Estornar este lançamento? Esta ação ficará registrada na auditoria."'); ?><input name="payment_id" type="hidden" value="<?=$pay['id']?>"><button class="btn ghost tiny">Estornar</button></form><?php else: ?><span class="muted">Estornado</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <dialog class="modal" id="gen-invoices"><div class="modal-head"><h2>Gerar mensalidades</h2><button data-close-modal="gen-invoices" type="button">✕</button></div><p class="muted">Gera cobrança para cada matrícula ativa elegível, sem duplicar a mesma competência.</p><?php form_open('admin_generate_invoices','finance'); ?><label>Mês de referência<input name="period_month" type="month" value="<?=date('Y-m')?>" required></label><button class="btn primary full">Gerar cobranças</button></form></dialog>
    <?php layout_end('admin');
}

function render_personal_plus(): void {
    require_role('admin');
    $trainers=all('SELECT * FROM personal_trainers ORDER BY full_name');
    $slots=all("SELECT s.*,t.full_name,(SELECT COUNT(*) FROM personal_bookings b WHERE b.slot_id=s.id AND b.status='booked') AS reserved FROM personal_slots s JOIN personal_trainers t ON t.id=s.trainer_id WHERE s.starts_at>=NOW() ORDER BY s.starts_at ASC LIMIT 100");
    $bookings=all("SELECT b.id,s.starts_at,t.full_name AS trainer_name,u.full_name AS student_name FROM personal_bookings b JOIN personal_slots s ON s.id=b.slot_id JOIN personal_trainers t ON t.id=s.trainer_id JOIN memberships m ON m.id=b.membership_id JOIN users u ON u.id=m.user_id WHERE b.status='booked' AND s.starts_at>=NOW() ORDER BY s.starts_at LIMIT 100");
    layout_start('Personal Plus','personal_plus','admin'); ?>
    <div class="notice"><b>ATENDIMENTO EXCLUSIVO</b> — O adicional custa R$ 40/mês e é exclusivo de alunos Plus. Cada horário tem capacidade definida entre 1 e 3 alunos, validada no servidor com bloqueio transacional.</div>
    <div class="two-column"><section class="panel"><h2>Cadastrar personal</h2><?php form_open('admin_add_trainer','personal_plus'); ?><label>Nome do profissional<input name="full_name" required maxlength="120"></label><button class="btn primary">Cadastrar personal</button></form><hr><h3>Profissionais cadastrados</h3><?php foreach($trainers as $t): ?><p><b><?=e($t['full_name'])?></b></p><?php endforeach; ?></section>
    <section class="panel"><h2>Criar atendimento</h2><?php form_open('admin_add_slot','personal_plus'); ?><label>Personal<select name="trainer_id" required><option value="">Escolha</option><?php foreach($trainers as $t): if(!$t['active']) continue; ?><option value="<?=$t['id']?>"><?=e($t['full_name'])?></option><?php endforeach; ?></select></label><label>Data e hora (início em hora cheia)<input type="datetime-local" name="starts_at" required step="3600"></label><label>Vagas por horário<select name="capacity"><option value="1">1 aluno — exclusivo</option><option value="2">2 alunos</option><option value="3">3 alunos</option></select></label><button class="btn primary" <?=$trainers?'':'disabled'?>>Publicar horário</button></form></section></div>
    <section class="panel"><h2>Horários e ocupação</h2><div class="table-scroll"><table><thead><tr><th>Personal</th><th>Horário (60 min)</th><th>Reservas</th><th>Capacidade</th></tr></thead><tbody><?php foreach($slots as $s): ?><tr><td><?=e($s['full_name'])?></td><td><?=datetime_br($s['starts_at'])?></td><td><?=$s['reserved']?></td><td><?=$s['capacity']?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="panel"><h2>Alunos agendados</h2><div class="table-scroll"><table><thead><tr><th>Aluno</th><th>Personal</th><th>Horário</th></tr></thead><tbody><?php foreach($bookings as $b): ?><tr><td><?=e($b['student_name'])?></td><td><?=e($b['trainer_name'])?></td><td><?=datetime_br($b['starts_at'])?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php layout_end('admin');
}

/** Central de pedidos visível apenas para o administrador. */
function render_notifications(): void {
    require_role('admin');
    $requests=all("SELECT r.id,r.plus_personal,r.requested_at,u.full_name,u.email,p.name AS plan_name,o.term,o.price_total
        FROM membership_requests r
        JOIN users u ON u.id=r.user_id
        JOIN plan_offers o ON o.id=r.offer_id
        JOIN plans p ON p.id=o.plan_id
        WHERE r.status='pending' ORDER BY r.requested_at DESC,r.id DESC LIMIT 100");
    $trainers=all('SELECT id,full_name FROM personal_trainers WHERE active=1 ORDER BY full_name');
    layout_start('Solicitações de planos','notifications','admin'); ?>
    <div class="request-hero"><div><p class="eyebrow">PEDIDOS DOS ALUNOS</p><h2><?=count($requests)?> <?=count($requests)===1?'solicitação pendente':'solicitações pendentes'?></h2><p>Assim que o aluno solicitar um plano, ele aparecerá aqui. A lista é atualizada ao abrir esta página e o sino avisa sobre novos pedidos.</p></div><a class="btn outline" href="<?=e(url('notifications'))?>">↻ Atualizar pedidos</a></div>
    <section class="panel">
      <?php if (!$requests) empty_state('Tudo em dia!','Nenhuma solicitação aguardando sua análise.'); ?>
      <?php foreach ($requests as $r): $fullTotal=(float)$r['price_total']+((int)$r['plus_personal']?40*term_months($r['term']):0); ?>
        <div class="request-entry">
          <div class="request-person"><span class="request-avatar"><?=e(mb_strtoupper(mb_substr($r['full_name'],0,1)))?></span><div><strong><?=e($r['full_name'])?></strong><small><?=e($r['email'])?></small><small>Enviado em <?=datetime_br($r['requested_at'])?></small></div></div>
          <div class="request-brief"><span class="tag"><?=e($r['plan_name'])?></span><span><?=e(term_label($r['term']))?></span><strong><?=money($fullTotal)?></strong><?php if ($r['plus_personal']): ?><span class="tag">Personal Plus incluído</span><?php endif; ?></div>
          <?php form_open('admin_process_request','notifications',null,'class="request-approve-form"'); ?>
            <input type="hidden" name="request_id" value="<?=$r['id']?>">
            <input type="hidden" name="start_date" value="<?=date('Y-m-d')?>">
            <input type="hidden" name="billing_day" value="10">
            <?php if ($r['plus_personal']): ?><label>Personal Plus responsável
              <select name="trainer_id" required><option value="">Escolha o profissional</option><?php foreach($trainers as $t): ?><option value="<?=$t['id']?>"><?=e($t['full_name'])?></option><?php endforeach; ?></select></label>
              <?php if(!$trainers): ?><p class="muted small">Cadastre um Personal Plus antes de aprovar este pedido.</p><?php endif; ?>
            <?php endif; ?>
            <div class="request-buttons"><button class="btn primary small" type="submit" name="decision" value="approve" <?=$r['plus_personal']&&!$trainers?'disabled':''?>>✓ Aprovar</button><button class="btn outline small" type="submit" name="decision" value="reject" formnovalidate data-confirm="Recusar esta solicitação?">Recusar</button></div>
          </form>
        </div>
      <?php endforeach; ?>
    </section>
    <p class="muted small">Ao aprovar, o sistema cria uma cobrança pendente. Os recursos do plano só serão liberados depois que o pagamento for registrado no Financeiro.</p>
    <?php layout_end('admin');
}

/** Aviso em quase tempo real, sem serviço externo de notificações. */
function render_notification_count(): never {
    require_role('admin');
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    $count=(int)scalar("SELECT COUNT(*) FROM membership_requests WHERE status='pending'");
    echo json_encode(['pending'=>$count],JSON_UNESCAPED_UNICODE);
    exit;
}
