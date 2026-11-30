<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/app/Support.php';
$root=dirname(__DIR__);
function flag(string $label,bool $good): void { echo str_pad($label,38).($good?'OK':'FALTA').PHP_EOL; }

echo "
FIT ZONE 6 — DIAGNÓSTICO LOCAL
";
echo "Arquivos privados e senhas NÃO são impressos.

";
$envPresent=is_file($root.'/.env');
flag('Arquivo .env na pasta fit-zone:', $envPresent);
foreach (['pdo_mysql','mbstring','curl','fileinfo'] as $ext) flag('Extensão PHP '.$ext.':',extension_loaded($ext));
flag('Groq configurada (sem mostrar chave):', trim(env('GROQ_API_KEY'))!=='');
if(!$envPresent || !extension_loaded('pdo_mysql')) {
   echo "
Crie .env a partir de .env.example na pasta principal e confirme as extensões PHP.
";
   exit(1);
}
try {
   db();
   flag('Conexão com MySQL:',true);
   $tables=(int)scalar("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('users','plans','plan_offers','wellness_profiles','membership_requests','student_progress_goals','student_checkins')");
   flag('Tabelas obrigatórias v6 (7/7):',$tables===7);
   $plans=(int)scalar("SELECT COUNT(*) FROM plans WHERE code IN ('basic','pro','plus')");
   flag('Planos Básico/Pro/Plus (3/3):',$plans===3);
   if ($tables!==7) echo "Falta alguma migração. Para base antiga importe database/migrate_v6.sql após garantir que migrate_v3.sql já foi aplicado.
";
} catch (Throwable $ex) {
   flag('Conexão com MySQL:',false);
   echo "Detalhe resumido: ".preg_replace('/(password|senha)[^ ]*/i','[oculto]',$ex->getMessage())."
";
   exit(1);
}
echo "
Abra: http://localhost/fit-zone/public/
";
