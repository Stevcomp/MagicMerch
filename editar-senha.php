<?php
require_once __DIR__ . '/config/app.php';
exigirLogin();

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $usuario = $pdo ? read($pdo, 'usuarios', 'id = ?', [(int) usuarioAtual()['id']]) : null;
    $senhaAtual = (string) ($_POST['senha_atual'] ?? '');
    $novaSenha = (string) ($_POST['nova_senha'] ?? '');
    $confirmacao = (string) ($_POST['confirmar_senha'] ?? '');
    if (!$usuario || !password_verify($senhaAtual, $usuario['senha'])) {
        $erro = 'A senha atual está incorreta.';
    } elseif (strlen($novaSenha) < 8) {
        $erro = 'A nova senha deve ter ao menos 8 caracteres.';
    } elseif ($novaSenha !== $confirmacao) {
        $erro = 'As senhas não coincidem.';
    } else {
        update($pdo, 'usuarios', ['senha' => password_hash($novaSenha, PASSWORD_DEFAULT)], 'id = ?', [(int) $usuario['id']]);
        session_regenerate_id(true);
        mensagemFlash('sucesso', 'Senha alterada com sucesso.');
        redirecionar('perfil.php');
    }
}
$tituloPagina = 'Alterar senha';
require 'includes/header.php'; ?>
<main class="split">
    <aside class="split__marca"><img src="assets/img/logo/logo.svg" alt="MagicMerch"><p class="split__frase">Segurança da conta.</p><p>Informe sua senha atual para definir uma nova senha.</p></aside>
    <div class="split__form"><div class="split__form-inner">
        <h1>Alterar senha</h1>
        <?php if ($erro): ?><p class="msg msg--erro" role="alert"><?= escapar($erro) ?></p><?php endif; ?>
        <form method="post" class="stack">
            <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
            <label class="campo"><span>Senha atual</span><input required type="password" name="senha_atual" autocomplete="current-password"></label>
            <label class="campo"><span>Nova senha (mín. 8 caracteres)</span><input required minlength="8" type="password" name="nova_senha" autocomplete="new-password"></label>
            <label class="campo"><span>Confirmar nova senha</span><input required minlength="8" type="password" name="confirmar_senha" autocomplete="new-password"></label>
            <button class="btn btn--primario btn--bloco">Salvar nova senha</button>
        </form>
        <p class="mt-4"><a href="perfil.php" class="btn--texto">Voltar à conta</a></p>
    </div></div>
</main>
<?php require 'includes/footer.php'; ?>
