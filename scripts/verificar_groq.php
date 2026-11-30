<?php
declare(strict_types=1);
// Diagnóstico local: não exibe a chave, modelo, senha, ou qualquer credencial.
$path = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$exists = is_file($path);
echo "FIT ZONE - VERIFICACAO GROQ\n";
echo 'Arquivo .env na pasta raiz: ' . ($exists ? 'SIM' : 'NAO') . PHP_EOL;
$seen = false;
$hasValue = false;
if ($exists) {
    foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if (preg_match('/^GROQ_API_KEY\s*=\s*(.*)$/', $line, $matches)) {
            $seen = true;
            $v = trim($matches[1], " \t\r\n\"'");
            $hasValue = $v !== '';
        }
    }
}
echo 'Linha GROQ_API_KEY encontrada: ' . ($seen ? 'SIM' : 'NAO') . PHP_EOL;
echo 'Linha GROQ_API_KEY preenchida: ' . ($hasValue ? 'SIM' : 'NAO') . PHP_EOL;
require_once dirname(__DIR__) . '/app/Support.php';
$key = trim(env('GROQ_API_KEY'));
echo 'PHP reconhece a chave: ' . ($key !== '' ? 'SIM' : 'NAO') . PHP_EOL;
echo 'Formato parece chave Groq: ' . (str_starts_with($key, 'gsk_') ? 'SIM' : 'NAO') . PHP_EOL;
echo "(Este teste nao faz chamada a API.)\n";
