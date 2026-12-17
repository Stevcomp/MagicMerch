<?php
require_once __DIR__ . '/../config/app.php';
exigirAdministrador();
$aviso = (string) ($_SESSION['aviso_suporte_admin'] ?? '');
unset($_SESSION['aviso_suporte_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $id = (int) ($_POST['chamado_id'] ?? 0);
    $acao = (string) ($_POST['acao'] ?? 'responder');
    $chamado = read($pdo, 'mensagens_suporte', 'id = ?', [$id]);
    if (!$chamado) {
        $aviso = 'Chamado não encontrado.';
    } elseif ($acao === 'encerrar') {
        update($pdo, 'mensagens_suporte', ['status' => 'encerrado'], 'id = ?', [$id]);
        $aviso = 'Atendimento encerrado.';
    } else {
        $resposta = trim((string) ($_POST['resposta'] ?? ''));
        if ($chamado['status'] !== 'aberto' || $resposta === '' || mb_strlen($resposta) > 5000) {
            $aviso = 'Revise o status do chamado e o texto da resposta.';
        } else {
            withTransaction($pdo, function (PDO $pdo) use ($id, $resposta): void {
                create($pdo, 'respostas_suporte', ['chamado_id' => $id, 'resposta' => $resposta]);
                update($pdo, 'mensagens_suporte', ['status' => 'respondido'], 'id = ?', [$id]);
            });
            $aviso = 'Chamado respondido.';
        }
    }
    $_SESSION['aviso_suporte_admin'] = $aviso;
    redirecionar('suporte.php');
}

$tituloPaginaAdmin = 'Suporte';
$subtituloAdmin = 'Chamados recebidos';
require __DIR__ . '/../includes/cabecalho-admin.php';
$chamados = query($pdo, 'SELECT m.*, u.nome AS nome_cliente FROM mensagens_suporte m LEFT JOIN usuarios u ON u.id = m.usuario_id ORDER BY m.data_envio DESC')->fetchAll();
?>
<section class="painel-card">
    <div class="painel-card__header"><h2 class="painel-card__titulo">Atendimentos</h2></div>
    <?php if ($aviso !== ''): ?><p role="status"><?= escapar($aviso) ?></p><?php endif; ?>
    <?php if (!$chamados): ?><p>Nenhum chamado registrado.</p><?php endif; ?>
    <?php foreach ($chamados as $chamado): $resposta = read($pdo, 'respostas_suporte', 'chamado_id = ?', [(int) $chamado['id']]); ?>
        <article class="suporte-chamado">
            <h3>#<?= (int) $chamado['id'] ?> · <?= escapar($chamado['assunto'] ?? 'Atendimento') ?></h3>
            <p><?= escapar($chamado['nome_cliente'] ?: $chamado['nome']) ?> · <?= escapar($chamado['email']) ?> · <?= escapar(date('d/m/Y H:i', strtotime($chamado['data_envio']))) ?> · <?= escapar(ucfirst($chamado['status'])) ?></p>
            <div class="suporte-mensagem"><?= nl2br(escapar($chamado['mensagem'])) ?></div>
            <?php if ($resposta): ?><p><strong>Resposta:</strong> <?= nl2br(escapar($resposta['resposta'])) ?></p><?php endif; ?>
            <?php if ($chamado['status'] === 'aberto'): ?>
                <form method="post" class="form-admin"><input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>"><input type="hidden" name="chamado_id" value="<?= (int) $chamado['id'] ?>"><label>Resposta<textarea name="resposta" maxlength="5000" required></textarea></label><button>Responder</button></form>
            <?php endif; ?>
            <?php if ($chamado['status'] !== 'encerrado'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>"><input type="hidden" name="chamado_id" value="<?= (int) $chamado['id'] ?>"><input type="hidden" name="acao" value="encerrar"><button>Encerrar atendimento</button></form><?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<style>.suporte-chamado{padding:1rem 0;border-bottom:1px solid var(--admin-borda)}.suporte-mensagem{padding:1rem;background:#f8fafc;border-radius:var(--radius-sm);overflow-wrap:anywhere;line-height:1.6}.suporte-chamado textarea{width:100%;resize:vertical}</style>
</main></div></div></body></html>
