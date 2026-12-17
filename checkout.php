<?php require_once __DIR__ . '/config/app.php';
exigirLogin();
$uid = (int) usuarioAtual()['id'];
$tituloPagina = 'Finalização da compra';
$confirmacao = isset($_GET['confirmacao']) && (int) ($_SESSION['pedido_confirmado'] ?? 0) === (int) $_GET['confirmacao'];
if ($confirmacao) {
    $pedidoConfirmado = (int) $_GET['confirmacao'];
    unset($_SESSION['pedido_confirmado']);
    $dadosConfirmacao = read($pdo, 'pedidos', 'id = ? AND usuario_id = ?', [$pedidoConfirmado, $uid]);
    if (!$dadosConfirmacao) redirecionar('perfil.php');
    require 'includes/header.php'; ?>
    <main class="container pagina">
        <section class="vazio confirmacao-pedido" aria-labelledby="titulo-confirmacao">
            <span class="vazio__inicial" aria-hidden="true">✓</span>
            <h1 id="titulo-confirmacao">Pedido confirmado!</h1>
            <p>Seu pedido <strong>#<?= $pedidoConfirmado ?></strong> foi registrado com sucesso.</p>
            <p><?= escapar(date('d/m/Y H:i', strtotime($dadosConfirmacao['data_pedido']))) ?> · <?= valorMoeda((float) $dadosConfirmacao['valor_total']) ?></p>
            <p><?= escapar($dadosConfirmacao['forma_pagamento']) ?> simulado · <?= escapar($dadosConfirmacao['modalidade_entrega']) ?> · <?= escapar(statusPedido()[$dadosConfirmacao['status']] ?? $dadosConfirmacao['status']) ?></p>
            <a class="btn btn--primario" href="perfil.php?pedido=<?= $pedidoConfirmado ?>">Ver meus pedidos</a>
        </section>
    </main>
    <?php require 'includes/footer.php'; exit;
}

$itens = itensCarrinho($pdo, $uid);
if (!$itens) {
    mensagemFlash('erro', 'Seu carrinho está vazio.');
    redirecionar('carrinho.php');
}
$enderecos = readAll($pdo, 'enderecos', 'usuario_id = ? ORDER BY principal DESC', [$uid]);
$erro = '';
$modalidadeAtual = $_POST['modalidade'] ?? 'entrega';
$enderecoAtual = (int) ($_POST['endereco_id'] ?? ($enderecos[0]['id'] ?? 0));
$pagamentoAtual = $_POST['pagamento'] ?? 'pix';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $modalidade = $_POST['modalidade'] ?? '';
    $pagamento = $_POST['pagamento'] ?? '';
    $endId = (int) ($_POST['endereco_id'] ?? 0);
    $endereco = null;
    if (!in_array($modalidade, ['entrega', 'retirada'], true)) {
        $erro = 'Selecione uma modalidade de entrega.';
    } elseif (!in_array($pagamento, ['pix', 'cartao'], true)) {
        $erro = 'Selecione uma forma de pagamento.';
    } elseif ($modalidade === 'entrega') {
        $endereco = read($pdo, 'enderecos', 'id = ? AND usuario_id = ?', [$endId, $uid]);
        if (!$endereco) $erro = 'Selecione um endereço de entrega.';
    }
    if (!$erro && !isset($_POST['atualizar_resumo'])) {
        try {
            $pedido = withTransaction($pdo, function (PDO $pdo) use ($uid, $modalidade, $pagamento, $endereco): int {
                $linhas = query($pdo, 'SELECT c.produto_id, c.tamanho_selecionado, c.quantidade, p.nome, p.imagem, p.preco, p.estoque, p.vendas, p.ativo, p.categoria, p.tamanho FROM carrinho c JOIN produtos p ON p.id = c.produto_id WHERE c.usuario_id = ? ORDER BY p.id FOR UPDATE', [$uid])->fetchAll();
                if (!$linhas) {
                    throw new RuntimeException('Seu carrinho está vazio.');
                }
                $porProduto = [];
                foreach ($linhas as $linha) {
                    $qtd = filter_var($linha['quantidade'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if (!$qtd || !(int) $linha['ativo']) {
                        throw new RuntimeException('Há um item inválido ou indisponível no carrinho.');
                    }
                    $tamanhos = produtosComTamanho($linha);
                    if (($tamanhos && !in_array($linha['tamanho_selecionado'], $tamanhos, true)) || (!$tamanhos && $linha['tamanho_selecionado'] !== '')) {
                        throw new RuntimeException('Revise os tamanhos selecionados no carrinho.');
                    }
                    $porProduto[(int) $linha['produto_id']] = ($porProduto[(int) $linha['produto_id']] ?? 0) + $qtd;
                }
                foreach ($porProduto as $produtoId => $qtd) {
                    $estoque = query($pdo, 'SELECT estoque FROM produtos WHERE id = ? FOR UPDATE', [$produtoId])->fetchColumn();
                    if ($estoque === false || (int) $estoque < $qtd) {
                        throw new RuntimeException('Estoque insuficiente para um dos produtos. Revise o carrinho.');
                    }
                }
                if ($modalidade === 'entrega') {
                    $enderecoAtual = read($pdo, 'enderecos', 'id = ? AND usuario_id = ?', [(int) $endereco['id'], $uid]);
                    if (!$enderecoAtual) {
                        throw new RuntimeException('O endereço selecionado não está mais disponível.');
                    }
                    $textoEndereco = implode(', ', [$enderecoAtual['logradouro'], $enderecoAtual['numero'], $enderecoAtual['bairro'], $enderecoAtual['cidade'] . '/' . $enderecoAtual['estado']]);
                    $frete = calcularFrete($modalidade, $enderecoAtual['estado']);
                } else {
                    $textoEndereco = 'Retirada na loja';
                    $frete = 0.0;
                }
                $subtotal = array_sum(array_map(fn($i) => (float) $i['preco'] * (int) $i['quantidade'], $linhas));
                $desconto = $pagamento === 'pix' ? round($subtotal * 0.05, 2) : 0.0;
                $idPedido = (int) create($pdo, 'pedidos', [
                    'usuario_id' => $uid, 'valor_total' => round($subtotal - $desconto + $frete, 2),
                    'status' => 'pagamento_confirmado', 'modalidade_entrega' => $modalidade,
                    'endereco' => $textoEndereco, 'frete' => $frete, 'desconto' => $desconto,
                    'forma_pagamento' => $pagamento, 'pagamento_confirmado' => 1,
                ]);
                foreach ($linhas as $linha) {
                    create($pdo, 'itens_pedido', [
                        'pedido_id' => $idPedido, 'produto_id' => $linha['produto_id'],
                        'tamanho' => $linha['tamanho_selecionado'], 'nome_produto' => $linha['nome'],
                        'imagem_produto' => $linha['imagem'], 'quantidade' => $linha['quantidade'],
                        'preco_unitario' => $linha['preco'],
                    ]);
                }
                foreach ($porProduto as $produtoId => $qtd) {
                    $atualizacao = query($pdo, 'UPDATE produtos SET estoque = estoque - ?, vendas = vendas + ? WHERE id = ? AND estoque >= ?', [$qtd, $qtd, $produtoId, $qtd]);
                    if ($atualizacao->rowCount() !== 1) {
                        throw new RuntimeException('O estoque mudou durante a compra. Revise o carrinho.');
                    }
                }
                delete($pdo, 'carrinho', 'usuario_id = ?', [$uid]);
                return $idPedido;
            });
            $_SESSION['pedido_confirmado'] = $pedido;
            redirecionar('checkout.php?confirmacao=' . $pedido);
        } catch (Throwable $e) {
            $erro = $e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível concluir a compra. O carrinho foi preservado.';
        }
    }
}
$subtotal = subtotalCarrinho($itens);
$enderecoResumo = null;
if ($modalidadeAtual === 'entrega' && $enderecoAtual) {
    $enderecoResumo = read($pdo, 'enderecos', 'id = ? AND usuario_id = ?', [$enderecoAtual, $uid]);
}
$freteResumo = $modalidadeAtual === 'entrega' && !$enderecoResumo
    ? 0
    : calcularFrete($modalidadeAtual, $enderecoResumo['estado'] ?? '');
$descontoResumo = $pagamentoAtual === 'pix' ? round($subtotal * 0.05, 2) : 0;
require 'includes/header.php'; ?>
<main class="container pagina">
    <header class="cabecalho-pagina"><h1>Finalização da compra</h1></header>
    <?php if ($erro): ?><p class="msg msg--erro"><?= escapar($erro) ?></p><?php endif; ?>
    <form method="post" class="checkout carrinho" id="form-checkout">
        <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
        <div class="stack">
            <fieldset class="grupo">
                <legend class="grupo__titulo">Entrega</legend>
                <label class="campo"><span>Modalidade</span>
                    <select name="modalidade" id="modalidade">
                        <option value="entrega" <?= $modalidadeAtual === 'entrega' ? 'selected' : '' ?>>Entrega</option>
                        <option value="retirada" <?= $modalidadeAtual === 'retirada' ? 'selected' : '' ?>>Retirada na loja — frete R$ 0,00</option>
                    </select>
                </label>
                <label class="campo"><span>Endereço</span>
                    <select name="endereco_id" <?= $modalidadeAtual === 'retirada' ? 'disabled' : '' ?>>
                        <option value="">Selecione</option>
                        <?php foreach ($enderecos as $e): ?>
                            <option value="<?= (int) $e['id'] ?>" data-estado="<?= escapar(strtoupper($e['estado'])) ?>" <?= $enderecoAtual === (int) $e['id'] ? 'selected' : '' ?>><?= escapar($e['apelido'] . ' — ' . $e['cidade'] . '/' . $e['estado']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if (!$enderecos): ?><p class="txt-sec">Cadastre um endereço no <a class="btn--texto" href="perfil.php">perfil</a> para receber em casa. Para retirada não é necessário.</p><?php endif; ?>
            </fieldset>
            <fieldset class="grupo">
                <legend class="grupo__titulo">Pagamento</legend>
                <span class="selo"><?= icone('check') ?> Pagamento simulado — nenhuma cobrança real</span>
                <label class="campo"><span>Forma</span>
                    <select name="pagamento" id="pagamento">
                        <option value="pix" <?= $pagamentoAtual === 'pix' ? 'selected' : '' ?>>Pix — 5% de desconto nos produtos</option>
                        <option value="cartao" <?= $pagamentoAtual === 'cartao' ? 'selected' : '' ?>>Cartão</option>
                    </select>
                </label>
            </fieldset>
            <button class="btn btn--linha" name="atualizar_resumo" value="1">Atualizar resumo</button>
            <button class="btn btn--primario">Confirmar pedido</button>
        </div>
        <aside class="resumo">
            <h2>Resumo</h2>
            <?php foreach ($itens as $i): ?>
                <div class="resumo__linha"><span><?= escapar($i['nome']) ?> × <?= (int) $i['quantidade'] ?></span><span><?= valorMoeda((float) $i['preco'] * (int) $i['quantidade']) ?></span></div>
            <?php endforeach; ?>
            <div class="resumo__linha"><span>Produtos</span><span><?= valorMoeda($subtotal) ?></span></div>
            <?php if ($descontoResumo > 0): ?><div class="resumo__linha"><span>Desconto Pix (5%)</span><span>-<?= valorMoeda($descontoResumo) ?></span></div><?php endif; ?>
            <div class="resumo__linha"><span>Frete</span><span><?= $modalidadeAtual === 'entrega' && !$enderecoResumo ? 'Selecione um endereço' : valorMoeda($freteResumo) ?></span></div>
            <div class="resumo__total"><span>Total</span><b><?= valorMoeda($subtotal - $descontoResumo + $freteResumo) ?></b></div>
        </aside>
    </form>
</main>
<?php require 'includes/footer.php'; ?>
