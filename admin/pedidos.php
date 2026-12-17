<?php
require_once __DIR__ . '/../config/app.php';
exigirAdministrador();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $idPedido = (int) ($_POST['id'] ?? 0);
    $pedidoAtual = read($pdo, 'pedidos', 'id = ?', [$idPedido]);
    $proximo = (string) ($_POST['status'] ?? '');
    if (isset($_POST['cancelar'])) {
        cancelarPedido($pdo, $idPedido);
    } elseif ($pedidoAtual) {
        $fluxo = $pedidoAtual['modalidade_entrega'] === 'retirada'
            ? ['aguardando_pagamento' => ['pagamento_confirmado'], 'pagamento_confirmado' => ['em_producao_separacao'], 'em_producao_separacao' => ['disponivel_retirada'], 'disponivel_retirada' => ['concluido']]
            : ['aguardando_pagamento' => ['pagamento_confirmado'], 'pagamento_confirmado' => ['em_producao_separacao'], 'em_producao_separacao' => ['enviado'], 'enviado' => ['concluido']];
        if (in_array($proximo, $fluxo[$pedidoAtual['status']] ?? [], true)) {
            update($pdo, 'pedidos', ['status' => $proximo], 'id = ?', [$idPedido]);
        } else {
            mensagemFlash('erro', 'Essa mudança de status não é permitida.');
        }
    }
    redirecionar('pedidos.php');
}

$tituloPaginaAdmin = 'Gestão de pedidos';
require __DIR__ . '/../includes/cabecalho-admin.php';

$ps = readAll($pdo, 'pedidos', '1 ORDER BY data_pedido DESC');
$clientes = indexarPorId(readAll($pdo, 'usuarios'));
?>
<h1>Pedidos</h1>
<table>
    <tr><th>#</th><th>Cliente</th><th>Entrega/frete</th><th>Total</th><th>Status</th></tr>
    <?php foreach ($ps as $p): ?>
        <tr>
            <td><?= $p['id'] ?></td>
            <td><?= escapar($clientes[$p['usuario_id']]['nome'] ?? '') ?></td>
            <td><?= escapar($p['modalidade_entrega']) ?> · <?= valorMoeda((float) $p['frete']) ?></td>
            <td><?= valorMoeda((float) $p['valor_total']) ?></td>
            <td>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <select name="status">
                        <?php if (in_array($p['status'], ['aguardando_pagamento','cancelado'], true)): ?><option value="<?= escapar($p['status']) ?>" selected><?= escapar(statusPedido()[$p['status']]) ?></option><?php endif; ?>
                        <?php foreach (statusPedido() as $k => $v): if (!in_array($k, ($p['modalidade_entrega'] === 'retirada' ? ['aguardando_pagamento','pagamento_confirmado', 'em_producao_separacao', 'disponivel_retirada', 'concluido'] : ['aguardando_pagamento','pagamento_confirmado', 'em_producao_separacao', 'enviado', 'concluido']), true)) continue; ?>
                            <option value="<?= $k ?>" <?= $k === $p['status'] ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button>Atualizar</button>
                    <?php if (in_array($p['status'], ['aguardando_pagamento', 'pagamento_confirmado', 'em_producao_separacao'], true)): ?><button name="cancelar" value="1">Cancelar</button><?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require __DIR__ . '/../includes/rodape-admin.php'; ?>
