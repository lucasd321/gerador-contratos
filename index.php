<?php

//vê se veio ?entidade= na url, se sim, redireciona para API
if (isset($_GET['entidade'])) {
    require __DIR__ . '/php/api.php';
    exit;
}

//conexão com banco de dados
require_once __DIR__ . '/banco/Conexao.php';

try {
    Conexao::obterConexao();
} catch (PDOException $e) {
    die(
        '<h2>Erro ao conectar ao MySQL</h2>'
        . '<p>Verifique se o MySQL do XAMPP está ligado.<br>Detalhes: '
        . htmlspecialchars($e->getMessage())
        . '</p>'
    );
}

//mostra a tela principal
readfile(__DIR__ . '/telas/principal.html');
