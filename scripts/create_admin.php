<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403);exit('Use o terminal.');}
require_once dirname(__DIR__) . '/app/Support.php';
function console_input(string $label): string {
    echo $label;
    $value=fgets(STDIN);
    if ($value===false) throw new RuntimeException('Entrada não recebida.');
    return trim($value);
}
echo "\nFIT ZONE — CRIAÇÃO DE ADMINISTRADOR LOCAL\n";
echo "Requer schema.sql já importado e .env configurado.\n\n";
try {
    $name=console_input('Nome do administrador: ');
    $email=strtolower(console_input('E-mail do administrador: '));
    $password=console_input('Senha forte (mínimo 10 caracteres): ');
    if (mb_strlen($name)<3 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10) throw new RuntimeException('Nome, e-mail ou senha inválidos.');
    if (one('SELECT id FROM users WHERE email=?',[$email])) throw new RuntimeException('Este e-mail já existe.');
    q("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'admin')",[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
    echo "\nAdministrador criado com sucesso.\nAcesse http://localhost/fit-zone/public/ e faça login.\n";
} catch (Throwable $ex) {
    echo "Erro: ".$ex->getMessage()."\n";exit(1);
}
