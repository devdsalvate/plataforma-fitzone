# Fit Zone v3 — Verificação

## Executável e validado neste ambiente
- [x] Varredura `php -l` em todos os arquivos PHP (sem erros).
- [x] `node --check` no JavaScript da interface (sem erros).
- [x] Ausência de chave Groq embutida no código.
- [x] Verificação estática de rotas, ações e banco.
- [x] HTTP 200 nas páginas públicas: home, login, cadastro e privacidade.
- [x] Cálculo unitário: BMR adulto (70 kg, 175 cm, 30 anos) = 1.648,8 kcal basal; menor = sem cálculo; Plus mensal com personal = R$ 260.

## Deve ser validado com XAMPP/MySQL/Groq
- [ ] Migrar banco real da v2 com backup e confirmar tabelas/colunas novas.
- [ ] Criar conta aluno e completar onboarding; fechar/reabrir sessão e conferir persistência.
- [ ] Testar cálculo basal para adulto e ausência de valor para menores.
- [ ] Solicitar cada oferta e aprovar; validar preço e fatura pendente.
- [ ] Registrar pagamento real no admin e liberar matrícula.
- [ ] Tentar acesso indevido: Básico não pode usar treinos, alimentação ou IA nem enviar os respectivos POSTs.
- [ ] Pro pode criar treinos/referências alimentares mas não usar endpoints de IA.
- [ ] Plus maior de idade pode gerar treino/cardápio na Groq e lê-los nas páginas correspondentes.
- [ ] Criança/adolescente Plus não pode gerar plano alimentar nem treino individualizado via IA.
- [ ] Registro de água não deve aparecer no total do dia seguinte; histórico continua.
- [ ] Cadastrar personal, reservar até 3 vagas, bloquear a quarta, rejeitar reserva sem adicional.
- [ ] Administrador pode redefinir senha temporária e não visualizar a antiga.
- [ ] Validar cobranças sem duplicatas e vencimento sem renovar semestral/anual automaticamente.
- [ ] Testar tema claro/escuro, responsividade mobile e troca de logotipo.

**Limitações:** Sem integração com gateway de pagamento; não há login do personal. Recomendações de IA exigem revisão profissional. Sistema acadêmico; realizar auditoria LGPD/segurança antes de dados reais.
