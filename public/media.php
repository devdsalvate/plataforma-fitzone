<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/Support.php';
// Entrega protegida de imagens do feed ou avatar; arquivos reais ficam fora de public/.
try {
    $user=current_user();
    if (!$user) {http_response_code(403);exit('Acesso restrito.');}
    $name=(string)($_GET['file']??'');
    if (!preg_match('/^[a-f0-9]{40}\.(jpg|png|webp)$/',$name,$m)) {http_response_code(404);exit;}
    $dbPath='/uploads/'.$name;
    $avatar=one('SELECT user_id FROM student_profiles WHERE avatar_path=?',[$dbPath]);
    if (!$avatar) {
        $post=one('SELECT user_id,visibility FROM posts WHERE image_path=?',[$dbPath]);
        if (!$post || ($post['visibility']!=='community' && (int)$post['user_id']!==user_id()) || ($post['visibility']==='community' && $user['role']!=='student' && (int)$post['user_id']!==user_id())) {
            http_response_code(403);exit('Acesso restrito.');
        }
    }
    $file=dirname(__DIR__).'/storage/uploads/'.$name;
    if (!is_file($file)) {http_response_code(404);exit;}
    $types=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    header('Content-Type: '.$types[$m[1]]);
    header('Content-Length: '.filesize($file));
    header('Cache-Control: private, max-age=60');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
} catch (Throwable $ex) {
    error_log('Fit Zone media: '.$ex->getMessage());http_response_code(404);
}
