<?php
declare(strict_types=1);

function student_page_guard(string $page,string $title): bool {
    require_role('student');
    if (!student_has_consent()) {
        layout_start('Privacidade','settings','student');
        echo '<section class="panel"><h2>Antes de continuar</h2><p>Leia e aceite a política de privacidade.</p><a class="btn primary" href="'.e(url('settings')).'">Abrir configurações</a></section>';
        layout_end('student');return false;
    }
    if (!has_onboard()) redirect('onboarding');
    if ($page==='profile') return true;
    $tier=tier_code(current_membership_for());
    $feature=match($page){'workouts','meals','progress'=>'manual','ai'=>'ai',default=>'community'};
    if (!tier_has($tier,$feature)) {
        layout_start($title,$page,'student');
        echo '<section class="panel upgrade-panel"><p class="eyebrow">RECURSO DO PLANO</p><h2>Amplie sua Fit Zone</h2><p>Seu plano atual não libera '.e(feature_name($feature)).'. Veja os benefícios do Pro e Plus e escolha a assinatura adequada.</p><a class="btn primary" href="'.e(url('membership')).'">Ver planos e valores →</a></section>';
        layout_end('student');return false;
    }
    return true;
}
function render_feed(): void {
    if (!student_page_guard('feed','Comunidade')) return;
    $page=max(1,(int)($_GET['p']??1));$offset=($page-1)*15;
    $total=(int)scalar("SELECT COUNT(*) FROM posts WHERE visibility='community' OR user_id=?",[user_id()]);
    $posts=all("SELECT p.*,u.full_name,sp.username,sp.avatar_path,(SELECT COUNT(*) FROM post_likes l WHERE l.post_id=p.id) AS likes,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS comments_count,EXISTS(SELECT 1 FROM post_likes l2 WHERE l2.post_id=p.id AND l2.user_id=?) AS liked FROM posts p JOIN users u ON u.id=p.user_id JOIN student_profiles sp ON sp.user_id=p.user_id WHERE (p.visibility='community' OR p.user_id=?) AND u.active=1 ORDER BY p.created_at DESC,p.id DESC LIMIT 15 OFFSET ".$offset,[user_id(),user_id()]);
    $sessions=tier_has(tier_code(current_membership_for()),'manual') ? all('SELECT s.id,s.performed_at,p.title FROM workout_sessions s LEFT JOIN workout_plans p ON p.id=s.workout_plan_id WHERE s.user_id=? ORDER BY s.id DESC LIMIT 15',[user_id()]) : [];
    $profile=one('SELECT avatar_path,username FROM student_profiles WHERE user_id=?',[user_id()]);
    layout_start('Comunidade Fit Zone','feed','student'); ?>
    <div class="feed-layout"><div class="feed-main"><section class="panel create-post"><div class="section-head"><h2>Compartilhe sua evolução</h2><span class="pill">COMUNIDADE</span></div><div class="compose-row"><?=image_markup($profile['avatar_path'])?><button class="compose-trigger" data-open-modal="new-post">O que você conquistou hoje? <span>+</span></button></div><div class="compose-actions"><span>▧ Foto do treino</span><span>◷ Atividade</span><span>✦ Conquista</span></div></section>
    <div class="section-head feed-section"><h2>Feed da comunidade</h2><span class="muted small"><?=$total?> publicações disponíveis</span></div>
    <?php foreach ($posts as $p): ?>
      <article class="post-card"><div class="post-head"><a href="<?=e(url('member_profile',['id'=>$p['user_id']]))?>"><?=image_markup($p['avatar_path'])?></a><div class="post-author"><a href="<?=e(url('member_profile',['id'=>$p['user_id']]))?>"><strong><?=e($p['full_name'])?></strong></a><small>@<?=e($p['username'])?> · <?=datetime_br($p['created_at'])?></small></div><?php if ($p['visibility']==='private'): ?><span class="status warning">Privado</span><?php endif; ?><?php if ((int)$p['user_id']===user_id()): ?><button class="more-button" data-open-modal="edit-post-<?=$p['id']?>" aria-label="Editar publicação">•••</button><?php endif; ?></div>
      <?php if ($p['caption']!==''): ?><p class="post-caption"><?=nl2br(e($p['caption']))?></p><?php endif; ?>
      <?php if ($p['image_path']): ?><img class="post-image" src="<?=e(image_src($p['image_path']))?>" alt="Imagem compartilhada na atividade" loading="lazy"><?php endif; ?>
      <?php if ($p['muscle_group'] || $p['duration_minutes'] || $p['distance_km'] || $p['calories_estimate']): ?><div class="workout-tags"><?php if ($p['muscle_group']): ?><span>◉ <?=e($p['muscle_group'])?></span><?php endif; ?><?php if ($p['duration_minutes']): ?><span>◷ <?=$p['duration_minutes']?> min</span><?php endif; ?><?php if ($p['distance_km']): ?><span>↗ <?=e($p['distance_km'])?> km</span><?php endif; ?><?php if ($p['calories_estimate']): ?><span>✦ <?=$p['calories_estimate']?> kcal estimadas pelo aluno</span><?php endif; ?></div><?php endif; ?>
      <div class="post-stats"><span><?=$p['likes']?> curtidas</span><span><?=$p['comments_count']?> comentários</span></div><div class="post-actions">
      <?php form_open('student_toggle_like','feed'); ?><input type="hidden" name="post_id" value="<?=$p['id']?>"><button class="post-action <?=$p['liked']?'liked':''?>" type="submit"><?=$p['liked']?'♥':'♡'?> Curtir</button></form><span class="post-action">◫ Comentar</span></div>
      <?php $comments=all('SELECT c.*,u.full_name,sp.avatar_path FROM comments c JOIN users u ON u.id=c.user_id JOIN student_profiles sp ON sp.user_id=c.user_id WHERE c.post_id=? ORDER BY c.id DESC LIMIT 5',[$p['id']]); foreach (array_reverse($comments) as $c): ?>
      <div class="comment-row"><?=image_markup($c['avatar_path'],'avatar xs')?><div class="comment-body"><b><?=e($c['full_name'])?></b> <?=e($c['body'])?></div><?php if ((int)$c['user_id']===user_id()): ?><?php form_open('student_delete_comment','feed'); ?><input type="hidden" name="comment_id" value="<?=$c['id']?>"><button class="icon-button" aria-label="Excluir meu comentário">✕</button></form><?php endif; ?></div>
      <?php endforeach; ?>
      <?php form_open('student_comment','feed',null,'class="comment-form"'); ?><input type="hidden" name="post_id" value="<?=$p['id']?>"><input name="body" maxlength="700" required placeholder="Escreva um comentário..."><button class="btn primary tiny">Enviar</button></form>
      </article>
      <?php if ((int)$p['user_id']===user_id()): ?><dialog id="edit-post-<?=$p['id']?>" class="modal"><div class="modal-head"><h2>Editar publicação</h2><button data-close-modal="edit-post-<?=$p['id']?>" type="button">✕</button></div><?php form_open('student_save_post','feed',null,'enctype="multipart/form-data"'); ?><input name="post_id" type="hidden" value="<?=$p['id']?>"><label>Legenda<textarea name="caption" rows="5"><?=e($p['caption'])?></textarea></label><label>Visibilidade<select name="visibility"><option value="community" <?=$p['visibility']==='community'?'selected':''?>>Comunidade</option><option value="private" <?=$p['visibility']==='private'?'selected':''?>>Apenas eu</option></select></label><label>Trocar imagem (opcional)<input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label><button class="btn primary full">Salvar alterações</button></form><hr><?php form_open('student_delete_post','feed',null,'data-confirm="Excluir esta publicação?"'); ?><input name="post_id" type="hidden" value="<?=$p['id']?>"><button class="btn danger full">Excluir publicação</button></form></dialog><?php endif; ?>
    <?php endforeach; ?><?php if (!$posts) empty_state('O feed está vazio','Seja a primeira pessoa a compartilhar uma conquista.'); ?><?php pagination($page,$total,'feed'); ?></div>
    <aside class="feed-side"><div class="panel sticky-panel"><p class="eyebrow">SEU PROGRESSO</p><h2>Cada treino conta.</h2><p class="muted">Uma comunidade feita para registrar momentos reais de evolução.</p><div class="motivational-mark">F<span>✦</span></div><a class="btn primary full" href="<?=e(url('membership'))?>">CONHEÇA OS PLANOS ↗</a></div></aside></div>
    <dialog id="new-post" class="modal"><div class="modal-head"><h2>Nova publicação</h2><button type="button" data-close-modal="new-post">✕</button></div>
      <?php form_open('student_save_post','feed',null,'enctype="multipart/form-data"'); ?><label>O que você quer compartilhar?<textarea name="caption" rows="5" maxlength="1800" placeholder="Hoje foi dia de superar meus limites..."></textarea></label><label>Foto da atividade (máx. 4 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><?php if(tier_has(tier_code(current_membership_for()),'manual')): ?><div class="form-grid"><label>Grupo muscular<input name="muscle_group" maxlength="80" placeholder="Ex.: Costas"></label><label>Duração (min)<input type="number" name="duration_minutes" min="1" max="1440"></label><label>Distância (km)<input type="number" name="distance_km" min="0" max="9999" step="0.01"></label><label>Calorias (estimativa própria)<input type="number" name="calories_estimate" min="0" max="20000"></label></div><label>Vincular a treino (opcional)<select name="workout_session_id"><option value="0">Sem vínculo</option><?php foreach ($sessions as $s): ?><option value="<?=$s['id']?>"><?=e($s['title']??'Treino livre')?> — <?=datetime_br($s['performed_at'])?></option><?php endforeach; ?></select></label><?php endif; ?><label>Quem pode ver?<select name="visibility"><option value="community">Comunidade Fit Zone</option><option value="private">Só eu</option></select></label><button class="btn primary full">Publicar no feed</button></form></dialog>
    <?php layout_end('student');
}
function render_workouts(): void {
    if (!student_page_guard('workouts','Meus treinos')) return;
    $plans=all('SELECT * FROM workout_plans WHERE user_id=? ORDER BY id DESC',[user_id()]);
    $exercises=all('SELECT id,name,muscle_group FROM exercises ORDER BY muscle_group,name');
    $sessions=all('SELECT s.*,p.title FROM workout_sessions s LEFT JOIN workout_plans p ON p.id=s.workout_plan_id WHERE s.user_id=? ORDER BY s.performed_at DESC LIMIT 20',[user_id()]);
    $days=[1=>'Segunda',2=>'Terça',3=>'Quarta',4=>'Quinta',5=>'Sexta',6=>'Sábado',7=>'Domingo'];
    $isPlus=tier_code(current_membership_for())==='plus';
    layout_start('Meus treinos','workouts','student'); ?>
    <div class="notice"><b>TREINOS SIMPLIFICADOS</b> — Crie uma rotina inteira de uma vez, incluindo os exercícios. As sugestões de IA são educativas e exigem revisão por profissional de educação física antes de serem adotadas.</div>
    <div class="two-column plan-choice-cards">
       <section class="panel"><p class="eyebrow">OPÇÃO 1 • PRO E PLUS</p><h2>Montar meu treino</h2><p class="muted">Escolha o dia, exercícios, séries e repetições em um único formulário.</p><button class="btn primary" data-open-modal="quick-workout">+ Montar treino</button></section>
       <section class="panel"><p class="eyebrow">OPÇÃO 2 • PLUS</p><h2>Treino sugerido pela IA</h2><p class="muted">A Groq monta uma sugestão inicial usando seus objetivos e o catálogo da academia.</p>
       <?php if ($isPlus): ?>
       <button type="button" class="btn primary" data-open-modal="ai-workout-wizard" <?=(trim(env('GROQ_API_KEY'))==='' || (age_years(current_user()['birth_date']??null)??0)<18)?'disabled':''?>>✧ Personalizar com IA →</button>
       <?php if (trim(env('GROQ_API_KEY'))===''): ?><p class="muted small">Configure GROQ_API_KEY no .env para ativar.</p><?php elseif ((age_years(current_user()['birth_date']??null)??0)<18): ?><p class="muted small">A geração personalizada é exclusiva para maiores de 18 anos.</p><?php else: ?><p class="muted small">Responda algumas perguntas e receba uma rotina semanal salva em seus treinos.</p><?php endif; ?>
       <?php else: ?><a class="btn outline" href="<?=e(url('membership'))?>">Conhecer plano Plus</a><?php endif; ?></section>
    </div>
    <div class="section-head"><h2>Minha lista de treinos</h2><span class="pill"><?=count($plans)?> ROTINAS</span></div>
    <div class="workout-grid">
    <?php foreach($plans as $plan): $items=all('SELECT i.*,e.name FROM workout_plan_items i JOIN exercises e ON e.id=i.exercise_id WHERE workout_plan_id=? ORDER BY sort_order,id',[$plan['id']]); ?>
    <section class="panel workout-card"><div class="section-head"><span class="pill"><?=e($days[(int)$plan['day_of_week']]??'Dia livre')?></span><span class="status warning"><?=($plan['source']??'manual')==='ai'?'✧ IA · não revisado':'Manual · não revisado'?></span></div>
      <h2><?=e($plan['title'])?></h2><p class="muted small"><?=e($plan['description'])?></p>
      <?php foreach($items as $i): ?><div class="exercise-item"><div class="exercise-icon">◈</div><div><b><?=e($i['name'])?></b><small><?=e((string)$i['sets'])?> × <?=e($i['reps'])?> · <?=e((string)$i['rest_seconds'])?>s pausa</small></div></div><?php endforeach; ?>
      <div class="workout-actions"><button class="btn primary" data-open-modal="finish-<?=$plan['id']?>" <?=$items?'':'disabled'?>>✓ Registrar treino feito</button><?php form_open('student_delete_workout','workouts',null,'data-confirm="Excluir esta rotina? Os registros antigos permanecem."'); ?><input type="hidden" name="workout_plan_id" value="<?=$plan['id']?>"><button class="btn danger small">Excluir</button></form></div>
    </section>
    <dialog class="modal" id="finish-<?=$plan['id']?>"><div class="modal-head"><h2>Concluir <?=e($plan['title'])?></h2><button data-close-modal="finish-<?=$plan['id']?>" type="button">✕</button></div><?php form_open('student_log_workout','workouts'); ?><input name="workout_plan_id" type="hidden" value="<?=$plan['id']?>"><label>Duração (minutos)<input type="number" name="duration_minutes" min="1" max="1440" required></label><?php foreach($items as $i): ?><p class="eyebrow"><?=e($i['name'])?></p><div class="form-grid"><label>Repetições realizadas<input name="reps_<?=$i['id']?>" placeholder="Ex.: 3 × 10"></label><label>Carga (kg)<input name="load_<?=$i['id']?>" type="number" min="0" step="0.5"></label></div><?php endforeach; ?><label>Observações<textarea name="notes" rows="2"></textarea></label><label class="checkbox-line"><input type="checkbox" name="share_post">Também publicar no feed</label><button class="btn primary full">Concluir e salvar</button></form></dialog>
    <?php endforeach; ?>
    <?php if (!$plans) empty_state('Nenhuma rotina por enquanto','Escolha uma das duas opções acima para começar.'); ?>
    </div>
    <section class="panel"><h2>Histórico recente</h2><div class="table-scroll"><table><thead><tr><th>Treino</th><th>Data</th><th>Duração</th></tr></thead><tbody><?php foreach($sessions as $s): ?><tr><td><?=e($s['title']??'Treino registrado')?></td><td><?=datetime_br($s['performed_at'])?></td><td><?=(int)$s['duration_minutes']?> min</td></tr><?php endforeach; ?></tbody></table></div><?php if(!$sessions) empty_state('Sem histórico','Quando concluir um treino, ele aparecerá aqui.'); ?></section>
    <?php if ($isPlus): ?>
    <dialog class="modal modal-wide wizard-modal" id="ai-workout-wizard" aria-labelledby="ai-wizard-title">
      <div class="modal-head"><div><p class="eyebrow">FIT ZONE AI • PERSONALIZAÇÃO</p><h2 id="ai-wizard-title">Monte sua semana com IA</h2></div><button type="button" data-close-modal="ai-workout-wizard" aria-label="Fechar">✕</button></div>
      <p class="muted small">Conte como você gosta de treinar. A Groq organizará os dias e sugerirá séries, repetições e pausas. É uma proposta educativa, não uma prescrição profissional.</p>
      <?php form_open('ai_generate_workout','workouts',null,'id="ai-workout-form" class="wizard-form"'); ?>
        <div class="wizard-progress" aria-label="Preferências do treino"><span class="wizard-step-dot active">1</span><span class="wizard-progress-line"></span><span class="wizard-step-dot">2</span></div>
        <div class="wizard-step" data-wizard-step="0">
          <p class="eyebrow">ETAPA 1 DE 2</p><h3>Qual é o seu objetivo?</h3>
          <div class="goal-grid">
            <label class="goal-choice"><input type="radio" name="goal" value="strength" required><span class="goal-choice-content"><b>🏋️ Força</b><small>Menos repetições, pausas maiores e foco na técnica</small></span></label>
            <label class="goal-choice"><input type="radio" name="goal" value="hypertrophy"><span class="goal-choice-content"><b>💪 Hipertrofia</b><small>Volume equilibrado para desenvolver musculatura</small></span></label>
            <label class="goal-choice"><input type="radio" name="goal" value="weight_loss"><span class="goal-choice-content"><b>🚶 Condicionamento e controle do peso</b><small>Musculação com sugestão de cardio adequado</small></span></label>
            <label class="goal-choice"><input type="radio" name="goal" value="endurance"><span class="goal-choice-content"><b>⚡ Resistência</b><small>Mais continuidade e esforço moderado</small></span></label>
            <label class="goal-choice"><input type="radio" name="goal" value="conditioning"><span class="goal-choice-content"><b>♥ Saúde e disposição</b><small>Rotina variada com foco em consistência</small></span></label>
          </div>
          <div class="form-grid wizard-form-grid"><label>Dias por semana<select name="training_days" required><option value="">Selecione</option><option value="1">1 dia</option><option value="2">2 dias</option><option value="3" selected>3 dias</option><option value="4">4 dias</option><option value="5">5 dias</option><option value="6">6 dias</option></select></label><label>Seu nível<select name="level" required><option value="beginner">Iniciante</option><option value="intermediate" selected>Intermediário</option><option value="advanced">Avançado</option></select></label></div>
          <div class="wizard-footer"><span class="muted small">Suas escolhas serão usadas apenas para montar esta sugestão.</span><button type="button" class="btn primary" data-wizard-next>Continuar →</button></div>
        </div>
        <div class="wizard-step" data-wizard-step="1" hidden>
          <p class="eyebrow">ETAPA 2 DE 2</p><h3>Como você prefere treinar?</h3>
          <div class="form-grid wizard-form-grid">
            <label>Tempo disponível por dia<select name="duration" required><option value="30">30 minutos</option><option value="45">45 minutos</option><option value="60" selected>60 minutos</option><option value="75">75 minutos</option></select></label>
            <label>Equipamentos<select name="equipment" required><option value="full">Academia completa</option><option value="machines">Preferência por aparelhos</option><option value="mixed">Aparelhos e pesos livres</option></select></label>
            <label>Grupos que deseja priorizar<select name="focus" required><option value="balanced">Equilíbrio geral</option><option value="upper">Parte superior</option><option value="lower">Pernas e glúteos</option><option value="fullbody">Corpo inteiro por sessão</option></select></label>
            <label>Cardio<select name="cardio" required><option value="auto">Deixar a IA sugerir</option><option value="before">Prefiro antes</option><option value="after">Prefiro depois</option><option value="none">Não incluir cardio</option></select></label>
            <label class="span2">Preferência de impacto<select name="impact" required><option value="regular">Movimentos variados</option><option value="low">Prefiro baixo impacto</option></select></label>
          </div>
          <div class="wizard-summary" data-workout-summary aria-live="polite">Seu plano terá 3 dias por semana.</div>
          <div class="notice muted small">Se estiver com dor, lesão ou restrição médica, procure orientação presencial antes de seguir a sugestão. Não informe dados médicos neste formulário.</div>
          <div class="wizard-footer"><button type="button" class="btn outline" data-wizard-back>← Voltar</button><button type="submit" class="btn primary" data-workout-submit>✧ Gerar minha semana</button></div>
        </div>
        <div class="wizard-loading" id="ai-workout-loading" aria-live="polite" hidden>
          <div class="ai-generation-orb" aria-hidden="true">✧</div><h3>Preparando sua semana de treinos</h3><p data-loading-message>Consultando o modelo da Groq e organizando suas preferências…</p>
          <div class="loading-bar"><span></span></div><small>Não feche esta janela enquanto a solicitação estiver em andamento.</small>
        </div>
      </form>
    </dialog>
    <?php endif; ?>
    <dialog class="modal modal-wide" id="quick-workout"><div class="modal-head"><h2>Monte um treino em 3 passos</h2><button data-close-modal="quick-workout" type="button">✕</button></div>
    <?php form_open('student_quick_workout','workouts'); ?>
      <p class="eyebrow">1. NOME E DIA</p><label>Nome<input name="title" required minlength="3" maxlength="120" placeholder="Ex.: Treino A — Peito e tríceps"></label><label>Dia da semana<select name="day_of_week"><option value="">Flexível</option><?php foreach($days as $n=>$d): ?><option value="<?=$n?>"><?=$d?></option><?php endforeach; ?></select></label>
      <p class="eyebrow">2. SELECIONE OS EXERCÍCIOS</p><div id="quick-exercises">
      <div class="quick-exercise-row"><label>Exercício<select name="exercise_ids[]" required><?php foreach($exercises as $ex): ?><option value="<?=$ex['id']?>"><?=e($ex['muscle_group'].' — '.$ex['name'])?></option><?php endforeach; ?></select></label><div class="quick-exercise-values"><label>Séries<input type="number" name="sets_list[]" min="1" max="10" value="3" required></label><label>Repetições<input name="reps_list[]" value="10" maxlength="30" required></label><label>Descanso (s)<input type="number" name="rest_list[]" value="60" min="0" max="1800" required></label></div><button type="button" class="btn ghost small" data-remove-exercise>Remover</button></div>
      </div><button type="button" class="btn outline" data-add-exercise>+ Adicionar exercício</button>
      <p class="eyebrow" style="margin-top:20px">3. SALVE A ROTINA</p><label>Observações (opcional)<textarea name="description" rows="2"></textarea></label><button class="btn primary full" <?=$exercises?'':'disabled'?>>Salvar treino completo</button>
    </form></dialog>
    <?php layout_end('student');
}
function meal_label(string $key): string { return ['breakfast'=>'Café da manhã','morning_snack'=>'Lanche da manhã','lunch'=>'Almoço','afternoon_snack'=>'Lanche da tarde','dinner'=>'Jantar','supper'=>'Ceia'][$key]??$key; }
function render_meals(): void {
    if (!student_page_guard('meals','Alimentação')) return;
    $logs=all('SELECT * FROM meal_logs WHERE user_id=? ORDER BY consumed_at DESC LIMIT 15',[user_id()]);
    $waters=all('SELECT * FROM water_logs WHERE user_id=? ORDER BY consumed_at DESC LIMIT 12',[user_id()]);
    $today=(int)scalar('SELECT COALESCE(SUM(milliliters),0) FROM water_logs WHERE user_id=? AND DATE(consumed_at)=CURDATE()',[user_id()]);
    $plans=all('SELECT * FROM meal_plans WHERE user_id=? ORDER BY id DESC LIMIT 12',[user_id()]);
    $plus=tier_code(current_membership_for())==='plus';
    $age=age_years(current_user()['birth_date']??null);
    layout_start('Minha alimentação','meals','student'); ?>
    <div class="notice"><b>IDEIAS EDUCATIVAS</b> — A sugestão da IA não é prescrição nutricional. Para menores de 18 anos, não geramos cardápio individualizado, estimativa basal ou metas calóricas. Procure um nutricionista para acompanhamento.</div>
    <div class="two-column"><section class="panel"><h2>🍽 Minhas refeições</h2><p class="muted">Registre o que consumiu hoje. As anotações são privadas.</p>
      <?php form_open('student_log_meal','meals'); ?><label>Refeição<select name="meal_type"><?php foreach(['breakfast','morning_snack','lunch','afternoon_snack','dinner','supper'] as $type): ?><option value="<?=$type?>"><?=meal_label($type)?></option><?php endforeach; ?></select></label><label>Descrição<textarea name="description" rows="2" maxlength="700" placeholder="O que você comeu?" required></textarea></label><button class="btn primary">Salvar refeição</button></form></section>
      <section class="panel" data-water-date="<?=date('Y-m-d')?>"><div class="section-head"><h2>💧 Água de hoje</h2><span class="pill">REINICIA TODO DIA</span></div><div class="water-total"><?=number_format($today,0,',','.')?><small> mL hoje</small></div><p class="muted small">À meia-noite, o painel volta a zero automaticamente. Os dias anteriores ficam apenas no histórico, sem acumular.</p><?php form_open('student_log_water','meals'); ?><label>Quantidade em mL<input name="milliliters" type="number" min="50" max="3000" value="250" required></label><button class="btn primary">+ Registrar água</button></form></section>
    </div>
    <section class="panel"><div class="section-head"><div><p class="eyebrow">ALIMENTAÇÃO</p><h2>Meus planos de refeições</h2></div><button class="btn outline" data-open-modal="new-meal-plan">+ Montar manualmente</button></div>
    <?php if ($plus): ?><div class="ai-offer"><div><b>✧ Gerar ideias de refeições com a Groq</b><p class="muted small">A IA usa seu objetivo, idade e nível de atividade, sem estabelecer metas calóricas.</p></div><?php form_open('ai_generate_meals','meals'); ?><button class="btn primary" <?=($age??0)<18 || env('GROQ_API_KEY')===''?'disabled':''?>>Gerar sugestões de IA</button></form></div><?php if(($age??0)<18): ?><p class="muted small">Personalização automática de cardápio indisponível para menores de 18 anos.</p><?php elseif(env('GROQ_API_KEY')===''): ?><p class="muted small">Configure a Groq no arquivo .env.</p><?php endif; ?><?php endif; ?>
    <div class="meal-plan-grid"><?php foreach($plans as $plan): $items=all("SELECT * FROM meal_plan_items WHERE meal_plan_id=? ORDER BY FIELD(meal_type,'breakfast','morning_snack','lunch','afternoon_snack','dinner','supper')",[$plan['id']]); ?><article class="meal-plan-card"><div class="section-head"><h3><?=e($plan['title'])?></h3><span class="pill"><?=($plan['source']??'manual')==='ai'?'IA':'Manual'?></span></div><?php foreach($items as $item): ?><div class="meal-suggest"><b><?=meal_label($item['meal_type'])?></b><p><?=nl2br(e($item['suggestions']))?></p></div><?php endforeach; ?><?php form_open('student_delete_meal_plan','meals',null,'data-confirm="Excluir estas sugestões?"'); ?><input type="hidden" name="meal_plan_id" value="<?=$plan['id']?>"><button class="btn ghost small">Excluir plano</button></form></article><?php endforeach; ?></div><?php if (!$plans) empty_state('Você ainda não montou refeições','Crie suas anotações ou use a IA no plano Plus para adultos.'); ?></section>
    <div class="two-column"><section class="panel"><h2>Histórico de refeições</h2><?php foreach($logs as $l): ?><div class="history-row"><span class="history-icon">♧</span><div><b><?=meal_label($l['meal_type'])?></b><p><?=e($l['description'])?></p><small><?=datetime_br($l['consumed_at'])?></small></div></div><?php endforeach; ?><?php if(!$logs) empty_state('Sem registros','Suas refeições registradas aparecerão aqui.'); ?></section><section class="panel"><h2>Histórico de água</h2><?php foreach($waters as $w): ?><div class="history-row"><span class="history-icon">💧</span><div><b><?=$w['milliliters']?> mL</b><small><?=datetime_br($w['consumed_at'])?></small></div></div><?php endforeach; ?><?php if(!$waters) empty_state('Sem registros','Seus registros de água aparecerão aqui.'); ?></section></div>
    <dialog class="modal" id="new-meal-plan"><div class="modal-head"><h2>Montar refeições</h2><button data-close-modal="new-meal-plan" type="button">✕</button></div><?php form_open('student_save_meal_plan','meals'); ?><label>Título<input name="title" required placeholder="Minha organização semanal"></label><?php foreach(['breakfast','morning_snack','lunch','afternoon_snack','dinner','supper'] as $type): ?><label><?=meal_label($type)?><textarea rows="2" name="<?=$type?>" maxlength="1200" placeholder="Opcional"></textarea></label><?php endforeach; ?><button class="btn primary full">Salvar minhas refeições</button></form></dialog>
    <?php layout_end('student');
}
function render_profile(?int $viewId=null): void {
    if ($viewId!==null && $viewId!==user_id() && !student_page_guard('feed','Perfil do aluno')) return;
    if (!student_page_guard('profile','Meu perfil')) return;
    $id=$viewId??user_id();$mine=$id===user_id();
    $profile=one("SELECT u.id,u.full_name,u.email,u.created_at,sp.* FROM users u JOIN student_profiles sp ON sp.user_id=u.id WHERE u.id=? AND u.role='student' AND u.active=1",[$id]);
    if (!$profile) {http_response_code(404);layout_start('Perfil não encontrado','profile','student');empty_state('Não encontrado','Este perfil não existe.');layout_end('student');return;}
    $private=!$mine && $profile['profile_visibility']==='private';
    $postCount=(int)scalar('SELECT COUNT(*) FROM posts WHERE user_id=?'.($mine?'':" AND visibility='community'"),[$id]);
    $sessionCount=$private?0:(int)scalar('SELECT COUNT(*) FROM workout_sessions WHERE user_id=?',[$id]);
    $posts=$private?[]:all("SELECT * FROM posts WHERE user_id=?".($mine?'':" AND visibility='community'")." ORDER BY created_at DESC LIMIT 24",[$id]);
    layout_start($mine?'Meu perfil':'Perfil do aluno',$mine?'profile':'feed','student'); ?>
    <?php if (!$mine): ?><a class="back-link" href="<?=e(url('feed'))?>">← Voltar à comunidade</a><?php endif; ?>
    <section class="profile-banner"><div class="profile-cover"></div><div class="profile-info"><?=image_markup($profile['avatar_path'],'avatar jumbo')?><div class="profile-data"><div class="section-head"><div><h2><?=e($profile['display_name']?:$profile['full_name'])?></h2><p>@<?=e($profile['username'])?></p></div><?php if ($mine): ?><button class="btn outline" data-open-modal="edit-profile">Editar perfil</button><?php endif; ?></div>
      <?php if (!$private): ?><p><?=e($profile['bio']?:'Uma jornada de evolução, um treino por vez.')?></p><?php if ($profile['fitness_goal']): ?><p class="muted">Objetivo: <?=e($profile['fitness_goal'])?></p><?php endif; ?><?php endif; ?><div class="profile-metrics"><div><b><?=$private?'—':$postCount?></b><span>publicações</span></div><div><b><?=$private?'—':$sessionCount?></b><span>treinos</span></div><div><b><?=date('m/Y',strtotime($profile['created_at']))?></b><span>na comunidade desde</span></div></div></div></div></section>
    <?php if ($private): ?><section class="panel"><?php empty_state('Perfil privado','Este aluno optou por não compartilhar seu perfil com a comunidade.'); ?></section><?php else: ?><section class="panel"><div class="section-head"><h2>Publicações <?= $mine?'do meu perfil':'compartilhadas' ?></h2><span class="pill"><?=$postCount?> POSTS</span></div><div class="post-grid"><?php foreach ($posts as $p): ?><div class="post-tile"><?php if ($p['image_path']): ?><img src="<?=e(image_src($p['image_path']))?>" loading="lazy" alt="Publicação compartilhada"><?php else: ?><div class="text-tile"><?=e(mb_substr($p['caption'],0,110))?></div><?php endif; ?><small><?=datetime_br($p['created_at'])?><?=$p['visibility']==='private'?' • Privado':''?></small><p><?=e(mb_substr($p['caption'],0,140))?></p></div><?php endforeach; ?></div><?php if (!$posts) empty_state('Sem publicações','As publicações estarão aqui.'); ?></section><?php endif; ?>
    <?php if ($mine): ?><dialog class="modal" id="edit-profile"><div class="modal-head"><h2>Editar perfil</h2><button data-close-modal="edit-profile" type="button">✕</button></div><?php form_open('student_save_profile','profile',null,'enctype="multipart/form-data"'); ?><label>Nome de exibição<input name="display_name" maxlength="120" value="<?=e($profile['display_name'])?>"></label><label>Usuário<input name="username" required value="<?=e($profile['username'])?>" pattern="[a-z0-9._]{3,45}"></label><label>Biografia<textarea name="bio" maxlength="500" rows="4"><?=e($profile['bio'])?></textarea></label><label>Objetivo (opcional)<input name="fitness_goal" value="<?=e($profile['fitness_goal'])?>"></label><label>Foto (até 4 MB)<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label><label>Visibilidade<select name="profile_visibility"><option value="community" <?=$profile['profile_visibility']==='community'?'selected':''?>>Perfil visível na comunidade</option><option value="private" <?=$profile['profile_visibility']==='private'?'selected':''?>>Perfil privado</option></select></label><button class="btn primary full">Salvar perfil</button></form></dialog><?php endif; ?>
    <?php layout_end('student');
}
function render_membership(): void {
    $u=require_role('student');
    if (!has_onboard()) redirect('onboarding');
    if (!student_has_consent()) redirect('settings');
    $membership=current_membership_for();
    $latest=one('SELECT m.*,p.name AS plan_name,o.term AS term FROM memberships m JOIN plans p ON p.id=m.plan_id LEFT JOIN plan_offers o ON o.id=m.offer_id WHERE m.user_id=? ORDER BY m.id DESC LIMIT 1',[user_id()]);
    $pending=one("SELECT r.*,p.name AS plan_name,o.term,o.price_total FROM membership_requests r JOIN plan_offers o ON o.id=r.offer_id JOIN plans p ON p.id=o.plan_id WHERE r.user_id=? AND r.status='pending' ORDER BY r.id DESC LIMIT 1",[user_id()]);
    $recentRequest=one("SELECT r.status,p.name AS plan_name FROM membership_requests r JOIN plan_offers o ON o.id=r.offer_id JOIN plans p ON p.id=o.plan_id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 1",[user_id()]);
    $awaitingPayment=$latest && $latest['status']==='suspended' && (int)$latest['access_after_payment']===1;
    $offers=offers_available();
    $invoices=all("SELECT i.*,py.payment_date FROM invoices i JOIN memberships m ON m.id=i.membership_id LEFT JOIN payments py ON py.invoice_id=i.id AND py.status='confirmed' WHERE m.user_id=? ORDER BY i.due_date DESC LIMIT 24",[user_id()]);
    layout_start('Minha matrícula','membership','student'); ?>
    <div class="notice"><b>CONTRATAÇÃO PRESENCIAL OU SOLICITAÇÃO ONLINE</b> — No site, você solicita o plano. A equipe confirma valores e registra seu pagamento na academia; nenhuma cobrança ou confirmação automática é simulada.</div>
    <?php if ($latest): ?><section class="panel"><div class="section-head"><h2>Minha matrícula</h2><?=status_badge($latest['status'])?></div><div class="details"><div><span>Plano</span><b><?=e($latest['plan_name'])?></b></div><div><span>Prazo</span><b><?=e($latest['term']?term_label($latest['term']):'Contrato antigo')?></b></div><div><span>Valor por cobrança</span><b><?=money($latest['monthly_price'])?></b></div><div><span>Adicional</span><b><?=(int)$latest['plus_personal']?'Personal Plus':'Não contratado'?></b></div><div><span>Fim do período</span><b><?=date_br($latest['contract_end_date'])?></b></div></div><?php if (!$membership): ?><p class="muted">Acesso aos benefícios não está ativo. Se o pagamento estiver pendente, confirme com a academia.</p><?php endif; ?></section><?php endif; ?>
    <?php if ($pending): ?><section class="panel request-state"><span class="status warning">● Aguardando aprovação</span><h2>Seu pedido já chegou à administração!</h2><p><b><?=e($pending['plan_name'])?></b> — <?=e(term_label($pending['term']))?> • <?=money($pending['price_total'])?><?= (int)$pending['plus_personal']?' + adicional Personal Plus':''?></p><p class="muted">Você não precisa fazer nada agora. Assim que a equipe analisar, o status será atualizado nesta página.</p></section>
    <?php elseif ($awaitingPayment): ?><section class="panel request-state"><span class="status warning">● Aprovado • pagamento pendente</span><h2>Seu plano foi aprovado!</h2><p>A equipe já recebeu o pedido e emitiu a cobrança. Confirme o pagamento com a academia para liberar os benefícios.</p></section>
    <?php elseif ($recentRequest && $recentRequest['status']==='rejected' && !$membership): ?><section class="panel request-state"><h2>Solicitação anterior não aprovada</h2><p class="muted">Você pode fazer um novo pedido ou entrar em contato com a academia.</p></section><?php endif; ?>
    <?php if (!$membership && !$pending && !$awaitingPayment): ?>
      <div class="section-head"><h2>Escolha seu plano em 3 passos</h2><span class="pill">UM PEDIDO • UMA ANÁLISE</span></div>
      <div class="plan-grid plan-benefit-summary">
        <section class="plan-card"><p class="eyebrow">01 • ESSENCIAL</p><h2>Básico</h2><p>Academia e feed.</p><p class="muted small">Sem IA, treinos ou alimentação.</p></section>
        <section class="plan-card"><p class="eyebrow">02 • EVOLUÇÃO</p><h2>Pro</h2><p>Academia, feed e ferramentas manuais.</p><p class="muted small">Monte seus treinos e refeições, sem IA.</p></section>
        <section class="plan-card"><p class="eyebrow">03 • COMPLETO</p><h2>Plus</h2><p>Todos os recursos, inclusive IA.</p><p class="muted small">Personal Plus opcional, sujeito a disponibilidade.</p></section>
      </div>
      <section class="panel easy-order"><div class="section-head"><h2>Solicitar acesso</h2><span class="pill">SEM PAGAMENTO ONLINE</span></div>
        <?php if (!$offers): empty_state('Planos indisponíveis','A academia ainda não ativou suas ofertas.'); else: ?>
        <?php form_open('student_request_plan','membership',null,'id="one-plan-request"'); ?>
          <div class="form-grid">
            <label class="span2">1. Escolha o plano e o período
              <select name="offer_id" id="plan-offer-select" required>
                <option value="">Selecione uma opção</option>
                <?php foreach (['basic'=>'Básico','pro'=>'Pro','plus'=>'Plus'] as $code=>$label): ?>
                  <optgroup label="<?=e($label)?>">
                    <?php foreach($offers as $offer): if ($offer['plan_code']!==$code)continue; ?>
                      <option value="<?=$offer['id']?>" data-plan="<?=e($code)?>" data-price="<?=e($offer['price_total'])?>" data-months="<?=term_months($offer['term'])?>">
                        <?=e($label.' — '.term_label($offer['term']))?> — <?=money($offer['price_total'])?><?=$offer['term']==='monthly'?' / mês':' à vista'?>
                      </option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="span2 checkbox-line" id="personal-addon-field" hidden><input type="checkbox" name="plus_personal" id="personal-addon-checkbox"> 2. Quero Personal Plus (+ R$ 40 por mês de período contratado)</label>
          </div>
          <div class="order-total" id="order-total" aria-live="polite">Escolha um plano para visualizar o valor.</div>
          <p class="muted small">3. Clique em enviar. A administração recebe um aviso, avalia o pedido e orienta o pagamento. O pedido não confirma matrícula nem pagamento automaticamente.</p>
          <button class="btn primary" type="submit">Enviar solicitação para a academia →</button>
        </form>
        <?php endif; ?>
      </section>
    <?php elseif($membership): ?><section class="panel"><p>Seu plano está ativo. Para alterar sua matrícula, converse com a equipe da academia.</p></section><?php endif; ?>
    <?php if($membership && (int)$membership['plus_personal']===1 && $membership['plus_trainer_id']): $slots=all("SELECT s.*,t.full_name,(SELECT COUNT(*) FROM personal_bookings b WHERE b.slot_id=s.id AND b.status='booked') AS reserved FROM personal_slots s JOIN personal_trainers t ON t.id=s.trainer_id WHERE s.trainer_id=? AND s.starts_at>NOW() AND s.active=1 ORDER BY s.starts_at LIMIT 24",[$membership['plus_trainer_id']]); $bookings=all("SELECT b.id,s.starts_at,t.full_name FROM personal_bookings b JOIN personal_slots s ON s.id=b.slot_id JOIN personal_trainers t ON t.id=s.trainer_id WHERE b.membership_id=? AND b.status='booked' ORDER BY s.starts_at DESC LIMIT 20",[$membership['id']]); ?>
    <section class="panel"><h2>★ Meu Personal Plus: <?=e($membership['trainer_name'])?></h2><p class="muted">Atendimentos de 60 minutos com capacidade máxima de 1 a 3 alunos por horário.</p><div class="table-scroll"><table><thead><tr><th>Horário</th><th>Vagas</th><th>Ação</th></tr></thead><tbody><?php foreach($slots as $slot): ?><tr><td><?=datetime_br($slot['starts_at'])?></td><td><?=max(0,(int)$slot['capacity']-(int)$slot['reserved'])?> / <?=$slot['capacity']?></td><td><?php if((int)$slot['reserved']<(int)$slot['capacity']): ?><?php form_open('student_book_personal','membership'); ?><input name="slot_id" type="hidden" value="<?=$slot['id']?>"><button class="btn primary small">Reservar</button></form><?php else: ?>Lotado<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php if(!$slots) empty_state('Sem horários publicados','O administrador precisa adicionar horários do seu personal.'); ?><h3>Meus atendimentos</h3><?php foreach($bookings as $booking): ?><div class="history-row"><div><b><?=datetime_br($booking['starts_at'])?></b><small><?=e($booking['full_name'])?></small></div><?php form_open('student_cancel_personal','membership'); ?><input name="booking_id" type="hidden" value="<?=$booking['id']?>"><button class="btn outline small">Cancelar</button></form></div><?php endforeach; ?></section>
    <?php endif; ?>
    <section class="panel"><h2>Mensalidades e pagamentos</h2><div class="table-scroll"><table><thead><tr><th>Referência</th><th>Valor</th><th>Vencimento</th><th>Pago em</th><th>Status</th></tr></thead><tbody><?php foreach($invoices as $i): ?><tr><td><?=e(date('m/Y',strtotime($i['period_month'])))?></td><td><?=money($i['amount'])?></td><td><?=date_br($i['due_date'])?></td><td><?=date_br($i['payment_date'])?></td><td><?=status_badge(invoice_status($i))?></td></tr><?php endforeach; ?></tbody></table></div><?php if(!$invoices) empty_state('Sem cobranças','A equipe da academia emitirá a cobrança quando aprovar a matrícula.'); ?></section>
    <?php layout_end('student');
}
function render_ai(): void {
    if (!student_page_guard('ai','Fit Zone AI')) return;
    $enabled=trim(env('GROQ_API_KEY'))!=='';
    $messages=array_reverse(all('SELECT role,content,created_at FROM ai_messages WHERE user_id=? ORDER BY id DESC LIMIT 70',[user_id()]));
    layout_start('Fit Zone AI','ai','student'); ?>
    <div class="ai-layout ai-layout-v5"><section class="panel ai-chat ai-chat-v5">
      <div class="ai-chat-header"><div class="ai-chat-avatar" aria-hidden="true">✦</div><div class="ai-chat-heading"><h2>Converse com a Fit Zone AI</h2><p>Treinos, dúvidas e hábitos saudáveis • <?=e(env('GROQ_MODEL','openai/gpt-oss-120b'))?></p></div><span class="status <?=$enabled?'success':'warning'?>"><?=$enabled?'● Disponível':'○ Não configurada'?></span></div>
      <div class="ai-quick-row"><span>Experimente:</span><?php foreach (['Como treinar força?','Como me organizar na semana?','Qual a importância do descanso?'] as $question): ?><button type="button" class="ai-quick-chip" data-ai-suggest="<?=e($question)?>"><?=e($question)?></button><?php endforeach; ?></div>
      <div class="chat-thread chat-thread-v5" id="chat-thread" aria-label="Histórico da conversa" role="log" aria-live="polite">
        <?php if (!$messages): ?><div class="chat-welcome" id="chat-welcome"><div class="ai-orb">✧</div><h3>Oi! Vamos evoluir juntos?</h3><p>Me pergunte sobre organização de treinos, recuperação ou hábitos saudáveis. Estou aqui para orientar de forma educativa.</p></div><?php endif; ?>
        <?php foreach ($messages as $m): ?><div class="chat-message <?=$m['role']==='user'?'from-user':'from-ai'?>"><span><?=$m['role']==='user'?'VOCÊ':'✦ FIT ZONE AI'?></span><p><?=nl2br(e($m['content']))?></p><small><?=datetime_br($m['created_at'])?></small></div><?php endforeach; ?>
        <div class="chat-message from-ai typing-message" id="ai-typing" hidden><span>✦ FIT ZONE AI</span><div class="typing-row"><div class="typing-dots" aria-hidden="true"><i></i><i></i><i></i></div><span>Preparando uma resposta...</span></div></div>
      </div>
      <?php if (!$enabled): ?><div class="notice">Configure <code>GROQ_API_KEY</code> no arquivo <code>.env</code> para ativar o assistente.</div><?php endif; ?>
      <p class="chat-feedback" id="ai-chat-feedback" role="status" aria-live="polite" hidden></p>
      <?php form_open('ai_send','ai',null,'class="ai-input ai-input-v5" id="ai-chat-form"'); ?><textarea name="message" rows="2" required maxlength="1200" aria-label="Mensagem para Fit Zone AI" placeholder="Escreva sua pergunta..." <?=$enabled?'':'disabled'?>></textarea><button class="btn primary ai-send-button" <?=$enabled?'':'disabled'?>>Enviar <span aria-hidden="true">↗</span></button></form>
      <div class="ai-chat-footer"><span>↵ Enter para enviar · Shift + Enter para nova linha</span><span>IA educativa · não substitui profissionais</span></div>
    </section><aside class="panel ai-tips ai-tips-v5"><p class="eyebrow">IDEIAS PARA COMEÇAR</p><h2>O que você quer descobrir?</h2><div class="suggestion-list"><?php foreach (['Qual a diferença entre força e hipertrofia?','Como organizar o descanso entre treinos?','Quais exercícios trabalham costas?','Como melhorar minha constância?','Como organizar refeições no dia?'] as $question): ?><button class="suggestion" type="button" data-ai-suggest="<?=e($question)?>"><span>✧</span> <?=e($question)?></button><?php endforeach; ?></div><div class="ai-privacy-note"><strong>Privacidade</strong><p>Mensagens enviadas são processadas pela Groq. Evite compartilhar dados médicos ou pessoais sensíveis.</p></div><?php form_open('ai_clear','ai',null,'data-confirm="Excluir seu histórico de IA?"'); ?><button class="btn outline full">Limpar histórico</button></form></aside></div>
    <?php layout_end('student');
}
