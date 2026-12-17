<?php require_once __DIR__ . '/config/app.php';
exigirLogin();
$u = usuarioAtual();
$uid = (int) $u['id'];
$pedidoRecemConfirmado = null;
if (isset($_GET['pedido'])) {
    $pedidoSolicitado = read($pdo, 'pedidos', 'id = ? AND usuario_id = ?', [(int) $_GET['pedido'], $uid]);
    if ($pedidoSolicitado && $pedidoSolicitado['status'] === 'pagamento_confirmado') {
        $pedidoRecemConfirmado = (int) $pedidoSolicitado['id'];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    if (($_POST['acao'] ?? '') === 'cancelar_pedido') {
        try {
            cancelarPedido($pdo, (int) ($_POST['pedido_id'] ?? 0), $uid);
            mensagemFlash('sucesso', 'Pedido cancelado. O estoque foi atualizado.');
        } catch (RuntimeException $e) {
            mensagemFlash('erro', $e->getMessage());
        }
        redirecionar('perfil.php?pedido=' . (int) ($_POST['pedido_id'] ?? 0));
    }
    if ($_POST['acao'] === 'dados') {
        update($pdo, 'usuarios', ['nome' => trim($_POST['nome']), 'telefone' => trim($_POST['telefone'])], 'id = ?', [$uid]);
        $_SESSION['usuario']['nome'] = trim($_POST['nome']);
    } elseif ($_POST['acao'] === 'endereco') {
        create($pdo, 'enderecos', [
            'usuario_id' => $uid,
            'apelido' => trim($_POST['apelido']),
            'cep' => trim($_POST['cep']),
            'logradouro' => trim($_POST['logradouro']),
            'numero' => trim($_POST['numero']),
            'complemento' => trim($_POST['complemento']),
            'bairro' => trim($_POST['bairro']),
            'cidade' => trim($_POST['cidade']),
            'estado' => strtoupper(trim($_POST['estado'])),
            'principal' => 0,
        ]);
    } elseif ($_POST['acao'] === 'excluir') {
        delete($pdo, 'enderecos', 'id = ? AND usuario_id = ?', [(int) $_POST['id'], $uid]);
    }
    mensagemFlash('sucesso', 'Dados atualizados.');
    redirecionar('perfil.php');
}
$u = read($pdo, 'usuarios', 'id = ?', [$uid]);
$ends = readAll($pdo, 'enderecos', 'usuario_id = ?', [$uid]);
$pedidos = readAll($pdo, 'pedidos', 'usuario_id = ? ORDER BY data_pedido DESC', [$uid]);
$pedidoDetalhado = isset($_GET['pedido']) ? read($pdo, 'pedidos', 'id = ? AND usuario_id = ?', [(int) $_GET['pedido'], $uid]) : null;
$itensPedidoDetalhado = $pedidoDetalhado ? readAll($pdo, 'itens_pedido', 'pedido_id = ?', [(int) $pedidoDetalhado['id']]) : [];

$comprados = (int) query($pdo, "SELECT COALESCE(SUM(i.quantidade), 0) FROM itens_pedido i JOIN pedidos p ON p.id = i.pedido_id WHERE p.usuario_id = ? AND p.pagamento_confirmado = 1 AND p.status IN ('pagamento_confirmado','em_producao_separacao','enviado','disponivel_retirada','concluido')", [$uid])->fetchColumn();
$tituloPagina = 'Minha conta';
$faltam = $comprados === 0 ? 10 : (10 - $comprados % 10) % 10;
$progresso = $comprados === 0 ? 0 : ($comprados % 10 ?: 10) * 10;
$classeStatus = fn($s) => $s === 'concluido' ? 'tag--ok' : ($s === 'aguardando_pagamento' ? 'tag--pend' : 'tag');
require 'includes/header.php'; ?>
<main class="container pagina">
    <header class="conta__cabecalho">
        <?php if ($pedidoRecemConfirmado): ?><p class="msg msg--sucesso" role="status">Pedido #<?= $pedidoRecemConfirmado ?> confirmado com sucesso.</p><?php endif; ?>
        <h1>Olá, <?= escapar($u['nome']) ?></h1>
        <p><?= escapar($u['email']) ?> · <a class="btn--texto" href="login.php?sair=1">Sair da conta</a></p>
        <?php if (eAdministrador()): ?>
            <div style="margin-top: 1rem; padding: 0.85rem 1.25rem; background: #fff1f6; border: 1px solid var(--pastel-petal); border-radius: 8px; display: inline-flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap;">
                <div>
                    <strong style="color: var(--razzmatazz); display: block; font-size: 0.95rem;">Painel Administrativo</strong>
                    <span style="font-size: 0.85rem; color: var(--ink-2);">Você possui permissões de administrador.</span>
                </div>
                <a href="admin/index.php" class="btn btn--primario">Entrar no Dashboard</a>
            </div>
        <?php endif; ?>
    </header>

    <section class="conta__secao">
        <div class="fidelidade">
            <p class="fidelidade__num"><?= $comprados ?> <small>itens comprados</small></p>
            <p><?= $faltam === 0 ? 'Você tem um brinde disponível na próxima compra!' : "Faltam $faltam item(ns) para o próximo brinde." ?></p>
            <div class="fidelidade__barra"><span style="width: <?= $progresso ?>%"></span></div>
        </div>
    </section>

    <section class="conta__secao">
        <h2>Pedidos</h2>
        <?php if (!$pedidos): ?>
            <div class="vazio">
                <span class="vazio__inicial" aria-hidden="true">＋</span>
                <p>Você ainda não fez nenhum pedido.</p>
                <a class="btn btn--linha" href="produtos.php">Ver catálogo</a>
            </div>
        <?php else: ?>
            <?php foreach ($pedidos as $p): ?>
                <div class="pedido">
                    <span class="pedido__id">#<?= $p['id'] ?></span>
                    <span class="tag <?= $classeStatus($p['status']) ?>"><?= escapar(statusPedido()[$p['status']]) ?></span>
                    <span class="txt-sec"><?= date('d/m/Y', strtotime($p['data_pedido'])) ?></span>
                    <span class="pedido__total"><?= valorMoeda((float) $p['valor_total']) ?></span>
                    <a class="btn--texto" href="perfil.php?pedido=<?= (int) $p['id'] ?>">Detalhes</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if ($pedidoDetalhado): ?>
        <section class="conta__secao" aria-labelledby="pedido-detalhes">
            <h2 id="pedido-detalhes">Detalhes do pedido #<?= (int) $pedidoDetalhado['id'] ?></h2>
            <p><?= escapar(date('d/m/Y H:i', strtotime($pedidoDetalhado['data_pedido']))) ?> · <?= escapar($pedidoDetalhado['modalidade_entrega']) ?> · <?= escapar($pedidoDetalhado['forma_pagamento']) ?> (simulado)</p>
            <ol class="pedido-etapas"><?php foreach (statusPedido() as $chave => $rotulo): ?><li class="<?= $chave === $pedidoDetalhado['status'] ? 'is-ativo' : '' ?>"><?= escapar($rotulo) ?></li><?php endforeach; ?></ol>
            <?php foreach ($itensPedidoDetalhado as $item): ?>
                <div class="pedido"><span><?= escapar($item['nome_produto'] ?: ('Produto #' . $item['produto_id'])) ?><?= $item['tamanho'] !== '' ? ' · ' . escapar($item['tamanho']) : '' ?> × <?= (int) $item['quantidade'] ?></span><span><?= valorMoeda((float) $item['preco_unitario'] * (int) $item['quantidade']) ?></span></div>
            <?php endforeach; ?>
            <p>Frete: <?= valorMoeda((float) $pedidoDetalhado['frete']) ?> · Desconto: <?= valorMoeda((float) ($pedidoDetalhado['desconto'] ?? 0)) ?> · Total: <strong><?= valorMoeda((float) $pedidoDetalhado['valor_total']) ?></strong></p>
            <p><?= escapar($pedidoDetalhado['endereco'] ?? 'Retirada na loja') ?></p>
            <?php if (in_array($pedidoDetalhado['status'], ['aguardando_pagamento', 'pagamento_confirmado', 'em_producao_separacao'], true)): ?>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>"><input type="hidden" name="acao" value="cancelar_pedido"><input type="hidden" name="pedido_id" value="<?= (int) $pedidoDetalhado['id'] ?>"><button class="btn--texto btn--texto--perigo">Cancelar pedido</button></form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="conta__secao">
        <h2>Endereços</h2>
        <?php if ($ends): ?>
            <div class="enderecos-grid">
                <?php foreach ($ends as $e): ?>
                    <div class="endereco">
                        <strong><?= escapar($e['apelido']) ?></strong><br>
                        <?= escapar($e['logradouro'] . ', ' . $e['numero']) ?><br>
                        <?= escapar($e['bairro'] . ' · ' . $e['cidade'] . '/' . $e['estado']) ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>"><input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= $e['id'] ?>">
                            <button class="btn--texto btn--texto--perigo">Excluir</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="msg msg--aviso">Nenhum endereço cadastrado ainda.</p>
        <?php endif; ?>

        <details class="acordeao mt-4">
            <summary>Adicionar endereço</summary>
            <form method="post" class="acordeao__corpo grid-form">
                <input type="hidden" name="acao" value="endereco">
                <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
                <input required name="apelido" placeholder="Apelido (casa, trabalho…)">
                <input required name="cep" placeholder="CEP">
                <input required name="logradouro" placeholder="Logradouro">
                <input required name="numero" placeholder="Número">
                <input name="complemento" placeholder="Complemento">
                <input required name="bairro" placeholder="Bairro">
                <input required name="cidade" placeholder="Cidade">
                <input required maxlength="2" name="estado" placeholder="UF">
                <button class="btn btn--linha">Adicionar endereço</button>
            </form>
        </details>
    </section>

    <section class="conta__secao">
        <h2>Dados pessoais</h2>
        <details class="acordeao">
            <summary>Editar nome e telefone</summary>
            <form method="post" class="acordeao__corpo stack">
                <input type="hidden" name="acao" value="dados">
                <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
                <label class="campo"><span>Nome</span><input name="nome" value="<?= escapar($u['nome']) ?>"></label>
                <label class="campo"><span>Telefone</span><input name="telefone" value="<?= escapar($u['telefone'] ?? '') ?>"></label>
                <button class="btn btn--primario">Salvar</button>
            </form>
        </details>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
