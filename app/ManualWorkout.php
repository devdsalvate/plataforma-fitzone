<?php
declare(strict_types=1);
function action_student_quick_workout(): void {
    require_feature('manual');
    $title=post_string('title',120);
    must(mb_strlen($title)>=3,'Nomeie o seu treino.');
    $day=post_string('day_of_week',2);
    must($day==='' || (ctype_digit($day) && (int)$day>=1 && (int)$day<=7),'Dia inválido.');
    $ids=$_POST['exercise_ids']??[];$sets=$_POST['sets_list']??[];$reps=$_POST['reps_list']??[];$rest=$_POST['rest_list']??[];
    must(is_array($ids) && count($ids)>=1 && count($ids)<=12 && is_array($sets) && is_array($reps) && is_array($rest),'Adicione de 1 a 12 exercícios.');
    must(count($ids)===count($sets) && count($ids)===count($reps) && count($ids)===count($rest),'Dados de exercícios incompletos.');
    $safe=[];
    foreach($ids as $index=>$id) {
       $eid=filter_var($id,FILTER_VALIDATE_INT);$s=filter_var($sets[$index],FILTER_VALIDATE_INT);$r=mb_substr(trim((string)$reps[$index]),0,30);$pause=filter_var($rest[$index],FILTER_VALIDATE_INT);
       must($eid && one('SELECT id FROM exercises WHERE id=?',[$eid]) && $s!==false && $s>=1 && $s<=10 && $r!=='' && $pause!==false && $pause>=0 && $pause<=1800,'Confira exercícios, séries, repetições e descanso.');
       $safe[]=[$eid,$s,$r,$pause];
    }
    db()->beginTransaction();
    try {
        q("INSERT INTO workout_plans (user_id,title,day_of_week,description,review_status,source) VALUES (?,?,?,?,'draft','manual')",[user_id(),$title,$day===''?null:(int)$day,post_string('description',500)]);
        $pid=(int)db()->lastInsertId();
        foreach($safe as $i=>$item) q('INSERT INTO workout_plan_items (workout_plan_id,exercise_id,sets,reps,rest_seconds,sort_order) VALUES (?,?,?,?,?,?)',[$pid,$item[0],$item[1],$item[2],$item[3],$i]);
        db()->commit();
    } catch(Throwable $e) {db()->rollBack();throw $e;}
    flash('success','Treino completo criado em uma única etapa! Aguardando revisão profissional.');
}
