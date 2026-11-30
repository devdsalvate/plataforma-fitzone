# Testes da versão 6

PASSARAM no ambiente local de desenvolvimento:
- `php -l` em todos os `.php`
- `node --check public/assets/js/app.js`
- `php tests/test_session_scopes_v4.php` — 12 rotas
- `php tests/test_ai_workout_v5.php` — 10 cenários de validação
- `php tests/test_admin_delete_student.php` — 5 cenários simulados
- `php tests/test_progress_v6.php` — metas/indicadores semanais e permissões

NÃO CONCLUÍDOS AQUI: conexão a MySQL/MariaDB real, importação SQL no phpMyAdmin,
fluxos do navegador, criação ADM real, publicação de fotos e chamada à Groq.
O comando `php scripts/verificar_instalacao.php` deste ambiente relatou falta de `.env`
e extensões PHP (o XAMPP no Windows do usuário é um ambiente diferente).

Não inserir credenciais reais em testes, README ou repositório.
