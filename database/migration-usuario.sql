-- Opcional: garante que um e-mail só possa ser usado em uma conta.
-- Recomendado porque o login é feito por e-mail e senha.

USE pokemontcg;

ALTER TABLE usuario
    ADD UNIQUE KEY uq_usuario_email (usuario_email);
