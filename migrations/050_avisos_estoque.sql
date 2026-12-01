CREATE TABLE IF NOT EXISTS avisos_estoque (
    id_usuario INT NOT NULL,
    id_produto INT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reposicao_em TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id_usuario, id_produto),
    CONSTRAINT fk_aviso_estoque_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_aviso_estoque_produto FOREIGN KEY (id_produto) REFERENCES produtos(id_produto) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TRIGGER IF NOT EXISTS registrar_reposicao_produto
AFTER UPDATE ON produtos FOR EACH ROW
UPDATE avisos_estoque SET reposicao_em = CURRENT_TIMESTAMP
WHERE id_produto = NEW.id_produto AND reposicao_em IS NULL
  AND NEW.ativo = 1 AND NEW.estoque_qtd > 0
  AND (OLD.ativo <> 1 OR OLD.estoque_qtd <= 0);
