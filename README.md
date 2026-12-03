# 🏋️ FIT-ZONE
### Sua evolução começa aqui!

<p align="center">
  <img src="https://img.shields.io/badge/PROJECT-FIT--ZONE-2563EB?style=for-the-badge" />
  <img src="https://img.shields.io/badge/VERSION-6.0-22C55E?style=for-the-badge" />
  <img src="https://img.shields.io/badge/STATUS-Em%20Desenvolvimento-orange?style=for-the-badge" />
</p>

<p align="center">
  <strong>Uma plataforma completa de gerenciamento fitness, inteligência artificial e interação social.</strong>
</p>

---

## 📌 1. Sobre o Projeto

O **FIT-ZONE** é um sistema web de gerenciamento de academia desenvolvido com o objetivo de integrar tecnologia, saúde, bem-estar e interação social em uma única plataforma.

O projeto oferece um ambiente digital completo, reunindo ferramentas de administração, gerenciamento de alunos, controle financeiro, organização de treinos, planejamento alimentar e acompanhamento da evolução individual.

Um dos principais diferenciais da plataforma é a integração com a **inteligência artificial da Groq**, que disponibiliza um chatbot interativo e recursos de geração de sugestões de treinos e rotinas, considerando as informações e os objetivos fornecidos pelos usuários elegíveis.

Além disso, o FIT-ZONE possui um feed social, no qual os alunos podem publicar fotos, compartilhar experiências, interagir por meio de curtidas e comentários e conhecer pessoas com interesses em comum.

A proposta é transformar a experiência de uma academia convencional em um ambiente digital integrado, proporcionando organização, praticidade, acompanhamento e conexão entre seus membros.

---

## 🎯 2. Objetivos do Projeto

### Objetivo geral

Desenvolver um sistema web completo para gerenciamento de uma academia, utilizando tecnologias de desenvolvimento web e inteligência artificial para oferecer uma experiência mais organizada, interativa e personalizada aos administradores e alunos.

### Objetivos específicos

- Automatizar e facilitar o gerenciamento administrativo da academia.
- Organizar cadastros, matrículas, planos e pagamentos.
- Disponibilizar ferramentas de planejamento e acompanhamento fitness.
- Integrar inteligência artificial para auxiliar na criação de treinos e rotinas.
- Proporcionar um ambiente de interação e compartilhamento de experiências.
- Permitir o acompanhamento da evolução e dos hábitos dos alunos.
- Aplicar conhecimentos de programação, banco de dados e integração de APIs.
- Desenvolver uma interface intuitiva, responsiva e acessível.

---

## ⚙️ 3. Funcionalidades do Sistema

O FIT-ZONE é dividido em dois ambientes principais: **Painel Administrativo (ADM)** e **Área do Aluno**, cada um com funcionalidades e permissões específicas.

### 🛡️ 3.1. Painel Administrativo (ADM)

Área destinada ao gerenciamento e controle das operações da academia.

**Gerenciamento de alunos e contas**
- Visualização e gerenciamento dos alunos cadastrados.
- Criação, edição, desativação e exclusão de contas elegíveis.
- Alteração de informações cadastrais.
- Redefinição de senhas por meio de senhas temporárias.
- Controle de permissões e acessos.

**Controle financeiro**
- Indicadores financeiros.
- Gerenciamento de cobranças e pagamentos.
- Registro manual de pagamentos.
- Acompanhamento das matrículas e mensalidades.
- Histórico de movimentações financeiras.

**Gerenciamento de planos**
- Administração dos planos Básico, Pro e Plus.
- Configuração de valores e períodos de contratação.
- Controle de solicitações de matrícula.
- Aprovação e recusa de solicitações.
- Liberação de funcionalidades após confirmação do pagamento.

**Gerenciamento Personal Plus**
- Cadastro e gerenciamento de profissionais.
- Organização de horários de atendimento.
- Controle de disponibilidade.
- Limitação de 1 a 3 alunos por horário.

**Auditoria e notificações**
- Registro de atividades administrativas.
- Notificações internas sobre solicitações.
- Acompanhamento de operações realizadas no sistema.

### 🏋️ 3.2. Área do Aluno

Ambiente destinado à experiência individual dos membros da academia.

**Perfil e estatísticas**
- Cadastro e gerenciamento do perfil.
- Registro de informações físicas.
- Organização de objetivos pessoais.
- Consulta às estatísticas iniciais.

**Treinamentos**
- Criação manual de treinos.
- Sugestões de exercícios.
- Organização de séries, repetições e intervalos.
- Histórico de atividades físicas.
- Possibilidade de personalização de treinos com inteligência artificial, conforme as permissões do plano.

**Alimentação e hidratação**
- Registro de refeições.
- Sugestões de planejamento alimentar.
- Controle diário de consumo de água.
- Histórico de registros.

**Feed social**
- Publicação de fotos e legendas.
- Curtidas e comentários.
- Compartilhamento de experiências.
- Interação entre os membros da comunidade.

### 📈 3.3. Minha Evolução

Funcionalidade disponível para alunos dos planos Pro e Plus, desenvolvida para acompanhar o progresso individual.

Principais recursos:

- Definição de metas semanais flexíveis.
- Contagem de treinos concluídos.
- Registro de minutos de atividades.
- Gráfico de acompanhamento das últimas oito semanas.
- Controle do consumo diário de água.
- Registro privado de conquistas.
- Acompanhamento da disposição pessoal.

Os registros pessoais dessa área são privados, não sendo publicados no feed nem enviados à inteligência artificial.

---

## 🤖 4. Inteligência Artificial — Integração Groq

Um dos principais diferenciais do FIT-ZONE é a integração com a API da **Groq**, utilizada para disponibilizar recursos de inteligência artificial dentro da plataforma.

O sistema conta com um chatbot interativo e funcionalidades que auxiliam os alunos na organização de suas atividades e hábitos.

### Funcionalidades do assistente virtual

- **Chat inteligente:** comunicação dinâmica com o assistente por meio de mensagens.
- **Geração de treinos:** elaboração de sugestões de treinos organizados semanalmente.
- **Planejamento de atividades:** organização de exercícios de acordo com os dias disponíveis.
- **Sugestões alimentares:** auxílio na organização de refeições e hábitos alimentares.
- **Rotinas:** sugestões de organização da jornada fitness.

### Personalização dos treinos por IA

O sistema permite informar diferentes preferências para a geração de sugestões de treinamento, como:

| Critério | Opções consideradas |
|---|---|
| Objetivo | Força, hipertrofia, condicionamento, resistência e disposição |
| Frequência | De 1 a 6 dias por semana |
| Experiência | Nível de experiência do aluno |
| Duração | Tempo disponível para cada sessão |
| Equipamentos | Recursos disponíveis para os exercícios |
| Preferências | Região prioritária, cardio e atividades de baixo impacto |

A inteligência artificial organiza as sugestões em uma programação semanal, respeitando os dias selecionados pelo usuário.

Os treinos gerados são armazenados no banco de dados como **rascunhos aguardando revisão**, não sendo considerados automaticamente aprovados por profissionais.

### Tecnologia e funcionamento

A comunicação com a Groq é realizada pelo backend em PHP, utilizando uma chave privada armazenada no arquivo `.env`.

O sistema utiliza processamento de respostas estruturadas, validações e tratamento de erros para evitar o armazenamento de informações incompletas ou inválidas.

**Importante:** os recursos de IA são disponibilizados para alunos adultos elegíveis do plano Plus, respeitando as regras de acesso e segurança do sistema. As sugestões não substituem o acompanhamento de profissionais de educação física ou nutrição.

---

## 🌐 5. Comunidade FIT-ZONE

O FIT-ZONE também possui uma proposta social, buscando aproximar pessoas que compartilham interesses relacionados à saúde, aos exercícios e ao bem-estar.

Por meio do feed integrado à plataforma, os alunos podem compartilhar suas experiências e acompanhar as publicações de outros membros.

### Recursos da comunidade

- Publicação de fotos e legendas.
- Curtidas e comentários.
- Compartilhamento de conquistas.
- Troca de experiências e conhecimentos.
- Interação entre os alunos.
- Construção de uma comunidade colaborativa.

A proposta é incentivar a motivação coletiva e mostrar que a evolução também acontece por meio da troca de experiências.

---

## 💳 6. Planos e Assinaturas

O sistema possui três modalidades de assinatura, com diferentes níveis de acesso e funcionalidades.

| Recursos | Básico | Pro | Plus |
|:---|:---:|:---:|:---:|
| Acesso presencial | ✅ | ✅ | ✅ |
| Feed social | ✅ | ✅ | ✅ |
| Treinos manuais | — | ✅ | ✅ |
| Alimentação manual | — | ✅ | ✅ |
| Controle de hidratação | — | ✅ | ✅ |
| Minha Evolução | — | ✅ | ✅ |
| Chat com IA | — | — | ✅ |
| Sugestões de treinos por IA | — | — | ✅ |
| Sugestões alimentares por IA | — | — | ✅ |

### Valores inicialmente cadastrados

| Plano | Mensal | Semestral | Anual |
|:---|---:|---:|---:|
| Básico | R$ 130,00 | R$ 599,40 | R$ 1.198,80 |
| Pro | R$ 180,00 | R$ 720,00 | R$ 1.100,00 |
| Plus | R$ 220,00 | R$ 900,00 | R$ 1.300,00 |

**Personal Plus:** adicional de R$ 40,00 por mês do período contratado, disponível como opção para o plano Plus.

*Os valores são provisórios e configuráveis pelo painel administrativo.*

### Processo de contratação

1. O aluno seleciona o plano e o período desejado.
2. O sistema registra uma solicitação de matrícula.
3. O administrador recebe a solicitação.
4. Após a aprovação, é gerada uma cobrança pendente.
5. O administrador registra o pagamento confirmado.
6. O sistema libera os recursos correspondentes ao plano contratado.

*O pagamento é confirmado manualmente pelo administrador. A integração com gateways de pagamento online não está implementada nesta versão.*

---

## 💻 7. Tecnologias Utilizadas

O desenvolvimento do FIT-ZONE utiliza tecnologias responsáveis pela estruturação, estilização, interatividade, processamento de informações e gerenciamento dos dados.

<p align="center">
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/html5/html5-original.svg" width="55" alt="HTML5"/>
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/css3/css3-original.svg" width="55" alt="CSS3"/>
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/javascript/javascript-original.svg" width="55" alt="JavaScript"/>
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/php/php-original.svg" width="55" alt="PHP"/>
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/mysql/mysql-original.svg" width="55" alt="MySQL"/>
</p>

| Tecnologia | Aplicação no projeto |
|:---|:---|
| **HTML5** | Estruturação das páginas e dos elementos da interface. |
| **CSS3** | Estilização, identidade visual, layouts e responsividade. |
| **JavaScript** | Interatividade, atualizações dinâmicas e comunicação AJAX. |
| **PHP** | Processamento das informações, regras de negócio, autenticação e comunicação com APIs. |
| **MySQL** | Armazenamento e gerenciamento das informações do sistema. |
| **Groq API** | Integração de inteligência artificial para chat e geração de sugestões. |

### Ferramentas e recursos complementares

- **XAMPP:** ambiente local para execução do Apache e MySQL.
- **phpMyAdmin:** administração e gerenciamento do banco de dados.
- **PDO:** comunicação entre PHP e MySQL.
- **AJAX:** envio de mensagens ao chatbot sem necessidade de recarregar a página.
- **Git e GitHub:** versionamento e armazenamento do código-fonte.

---

## 🗄️ 8. Banco de Dados

O FIT-ZONE utiliza o **MySQL** como sistema de gerenciamento de banco de dados, sendo responsável pelo armazenamento e organização das informações necessárias para o funcionamento da aplicação.

A estrutura contempla informações relacionadas a:

- Contas e usuários.
- Perfis e estatísticas.
- Planos e matrículas.
- Solicitações e cobranças.
- Pagamentos e informações financeiras.
- Exercícios e treinamentos.
- Alimentação e hidratação.
- Publicações e interações sociais.
- Histórico de conversas com a IA.
- Registros de evolução.
- Auditoria administrativa.

O sistema utiliza o PHP com PDO para realizar a comunicação com o banco, permitindo consultas, inserções, atualizações e exclusões de dados.

---

## 🎨 9. Interface e Experiência do Usuário

A interface do FIT-ZONE foi desenvolvida com foco em praticidade, organização e facilidade de navegação.

### Características visuais

- Tema escuro com predominância de azul.
- Tema claro com tons de branco, cinza e azul.
- Alternância entre os temas.
- Layout responsivo.
- Animações e transições sutis.
- Elementos organizados para facilitar a navegação.
- Respeito à preferência de redução de movimentos do usuário.

A plataforma busca proporcionar uma experiência agradável tanto para os alunos quanto para os administradores.

---

## 🔐 10. Segurança e Controle de Acesso

A segurança é um aspecto importante da arquitetura do FIT-ZONE.

O sistema possui mecanismos para proteger informações e controlar o acesso às funcionalidades.

Entre os recursos implementados estão:

- Separação entre permissões administrativas e permissões dos alunos.
- Sessões independentes para administrador e aluno.
- Verificação de permissões no backend.
- Armazenamento de senhas utilizando hashes.
- Redefinição de senhas por meio de credenciais temporárias.
- Proteção de informações privadas.
- Armazenamento da chave da API em arquivo `.env`.
- Validação de dados enviados ao servidor.
- Controle de acesso de acordo com o plano contratado.

O arquivo `.env` e os diretórios de armazenamento privado não devem ser publicados no GitHub.

---

## 🛠️ 11. Instalação e Configuração

Para executar o FIT-ZONE localmente, é necessário possuir o ambiente de desenvolvimento configurado.

### Pré-requisitos

- Windows.
- XAMPP.
- PHP 8.2 ou superior.
- MySQL ou MariaDB.
- Extensões PHP: `pdo_mysql`, `mbstring`, `curl` e `fileinfo`.
- Navegador atualizado.
- Chave de API da Groq para utilizar os recursos de inteligência artificial.

### 11.1. Preparando o ambiente

1. Instale e abra o XAMPP.
2. Extraia a pasta `fit-zone` para o diretório `htdocs`.

Exemplo:

```text
C:\xampp\htdocs\fit-zone
```

3. Abra o painel do XAMPP.
4. Inicie os módulos **Apache** e **MySQL**.

### 11.2. Configurando o banco de dados

1. Acesse o phpMyAdmin:

```text
http://localhost/phpmyadmin/
```

2. Abra a opção **Importar**.
3. Selecione o arquivo:

```text
database/instalacao_completa.sql
```

4. Execute a importação.

Esse arquivo realiza a instalação completa do banco de dados, incluindo as tabelas da versão 6, os três planos e os exercícios cadastrados.

**Atenção:** em uma instalação nova, utilize somente `instalacao_completa.sql`. Não importe separadamente `schema.sql` ou `seed.sql`.

### 11.3. Configurando o arquivo .env

Na pasta principal do projeto, copie o arquivo `.env.example` e renomeie a cópia para `.env`.

Configure as informações de conexão com o banco de dados:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fitzone_db
DB_USERNAME=root
DB_PASSWORD=""
```

Caso utilize outras credenciais no MySQL, ajuste os valores conforme sua configuração.

### 11.4. Configurando a inteligência artificial

Para habilitar os recursos de inteligência artificial, configure a chave da API Groq no arquivo `.env`:

```dotenv
GROQ_API_KEY="SUA_CHAVE_PRIVADA"
GROQ_MODEL=openai/gpt-oss-120b
```

A chave deve permanecer exclusivamente no backend, protegida pelo arquivo `.env`.

**Nunca publique sua chave de API no GitHub ou diretamente no JavaScript.**

### 11.5. Criando o administrador

Após configurar o ambiente, execute:

```text
scripts/criar_admin_windows.bat
```

Informe:

- Nome do administrador.
- E-mail.
- Senha forte.

O sistema criará a conta administrativa localmente, sem utilizar credenciais padrão.

### 11.6. Verificando a instalação

Execute o script:

```text
scripts/verificar_instalacao_windows.bat
```

Ele verifica a configuração do ambiente, as extensões PHP, a conexão com o MySQL e a existência das tabelas necessárias.

### 11.7. Acessando a plataforma

Após concluir as etapas anteriores, acesse:

```text
http://localhost/fit-zone/public/
```

O FIT-ZONE estará disponível para utilização no ambiente local.

---

## 🧪 12. Testes e Validações

Durante o desenvolvimento, foram realizadas verificações para avaliar o funcionamento e a consistência dos principais componentes do sistema.

| Teste | Resultado |
|:---|:---:|
| Verificação de sintaxe dos arquivos PHP | ✅ OK |
| Verificação de sintaxe JavaScript | ✅ OK |
| Testes de sessões independentes | ✅ 12 casos OK |
| Validação de treinos gerados por IA | ✅ 10 cenários OK |
| Simulações de exclusão segura de alunos | ✅ 5 cenários OK |
| Testes de evolução semanal e permissões | ✅ OK |

**Limitação dos testes:** as verificações automatizadas não substituem testes completos em ambiente real. A conexão com um MySQL real, as chamadas à API Groq, o envio de imagens e as operações financeiras ainda precisam ser validados na instalação local.

---

## ⚠️ 13. Observações Importantes

- A inteligência artificial não substitui o acompanhamento de profissionais de educação física e nutrição.
- A geração individualizada de conteúdo por IA possui restrições de idade e de plano.
- Para menores de 18 anos, não são disponibilizadas gerações automáticas individualizadas de treinos, dietas ou metabolismo basal.
- Treinos gerados pela inteligência artificial permanecem como rascunhos aguardando revisão.
- A contratação de um plano não representa pagamento automático.
- Os pagamentos são registrados manualmente pelo administrador.
- O adicional Personal Plus permite o gerenciamento de horários com capacidade de 1 a 3 alunos.
- As informações pessoais da página Minha Evolução são privadas.
- Antes de utilizar o sistema com pessoas reais, é necessária a realização de testes, revisão de segurança e adequação à LGPD.

---

## 👥 14. Equipe de Desenvolvimento e Divisão de Responsabilidades

O desenvolvimento do FIT-ZONE contou com a participação de oito integrantes, que contribuíram em diferentes áreas do projeto, desde o planejamento e a documentação até a programação, modelagem, testes, identidade visual e apresentação.

### 📋 Integrantes e suas contribuições

| Integrante | Responsabilidades |
|:---|:---|
| **Pedro Henrique Zandonadi Guerino** | Auxílio no desenvolvimento do sistema e elaboração de estatísticas para definir quais funcionalidades e recursos deveriam ser implementados. |
| **Vitor Braga Vilela Chamek** | Participação na escolha do nome FIT-ZONE e auxílio no desenvolvimento do sistema. |
| **Matheus Gabriel Cardoso Favaro** | Responsável pela modelagem do projeto e realização de testes para verificar o funcionamento do sistema. |
| **Gabrielly Menezes Silva** | Responsável pela documentação, elaboração da apresentação e desenvolvimento do design visual do projeto. |
| **Leticya Antonio Martins de Oliveira** | Participação na elaboração da apresentação, desenvolvimento do design e escolha do nome da plataforma. |
| **Daniel Barbosa Salvate** | Responsável pela programação, desenvolvimento do design e implementação da parte técnica do sistema. |
| **Ana Laura de Souza Paulo** | Responsável pela documentação, contribuição na parte técnica e definição da paleta de cores da plataforma. |
| **Kaio Vitoratto dos Santos** | Participação na elaboração da apresentação, desenvolvimento da parte técnica e escolha do nome da plataforma. |

### 🤝 Colaboração da Equipe

A construção do FIT-ZONE foi resultado do trabalho conjunto de todos os integrantes. Cada participante contribuiu com suas habilidades e conhecimentos em diferentes etapas, desde a concepção da ideia até o desenvolvimento e a apresentação do sistema.

A divisão das responsabilidades permitiu integrar diferentes áreas, como programação, design, planejamento, documentação e testes, tornando possível a criação de uma plataforma que reúne gerenciamento de academia, inteligência artificial e interação social.

**O resultado é fruto da dedicação, colaboração e participação de toda a equipe FIT-ZONE.**

## 🏆 15. Considerações Finais

O FIT-ZONE representa a união entre tecnologia, inovação, saúde e interação social, demonstrando como o desenvolvimento de sistemas pode contribuir para a criação de soluções que atendam às necessidades do cotidiano.

Por meio de suas funcionalidades administrativas, recursos de inteligência artificial e ferramentas de interação social, o projeto busca oferecer uma experiência completa, permitindo que os alunos organizem suas atividades, acompanhem sua evolução e compartilhem experiências.

Além de sua proposta voltada ao universo fitness, o desenvolvimento da plataforma proporcionou a aplicação prática de conhecimentos relacionados à programação, desenvolvimento web, banco de dados, segurança da informação e integração de APIs.

O projeto demonstra a importância da tecnologia como ferramenta de transformação, colaboração e incentivo a hábitos mais saudáveis.

---

<p align="center">
  <strong>💙 FIT-ZONE — TREINE, COMPARTILHE, CONECTE-SE E EVOLUA!</strong>
  <br/><br/>
  <em>Sua jornada. Seus objetivos. Sua comunidade.</em>
  <br/><br/>
  Desenvolvido com dedicação pela equipe FIT-ZONE.
</p>
