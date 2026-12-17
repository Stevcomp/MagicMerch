<?php

function criarConexaoBancoDados(): PDO
{
    $arquivoAmbiente = dirname(__DIR__) . '/.env';
    if (is_readable($arquivoAmbiente)) {
        foreach (file($arquivoAmbiente, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
            $linha = trim($linha);
            if ($linha === '' || str_starts_with($linha, '#') || !str_contains($linha, '=')) continue;
            [$chave, $valor] = array_map('trim', explode('=', $linha, 2));
            if (preg_match('/^MAGICMERCH_DB_(HOST|NAME|USER|PASSWORD)$/', $chave) && getenv($chave) === false) {
                $valor = trim($valor, "\"'");
                putenv($chave . '=' . $valor);
                $_ENV[$chave] = $valor;
            }
        }
    }
    $host = getenv('MAGICMERCH_DB_HOST') ?: 'localhost';
    $nome = getenv('MAGICMERCH_DB_NAME') ?: 'magicmerch_db';
    $usuario = getenv('MAGICMERCH_DB_USER') ?: 'root';
    $senha = getenv('MAGICMERCH_DB_PASSWORD') ?: '';
    $fonteDados = 'mysql:host=' . $host . ';dbname=' . $nome . ';charset=utf8mb4';

    return new PDO($fonteDados, $usuario, $senha, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
