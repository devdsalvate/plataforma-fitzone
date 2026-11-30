<?php
declare(strict_types=1);

function student_has_consent(): bool {
    return (bool)scalar('SELECT privacy_accepted_at FROM student_profiles WHERE user_id=?', [user_id()]);
}
function student_post(int $id): ?array {
    return one('SELECT p.* FROM posts p WHERE p.id=? AND (p.user_id=? OR p.visibility=\'community\')', [$id,user_id()]);
}
function action_student_save_profile(): void {
    require_role('student');
    $username=strtolower(post_string('username',45));
    must((bool)preg_match('/^[a-z0-9._]{3,45}$/',$username), 'Usuário: use 3 a 45 letras minúsculas, números, ponto ou underline.');
    must(!one('SELECT user_id FROM student_profiles WHERE username=? AND user_id<>?',[$username,user_id()]),'Nome de usuário indisponível.');
    $name=post_string('display_name',120);
    $bio=post_string('bio',500); $goal=post_string('fitness_goal',160);
    $image=upload_image('avatar');
    $visibility=post_string('profile_visibility',15);
    must(in_array($visibility,['community','private'],true),'Visibilidade inválida.');
    q('UPDATE student_profiles SET username=?,display_name=?,bio=?,fitness_goal=?,profile_visibility=?' . ($image ? ',avatar_path=?' : '') . ' WHERE user_id=?',
      $image ? [$username,$name?:null,$bio?:null,$goal?:null,$visibility,$image,user_id()] : [$username,$name?:null,$bio?:null,$goal?:null,$visibility,user_id()]);
    flash('success','Perfil atualizado.');
}
function action_student_save_post(): void {
    require_role('student'); must(student_has_consent(),'Aceite a política de privacidade nas configurações.');
    $id=post_int('post_id'); $caption=post_string('caption',1800);
    $visibility=post_string('visibility',15);
    must(in_array($visibility,['community','private'],true),'Visibilidade inválida.');
    $image=upload_image('image');
    $basic=tier_code(current_membership_for())==='basic';
    if ($basic && !$id) must($image!==null,'No plano Básico, publique uma foto e uma legenda no feed.');
    if ($basic) must(post_int('workout_session_id')===0 && post_string('muscle_group',80)==='' && post_int('duration_minutes')===0 && post_string('distance_km',15)==='' && post_int('calories_estimate')===0,'Detalhes de treino exigem plano Pro ou Plus.');
    must($image || mb_strlen($caption)>0 || $id,'Inclua uma legenda ou foto.');
    if ($id) {
        $post=one('SELECT * FROM posts WHERE id=? AND user_id=?',[$id,user_id()]);
        must($post!==null,'Publicação não localizada.');
        must($image || $post['image_path'] || $caption!=='','Não é possível deixar a publicação vazia.');
        q('UPDATE posts SET caption=?,visibility=?' . ($image ? ',image_path=?' : '') . ' WHERE id=?',
          $image ? [$caption,$visibility,$image,$id] : [$caption,$visibility,$id]);
        flash('success','Publicação editada.');
    } else {
        $sessionId=post_int('workout_session_id') ?: null;
        if ($sessionId) must(one('SELECT id FROM workout_sessions WHERE id=? AND user_id=?',[$sessionId,user_id()])!==null,'Treino inválido.');
        $duration=post_int('duration_minutes') ?: null;
        $distance=post_string('distance_km',15);
        $calories=post_int('calories_estimate') ?: null;
        must($duration===null || ($duration>=1 && $duration<=1440),'Duração inválida.');
        must($distance==='' || (is_numeric($distance) && (float)$distance>=0 && (float)$distance<=9999),'Distância inválida.');
        must($calories===null || ($calories>=1 && $calories<=20000),'Estimativa inválida.');
        q('INSERT INTO posts (user_id,workout_session_id,caption,image_path,visibility,muscle_group,duration_minutes,distance_km,calories_estimate) VALUES (?,?,?,?,?,?,?,?,?)',[
            user_id(),$sessionId,$caption,$image,$visibility,post_string('muscle_group',80) ?: null,$duration,$distance?:null,$calories
        ]);
        flash('success','Publicação compartilhada!');
    }
}
function action_student_delete_post(): void {
    require_role('student');
    $post=one('SELECT id FROM posts WHERE id=? AND user_id=?',[post_int('post_id'),user_id()]);
    must($post!==null,'Publicação não encontrada.');
    q('DELETE FROM posts WHERE id=?',[$post['id']]); flash('success','Publicação excluída.');
}
function action_student_toggle_like(): void {
    require_role('student');
    $id=post_int('post_id'); must(student_post($id)!==null,'Publicação indisponível.');
    $liked=one('SELECT 1 FROM post_likes WHERE post_id=? AND user_id=?',[$id,user_id()]);
    if ($liked) q('DELETE FROM post_likes WHERE post_id=? AND user_id=?',[$id,user_id()]);
    else q('INSERT IGNORE INTO post_likes (post_id,user_id) VALUES (?,?)',[$id,user_id()]);
}
function action_student_comment(): void {
    require_role('student');
    $id=post_int('post_id'); must(student_post($id)!==null,'Publicação indisponível.');
    $body=post_string('body',700); must(mb_strlen($body)>=1,'Escreva um comentário.');
    q('INSERT INTO comments (post_id,user_id,body) VALUES (?,?,?)',[$id,user_id(),$body]);
}
function action_student_delete_comment(): void {
    require_role('student'); $id=post_int('comment_id');
    $comment=one('SELECT id FROM comments WHERE id=? AND user_id=?',[$id,user_id()]);
    must($comment!==null,'Você só pode excluir seus próprios comentários.');
    q('DELETE FROM comments WHERE id=?',[$id]);
}
function action_student_create_workout(): void {
    require_role('student');
    $title=post_string('title',120); must(mb_strlen($title)>2,'Informe o nome do treino.');
    $day=post_string('day_of_week',2);
    must($day==='' || ((int)$day>=1 && (int)$day<=7),'Dia inválido.');
    q("INSERT INTO workout_plans (user_id,title,day_of_week,description,review_status) VALUES (?,?,?,?,'draft')",[
        user_id(),$title,$day!==''?(int)$day:null,post_string('description',500)
    ]);
    flash('success','Rotina criada como rascunho, aguardando revisão profissional.');
}
function action_student_add_exercise(): void {
    require_role('student');
    $plan=post_int('workout_plan_id');$exercise=post_int('exercise_id');
    must(one('SELECT id FROM workout_plans WHERE id=? AND user_id=?',[$plan,user_id()])!==null,'Treino não localizado.');
    must(one('SELECT id FROM exercises WHERE id=?',[$exercise])!==null,'Exercício não localizado.');
    $sets=post_int('sets');$reps=post_string('reps',30);$rest=post_int('rest_seconds');
    must($sets>=1 && $sets<=15 && $reps!=='' && $rest>=0 && $rest<=1800,'Séries, repetições ou descanso inválidos.');
    q('INSERT INTO workout_plan_items (workout_plan_id,exercise_id,sets,reps,rest_seconds,sort_order) VALUES (?,?,?,?,?,?)',[
        $plan,$exercise,$sets,$reps,$rest,(int)scalar('SELECT COUNT(*) FROM workout_plan_items WHERE workout_plan_id=?',[$plan])
    ]);
    flash('success','Exercício adicionado.');
}
function action_student_delete_exercise(): void {
    require_role('student');
    q('DELETE i FROM workout_plan_items i INNER JOIN workout_plans p ON p.id=i.workout_plan_id WHERE i.id=? AND p.user_id=?',[
        post_int('item_id'),user_id()
    ]);
    flash('success','Exercício removido.');
}
function action_student_delete_workout(): void {
    require_role('student');
    q('DELETE FROM workout_plans WHERE id=? AND user_id=?',[post_int('workout_plan_id'),user_id()]);
    flash('success','Rotina excluída. Sessões concluídas permanecem no histórico.');
}
function action_student_log_workout(): void {
    require_role('student');
    $planId=post_int('workout_plan_id');
    $plan=one('SELECT * FROM workout_plans WHERE id=? AND user_id=?',[$planId,user_id()]);
    must($plan!==null,'Treino não localizado.');
    $duration=post_int('duration_minutes'); must($duration>=1 && $duration<=1440,'Duração deve estar entre 1 e 1440 minutos.');
    $items=all('SELECT i.*,e.name FROM workout_plan_items i JOIN exercises e ON e.id=i.exercise_id WHERE i.workout_plan_id=? ORDER BY i.sort_order,i.id',[$planId]);
    db()->beginTransaction();
    try {
        q('INSERT INTO workout_sessions (user_id,workout_plan_id,duration_minutes,notes) VALUES (?,?,?,?)',[user_id(),$planId,$duration,post_string('notes',500)]);
        $sessionId=(int)db()->lastInsertId();
        foreach ($items as $i) {
            $id=(int)$i['id'];
            $reps=post_string('reps_'.$id,40);
            $load=post_string('load_'.$id,12);
            must($load==='' || (is_numeric($load) && (float)$load>=0 && (float)$load<=99999),'Carga inválida.');
            q('INSERT INTO workout_session_exercises (workout_session_id,exercise_id,actual_reps,load_kg) VALUES (?,?,?,?)',[
                $sessionId,$i['exercise_id'],$reps?:null,$load?:null
            ]);
        }
        if (isset($_POST['share_post'])) {
            q("INSERT INTO posts (user_id,workout_session_id,caption,visibility,duration_minutes) VALUES (?,?,?,'community',?)",[
                user_id(),$sessionId,'Treino concluído: '.$plan['title'].' 💪',$duration
            ]);
        }
        db()->commit();
    } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
    flash('success','Atividade registrada e salva no histórico.');
}
function action_student_log_meal(): void {
    require_role('student');
    $type=post_string('meal_type',30);
    must(in_array($type,['breakfast','morning_snack','lunch','afternoon_snack','dinner','supper'],true),'Refeição inválida.');
    $desc=post_string('description',700); must($desc!=='','Descreva os alimentos consumidos.');
    q('INSERT INTO meal_logs (user_id,meal_type,description) VALUES (?,?,?)',[user_id(),$type,$desc]);
    flash('success','Refeição registrada em seu histórico privado.');
}
function action_student_log_water(): void {
    require_role('student');
    $ml=post_int('milliliters');must($ml>=50 && $ml<=3000,'Informe uma quantidade de água entre 50 e 3000 mL.');
    q('INSERT INTO water_logs (user_id,milliliters) VALUES (?,?)',[user_id(),$ml]);
    flash('success','Água registrada.');
}
function action_student_save_meal_plan(): void {
    require_role('student');
    $title=post_string('title',120);must(mb_strlen($title)>2,'Informe um nome para as sugestões.');
    $types=['breakfast','morning_snack','lunch','afternoon_snack','dinner','supper'];
    db()->beginTransaction();
    try {
        q('INSERT INTO meal_plans (user_id,title,educational_only) VALUES (?,?,1)',[user_id(),$title]);
        $planId=(int)db()->lastInsertId();
        foreach ($types as $type) {
            $item=post_string($type,1200);
            if ($item!=='') q('INSERT INTO meal_plan_items (meal_plan_id,meal_type,suggestions) VALUES (?,?,?)',[$planId,$type,$item]);
        }
        db()->commit();
    } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
    flash('success','Anotações alimentares salvas de forma privada.');
}
function action_student_delete_meal_plan(): void {
    require_role('student');
    q('DELETE FROM meal_plans WHERE id=? AND user_id=?',[post_int('meal_plan_id'),user_id()]);
    flash('success','Sugestões removidas.');
}
