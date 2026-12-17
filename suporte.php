<?php
require_once 'config/app.php';

$tituloPagina = 'Suporte';
$paginaNavegacaoAtiva = 'Suporte';
$erro = '';

if (empty($_SESSION['token_suporte'])) {
    $_SESSION['token_suporte'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $usuarioLogado = estaLogado() && $pdo ? read($pdo, 'usuarios', 'id = ?', [(int) usuarioAtual()['id']]) : null;
    $nome = $usuarioLogado ? $usuarioLogado['nome'] : trim((string) ($_POST['nome'] ?? ''));
    $email = $usuarioLogado ? $usuarioLogado['email'] : trim((string) ($_POST['email'] ?? ''));
    $mensagem = trim((string) ($_POST['mensagem'] ?? ''));
    $assunto = trim((string) ($_POST['assunto'] ?? ''));
    $token = (string) ($_POST['token'] ?? '');

    if (!hash_equals($_SESSION['token_suporte'], $token)) {
        $erro = 'A sessão expirou. Atualize a página e tente novamente.';
    } elseif ($nome === '' || mb_strlen($nome) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 || $assunto === '' || mb_strlen($assunto) > 120 || $mensagem === '' || mb_strlen($mensagem) > 5000) {
        $erro = 'Confira os dados. A mensagem deve ter até 5.000 caracteres.';
    } elseif (!$pdo) {
        $erro = 'Não foi possível enviar agora. Tente novamente mais tarde.';
    } else {
        try {
            create($pdo, 'mensagens_suporte', ['usuario_id' => estaLogado() ? (int) usuarioAtual()['id'] : null, 'nome' => $nome, 'email' => $email, 'assunto' => $assunto, 'mensagem' => $mensagem]);
            unset($_SESSION['token_suporte']);
            mensagemFlash('sucesso', 'Mensagem enviada! Nossa equipe recebeu seu contato.');
            redirecionar('suporte.php');
        } catch (PDOException $e) {
            $erro = 'Não foi possível enviar agora. Tente novamente mais tarde.';
        }
    }
}

$meusChamados = [];
if ($pdo && estaLogado()) {
    $meusChamados = query($pdo, 'SELECT m.*, r.resposta, r.data_resposta FROM mensagens_suporte m LEFT JOIN respostas_suporte r ON r.chamado_id = m.id WHERE m.usuario_id = ? ORDER BY m.data_envio DESC', [(int) usuarioAtual()['id']])->fetchAll();
}

require_once 'includes/header.php';
?>
<main class="pagina-suporte">
    <section class="suporte-hero">
        <div class="container suporte-hero__inner">
            <div>
                <h1 class="hero__titulo">Fale com<br>a gente.</h1>
                <p class="hero__lead">Conte o que aconteceu ou tire sua dúvida. Nossa equipe vai receber seu chamado.</p>
            </div>
            <div class="suporte-foto"><img src="assets/img/hero/suporte.svg" alt="Mulher usando um notebook" loading="lazy"></div>
        </div>
    </section>
    <section class="container suporte-conteudo" aria-labelledby="form-suporte-titulo">
        <div class="suporte-nota">
            <div><h2>Como podemos ajudar?</h2><p>Preencha seus dados e envie sua mensagem. Os campos marcados com * são obrigatórios.</p></div>
        </div>
        <form class="form-card suporte-form" method="post" action="suporte.php">
            <h2 id="form-suporte-titulo">Envie sua mensagem</h2>
            <?php if ($erro !== ''): ?><p class="msg msg--erro" role="alert"><?= escapar($erro) ?></p><?php endif; ?>
            <input type="hidden" name="token" value="<?= escapar($_SESSION['token_suporte']) ?>">
            <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
            <label>Nome
                <input type="text" name="nome" autocomplete="name" maxlength="100" required value="<?= escapar((string) ($_POST['nome'] ?? '')) ?>" placeholder="Como podemos chamar você?">
            </label>
            <label>E-mail
                <input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= escapar((string) ($_POST['email'] ?? '')) ?>" placeholder="voce@exemplo.com">
            </label>
            <label>Assunto<input type="text" name="assunto" maxlength="120" required value="<?= escapar((string) ($_POST['assunto'] ?? '')) ?>"></label>
            <label>Mensagem
                <textarea name="mensagem" rows="7" maxlength="5000" required placeholder="Escreva sua dúvida ou conte como podemos ajudar..."><?= escapar((string) ($_POST['mensagem'] ?? '')) ?></textarea>
            </label>
            <p class="suporte-privacidade">Seu chamado será recebido pela equipe da loja.</p>
            <button class="btn btn--primario" type="submit">Enviar mensagem <?= icone('seta') ?></button>
        </form>
    </section>
    <?php if (estaLogado()): ?>
        <section class="container suporte-conteudo" aria-labelledby="meus-chamados"><h2 id="meus-chamados">Meus chamados</h2>
            <?php if (!$meusChamados): ?><p class="msg msg--aviso">Você ainda não enviou chamados.</p><?php endif; ?>
            <?php foreach ($meusChamados as $chamado): ?><article class="form-card"><h3><?= escapar($chamado['assunto']) ?></h3><p><?= escapar(date('d/m/Y H:i', strtotime($chamado['data_envio']))) ?> · <?= escapar(ucfirst($chamado['status'])) ?></p><p><?= nl2br(escapar($chamado['mensagem'])) ?></p><?php if ($chamado['resposta']): ?><p><strong>Resposta:</strong> <?= nl2br(escapar($chamado['resposta'])) ?></p><?php endif; ?></article><?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
