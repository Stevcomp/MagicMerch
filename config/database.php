<?php

function criarConexaoBancoDados(): PDO
{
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
