<?php
declare(strict_types=1);

/** Estimativa Mifflin-St Jeor para ADULTOS, não é prescrição nutricional. */
function estimate_bmr(float $kg,float $cm,int $age,string $sex): ?float {
    if ($age<18 || !in_array($sex,['male','female'],true)) return null;
    return round(10*$kg+6.25*$cm-5*$age+($sex==='male'?5:-161),1);
}
function action_student_save_stats(): void {
    $u=require_role('student');
    $birth=post_string('birth_date',10) ?: (string)($u['birth_date']??'');
    must(valid_date($birth) && age_years($birth)!==null && age_years($birth)>=13 && age_years($birth)<=110,'Informe uma data de nascimento válida. Menores de 13 anos necessitam de fluxo específico com responsável.');
    $kg=(float)str_replace(',','.',post_string('weight_kg',20));
    $cm=(float)str_replace(',','.',post_string('height_cm',20));
    must($kg>=25 && $kg<=350 && $cm>=100 && $cm<=240,'Confira o peso (25 a 350 kg) e a altura (100 a 240 cm).');
    $sex=post_string('sex_for_estimate',20);$level=post_string('activity_level',20);
    must(in_array($sex,['male','female','unspecified'],true),'Selecione uma opção válida para o cálculo.');
    must(in_array($level,['low','moderate','high'],true),'Nível de atividade inválido.');
    $goal=post_string('goal',160);must(mb_strlen($goal)>=3,'Informe seu objetivo fitness.');
    $bmr=estimate_bmr($kg,$cm,age_years($birth),$sex);
    q('UPDATE users SET birth_date=? WHERE id=?',[$birth,user_id()]);
    q('INSERT INTO wellness_profiles (user_id,weight_kg,height_cm,sex_for_estimate,activity_level,goal,bmr_estimate) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE weight_kg=VALUES(weight_kg),height_cm=VALUES(height_cm),sex_for_estimate=VALUES(sex_for_estimate),activity_level=VALUES(activity_level),goal=VALUES(goal),bmr_estimate=VALUES(bmr_estimate),updated_at=NOW()',
       [user_id(),$kg,$cm,$sex,$level,$goal,$bmr]);
    q('UPDATE student_profiles SET fitness_goal=? WHERE user_id=?',[$goal,user_id()]);
    flash('success',$bmr===null?'Estatísticas salvas. A estimativa metabólica não é exibida para menores de 18 anos ou sem dados suficientes.':'Estatísticas salvas! Sua estimativa basal educativa foi calculada.');
}
function render_onboarding(): void {
    $u=require_role('student');
    $profile=one('SELECT * FROM wellness_profiles WHERE user_id=?',[user_id()]);
    $years=age_years($u['birth_date']);
    layout_start('Minhas estatísticas','onboarding','student'); ?>
    <section class="panel onboarding-panel"><p class="eyebrow">ETAPA INICIAL</p><h2>Conheça seu ponto de partida</h2>
    <p class="muted">Preencha estes dados para adaptar sua experiência. Somente alunos Plus maiores de idade poderão gerar sugestões alimentares e treinos com IA. Seus dados físicos são privados e não aparecem para a administração.</p>
    <?php form_open('student_save_stats','onboarding'); ?>
    <div class="form-grid">
      <label>Data de nascimento (idade calculada automaticamente)<input name="birth_date" type="date" max="<?=date('Y-m-d')?>" value="<?=e($u['birth_date'])?>" required></label>
      <label>Idade atual<input id="onboarding-age" value="<?=$years===null?'Informe sua data de nascimento':e((string)$years).' anos'?>" disabled></label>
      <label>Peso atual (kg)<input name="weight_kg" type="number" step="0.1" min="25" max="350" value="<?=e((string)($profile['weight_kg']??''))?>" required></label>
      <label>Altura (cm)<input name="height_cm" type="number" step="0.1" min="100" max="240" value="<?=e((string)($profile['height_cm']??''))?>" required placeholder="175"></label>
      <label>Sexo para a fórmula metabólica<select name="sex_for_estimate"><option value="unspecified">Prefiro não informar</option><option value="male" <?=($profile['sex_for_estimate']??'')==='male'?'selected':''?>>Masculino</option><option value="female" <?=($profile['sex_for_estimate']??'')==='female'?'selected':''?>>Feminino</option></select></label>
      <label>Nível de atividade<select name="activity_level"><option value="low">Baixo</option><option value="moderate" <?=($profile['activity_level']??'moderate')==='moderate'?'selected':''?>>Moderado</option><option value="high" <?=($profile['activity_level']??'')==='high'?'selected':''?>>Alto</option></select></label>
      <label class="span2">Seu objetivo<input name="goal" maxlength="160" required value="<?=e($profile['goal']??'')?>" placeholder="Ex.: ganhar força, melhorar condicionamento, hipertrofia"></label>
    </div>
    <label class="checkbox-line"><input type="checkbox" required>Concordo com o uso destes dados para personalizar os recursos que eu ativar. Li a <a href="<?=e(url('privacy'))?>" target="_blank">política de privacidade</a>.</label>
    <button class="btn primary">Salvar estatísticas</button></form>
    <?php if ($profile): ?><hr><div class="stat-card"><strong><?= $profile['bmr_estimate']!==null?e(number_format((float)$profile['bmr_estimate'],0,',','.')).' kcal/dia':'Estimativa não disponível' ?></strong><p class="muted small">Estimativa de metabolismo basal (Mifflin-St Jeor), não uma meta calórica ou dieta. Para orientação individualizada, consulte nutricionista.</p></div><a class="btn outline" href="<?=e(url('membership'))?>">Ver planos disponíveis →</a><?php endif; ?></section>
    <?php layout_end('student');
}
