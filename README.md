# MagicMerch

E-commerce acadêmico de produtos ligados a artistas e à cultura pop. A aplicação principal usa PHP, MySQL e PDO; a vitrine em `docs/` é uma demonstração estática com dados fictícios.

## Requisitos

- XAMPP com Apache, MySQL/MariaDB e PHP com PDO MySQL.
- Navegador moderno.

## Instalação nova no XAMPP

1. Copie a pasta para `C:\xampp\htdocs\MagicMerch`.
2. Inicie Apache e MySQL no painel do XAMPP.
3. Em `http://localhost/phpmyadmin`, importe uma única vez o arquivo `MM.sql`. Ele cria o banco `magicmerch_db`, as tabelas e registros fictícios.
4. A configuração padrão usa `localhost`, `magicmerch_db`, usuário `root` e senha vazia, comum no XAMPP local.
5. Opcionalmente, copie `.env.example` para `.env` e ajuste `MAGICMERCH_DB_HOST`, `MAGICMERCH_DB_NAME`, `MAGICMERCH_DB_USER` e `MAGICMERCH_DB_PASSWORD`. O arquivo `.env` é carregado pela aplicação e não deve ser versionado.
6. Abra `http://localhost/MagicMerch/`.

## Atualização de uma instalação existente

Faça backup do banco antes da atualização. Importe `database/migrations/v2.sql` e depois `database/migrations/v3.sql`, nesta ordem, pelo phpMyAdmin. Se o banco já recebeu v2, importe somente v3. Cada migração deve ser executada uma única vez. Elas acrescentam campos e relacionamentos sem recriar o banco. Em seguida, atualize os arquivos do projeto. Não importe `MM.sql` sobre uma instalação existente: esse arquivo é destinado a uma instalação nova.

## Contas fictícias

- Administrador: `admin@magicmerch.local` / `MagicMerch123!`
- Cliente: `joao@email.com` / `password`

As senhas do banco são hashes e as contas existem somente para demonstração local. Altere-as em qualquer ambiente compartilhado.

## Fluxos simulados

Checkout e pagamentos são simulados; não são solicitados dados bancários. O frete e o desconto Pix são recalculados no servidor. A alteração de senha exige sessão autenticada e senha atual. Não há recuperação pública por e-mail porque o projeto não envia mensagens.

## Demonstração estática

Abra `docs/index.html` localmente ou publique pelo workflow `.github/workflows/pages.yml`. A demonstração usa produtos fictícios e `localStorage` no navegador para favoritos, carrinho e pedidos simulados. Nenhuma informação é enviada ao servidor. Use “Reiniciar demonstração” para limpar os dados locais.

## Verificações

As verificações estáticas disponíveis são `node --check docs/demo.js`, `node scripts/check-static-demo.js`, `node scripts/check-post-csrf.js` e `node scripts/check-schema.js`. Com PHP disponível, valide os arquivos com `php -l arquivo.php`, importe `MM.sql` em um banco vazio e siga o roteiro de teste manual de cadastro, carrinho, tamanhos, checkout, cancelamento, avaliações, endereços, suporte e painel administrativo. O ambiente local do XAMPP é necessário para validar o comportamento integrado com MySQL.
