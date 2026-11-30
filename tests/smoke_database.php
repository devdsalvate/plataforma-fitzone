<?php
declare(strict_types=1);
// Teste de leitura do banco depois de importar schema.sql. Não grava dados.
if (PHP_SAPI !== 'cli') {http_response_code(403);exit('Use o terminal.');}
require_once dirname(__DIR__) . '/app/Support.php';
$required=['users','student_profiles','plans','memberships','invoices','payments','posts','post_likes','comments','workout_plans','exercises','workout_plan_items','workout_sessions','workout_session_exercises','meal_plans','meal_plan_items','meal_logs','water_logs','ai_messages','audit_logs','login_attempts','plan_offers','wellness_profiles','membership_requests','personal_trainers','personal_slots','personal_bookings'];
$ok=true;
try {
    echo "FIT ZONE — VERIFICAÇÃO DE BANCO\n";
    $found=array_column(all('SHOW TABLES'),'Tables_in_'.env('DB_DATABASE','fitzone_db'));
    foreach($required as $table){
        $exists=in_array($table,$found,true);
        printf("[%s] %s\n",$exists?'OK':'FALHA',$table);
        if(!$exists)$ok=false;
    }
    $planCount=(int)scalar('SELECT COUNT(*) FROM plans');
    echo "Planos cadastrados: {$planCount}\n";
    echo 'Ofertas por período: '.(int)scalar('SELECT COUNT(*) FROM plan_offers')."\n";
    echo "Tabela de usuários: ".(int)scalar('SELECT COUNT(*) FROM users')." contas\n";
} catch (Throwable $e) {fwrite(STDERR,"[FALHA] {$e->getMessage()}\n");exit(1);}
exit($ok?0:1);
