<?php
// Página principal do sistema de contratos

if (isset($_GET['entidade'])) {
    require __DIR__ . '/php/rotas.php';
    exit;
}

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
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerador de Contratos Automatizado</title>
    <link rel="stylesheet" href="estilos/geral.css">
    <link rel="stylesheet" href="estilos/contrato.css">
</head>
<body>
    <?php readfile(__DIR__ . '/telas/cabecalho.html'); ?>

    <main class="container no-print">
        <div id="alerta" class="alerta oculto"></div>

        <?php
            readfile(__DIR__ . '/telas/contratos.html');
            readfile(__DIR__ . '/telas/pessoas.html');
            readfile(__DIR__ . '/telas/imoveis.html');
            readfile(__DIR__ . '/telas/clausulas.html');
        ?>
    </main>

    <?php readfile(__DIR__ . '/telas/modal-contrato.html'); ?>

    <script src="js/requisicoes.js"></script>
    <script src="js/interface.js"></script>
    <script src="js/pessoas.js"></script>
    <script src="js/imoveis.js"></script>
    <script src="js/clausulas.js"></script>
    <script src="js/contratos.js"></script>
    <script src="js/inicio.js"></script>
</body>
</html>
