<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403);exit('Use apenas o terminal.');}
require_once dirname(__DIR__) . '/app/Support.php';
require_once dirname(__DIR__) . '/app/Auth.php';
require_once dirname(__DIR__) . '/app/Entitlements.php';
require_once dirname(__DIR__) . '/app/Commerce.php';
if (env('APP_ENV') !== 'local') {fwrite(STDERR,"Seed demonstrativo permitido somente com APP_ENV=local.\n");exit(1);}
try {
    echo "FIT ZONE — DADOS DEMONSTRATIVOS (fictícios)\n";
    // Os três planos da v3 já são instalados pela migração; não recriar Premium/Black.
    $exercises=[['Supino reto','Peito'],['Supino inclinado','Peito'],['Tríceps corda','Tríceps'],['Agachamento','Pernas'],['Leg press','Pernas'],['Puxada frontal','Costas'],['Rosca direta','Bíceps']];
    foreach ($exercises as [$name,$muscle]) q('INSERT INTO exercises (name,muscle_group) VALUES (?,?) ON DUPLICATE KEY UPDATE muscle_group=VALUES(muscle_group)',[$name,$muscle]);
    $demoPass='Demo@'.bin2hex(random_bytes(5)).'!';
    $adminPass='Admin@'.bin2hex(random_bytes(5)).'!';
    if (!one('SELECT id FROM users WHERE email=?',['admin.demo@fitzone.test'])) {
        q("INSERT INTO users (full_name,email,password_hash,role,must_change_password) VALUES ('Admin Demonstração','admin.demo@fitzone.test',?,'admin',1)",[password_hash($adminPass,PASSWORD_DEFAULT)]);
        echo "ADMIN: admin.demo@fitzone.test | senha: {$adminPass}\n";
    } else echo "ADMIN DEMO já existe (senha não alterada).\n";
    $students=[['João Exemplo','joao.demo@fitzone.test','pro'],['Pedro Exemplo','pedro.demo@fitzone.test','basic'],['Marina Exemplo','marina.demo@fitzone.test','plus']];
    $ids=[];
    foreach ($students as [$name,$email,$plan]) {
        $existing=one('SELECT id FROM users WHERE email=?',[$email]);
        if ($existing) { $ids[]=(int)$existing['id']; continue; }
        $id=create_student_account($name,$email,$demoPass,'2002-03-12',null,'Condicionamento físico',true,true);
        $ids[]=$id;
        q("INSERT INTO wellness_profiles (user_id,weight_kg,height_cm,sex_for_estimate,activity_level,goal,bmr_estimate) VALUES (?,70,175,'unspecified','moderate','Condicionamento físico',NULL)",[$id]);
        $planId=(int)scalar('SELECT id FROM plans WHERE code=?',[$plan]);
        $offer=one("SELECT id,price_total FROM plan_offers WHERE plan_id=? AND term='monthly'",[$planId]);
        $price=$offer['price_total'];
        q("INSERT INTO memberships (user_id,plan_id,monthly_price,status,start_date,billing_day,offer_id) VALUES (?,?,?,'active',DATE_SUB(CURDATE(),INTERVAL 4 MONTH),10,?)",[$id,$planId,$price,$offer['id']]);
        $mem=(int)db()->lastInsertId();
        $month=date('Y-m-01');
        $prev=date('Y-m-01',strtotime('-1 month'));
        $prev2=date('Y-m-01',strtotime('-2 month'));
        foreach ([$prev2,$prev,$month] as $period) {
            $due=substr($period,0,7).'-10';
            q('INSERT INTO invoices (membership_id,period_month,due_date,amount) VALUES (?,?,?,?)',[$mem,$period,$due,$price]);
        }
        echo "ALUNO: {$email} | senha: {$demoPass}\n";
    }
    if (count($ids)===3) {
        $adminId=(int)scalar('SELECT id FROM users WHERE email=?',['admin.demo@fitzone.test']);
        $invoice=one("SELECT i.* FROM invoices i JOIN memberships m ON m.id=i.membership_id WHERE m.user_id=? AND i.status='pending' ORDER BY i.period_month LIMIT 1",[$ids[0]]);
        if ($invoice) {
            q("INSERT INTO payments (invoice_id,amount,payment_date,payment_method,recorded_by) VALUES (?,?,CURDATE(),'pix',?)",[$invoice['id'],$invoice['amount'],$adminId]);
            q("UPDATE invoices SET status='paid' WHERE id=?",[$invoice['id']]);
        }
        if (!one('SELECT id FROM posts WHERE user_id=?',[$ids[0]])) {
            q("INSERT INTO posts (user_id,caption,visibility,muscle_group,duration_minutes) VALUES (?,'Treino de peito e tríceps finalizado! Hoje foi dia de superar limites. 💪','community','Peito e tríceps',65)",[$ids[0]]);
            $postId=(int)db()->lastInsertId();
            q('INSERT INTO post_likes (post_id,user_id) VALUES (?,?)',[$postId,$ids[1]]);
            q('INSERT INTO comments (post_id,user_id,body) VALUES (?,?,?)',[$postId,$ids[1],'Boa! Vamos juntos!']);
        }
        if (!one('SELECT id FROM workout_plans WHERE user_id=?',[$ids[0]])) {
            q("INSERT INTO workout_plans (user_id,title,day_of_week,description) VALUES (?,'Treino A — Peito e Tríceps',1,'Demonstração, requer revisão profissional')",[$ids[0]]);
            $workout=(int)db()->lastInsertId();
            $exId=(int)scalar("SELECT id FROM exercises WHERE name='Supino reto'");
            q("INSERT INTO workout_plan_items (workout_plan_id,exercise_id,sets,reps,rest_seconds) VALUES (?,?,4,'10',90)",[$workout,$exId]);
            q("INSERT INTO workout_sessions (user_id,workout_plan_id,duration_minutes,notes) VALUES (?,?,65,'Treino fictício de demonstração')",[$ids[0],$workout]);
        }
    }
    echo "\nUse esses usuários no XAMPP local. Senhas são mostradas apenas nesta execução.\n";
    echo "AVISO: exclua dados demo e crie contas próprias antes de usar em produção.\n";
} catch (Throwable $ex) {fwrite(STDERR,"Erro: {$ex->getMessage()}\n");exit(1);}
