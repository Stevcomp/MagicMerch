<?php
require_once __DIR__ . '/config/app.php';
exigirLogin();
$uid = (int) usuarioAtual()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    delete($pdo, 'favoritos', 'usuario_id = ? AND produto_id = ?', [$uid, (int) ($_POST['produto_id'] ?? 0)]);
    mensagemFlash('sucesso', 'Produto removido dos favoritos.');
    redirecionar('favoritos.php');
}
$favoritos = query($pdo, 'SELECT p.*, a.nome AS nome_artista FROM favoritos f JOIN produtos p ON p.id = f.produto_id JOIN artistas a ON a.id = p.artista_id WHERE f.usuario_id = ? ORDER BY f.data_adicao DESC', [$uid])->fetchAll();
$tituloPagina = 'Meus favoritos';
require 'includes/header.php'; ?>
<main class="container pagina"><header class="cabecalho-pagina"><h1>Meus favoritos</h1></header>
<?php if (!$favoritos): ?><div class="vazio"><h2>Você ainda não salvou produtos</h2><p>Explore o catálogo e guarde seus favoritos aqui.</p><a class="btn btn--primario" href="produtos.php">Ver produtos</a></div>
<?php else: ?><div class="grade"><?php foreach ($favoritos as $p): $imagem = obterCaminhoImagem($p['imagem'] ?? null, 'produtos', $p['id']); ?>
<article class="poster poster--c<?= acentoPoster($p['categoria']) ?>"><a href="produto.php?id=<?= (int) $p['id'] ?>"><div class="poster__campo<?= $imagem ? ' poster__campo--com-imagem' : '' ?>"><?php if ($imagem): ?><img class="poster__img" src="<?= escapar($imagem) ?>" alt="<?= escapar($p['nome']) ?>"><?php else: ?><span class="poster__nome"><?= escapar($p['nome']) ?></span><?php endif; ?><?php if (!$p['ativo'] || !$p['estoque']): ?><span class="poster__esgotado">Indisponível</span><?php endif; ?></div><div class="poster__meta"><span class="poster__meta-artista"><?= escapar($p['nome_artista']) ?></span><span class="poster__meta-nome"><?= escapar($p['nome']) ?></span><span><?= valorMoeda((float) $p['preco']) ?></span></div></a><form method="post"><input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>"><input type="hidden" name="produto_id" value="<?= (int) $p['id'] ?>"><button class="btn--texto btn--texto--perigo">Remover dos favoritos</button></form></article>
<?php endforeach; ?></div><?php endif; ?></main><?php require 'includes/footer.php'; ?>
