USE fitzone_db;
-- Base para demonstração: planos e preços são criados pelo schema.sql.
-- Importação segura para instalações novas ou existentes, sem credenciais.
INSERT INTO exercises (name,muscle_group,description) VALUES
('Supino reto','Peito','Exercício de empurrar'),('Supino inclinado','Peito','Exercício de empurrar em banco inclinado'),
('Crucifixo','Peito','Movimento de adução dos braços'),('Tríceps corda','Tríceps','Extensão de cotovelo na polia'),
('Puxada frontal','Costas','Puxada na máquina'),('Remada baixa','Costas','Remada na polia'),
('Rosca direta','Bíceps','Flexão de cotovelos'),('Agachamento','Pernas','Agachamento com orientação profissional'),
('Leg press','Pernas','Extensão de pernas na máquina'),('Cadeira extensora','Pernas','Extensão de joelhos na máquina'),
('Prancha','Core','Isometria de tronco'),('Esteira','Cardio','Caminhada ou corrida')
ON DUPLICATE KEY UPDATE muscle_group=VALUES(muscle_group);
