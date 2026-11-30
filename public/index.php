<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/Support.php';
require_once dirname(__DIR__) . '/app/Actions.php';
require_once dirname(__DIR__) . '/app/Views.php';
require_once dirname(__DIR__) . '/app/AdminPages.php';
require_once dirname(__DIR__) . '/app/StudentPages.php';

$page=(string)($_GET['page']??'home');
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if ($page!=='submit') { http_response_code(405); exit('Método não permitido.'); }
        handle_post();
    }
    switch ($page) {
        case 'home': render_home(); break;
        case 'login': render_login(); break;
        case 'register': render_register(); break;
        case 'privacy': render_privacy(); break;
        case 'onboarding': render_onboarding(); break;
        case 'personal_plus': render_personal_plus(); break;
        case 'dashboard': render_dashboard(); break;
        case 'notifications': render_notifications(); break;
        case 'notification_count': render_notification_count(); break;
        case 'students': render_students(); break;
        case 'student_detail': render_student_detail(); break;
        case 'finance': render_finance(); break;
        case 'plans': render_plans(); break;
        case 'feed': render_feed(); break;
        case 'workouts': render_workouts(); break;
        case 'progress': render_progress(); break;
        case 'meals': render_meals(); break;
        case 'profile': render_profile(); break;
        case 'member_profile': render_profile((int)($_GET['id']??0)); break;
        case 'membership': render_membership(); break;
        case 'ai': render_ai(); break;
        case 'settings': render_settings(role()==='admin'?'admin':'student'); break;
        default: http_response_code(404); layout_start('Página não encontrada','home'); empty_state('Página não encontrada','Verifique o endereço.');layout_end();
    }
} catch (PDOException $ex) {
    error_log('Fit Zone DB: '.$ex->getMessage());
    http_response_code(503);
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Banco indisponível</title><body style="background:#0c0e13;color:#f4f7fa;font:16px sans-serif;padding:10vw"><h1>Banco de dados indisponível</h1><p>Verifique o MySQL, o arquivo .env e a importação do schema.sql.</p><a style="color:#c8ff62" href="index.php">Página inicial</a></body></html>';
} catch (Throwable $ex) {
    error_log('Fit Zone: '.$ex->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Erro</title><body style="background:#0c0e13;color:#f4f7fa;font:16px sans-serif;padding:10vw"><h1>Ocorreu um erro inesperado</h1><p>Confira o log do PHP e as dependências do projeto.</p></body></html>';
}
