<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403);exit("Use o terminal.\n");}
require_once dirname(__DIR__) . '/app/Support.php';
echo "FIT ZONE v3 — MIGRAÇÃO DA BASE EXISTENTE\n";
try {
    $done=(int)scalar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='plans' AND COLUMN_NAME='code'");
    if ($done) {echo "A estrutura v3 já existe. Não é necessário importar novamente.\n";exit(0);}
    $file=dirname(__DIR__) . '/database/migrate_v3.sql';
    $sql=preg_replace('/^\s*--[^\n]*$/m','',file_get_contents($file));
    $commands=array_filter(array_map('trim',explode(';',$sql)));
    foreach ($commands as $command) {
        db()->exec($command);
        echo '. ';
    }
    echo "\nMigração concluída. Dados anteriores preservados.\n";
} catch (Throwable $e) {
    echo "\nERRO NA MIGRAÇÃO: ".$e->getMessage()."\n";
    echo "Confira o MySQL, o arquivo .env e um backup do banco antes de tentar novamente.\n";
    exit(1);
}
