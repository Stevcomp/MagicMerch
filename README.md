# MagicMerch

Loja virtual de produtos de artistas e cultura pop, desenvolvida em equipe como projeto acadêmico. O cliente pode escolher uma camiseta, combinar tamanhos no carrinho e acompanhar o pedido. A equipe da loja gerencia produtos, estoque, pedidos e chamados em um painel administrativo.

**PHP · MySQL · PDO · HTML · CSS**  
**Demonstração interativa em JavaScript**

<!-- Após o deploy, substitua este comentário por [Explorar a loja](URL_DA_VERCEL) -->

## Experimente a loja

Escolha a mesma camiseta nos tamanhos P e G. Confira se aparecem em linhas separadas no carrinho e altere a quantidade de apenas um deles. Na finalização, compare entrega e retirada na loja. O Pix aplica 5% de desconto sobre os produtos e a retirada zera o frete.

A [demonstração](docs/) usa dados fictícios e guarda o carrinho e os favoritos no navegador. O pagamento é simulado. A autenticação, o histórico persistente e o painel administrativo fazem parte da aplicação PHP local.

<!-- Foto opcional: página inicial com o menu, o destaque principal e os primeiros produtos. -->

## Funcionalidades

| Área | O que permite fazer |
| --- | --- |
| Catálogo | Explorar artistas, pesquisar produtos, filtrar resultados e consultar avaliações |
| Conta | Gerenciar endereços, favoritos e senha, consultar pedidos e acompanhar a fidelidade |
| Compra | Selecionar tamanhos, revisar quantidades, calcular frete e simular pagamento |
| Administração | Gerenciar produtos e estoque, consultar pedidos e atualizar o andamento da entrega ou retirada |
| Atendimento | Enviar chamados, responder pelo painel e acompanhar o atendimento |

<!-- Foto opcional: carrinho com a mesma camiseta em dois tamanhos e o resumo do pedido. -->
<!-- Foto opcional: painel administrativo com indicadores e pedidos fictícios. -->

## Como a compra funciona

O carrinho identifica cada item pela combinação de cliente, produto e tamanho. A loja controla o estoque por produto, então soma as quantidades de todos os tamanhos antes de confirmar a compra.

No checkout, o servidor recalcula os valores e bloqueia os registros de estoque durante a transação. A criação do pedido, o registro dos itens, a baixa no estoque e a limpeza do carrinho são confirmados em conjunto. Se uma operação falhar, a transação pode ser revertida.

O pedido registra nome, tamanho e preço unitário no momento da compra. Isso preserva o histórico quando o catálogo muda. O cancelamento repõe o estoque e retira a compra dos indicadores de fidelidade.

## Executar localmente

Use o XAMPP com Apache, MySQL ou MariaDB e PHP com a extensão PDO MySQL habilitada.

1. Baixe o repositório e coloque a pasta em `C:\\xampp\\htdocs\\MagicMerch`.
2. Inicie Apache e MySQL no painel do XAMPP.
3. Para uma instalação nova, abra o [phpMyAdmin](http://localhost/phpmyadmin/) e importe [MM.sql](MM.sql) uma única vez. O script cria o banco `magicmerch_db`, as tabelas e os dados fictícios.
4. Se a configuração local for diferente da padrão, copie [.env.example](.env.example) para `.env` e ajuste os dados de conexão. Mantenha o arquivo local fora do Git.
5. Acesse [MagicMerch](http://localhost/MagicMerch/) e crie uma conta de cliente.

**Banco existente** — Faça uma cópia de segurança e consulte as [migrações](database/migrations/). Aplique apenas as versões pendentes, em ordem. A instalação nova com o SQL consolidado dispensa essas migrações.

## Estrutura do projeto

| Diretório | Responsabilidade |
| --- | --- |
| [admin](admin/) | Painel de gestão da loja |
| [config](config/) | Conexão PDO, persistência e regras compartilhadas |
| [includes](includes/) | Componentes de página reutilizáveis |
| [assets](assets/) | Imagens e estilos |
| [docs](docs/) | Páginas e interações da demonstração |
| [scripts](scripts/) | Verificações do esquema, dos formulários e da demonstração |

## Créditos

Projeto acadêmico desenvolvido em equipe. Conheça os [colaboradores](https://github.com/Stevcomp/MagicMerch/graphs/contributors) e consulte o [histórico de desenvolvimento](https://github.com/Stevcomp/MagicMerch/commits/main/).

**Contato** · [Felipe Stevanato Ribeiro no LinkedIn](https://www.linkedin.com/in/felipe-stevanato/)
