# Testes realizados e pendentes — Fit Zone v2 (azul + Groq)

## Verificados neste ambiente (23/11/2026)

- Sintaxe: todos os arquivos PHP (`php -l`) e o JavaScript (`node --check`) passaram.
- CSS: folhas `app.css` e `themes.css` analisadas com `tinycss2`, sem erros de parsing de regras.
- HTML renderizado: landing, login, cadastro e privacidade retornaram HTTP 200; URLs de páginas privadas sem sessão retornaram 303 para login.
- Arquivos estáticos (tema, logo e JS): HTTP 200.
- O layout do painel administrativo gera a tag `<img>` da logo e o botão de alternância de tema sem acessar o banco.
- Alternância do tema: teste JavaScript com DOM simulado verificou inicialização em escuro, troca para claro, persistência em `localStorage` e retorno ao escuro.
- Inspeção dos arquivos: nenhuma chave real de API nem arquivo `.env` no pacote; endpoint da Groq no backend; modelo padrão configurável em `GROQ_MODEL`.
- Não houve alteração no `schema.sql` ou `seed.sql`: a atualização não precisa reimportar tabelas.

## Pendente no computador com XAMPP

- Autenticação, criação de administrador, relatórios financeiros e fluxos do aluno com servidor MySQL funcionando.
- Teste real da integração Groq com uma **chave nova e válida**, modelo habilitado, cURL e HTTPS ativos (nenhuma chamada com a chave compartilhada foi efetuada).
- Inspeção visual interativa em navegador real: a automação de screenshot via Chromium foi bloqueada por política do ambiente; nenhum teste de contraste visual manual foi declarado como aprovado.
- Revisão ampla de segurança, performance e proteção de dados antes de uso público.

## Verificação local rápida

1. Com Apache/MySQL iniciados, acesse `http://localhost/fit-zone/public/`.
2. Clique em **Modo claro**, atualize a página e confira se continua claro; clique novamente para voltar ao escuro.
3. Entre com sua conta, confira a logo no canto superior esquerdo da sidebar e o botão de tema no topo.
4. Configure `GROQ_API_KEY` (nova) e `GROQ_MODEL` no `.env`. Como aluno, abra **Fit Zone AI** e envie uma pergunta curta.
5. Se aparecer erro de modelo ou autenticação, confirme o ID no console Groq; não envie a chave em capturas.

Código sem erros de sintaxe e páginas públicas funcionando **não** significam validação completa com MySQL ou com a API externa.
