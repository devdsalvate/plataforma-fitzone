# FIT ZONE v6 — SISTEMA COMPLETO (PHP + MySQL + Groq)

> **Esta versão é um projeto completo, não uma atualização parcial.** Contém o site, administrador, alunos, SQL, estilos, JavaScript e scripts Windows. A versão v6 reúne o que existia na v5, a exclusão segura de contas (v5.1) e correções de leitura do `.env`, além de **Minha evolução**.

## O que está incluído

- **ADM:** indicadores financeiros, alunos, criação/edição/desativação/exclusão de contas elegíveis, redefinição de senha, planos Básico/Pro/Plus, solicitações, matrículas, cobranças, pagamentos, Personal Plus (capacidade de 1–3 alunos por horário) e auditoria.
- **Aluno:** feed com fotos e comentários, perfil, estatísticas iniciais, contratação por solicitação, treinos manuais, rotina por IA (somente Plus adulto), alimentação, água do dia, histórico de treino e chat Groq animado.
- **Nova página Minha evolução (Pro/Plus):** meta semanal flexível, contagem de treinos concluídos, minutos e gráfico de oito semanas, consumo de água de hoje e registro privado de conquistas e disposição. Dados pessoais desta página **não são publicados no feed nem enviados à Groq**.
- **Acessos simultâneos:** cookies de sessão separados para administrador e aluno, permitindo ambos no mesmo navegador em abas diferentes. Duas contas do mesmo tipo requerem perfis de navegador separados.
- **Design:** escuro azul por padrão, claro branco/cinza/azul, animações com redução respeitando acessibilidade, `<img>` editável para sua logo em `app/Views.php`.

## INSTALAR DO ZERO (sem dados anteriores)

1. Extraia a pasta `fit-zone` do ZIP para `C:\Turma1\xampp\htdocs\fit-zone` (ou `C:\xampp\htdocs\fit-zone`, conforme onde instalou o XAMPP). **Evite uma pasta `fit-zone` dentro de outra `fit-zone`.**
2. No XAMPP, inicie **Apache** e **MySQL**. Abra `http://localhost/phpmyadmin/` e importe **somente** `database/instalacao_completa.sql` (ele cria o banco, todas as tabelas v6, três planos e exercícios). **Não importe `schema.sql` ou `seed.sql` separadamente se utilizar o arquivo completo.**
3. Na pasta principal do projeto, copie `.env.example` e renomeie a cópia para `.env`. Confirme `DB_DATABASE=fitzone_db`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USERNAME=root`, `DB_PASSWORD=""` para o XAMPP padrão (altere se usa credenciais próprias).
4. Se quiser IA, insira **uma chave nova e privada** no `.env`: `GROQ_API_KEY="gsk_..."` e confira `GROQ_MODEL`. Nunca coloque a chave no JavaScript, GitHub ou numa captura de tela. Revogue todas as chaves anteriormente publicadas.
5. Execute `scripts/verificar_instalacao_windows.bat`. Ele confirma o `.env`, extensões PHP, conexão MySQL e tabelas v6, **sem revelar a chave**.
6. Execute `scripts/criar_admin_windows.bat`, informe nome, e-mail e senha forte. **Nenhum administrador ou senha de demonstração é criado automaticamente.**
7. Acesse `http://localhost/fit-zone/public/`. Cadastre alunos; no ADM, aprove solicitações e registre pagamentos para liberar os recursos correspondentes.

## ATUALIZAR UM SISTEMA COM ALUNOS JÁ CADASTRADOS

1. **Faça backup** pelo phpMyAdmin (`fitzone_db` → Exportar → SQL) e copie a pasta existente, inclusive `.env` e `storage/uploads/`.
2. Copie o **conteúdo** da pasta `fit-zone` do ZIP sobre a pasta anterior, substituindo o código, **sem sobrescrever seu `.env` nem excluir `storage/uploads`**.
3. No phpMyAdmin, **se** sua instalação antiga já tinha as tabelas `plan_offers` e `wellness_profiles`, importe apenas `database/migrate_v6.sql` (é repetível e não remove registros). Se não tinha essas tabelas, ainda falta a migração v3 anterior: confira o backup e importe `migrate_v3.sql` **uma vez**, depois `migrate_v6.sql`.
4. **Nunca importe `instalacao_completa.sql` em uma base com alunos cadastrados.** Não recrie o administrador se já possui um.
5. Execute o diagnóstico Windows acima, abra o site e atualize a página com **Ctrl + F5**.

## Planos e liberação

| Plano | Mensal sem contrato | Semestral | Anual | Recursos |
|---|---:|---:|---:|---|
| Básico | R$ 130 | R$ 599,40* | R$ 1.198,80* | Acesso presencial e feed |
| Pro | R$ 180 | R$ 720* | R$ 1.100 | Básico + treinos/alimentação manuais + Minha evolução |
| Plus | R$ 220 | R$ 900* | R$ 1.300 | Pro + Groq/IA educativa |

*Valores provisórios e configuráveis pelo ADM. Personal Plus é um adicional de R$ 40 por mês do período contratado. Não há cobrança online automática: a equipe confirma pagamentos manualmente. A IA não substitui profissional de educação física ou nutrição; geração individualizada apenas para adultos e treinos gerados ficam como **rascunhos aguardando revisão**.*

## O que foi testado

- Sintaxe de todos os PHP e do JavaScript: OK.
- Rotas de sessões independentes: 12 casos OK.
- Validação do treino por IA: 10 cenários OK.
- Exclusão segura de aluno: 5 cenários simulados OK.
- Evolução semanal e permissões: testes de unidade OK.
- **Não testado aqui em um MySQL real nem com sua chave Groq**: importar e operar o banco, efetuar pagamentos, enviar imagens e chamar a API. Faça os testes no XAMPP antes de usar com pessoas reais.

---

## Referência técnica das versões anteriores

# FIT ZONE V5 — GERADOR DE TREINOS POR IA E CHAT REFORMULADO

Esta versão atualiza a Fit Zone **v4**, mantendo os mesmos dados, contas, notificações, planos e banco MySQL.

## Como instalar sem perder dados

1. No **phpMyAdmin**, exporte o banco `fitzone_db` como arquivo SQL de backup. Salve também uma cópia da pasta atual `fit-zone`.
2. Extraia este ZIP; copie **o conteúdo** da pasta `fit-zone/` extraída por cima de `C:\Turma1\xampp\htdocs\fit-zone` (adapte o caminho para seu XAMPP).
3. **Não substitua nem apague `.env`, `storage/uploads/`, `public/uploads/`**. Suas fotos, sua chave Groq e os dados do banco devem permanecer.
4. **Não importe `schema.sql`, `seed.sql` nem `migrate_v3.sql` novamente.** Esta versão usa o banco da v3/v4 sem nova migração.
5. Confirme Apache e MySQL ligados, recarregue com **Ctrl+F5** e faça login.

## Treinos sugeridos pela Groq

Acesse **Meus Treinos → Personalizar com IA** com uma conta de **aluno adulto, Plus ativo e pagamento confirmado** e com estatísticas já preenchidas. O formulário pergunta:

- objetivo: força, hipertrofia, condicionamento e controle do peso, resistência ou disposição;
- dias por semana (1–6) e nível de experiência;
- duração da sessão, equipamentos, região prioritária, preferência de cardio e baixo impacto.

A API Groq monta uma **semana**, respeitando os dias selecionados (exemplo: 3 dias = segunda, quarta e sexta). Cada dia vira um treino salvo no MySQL como **rascunho**. O prompt pede somente exercícios já cadastrados, séries, repetições e pausas. O PHP checa os IDs, evita duplicatas por sessão, verifica os limites e só depois grava, tudo em uma única transação. Nenhuma rotina é marcada como revisada por profissional automaticamente.

Para objetivo de força, pede-se menor quantidade de repetições e intervalos adequados à experiência; em condicionamento/controle do peso podem ser sugeridas orientações gerais de cardio. O sistema não promete emagrecimento, não prescreve cargas máximas e não substitui orientação de educador físico. Para menores de 18 anos, não há geração automática de treinos individualizados.

**API e erros:** as chamadas são feitas no backend PHP usando `GROQ_API_KEY` e `GROQ_MODEL` do `.env`. Para o modelo `openai/gpt-oss-120b` o código usa raciocínio `low`, JSON mode e limite de tokens ampliado. Respostas inválidas são rejeitadas e podem ser tentadas novamente; falhas não gravam treinos incompletos. A Groq pode apresentar indisponibilidade ou limites de uso. Não foi possível realizar chamada real à API neste ambiente.

## Chat e interface

O chat usa **AJAX** para enviar mensagens sem recarregar a página, mostra bolhas animadas, indicador de digitação, erros no próprio chat, atalhos de perguntas e entrada com **Enter** (Shift+Enter quebra linha). Permanece o salvamento em `ai_messages` e o envio de mensagens ao provedor Groq. Com JavaScript desativado, o formulário continua a usar o envio convencional com atualização de página.

O CSS traz animações sutis em botões, painéis e janelas, e respeita `prefers-reduced-motion`. Mantém o tema **escuro azul por padrão** e o tema **claro branco/cinza/azul**. JS/CSS usam `?v=5` para atualizar o cache.

## Validação executada e pendências

- PHP: verificação de sintaxe de todos os arquivos — OK.
- JavaScript: `node --check` — OK.
- `php tests/test_ai_workout_v5.php`: testes de preferências, divisão dos dias e validação da resposta estruturada — OK.
- **Ainda não testado com a Groq real nem com MySQL conectado:** criação real de semana, histórico do chat com duas contas e responsividade no navegador do usuário. Faça esse teste local antes de utilizar com alunos.
- Extensões PHP necessárias: `pdo_mysql`, `mbstring`, `curl`, `fileinfo`.

**Segurança:** a chave Groq que apareceu anteriormente na conversa e em imagens deve ser revogada. Use uma chave nova somente no `.env`, que não deve ir para o GitHub.

---

# ATUALIZAÇÃO V4 — DUAS CONTAS E PEDIDOS SIMPLIFICADOS

A versão v4 separa as sessões de administrador e aluno em cookies diferentes. Assim,
pode-se abrir o **painel ADM** e a **área do aluno** em duas abas do mesmo navegador.
Para duas contas **do mesmo tipo**, use perfis independentes do navegador.
Ao atualizar, será necessário fazer login novamente; as senhas e dados existentes
não são alterados.

O aluno agora faz a escolha em **um formulário**: plano/periodicidade, adicional
Personal Plus se aplicável, e botão **Enviar solicitação**. O status aparece em
**Minha matrícula**. A administração recebe o pedido no sino da barra superior,
com contagem que é atualizada a cada 12 segundos enquanto a aba ADM estiver aberta
(e imediatamente ao voltar à aba). Há uma nova tela **Solicitações** com botões
**Aprovar** e **Recusar**. A aprovação gera cobrança pendente: o acesso só é
liberado após registrar o pagamento no Financeiro.

Para atualizar a partir da v3: **faça backup da pasta e do banco**; copie os arquivos
novos da pasta `fit-zone` por cima da instalação, **sem substituir `.env` nem
`storage/uploads`**. **Não execute nenhuma migração SQL nova**; a versão 4 usa as
mesmas tabelas da v3 (`membership_requests`, `plan_offers` etc.).
Recarregue o site com Ctrl+F5 e entre novamente nas contas.

As notificações são internas à plataforma (sem e-mail/SMS) e testes completos de
pagamentos e banco MySQL devem ser feitos no XAMPP da máquina onde ele está instalado.

---

# FIT ZONE v3 — PHP + MySQL + Groq

Sistema acadêmico de gerenciamento de academia. Requer **PHP 8.2+**, MySQL/MariaDB (XAMPP), extensões PHP `pdo_mysql`, `mbstring`, `curl` e `fileinfo`. Sem React, Firebase ou Node no aplicativo.

## O que há nesta atualização

- Interface responsiva em **modo escuro padrão** (preto/azul-marinho/azul) e modo claro (branco/cinza-claro/azul). O botão alterna e memoriza a preferência no navegador.
- `public/assets/img/logo.svg`: substitua pela sua logo ou ajuste o elemento `<img>` da sidebar em `app/Views.php`.
- Cadastro -> **Minhas estatísticas** (data de nascimento/idade, peso, altura, sexo para estimativa, atividade, objetivo). Estimativa metabólica Mifflin–St Jeor **apenas para maiores de 18 anos**, calculada pelo PHP de forma verificável. É uma estimativa de metabolismo basal, **não** consumo diário recomendado.
- **Básico**: academia e feed/fotos/legendas/curtidas/comentários. Não libera treinamentos ou alimentação.
- **Pro**: Básico + montar seus próprios treinos em um formulário e escrever sugestões de refeições, registrar refeições/água e histórico.
- **Plus**: Pro + Groq para chat e sugestões de treino/alimentação. Geração personalizada restrita a **adultos**; conteúdo deve ser validado por profissional. Não há dietas restritivas, prescrições clínicas nem metas calóricas automáticas.
- **Personal Plus** (opcional, apenas Plus): +R$ 40/mês, profissional designado pela administração, agendamento com **1 a 3 alunos por hora** e limitação transacional de vagas. O profissional é registrado/gerenciado no painel admin, sem login independente nesta etapa.
- **Água**: painel do dia faz soma somente de registros com data de **hoje no fuso de São Paulo**; a cada virada do dia recomeça de zero, mantendo registros históricos, sem cron job.
- **Planos**: 3 níveis × 3 períodos. Solicitações pelo site ficam pendentes; acesso só é liberado após aprovação administrativa + registro real de pagamento; pagamento online *não está implementado*.
- **Administração**: matrículas, preços, financeiro, contas de alunos, alteração cadastral, **redefinição de senha temporária**, treinadores, vagas e solicitações. Senhas antigas não são recuperáveis nem visíveis — só hashes estão armazenados.

## Preços inicialmente cadastrados

| Plano | Mensal sem contrato | Semestral (pagamento único) | Anual (pagamento único) |
|---|---:|---:|---:|
| Básico | R$ 130,00 | R$ 599,40* | R$ 1.198,80* |
| Pro | R$ 180,00 | R$ 720,00* | R$ 1.100,00 |
| Plus | R$ 220,00 | R$ 900,00* | R$ 1.300,00 |

\* **Preços provisórios**: calculados a partir dos valores originalmente sugeridos para contratação (Básico R$ 99,90/mês; Pro R$ 120/mês; Plus R$ 150/mês). Ajuste no painel admin antes de usar com clientes. O período semestral e anual é pré-pago, e a funcionalidade não parcela automaticamente. Contratos ativos guardam valor histórico.

**Personal Plus** soma R$ 40 por mês do período: mensal Plus = R$ 260; semestral = R$ 900 + 6×R$ 40 = R$ 1.140; anual = R$ 1.300 + 12×R$ 40 = R$ 1.780. O valor inicial referido como R$ 190/mês corresponde a R$ 150 + R$ 40 no preço mensal-base com compromisso, *não* ao plano de R$ 220 sem fidelidade. As condições ficam editáveis para futura definição comercial.

## ATUALIZAR SUA INSTALAÇÃO v2 NO XAMPP — SEM PERDER OS DADOS

**Faça backup antes**: no phpMyAdmin, selecione `fitzone_db` → `Exportar` → `Rápido` → SQL → `Exportar`. Salve o arquivo em local seguro. Faça backup também da pasta atual do projeto, incluindo `storage/uploads/` e do `.env` (não envie esse arquivo a terceiros).

1. Mantenha Apache e MySQL em execução no XAMPP. Entre na pasta onde já funciona seu projeto (pela imagem anterior era `C:\Turma1\xampp\htdocs\fit-zone`; em outros PCs, `C:\xampp\htdocs\fit-zone`).
2. Extraia o novo ZIP. **Copie o conteúdo de `fit-zone/` para dentro da pasta já existente**, confirmando substituição dos arquivos do código. Não crie `fit-zone/fit-zone/` aninhado.
3. **NÃO substitua seu `.env` local e NÃO apague `storage/uploads/`**. O ZIP traz somente `.env.example`, sem chave. Não execute scripts SQL de exclusão.
4. No **phpMyAdmin**, clique em `fitzone_db` na lateral → aba **Importar** → **Escolher arquivo** → selecione **`database/migrate_v3.sql`** do projeto atualizado → vá ao fim e clique **Importar**. **Execute só uma vez**. Isto cria tabelas de estatísticas, ofertas, solicitações e personal e altera o catálogo `Premium`→`Pro` e `Black`→`Plus`, sem apagar o histórico de mensalidades.
5. Alternativa recomendada à importação SQL: clique duas vezes em `scripts/migrar_v3_windows.bat` com XAMPP ligado. A rotina verifica se a v3 já está presente e não reaplica migração. **Escolha apenas uma das alternativas**, não as duas.
6. Abra o `.env` e configure: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=fitzone_db`, `DB_USERNAME=root`, `DB_PASSWORD=""` (apenas se seu MySQL realmente não tiver senha).
7. Adicione ao `.env` (sem sobrescrever as configurações do banco):

```dotenv
GROQ_API_KEY="SUA_NOVA_CHAVE_AQUI"
GROQ_MODEL=openai/gpt-oss-120b
```

8. Acesse `http://localhost/fit-zone/public/` e use **Ctrl+F5** para recarregar estilos/JS.

**IMPORTANTE:** a chave Groq publicada anteriormente em uma conversa deve ser **revogada** no painel Groq e substituída. Não copie a antiga. Nunca suba `.env` para o GitHub. A API funciona pelo backend PHP; sem chave, os outros módulos permanecem disponíveis.

## INSTALAÇÃO DO ZERO

1. Descompacte o ZIP em `...\xampp\htdocs\fit-zone`.
2. No XAMPP inicie **Apache e MySQL** e abra `http://localhost/phpmyadmin/`.
3. Importe `database/schema.sql` **uma vez** (cria banco e estrutura v3). Depois importe `database/seed.sql` para carregar exercícios. **Não importe `migrate_v3.sql`** numa instalação nova.
4. Duplique `.env.example` e renomeie a cópia para `.env`, configure MySQL e opcionalmente Groq.
5. Crie um administrador pelo script abaixo.
6. Abra `http://localhost/fit-zone/public/`.

## CRIAR A CONTA ADMINISTRADORA COM LOGIN E SENHA REAIS

O app não conhece a senha do seu computador nem pode criar login diretamente no banco MySQL do seu PC a partir deste chat. Sua instalação recebe a ferramenta de criação local, sem senha padrão exposta.

**Mais fácil:** abra `scripts/criar_admin_windows.bat` com duplo clique. Informe **nome**, **e-mail** e uma **senha forte com pelo menos 10 caracteres** quando solicitado. **Anote seu próprio e-mail/senha em local seguro**. O comando grava a senha como hash no MySQL e a conta com papel `admin`.

**Pelo Shell do XAMPP** (alternativa):

```bat
cd C:\Turma1\xampp\htdocs\fit-zone
C:\Turma1\xampp\php\php.exe scripts\create_admin.php
```

Se seu XAMPP está em `C:\xampp`, ajuste o caminho no comando. Acesse `http://localhost/fit-zone/public/` e clique **Entrar** com o e-mail/senha que definiu. Uma conta criada com papel `admin` não pode ser obtida pelo cadastro público de alunos.

No painel admin: **Alunos** → **Ver ficha** → **Gerar nova senha temporária**. Essa senha aparece **uma única vez** na mensagem de confirmação, e o aluno deverá trocá-la no primeiro login. **Não é possível ver a senha anterior** (nem deve ser). Nunca guarde senhas de alunos em texto puro.

## PASSO A PASSO DE USO

1. Criar conta de aluno → login automático → formulário **Minhas estatísticas** → salvar.
2. Em **Minha matrícula**, selecionar período e plano; se Plus, marcar o adicional opcional de Personal Plus → Solicitar. A solicitação ficará pendente.
3. Admin → **Planos** → Aprovar solicitação (e escolher um Personal Plus cadastrado se solicitado). O sistema cria **cobrança pendente** e a matrícula ainda não libera recursos.
4. Quando houver recebimento comprovado no balcão, admin → **Financeiro** → Registrar pagamento integral. O pagamento muda a fatura para `PAGA` e libera a matrícula.
5. Básico entra no feed e publica foto/legenda. Pro pode montar treinos e refeições, registrar exercícios/água. Plus consegue gerar sugestões com Groq ao clicar nos botões e usar o chat.
6. Admin → **Personal Plus** → Cadastrar profissional → criar horários cheios de 60 minutos, com 1 a 3 vagas. Aluno com Plus+adicional, e profissional atribuído, reserva em **Minha matrícula**.

## REGRAS IMPORTANTES

- IA é habilitada **apenas** para Plus ativo; prompts passam por PHP e **não expõem chave** ao navegador. Conteúdo da IA tem rótulo e não afirma aprovação profissional.
- Menores de 18 anos **não têm dieta/metabolismo basal individualizados gerados automaticamente** nem treino personalizado de IA. Chat é educativo e usa limites adicionais. Para uso real com menores é necessária revisão jurídica, de privacidade e profissional.
- Apenas aluno pode ler seus dados físicos, sua alimentação e seu histórico de IA; o administrador gerencia dados estritamente cadastrais, planos, finanças e marcações.
- O backend confere a permissão a cada formulário enviado, não só esconde menus.
- Não há gateway Pix/cartão. **Selecionar uma oferta não equivale a pagar**. Pagamento só aparece depois de registro humano pelo admin.
- Planos semestral/anual têm cobrança única inicial; não há renovação automática nesta etapa. Mensal sem contrato pode ter faturas geradas por competência no Financeiro. Expiração do prazo impede acesso.
- Horários do Personal Plus têm 60 minutos e 1-3 vagas transacionalmente. Não existe ainda cadastro/login individual para os profissionais nem calendário externo integrado.
- `.env` e `storage/` são protegidos e ignorados pelo Git. Para produção: HTTPS, revisão LGPD, consentimento e retenção de dados de saúde, backups, proteção de sessão, gestão de uploads e auditoria profissional.

## TESTES

Confira `tests/TEST_REPORT_V3.md` para os testes de sintaxe e os casos que devem ser executados no seu XAMPP. A infraestrutura de geração deste pacote não dispõe de servidor MySQL nem extensões PHP `pdo_mysql`, `mbstring` e `curl`; por isso **não afirmamos** que as transações SQL/Groq foram testadas em um banco real. Execute os casos em instalação local antes de demonstrar ou usar.

## GitHub

```sh
git init
git add .
git commit -m "Fit Zone v3: planos, onboarding e personal Plus"
git branch -M main
git remote add origin https://github.com/SEU_USUARIO/SEU_REPOSITORIO.git
git push -u origin main
```

Verifique `git status` antes de publicar: `.env`, bancos exportados e fotos pessoais **não** devem fazer parte do commit.
