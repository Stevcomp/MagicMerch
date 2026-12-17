<?php
$tituloPaginaAdmin = 'Dashboard';
$subtituloAdmin = 'Visão geral da sua loja';
$paginaAdminAtiva = 'dashboard';
require __DIR__ . '/../includes/cabecalho-admin.php';

$resumo = query($pdo, "SELECT COUNT(*) pedidos, COALESCE(SUM(CASE WHEN pagamento_confirmado=1 AND status<>'cancelado' THEN valor_total ELSE 0 END),0) faturamento, SUM(status IN ('aguardando_pagamento','pagamento_confirmado','em_producao_separacao')) pendentes FROM pedidos")->fetch();
$totalPedidos = (int) $resumo['pedidos'];
$totalVendas = (float) $resumo['faturamento'];
$pedidosPendentes = (int) $resumo['pendentes'];
$totalProdutosAtivos = (int) query($pdo, 'SELECT COUNT(*) FROM produtos WHERE ativo=1')->fetchColumn();
$totalProdutosEstoque = (int) query($pdo, 'SELECT COALESCE(SUM(estoque),0) FROM produtos WHERE ativo=1')->fetchColumn();
$totalProdutosVendidos = (int) query($pdo, "SELECT COALESCE(SUM(i.quantidade),0) FROM itens_pedido i JOIN pedidos p ON p.id=i.pedido_id WHERE p.pagamento_confirmado=1 AND p.status<>'cancelado'")->fetchColumn();
$totalEstoqueBaixo = (int) query($pdo, 'SELECT COUNT(*) FROM produtos WHERE ativo=1 AND estoque <= 5')->fetchColumn();
$recentes = query($pdo, 'SELECT p.*, u.nome cliente, (SELECT COALESCE(i.nome_produto, pr.nome) FROM itens_pedido i LEFT JOIN produtos pr ON pr.id=i.produto_id WHERE i.pedido_id=p.id ORDER BY i.id LIMIT 1) produto FROM pedidos p JOIN usuarios u ON u.id=p.usuario_id ORDER BY p.data_pedido DESC LIMIT 5')->fetchAll();
$pedidosTabela = array_map(fn($p) => ['id'=>'#'.$p['id'], 'cliente'=>$p['cliente'], 'produto'=>$p['produto'] ?: 'Pedido sem itens', 'data'=>date('d/m/Y', strtotime($p['data_pedido'])), 'valor'=>valorMoeda((float)$p['valor_total']), 'status'=>statusPedido()[$p['status']] ?? $p['status'], 'status_slug'=>$p['status']], $recentes);
$estoqueLista = array_map(function($p) { $q=(int)$p['estoque']; return ['nome'=>$p['nome'],'quantidade'=>$q,'baixo'=>$q<=5,'porcentagem'=>min(100,max(8,(int)round(($q/30)*100)))]; }, query($pdo, 'SELECT nome, estoque FROM produtos WHERE ativo=1 ORDER BY estoque, nome LIMIT 4')->fetchAll());
$maisVendidosLista = array_map(fn($p) => ['nome'=>$p['nome'],'artista'=>$p['artista'],'vendas'=>(int)$p['vendas'],'preco'=>valorMoeda((float)$p['preco']),'imagem'=>obterCaminhoImagem($p['imagem'],'produtos',$p['id'])], query($pdo, 'SELECT p.*, a.nome artista FROM produtos p JOIN artistas a ON a.id=p.artista_id WHERE p.ativo=1 ORDER BY p.vendas DESC, p.id DESC LIMIT 4')->fetchAll());
?>

<!-- 1. Cards de Resumo -->
<section class="cards-resumo" aria-label="Resumo geral de vendas e estoque">
    <article class="card-resumo">
        <div class="card-resumo__topo">
            <span class="card-resumo__titulo">Vendas</span>
        </div>
        <strong class="card-resumo__valor"><?= valorMoeda($totalVendas ?? 0) ?></strong>
        <span class="card-resumo__auxiliar">Faturamento acumulado</span>
    </article>

    <article class="card-resumo">
        <div class="card-resumo__topo">
            <span class="card-resumo__titulo">Pedidos</span>
        </div>
        <strong class="card-resumo__valor"><?= (int) ($totalPedidos ?? 0) ?></strong>
        <span class="card-resumo__auxiliar">Total de pedidos realizados</span>
    </article>

    <article class="card-resumo">
        <div class="card-resumo__topo">
            <span class="card-resumo__titulo">Produtos vendidos</span>
        </div>
        <strong class="card-resumo__valor"><?= (int) ($totalProdutosVendidos ?? 0) ?></strong>
        <span class="card-resumo__auxiliar">Peças entregues e em envio</span>
    </article>

    <article class="card-resumo">
        <div class="card-resumo__topo">
            <span class="card-resumo__titulo">Produtos em estoque</span>
        </div>
        <strong class="card-resumo__valor"><?= (int) ($totalProdutosEstoque ?? 0) ?></strong>
        <span class="card-resumo__auxiliar">Unidades totais disponíveis</span>
    </article>
    <article class="card-resumo"><div class="card-resumo__topo"><span class="card-resumo__titulo">Produtos ativos</span></div><strong class="card-resumo__valor"><?= $totalProdutosAtivos ?></strong><span class="card-resumo__auxiliar">Cadastro disponível na loja</span></article>
    <article class="card-resumo"><div class="card-resumo__topo"><span class="card-resumo__titulo">Estoque baixo</span></div><strong class="card-resumo__valor"><?= $totalEstoqueBaixo ?></strong><span class="card-resumo__auxiliar">Até 5 unidades</span></article>
    <article class="card-resumo"><div class="card-resumo__topo"><span class="card-resumo__titulo">Pedidos pendentes</span></div><strong class="card-resumo__valor"><?= $pedidosPendentes ?></strong><span class="card-resumo__auxiliar">Aguardando processamento</span></article>
</section>

<section class="grid-dashboard grid-dashboard--duas-colunas">
    <!-- Bloco: Pedidos Recentes -->
    <article class="painel-card">
        <header class="painel-card__header">
            <div>
                <h2 class="painel-card__titulo">Pedidos recentes</h2>
                <p class="painel-card__subtitulo">Últimas transações na loja</p>
            </div>
            <a href="pedidos.php" class="painel-card__link">Ver todos</a>
        </header>

        <div class="tabela-container">
            <table class="tabela-pedidos">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Produto</th>
                        <th>Data</th>
                        <th>Valor</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$pedidosTabela): ?><tr><td colspan="6">Nenhum pedido cadastrado.</td></tr><?php else: ?>
                    <?php foreach ($pedidosTabela as $p): ?>
                        <?php $classeBadge = 'badge--neutro'; $statusSlug = strtolower($p['status_slug']); if (str_contains($statusSlug, 'pago') || str_contains($statusSlug, 'concluido')) $classeBadge = 'badge--sucesso'; elseif (str_contains($statusSlug, 'enviado')) $classeBadge = 'badge--info'; elseif (str_contains($statusSlug, 'producao')) $classeBadge = 'badge--alerta'; ?>
                        <tr><td class="tabela-pedidos__id"><?= escapar($p['id']) ?></td><td class="tabela-pedidos__cliente"><?= escapar($p['cliente']) ?></td><td><?= escapar($p['produto']) ?></td><td class="tabela-pedidos__data"><?= escapar($p['data']) ?></td><td class="tabela-pedidos__valor"><?= escapar($p['valor']) ?></td><td><span class="badge <?= $classeBadge ?>"><?= escapar($p['status']) ?></span></td></tr>
                    <?php endforeach; ?><?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<!-- 3. Linha Inferior: Estoque + Produtos Mais Vendidos -->
<section class="grid-dashboard grid-dashboard--duas-colunas">
    <!-- Bloco: Estoque -->
    <article class="painel-card">
        <header class="painel-card__header">
            <div>
                <h2 class="painel-card__titulo">Situação do estoque</h2>
                <p class="painel-card__subtitulo">Monitoramento de produtos disponíveis</p>
            </div>
            <a href="estoque.php" class="painel-card__link">Gerenciar estoque</a>
        </header>

        <div class="lista-estoque">
            <?php if (!$estoqueLista): ?><p>Nenhum produto cadastrado.</p><?php else: ?>
            <?php foreach ($estoqueLista as $item): ?>
                <div class="item-estoque">
                    <div class="item-estoque__info">
                        <span class="item-estoque__nome"><?= escapar($item['nome']) ?></span>
                        <span class="item-estoque__qtd">
                            <?= $item['quantidade'] ?> unidade<?= $item['quantidade'] === 1 ? '' : 's' ?>
                            <?php if ($item['baixo']): ?>
                                <span class="tag-baixo-estoque">Pouco estoque</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="barra-estoque">
                        <div class="barra-estoque__progresso <?= $item['baixo'] ? 'barra-estoque__progresso--alerta' : '' ?>" style="width: <?= $item['porcentagem'] ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </article>

    <!-- Bloco: Produtos Mais Vendidos -->
    <article class="painel-card">
        <header class="painel-card__header">
            <div>
                <h2 class="painel-card__titulo">Produtos mais vendidos</h2>
                <p class="painel-card__subtitulo">Itens com maior saída na MagicMerch</p>
            </div>
            <a href="produtos.php" class="painel-card__link">Ver catálogo</a>
        </header>

        <div class="grid-mais-vendidos">
            <?php if (!$maisVendidosLista): ?><p>Nenhum produto cadastrado.</p><?php else: ?>
            <?php foreach ($maisVendidosLista as $prod): ?>
                <div class="card-produto-destaque">
                    <div class="card-produto-destaque__midia">
                        <?php if ($prod['imagem']): ?>
                            <img src="<?= str_starts_with($prod['imagem'], 'http') ? escapar($prod['imagem']) : '../' . escapar(ltrim($prod['imagem'], '/')) ?>" alt="<?= escapar($prod['nome']) ?>">
                        <?php endif; ?>
                    </div>
                    <div class="card-produto-destaque__detalhes">
                        <strong class="card-produto-destaque__nome" title="<?= escapar($prod['nome']) ?>"><?= escapar($prod['nome']) ?></strong>
                        <span class="card-produto-destaque__artista"><?= escapar($prod['artista']) ?></span>
                        <div class="card-produto-destaque__meta">
                            <span class="card-produto-destaque__preco"><?= escapar($prod['preco']) ?></span>
                            <span class="card-produto-destaque__vendas"><?= $prod['vendas'] ?> vendas</span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </article>
</section>

<?php require __DIR__ . '/../includes/rodape-admin.php'; ?>
