<?php
require_once __DIR__ . '/../config/app.php';
exigirAdministrador();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    if (isset($_POST['excluir'])) {
        update($pdo, 'produtos', ['ativo' => 0], 'id = ?', [(int) $_POST['id']]);
    } else {
        $precoTexto = str_replace(',', '.', trim((string) ($_POST['preco'] ?? '')));
        $preco = filter_var($precoTexto, FILTER_VALIDATE_FLOAT);
        $estoque = filter_var($_POST['estoque'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $artistaValido = read($pdo, 'artistas', 'id = ?', [(int) ($_POST['artista_id'] ?? 0)]);
        $categoria = strtolower(trim((string) ($_POST['categoria'] ?? '')));
        $tamanhoInformado = trim((string) ($_POST['tamanho'] ?? ''));
        $categoriasPermitidas = ['camiseta','moletom','caneca','poster','acessorio','ecobag'];
        $tamanhosInformados = $tamanhoInformado === '' ? [] : array_map('trim', explode(',', strtoupper($tamanhoInformado)));
        $tamanhosValidos = !in_array($categoria, ['camiseta','moletom'], true) || (!array_diff($tamanhosInformados, ['P','M','G','GG']) && $tamanhosInformados);
        if (trim((string) ($_POST['nome'] ?? '')) === '' || mb_strlen(trim((string) $_POST['nome'])) > 150 || trim((string) ($_POST['descricao'] ?? '')) === '' || mb_strlen((string) $_POST['descricao']) > 5000 || $preco === false || $preco <= 0 || $estoque === false || !$artistaValido || !in_array($categoria, $categoriasPermitidas, true) || !$tamanhosValidos || mb_strlen($tamanhoInformado) > 50) {
            mensagemFlash('erro', 'Confira nome, descrição, preço, artista, categoria e estoque.');
            redirecionar('produtos.php');
        }
        $imagemCaminho = trim($_POST['imagem'] ?? '');

        if (isset($_FILES['arquivo_imagem']) && $_FILES['arquivo_imagem']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['arquivo_imagem']['tmp_name'];
            $name = basename($_FILES['arquivo_imagem']['name']);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
            $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (in_array($ext, $extensoesPermitidas, true) && in_array($mime, $mimesPermitidos, true) && $_FILES['arquivo_imagem']['size'] <= 5 * 1024 * 1024) {
                $nomeFormatado = 'prod_' . time() . '_' . preg_replace('/[^a-z0-9]/i', '_', pathinfo($name, PATHINFO_FILENAME)) . '.' . $ext;
                $destino = __DIR__ . '/../assets/img/produtos/' . $nomeFormatado;
                if (move_uploaded_file($tmpName, $destino)) {
                    $imagemCaminho = 'assets/img/produtos/' . $nomeFormatado;
                }
            }
        }

        $dados = [
            'nome' => trim($_POST['nome']),
            'descricao' => trim($_POST['descricao']),
            'preco' => $preco,
            'artista_id' => (int) $_POST['artista_id'],
            'categoria' => $categoria,
            'estoque' => $estoque,
            'imagem' => $imagemCaminho,
            'cor' => trim($_POST['cor']),
            'tamanho' => $tamanhoInformado,
            'destaque' => (int) isset($_POST['destaque']),
            'ativo' => (int) isset($_POST['ativo']),
        ];
        if ((int) $_POST['id']) {
            update($pdo, 'produtos', $dados, 'id = ?', [(int) $_POST['id']]);
        } else {
            create($pdo, 'produtos', $dados);
        }
    }
    redirecionar('produtos.php');
}

$tituloPaginaAdmin = 'Gestão de produtos';
require __DIR__ . '/../includes/cabecalho-admin.php';

$ed = isset($_GET['editar']) ? read($pdo, 'produtos', 'id = ?', [(int) $_GET['editar']]) : null;
$arts = readAll($pdo, 'artistas', '1 ORDER BY nome');
$prods = readAll($pdo, 'produtos', '1 ORDER BY id DESC');
$artistasPorId = indexarPorId($arts);
?>
<h1>Produtos</h1>
<form method="post" enctype="multipart/form-data" class="form-admin">
    <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= $ed['id'] ?? 0 ?>">
    <input required name="nome" placeholder="Nome" value="<?= escapar($ed['nome'] ?? '') ?>">
    <textarea required name="descricao" placeholder="Descrição"><?= escapar($ed['descricao'] ?? '') ?></textarea>
    <input required step="0.01" type="number" name="preco" placeholder="Preço" value="<?= $ed['preco'] ?? '' ?>">
    <select name="artista_id">
        <?php foreach ($arts as $a): ?>
            <option value="<?= $a['id'] ?>" <?= ($ed['artista_id'] ?? 0) == $a['id'] ? 'selected' : '' ?>><?= escapar($a['nome']) ?></option>
        <?php endforeach; ?>
    </select>
    <input required name="categoria" placeholder="Categoria" value="<?= escapar($ed['categoria'] ?? '') ?>">
    <input required type="number" name="estoque" placeholder="Estoque" value="<?= $ed['estoque'] ?? 0 ?>">
    <label style="grid-column: 1 / -1; display: flex; flex-direction: column; gap: 4px; font-size: 0.85rem;">
        <span>Upload de Imagem (selecione do computador):</span>
        <input type="file" name="arquivo_imagem" accept="image/*">
    </label>
    <input name="imagem" placeholder="OU digite a URL / caminho da imagem" value="<?= escapar($ed['imagem'] ?? '') ?>">
    <input name="cor" placeholder="Cor" value="<?= escapar($ed['cor'] ?? '') ?>">
    <input name="tamanho" placeholder="Tamanho" value="<?= escapar($ed['tamanho'] ?? '') ?>">
    <label><input type="checkbox" name="destaque" <?= !empty($ed['destaque']) ? 'checked' : '' ?>> Destaque</label>
    <label><input type="checkbox" name="ativo" value="1" <?= !isset($ed['ativo']) || $ed['ativo'] ? 'checked' : '' ?>> Produto ativo</label>
    <button>Salvar produto</button>
</form>
<table>
    <tr><th>Produto</th><th>Artista</th><th>Preço</th><th>Imagem</th><th>Estado</th><th></th></tr>
    <?php foreach ($prods as $p): ?>
        <tr>
            <td><?= escapar($p['nome']) ?></td>
            <td><?= escapar($artistasPorId[$p['artista_id']]['nome'] ?? '') ?></td>
            <td><?= valorMoeda((float) $p['preco']) ?></td>
            <td><?= !empty($p['imagem']) ? '✓ Imagem' : 'Sem foto' ?></td><td><?= $p['ativo'] ? 'Ativo' : 'Desativado' ?></td>
            <td>
                <a href="?editar=<?= $p['id'] ?>">Editar</a>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= escapar(tokenCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button name="excluir" onclick="return confirm('Deseja desativar este produto?')">Desativar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require __DIR__ . '/../includes/rodape-admin.php'; ?>
