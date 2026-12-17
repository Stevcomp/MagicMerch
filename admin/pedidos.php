<?php
require_once __DIR__ . '/../config/app.php';
exigirAdministrador();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $idPedido = (int) ($_POST['id'] ?? 0);
    $pedidoAtual = read($pdo, 'pedidos', 'id = ?', [$idPedido]);
    $proximo = (string) ($_POST['status'] ?? '');
    if (isset($_POST['cancelar'])) {
        try { cancelarPedido($pdo, $idPedido); } catch (RuntimeException $e) { mensagemFlash('erro', $e->getMessage()); }
    } elseif ($pedidoAtual) {
        $fluxo = $pedidoAtual['modalidade_entrega'] === 'retirada'
            ? ['aguardando_pagamento' => ['pagamento_confirmado'], 'pagamento_confirmado' => ['em_producao_separacao'], 'em_producao_separacao' => ['disponivel_retirada'], 'disponivel_retirada' => ['concluido']]
            : ['aguardando_pagamento' => ['pagamento_confirmado'], 'pagamento_confirmado' => ['em_producao_separacao'], 'em_producao_separacao' => ['enviado'], 'enviado' => ['concluido']];
        if (in_array($proximo, $fluxo[$pedidoAtual['status']] ?? [], true)) {
            if ($proximo === 'pagamento_confirmado') {
                withTransaction($pdo, fn(PDO $pdo) => update($pdo, 'pedidos', ['status' => $proximo, 'pagamento_confirmado' => 1], 'id = ?', [$idPedido]));
            } else {
                update($pdo, 'pedidos', ['status' => $proximo], 'id = ?', [$idPedido]);
            }
        } else {
            mensagemFlash('erro', 'Essa mudança de status não é permitida.');
        }
    }
    redirecionar('pedidos.php');
}

$tituloPaginaAdmin = 'Gestão de pedidos';
require __DIR__ . '/../includes/cabecalho-admin.php';

$termo = trim((string) ($_GET['busca'] ?? ''));
$statusFiltro = (string) ($_GET['status'] ?? '');
$modalidadeFiltro = (string) ($_GET['modalidade'] ?? '');
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$condicoes = ['1=1']; $params = [];
if ($termo !== '') { if (ctype_digit($termo)) { $condicoes[] = '(p.id = ? OR u.nome LIKE ?)'; $params[] = (int) $termo; $params[] = '%' . $termo . '%'; } else { $condicoes[] = 'u.nome LIKE ?'; $params[] = '%' . $termo . '%'; } }
if (array_key_exists($statusFiltro, statusPedido())) { $condicoes[] = 'p.status = ?'; $params[] = $statusFiltro; }
if (in_array($modalidadeFiltro, ['entrega','retirada'], true)) { $condicoes[] = 'p.modalidade_entrega = ?'; $params[] = $modalidadeFiltro; }
$where = implode(' AND ', $condicoes);
$total = (int) query($pdo, 'SELECT COUNT(*) FROM pedidos p JOIN usuarios u ON u.id=p.usuario_id WHERE ' . $where, $params)->fetchColumn();
$porPagina = 15; $totalPaginas = max(1, (int) ceil($total / $porPagina)); $pagina = min($pagina, $totalPaginas);
$ps = query($pdo, 'SELECT p.*, u.nome AS cliente_nome FROM pedidos p JOIN usuarios u ON u.id=p.usuario_id WHERE ' . $where . ' ORDER BY p.data_pedido DESC LIMIT ' . $porPagina . ' OFFSET ' . (($pagina - 1) * $porPagina), $params)->fetchAll();
?>
<h1>Pedidos</h1>
<form method="get" class="form-admin"><label>Buscar número ou cliente<input name="busca" value="<?= escapar($termo) ?>"></label><label>Status<select name="status"><option value="">Todos</option><?php foreach (statusPedido() as $chave => $rotulo): ?><option value="<?= escapar($chave) ?>" <?= $statusFiltro === $chave ? 'selected' : '' ?>><?= escapar($rotulo) ?></option><?php endforeach; ?></select></label><label>Modalidade<select name="modalidade"><option value="">Todas</option><option value="entrega" <?= $modalidadeFiltro === 'entrega' ? 'selected' : '' ?>>Entrega</option><option value="retirada" <?= $modalidadeFiltro === 'retirada' ? 'selected' : '' ?>>Retirada</option></select></label><button>Filtrar</button></form>
<table>
    <tr><th>#</th><th>Cliente</th><th>Entrega/frete</th><th>Total</th><th>Detalhes</th><th>Status</th></tr>
    <?php foreach ($ps as $p): ?>
        <tr>
            <td><?= $p['id'] ?></td>
            <td><?= escapar($p['cliente_nome']) ?></td>
            <td><?= escapar($p['modalidade_entrega']) ?> · <?= valorMoeda((float) $p['frete']) ?></td>
            <td><?= valorMoeda((float) $p['valor_total']) ?></td>
            <td><a href="pedido.php?id=<?= (int) $p['id'] ?>">Detalhes</a></td>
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
<nav class="paginacao" aria-label="Paginação de pedidos"><?php if ($pagina > 1): ?><a href="?<?= escapar(http_build_query(array_merge($_GET, ['pagina' => $pagina - 1]))) ?>">Anterior</a><?php endif; ?><span>Página <?= $pagina ?> de <?= $totalPaginas ?></span><?php if ($pagina < $totalPaginas): ?><a href="?<?= escapar(http_build_query(array_merge($_GET, ['pagina' => $pagina + 1]))) ?>">Próxima</a><?php endif; ?></nav>
<?php require __DIR__ . '/../includes/rodape-admin.php'; ?>
