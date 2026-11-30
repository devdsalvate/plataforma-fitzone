<?php
declare(strict_types=1);

/** Dados de acompanhamento pertencem ao aluno; nunca expor ao feed nem à Groq. */
function action_student_save_progress_goal(): void {
    require_feature('manual');
    $target=post_int('weekly_workouts');
    $focus=post_string('focus',160);
    must($target>=1 && $target<=6,'Escolha uma meta entre 1 e 6 treinos por semana.');
    must(mb_strlen($focus)>=3,'Descreva seu foco em pelo menos 3 caracteres.');
    q('INSERT INTO student_progress_goals(user_id,weekly_workouts,focus) VALUES (?,?,?) ON DUPLICATE KEY UPDATE weekly_workouts=VALUES(weekly_workouts),focus=VALUES(focus)',[user_id(),$target,$focus]);
    flash('success','Sua meta semanal foi atualizada. Ela é visível apenas para você.');
}

function action_student_save_checkin(): void {
    require_feature('manual');
    $energy=post_int('energy_level');
    $achievement=post_string('achievement',400);
    must($energy>=1 && $energy<=5,'Escolha seu nível de disposição (1 a 5).');
    must(mb_strlen($achievement)>=3,'Conte uma pequena conquista ou observação.');
    q('INSERT INTO student_checkins(user_id,checkin_date,energy_level,achievement) VALUES (?,CURDATE(),?,?) ON DUPLICATE KEY UPDATE energy_level=VALUES(energy_level),achievement=VALUES(achievement)',[user_id(),$energy,$achievement]);
    flash('success','Registro de hoje salvo. Você pode atualizá-lo durante o dia.');
}

function action_student_delete_checkin(): void {
    require_feature('manual');
    $id=post_int('checkin_id');
    must($id>0,'Registro inválido.');
    q('DELETE FROM student_checkins WHERE id=? AND user_id=?',[$id,user_id()]);
    flash('success','Registro excluído.');
}

/** O indicador conta sessões efetivamente registradas, não treinos apenas planejados. */
function fitzone_weekly_history(array $sessions, int $weeks=8): array {
    $byWeek=[];
    foreach ($sessions as $s) {
        $ts=strtotime((string)$s['performed_at']);
        if ($ts===false) continue;
        $key=date('o-W',$ts);
        if (!isset($byWeek[$key])) $byWeek[$key]=['sessions'=>0,'minutes'=>0];
        $byWeek[$key]['sessions']++;
        $byWeek[$key]['minutes']+=max(0,(int)$s['duration_minutes']);
    }
    $results=[];
    $monday=new DateTimeImmutable('monday this week');
    for($i=$weeks-1;$i>=0;$i--) {
        $start=$monday->modify("-{$i} weeks");
        $key=$start->format('o-W');
        $results[]=['key'=>$key,'label'=>$start->format('d/m'),'sessions'=>$byWeek[$key]['sessions']??0,'minutes'=>$byWeek[$key]['minutes']??0];
    }
    return $results;
}

function render_progress(): void {
    if (!student_page_guard('progress','Minha evolução')) return;
    $goal=one('SELECT weekly_workouts,focus FROM student_progress_goals WHERE user_id=?',[user_id()]);
    $target=(int)($goal['weekly_workouts']??3);
    $focus=(string)($goal['focus']??'Criar constância e evoluir com segurança');
    $sessions=all('SELECT performed_at,duration_minutes FROM workout_sessions WHERE user_id=? AND performed_at>=DATE_SUB(CURDATE(),INTERVAL 62 DAY) ORDER BY performed_at',[user_id()]);
    $weekly=fitzone_weekly_history($sessions);
    $thisWeek=end($weekly)?:['sessions'=>0,'minutes'=>0];
    $total=(int)scalar('SELECT COUNT(*) FROM workout_sessions WHERE user_id=?',[user_id()]);
    $todayWater=(int)scalar('SELECT COALESCE(SUM(milliliters),0) FROM water_logs WHERE user_id=? AND consumed_at>=CURDATE() AND consumed_at<CURDATE()+INTERVAL 1 DAY',[user_id()]);
    $checkins=all('SELECT id,checkin_date,energy_level,achievement FROM student_checkins WHERE user_id=? ORDER BY checkin_date DESC LIMIT 12',[user_id()]);
    $today=one('SELECT energy_level,achievement FROM student_checkins WHERE user_id=? AND checkin_date=CURDATE()',[user_id()]);
    $maxBar=max(1,$target,...array_column($weekly,'sessions'));
    layout_start('Minha evolução','progress','student'); ?>
    <section class="panel progress-intro"><div><p class="eyebrow">HÁBITOS E CONSISTÊNCIA</p><h2>O progresso acontece um treino de cada vez.</h2><p class="muted">Acompanhe sua frequência e registre conquistas pessoais. As observações desta página são privadas; não são compartilhadas no feed ou com a IA.</p></div><a href="<?=e(url('workouts'))?>" class="btn primary">Abrir meus treinos →</a></section>
    <div class="stats-grid progress-stats">
      <?php stat_card('Treinos nesta semana',(string)(int)$thisWeek['sessions'],'◉','Meta: '.$target.' por semana');
      stat_card('Minutos treinados nesta semana',(string)(int)$thisWeek['minutes'],'◷','Somente treinos registrados');
      stat_card('Treinos registrados no total',(string)$total,'✓','Seu histórico pessoal');
      stat_card('Água registrada hoje',number_format($todayWater/1000,2,',','.').' L','◌','Volta a zero a cada novo dia'); ?>
    </div>
    <div class="two-column progress-content">
      <section class="panel"><div class="section-head"><h2>Constância nas últimas 8 semanas</h2><span class="pill">META <?= $target ?>× / SEMANA</span></div>
        <div class="progress-week-chart" role="img" aria-label="Gráfico de treinos concluídos nas últimas 8 semanas">
        <?php foreach($weekly as $w): $height=(int)round(100*$w['sessions']/$maxBar); ?>
          <div class="progress-week"><strong><?= $w['sessions'] ?></strong><div class="progress-week-track"><span style="height:<?= max(2,$height) ?>%" title="<?= e($w['sessions'].' treino(s) na semana de '.$w['label']) ?>"></span></div><small><?=e($w['label'])?></small></div>
        <?php endforeach; ?></div>
        <p class="muted small">As colunas usam somente sessões concluídas. Não há pontuação por peso corporal, calorias ou aparência.</p>
      </section>
      <section class="panel"><div class="section-head"><h2>Minha meta de treinos</h2><span class="pill">PRIVADO</span></div>
        <?php form_open('student_save_progress_goal','progress'); ?>
          <label>Quantos dias por semana você pretende treinar?<select name="weekly_workouts" required><?php for($i=1;$i<=6;$i++): ?><option value="<?=$i?>" <?=$target===$i?'selected':''?>><?=$i?> <?= $i===1?'dia':'dias' ?></option><?php endfor; ?></select></label>
          <label>Em que você quer evoluir?<input name="focus" maxlength="160" minlength="3" value="<?=e($focus)?>" required placeholder="Ex.: melhorar minha regularidade"></label>
          <button class="btn primary">Salvar minha meta</button>
        </form>
        <p class="muted small" style="margin-top:15px">A meta é flexível. Respeite pausas, recuperação e orientações de profissionais.</p>
      </section>
    </div>
    <div class="two-column progress-content">
      <section class="panel"><div class="section-head"><h2>Meu registro de hoje</h2><span class="pill">REFLEXÃO</span></div>
        <?php form_open('student_save_checkin','progress'); ?>
          <label>Como está sua disposição hoje?<select name="energy_level" required><?php foreach([1=>'Baixa',2=>'Um pouco baixa',3=>'Regular',4=>'Boa',5=>'Muito boa'] as $value=>$label): ?><option value="<?=$value?>" <?= (int)($today['energy_level']??3)===$value?'selected':'' ?>><?=e($label)?></option><?php endforeach; ?></select></label>
          <label>Uma conquista ou aprendizado<textarea name="achievement" rows="3" maxlength="400" minlength="3" required placeholder="Ex.: consegui manter minha rotina e respeitar meus limites."><?=e($today['achievement']??'')?></textarea></label>
          <button class="btn primary"><?= $today?'Atualizar registro de hoje':'Registrar minha conquista' ?></button>
        </form>
      </section>
      <section class="panel"><div class="section-head"><h2>Minhas conquistas recentes</h2><span class="pill">SÓ VOCÊ VÊ</span></div>
        <?php foreach($checkins as $c): ?><article class="progress-note"><div><strong><?=date_br($c['checkin_date'])?></strong><span class="muted small">Disposição: <?=e((string)$c['energy_level'])?> / 5</span></div><p><?=nl2br(e($c['achievement']))?></p>
          <?php form_open('student_delete_checkin','progress',null,'data-confirm="Excluir este registro pessoal?"'); ?><input type="hidden" name="checkin_id" value="<?=$c['id']?>"><button class="btn ghost small" type="submit">Excluir registro</button></form></article><?php endforeach; ?>
        <?php if(!$checkins) empty_state('Sem conquistas registradas','Use o formulário ao lado para registrar a primeira.'); ?>
      </section>
    </div>
    <?php layout_end('student');
}
