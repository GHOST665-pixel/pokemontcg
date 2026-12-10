# DexFolio

Site demonstrativo de um fichário digital 3×3 para cartas de TCG, inspirado no visual e nas funções do Colecionadex.

## Como abrir

Abra `index.html` no navegador para acessar a página inicial. A home e o fichário são estáticos e não exigem instalação, Node.js ou servidor; apenas o cadastro exige PHP e MySQL.

Para acessar o fichário completo, abra `collection.html`.

Para uma visualização mais consistente, também é possível servir a pasta com qualquer servidor HTTP estático.

## Cadastro de usuário

A página `cadastro.php` cadastra usuários no banco `pokemontcg`, tabela `usuario`, do MySQL 8.0 usando PDO e consultas preparadas. O formulário coleta primeiro nome, sobrenome, nome de usuário, e-mail, telefone opcional e senha. O arquivo `salvar.php` valida os dados e grava a senha com SHA-256 binário em `usuario_senha BINARY(32)`.

### Configurar o banco

1. Abra `database/schema.sql` no MySQL Workbench e execute o script.
2. Copie `config/database.local.example.php` para `config/database.local.php`.
3. Ajuste host, porta, nome do banco, usuário e senha no arquivo local.
4. Inicie o MySQL Server e o Apache/PHP.
5. Abra `cadastro.php` pelo navegador.

O MySQL Workbench administra o MySQL Server; ele não substitui o servidor MySQL nem o runtime PHP. Em instalações XAMPP locais, as configurações usuais são `127.0.0.1`, porta `3306`, banco `pokemontcg` e usuário `root`.

O telefone é opcional e, quando informado, é salvo somente com os 10 ou 11 dígitos em `usuario_telefone`. Como o login usa e-mail, o arquivo opcional `database/migration-usuario.sql` pode ser executado uma vez para criar um índice único para `usuario_email`.

O arquivo `config/database.local.php` está ignorado pelo Git para evitar publicação de credenciais. As mesmas opções podem ser fornecidas por `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`.

## Login

A página `login.php` autentica por e-mail e senha no banco `pokemontcg`, tabela `usuario`. A senha é comparada usando SHA-256 em formato binário, compatível com a coluna `usuario_senha BINARY(32)` do trabalho escolar. Após o acesso, o usuário é redirecionado para `collection.html`.

Para um projeto em produção, prefira `password_hash`/`password_verify` com uma coluna `VARCHAR(255)` em vez de SHA-256 simples.

## Fichários e TCGdex

Depois do login, `perfil.php` permite criar e listar todos os fichários do usuário. Cada fichário começa vazio e pode ter nome personalizado — o padrão é **Meu fichário** — e capacidade de **60**, **155** ou **200** espaços.

Em `fichario.php`, o usuário pode renomear ou excluir o fichário e adicionar, substituir ou remover cartas de cada espaço. As buscas usam a API pública [TCGdex](https://tcgdex.dev/), primeiro em português e depois em inglês quando não houver resultado.

Cada carta salva no MySQL contém:

- `carta_nome`: ID do objeto carta retornado pela TCGdex;
- `carta_slot`: posição no fichário, começando em zero;
- título, imagem, raridade, coleção e número local;
- `carta_dados`: JSON completo retornado pela API.

Para aplicar o editor em um banco antigo, faça backup e execute `database/migration-fichario.sql` uma única vez. O arquivo `database/schema.sql` já contém a estrutura atualizada para instalações novas.

## Recursos

### Página inicial

- Hero com prévia 3D do fichário e chamada para abrir a demonstração.
- Métricas calculadas a partir dos dados reais da coleção.
- Destaques das cartas, resumo dos recursos e etapas de uso.
- Layout responsivo para desktop, tablet e celular.

### Fichário

- Fichário 3×3 com 20 folhas e visualização em livro ou página individual.
- Navegação entre páginas com animação de virada direcionada para frente e para trás, atalhos de teclado e indicador de posição.
- Modo colorido / preto e branco.
- Visualização ampliada em tela cheia.
- Arrastar e soltar para reorganizar as cartas, com a posição persistida no `localStorage`.
- Filtro por raridade e busca por nome, set ou número.
- Modal com detalhes, raridade e valores Liga/Myp.
- Exportação da página atual ou do spread atual em PNG.
- Layout responsivo para desktop, tablet e celular.

## Arquivos

- `index.html` — página inicial do DexFolio.
- `collection.html` — página completa do fichário.
- `home.css` — estilos da página inicial.
- `styles.css` — tema, componentes compartilhados e estilos do fichário.
- `home.js` — preenchimento dos grids, métricas e showcase da home.
- `app.js` — estado, navegação, filtros, arrastar/soltar, modal e exportação do fichário.
- `data/collection.js` — dados compactos da coleção usada na demonstração.
- `assets/collection/` — imagens locais dos registros adicionais da coleção.
- `cadastro.php` — formulário de cadastro de usuário.
- `salvar.php` — validação e inserção do usuário no MySQL.
- `login.php` — autenticação por e-mail e senha.
- `perfil.php` — criação e listagem dos fichários do usuário.
- `fichario.php` e `fichario-acao.php` — editor e ações dos fichários e cartas.
- `fichario.js` e `fichario.css` — busca, modal e estilos do editor.
- `api/cartas.php` — endpoint interno para consultas à TCGdex.
- `includes/auth.php` — conexão, sessão, login e CSRF.
- `includes/tcgdex.php` — integração e normalização dos dados da TCGdex.
- `logout.php` — encerramento da sessão.
- `cadastro.css` — estilos das páginas de cadastro e login.
- `config/database.php` — configuração-base da conexão PDO.
- `config/database.local.example.php` — modelo de configuração local do banco.
- `database/schema.sql` — criação do banco `pokemontcg` e das tabelas do projeto.
- `database/migration-usuario.sql` — índice único opcional para o e-mail de login.

## Dados

A coleção exibida foi preparada a partir do fichário público usado como referência. As imagens das cartas são carregadas dos endereços públicos fornecidos pela fonte, e os registros adicionais da coleção foram salvos localmente em `assets/collection/`. Os valores e a organização são demonstrativos e podem ser atualizados diretamente em `data/collection.js`.
