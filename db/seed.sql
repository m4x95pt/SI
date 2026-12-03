-- Dados de teste. Correr DEPOIS do schema.sql, numa base de dados acabada de criar
-- (os ids são gerados pela base de dados e começam em 1).
-- psql -U postgres -d ticketgo -f db/seed.sql

-- Inseridos manualmente, como pede o enunciado
INSERT INTO administrador (nome, password) VALUES ('admin1', 'admin1');
INSERT INTO administrador (nome, password) VALUES ('admin2', 'admin2');

INSERT INTO sala (nome, lotacao_maxima) VALUES ('Teatro Académico de Gil Vicente', 5);
INSERT INTO sala (nome, lotacao_maxima) VALUES ('Auditório Municipal', 200);

-- Dados para testar as páginas
INSERT INTO cliente (nome, email, password) VALUES ('Ana Silva', 'ana@teste.pt', 'ana123');
INSERT INTO cliente (nome, email, password) VALUES ('Rui Costa', 'rui@teste.pt', 'rui123');

INSERT INTO concerto (nome, estilo_musical, data_hora, preco_normal, preco_estudante, estado, id_admin, id_sala)
VALUES ('Noite de Fado', 'fado', '2027-03-20 21:30:00', 20.00, 12.50, 'disponivel', 1, 1);
INSERT INTO concerto (nome, estilo_musical, data_hora, preco_normal, preco_estudante, estado, id_admin, id_sala)
VALUES ('Jazz no Auditório', 'jazz', '2027-04-10 22:00:00', 15.00, 10.00, 'disponivel', 2, 2);
INSERT INTO concerto (nome, estilo_musical, data_hora, preco_normal, preco_estudante, estado, id_admin, id_sala)
VALUES ('Rock de Outono', 'rock', '2026-10-01 21:00:00', 18.00, 9.00, 'realizado', 1, 2);

INSERT INTO reserva (num_bilhetes_normais, num_bilhetes_estudante, valor_total, data_hora_reserva, estado, id_cliente, id_concerto)
VALUES (2, 1, 52.50, '2026-11-01 10:15:00', 'ativa', 1, 1);
INSERT INTO reserva (num_bilhetes_normais, num_bilhetes_estudante, valor_total, data_hora_reserva, estado, id_cliente, id_concerto)
VALUES (1, 0, 18.00, '2026-09-20 18:00:00', 'ativa', 2, 3);
