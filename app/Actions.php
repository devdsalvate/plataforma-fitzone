<?php
declare(strict_types=1);
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Entitlements.php';
require_once __DIR__ . '/Onboarding.php';
require_once __DIR__ . '/Commerce.php';
require_once __DIR__ . '/ManualWorkout.php';
require_once __DIR__ . '/Admin.php';
require_once __DIR__ . '/Student.php';
require_once __DIR__ . '/Progress.php';
require_once __DIR__ . '/AI.php';

function handle_post(): never {
    $name=post_string('action',50);
    $ajax=($name==='ai_send' && ($_POST['ajax']??'')==='1');
    $returnPage=post_string('return_page',40) ?: 'home';
    $pages=['home','login','register','dashboard','notifications','students','student_detail','finance','plans','feed','workouts','progress','meals','profile','membership','ai','settings','member_profile','onboarding','personal_plus'];
    if (!in_array($returnPage,$pages,true)) $returnPage='home';
    $params=[];
    $paramId=post_int('return_id');
    if ($paramId && in_array($returnPage,['student_detail','member_profile'],true)) $params['id']=$paramId;
    try {
        assert_csrf();
        $sessionUser=current_user();
        if ($sessionUser && (int)$sessionUser['must_change_password'] === 1 && !in_array($name,['update_password','logout'],true)) {
            throw new RuntimeException('É necessário trocar sua senha temporária antes de continuar.');
        }
        if (str_starts_with($name, 'student_') || str_starts_with($name, 'ai_')) {
            require_role('student');
            must(student_has_consent(), 'Aceite a política de privacidade em Configurações.');
        }
        // A interface não é a barreira de segurança: autorização aplicada em cada POST.
        $manualActions=['student_create_workout','student_quick_workout','student_add_exercise','student_delete_exercise','student_delete_workout','student_log_workout','student_log_meal','student_log_water','student_save_progress_goal','student_save_checkin','student_delete_checkin','student_save_meal_plan','student_delete_meal_plan'];
        $communityActions=['student_save_post','student_delete_post','student_toggle_like','student_comment','student_delete_comment'];
        if (in_array($name,$manualActions,true)) require_feature('manual');
        if (in_array($name,$communityActions,true)) require_feature('community');
        if (str_starts_with($name,'ai_')) require_feature('ai');
        switch ($name) {
            case 'register': action_register();
            case 'login': action_login();
            case 'logout': must(user_id()>0,'Não autenticado.'); action_logout();
            case 'update_password': action_update_password(); break;
            case 'update_contact': action_update_contact(); break;
            case 'accept_privacy': action_accept_privacy(); break;
            case 'admin_add_student': action_admin_add_student(); break;
            case 'admin_update_student': action_admin_update_student(); break;
            case 'admin_delete_student': action_admin_delete_student(); break;
            case 'admin_save_plan': action_admin_save_plan(); break;
            case 'admin_membership': action_admin_membership(); break;
            case 'admin_membership_status': action_admin_membership_status(); break;
            case 'admin_generate_invoices': action_admin_generate_invoices(); break;
            case 'admin_record_payment': action_admin_record_payment(); break;
            case 'admin_void_payment': action_admin_void_payment(); break;
            case 'admin_edit_invoice': action_admin_edit_invoice(); break;
            case 'admin_cancel_invoice': action_admin_cancel_invoice(); break;
            case 'student_save_profile': action_student_save_profile(); break;
            case 'student_save_post': action_student_save_post(); break;
            case 'student_delete_post': action_student_delete_post(); break;
            case 'student_toggle_like': action_student_toggle_like(); break;
            case 'student_comment': action_student_comment(); break;
            case 'student_delete_comment': action_student_delete_comment(); break;
            case 'student_save_stats': action_student_save_stats(); break;
            case 'student_request_plan': action_student_request_plan(); break;
            case 'student_book_personal': action_student_book_personal(); break;
            case 'student_cancel_personal': action_student_cancel_personal(); break;
            case 'student_quick_workout': action_student_quick_workout(); break;
            case 'student_create_workout': action_student_create_workout(); break;
            case 'student_add_exercise': action_student_add_exercise(); break;
            case 'student_delete_exercise': action_student_delete_exercise(); break;
            case 'student_delete_workout': action_student_delete_workout(); break;
            case 'student_log_workout': action_student_log_workout(); break;
            case 'student_log_meal': action_student_log_meal(); break;
            case 'student_log_water': action_student_log_water(); break;
            case 'student_save_progress_goal': action_student_save_progress_goal(); break;
            case 'student_save_checkin': action_student_save_checkin(); break;
            case 'student_delete_checkin': action_student_delete_checkin(); break;
            case 'student_save_meal_plan': action_student_save_meal_plan(); break;
            case 'student_delete_meal_plan': action_student_delete_meal_plan(); break;
            case 'admin_process_request': action_admin_process_request(); break;
            case 'admin_update_offer': action_admin_update_offer(); break;
            case 'admin_reset_student_password': action_admin_reset_student_password(); break;
            case 'admin_toggle_student': action_admin_toggle_student(); break;
            case 'admin_add_trainer': action_admin_add_trainer(); break;
            case 'admin_add_slot': action_admin_add_slot(); break;
            case 'ai_generate_meals': action_ai_generate_meals(); break;
            case 'ai_generate_workout': action_ai_generate_workout(); break;
            case 'ai_send':
                $answer=action_ai_send();
                if ($ajax) {
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                    echo json_encode(['ok'=>true,'answer'=>$answer,'time'=>date('d/m/Y H:i')],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
                    exit;
                }
                break;
            case 'ai_clear': action_ai_clear(); break;
            default: throw new RuntimeException('Operação não reconhecida.');
        }
    } catch (RuntimeException $ex) {
        if ($ajax) ai_ajax_error($ex->getMessage(),422);
        flash('error',$ex->getMessage());
    } catch (PDOException $ex) {
        error_log('Fit Zone database: '.$ex->getMessage());
        if ($ajax) ai_ajax_error('O servidor não conseguiu salvar sua conversa. Tente novamente.',503);
        flash('error','Operação não concluída. Verifique os dados e tente novamente.');
    } catch (Throwable $ex) {
        error_log('Fit Zone: '.$ex->getMessage());
        if ($ajax) ai_ajax_error('Não foi possível obter a resposta. Tente novamente.',500);
        flash('error','Erro inesperado. Confira o ambiente e tente novamente.');
    }
    redirect($returnPage,$params);
}

/** Erros do chat AJAX não interrompem nem recarregam o histórico na tela. */
function ai_ajax_error(string $message,int $status=422): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok'=>false,'error'=>$message],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
