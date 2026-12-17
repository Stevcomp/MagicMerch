<?php
require_once __DIR__ . '/../config/app.php';
exigirAdministrador();
$id = (int) ($_GET['id'] ?? 0);
$pedido = query($pdo, 'SELECT p.*, u.nome AS cliente_nome, u.email AS cliente_email, u.telefone FROM pedidos p JOIN usuarios u ON u.id=p.usuario_id WHERE p.id=?', [$id])->fetch();
$itens = $pedido ? readAll($pdo, 'itens_pedido', 'pedido_id = ?', [$id]) : [];
$tituloPaginaAdmin = 'Detalhes do pedido';
require __DIR__ . '/../includes/cabecalho-admin.php';
?>
<section class="painel-card"><h1>Pedido #<?= $id ?></h1><?php if (!$pedido): ?><p>Pedido não encontrado.</p><?php else: ?>
<p>Cliente: <?= escapar($pedido['cliente_nome']) ?> · <?= escapar($pedido['cliente_email']) ?> · <?= escapar($pedido['telefone'] ?? '') ?></p>
<p>Data: <?= escapar(date('d/m/Y H:i', strtotime($pedido['data_pedido']))) ?> · <?= escapar(statusPedido()[$pedido['status']] ?? $pedido['status']) ?></p>
<p><?= escapar($pedido['modalidade_entrega']) ?> · <?= escapar($pedido['endereco'] ?? 'Retirada na loja') ?> · <?= escapar($pedido['forma_pagamento']) ?> (simulado)</p>
<?php foreach ($itens as $item): $imagemItem = obterCaminhoImagem($item['imagem_produto'] ?: null, 'produtos', $item['produto_id']); ?><article class="pedido"><?php if ($imagemItem): ?><img width="56" src="../<?= escapar(ltrim($imagemItem, '/')) ?>" alt=""><?php endif; ?><span><?= escapar($item['nome_produto']) ?> <?= $item['tamanho'] !== '' ? '· ' . escapar($item['tamanho']) : '' ?> × <?= (int) $item['quantidade'] ?></span><span><?= valorMoeda((float) $item['preco_unitario']) ?> / un.</span></article><?php endforeach; ?>
<p>Subtotal produtos: <?= valorMoeda(array_sum(array_map(fn($i) => (float)$i['preco_unitario'] * (int)$i['quantidade'], $itens))) ?><br>Frete: <?= valorMoeda((float)$pedido['frete']) ?><br>Desconto: <?= valorMoeda((float)$pedido['desconto']) ?><br>Total: <strong><?= valorMoeda((float)$pedido['valor_total']) ?></strong></p><?php endif; ?></section>
<?php require __DIR__ . '/../includes/rodape-admin.php'; ?>
