<?php
// Roteador central que instancia os repositórios e controladores orientados a objetos

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../banco/Conexao.php';
require_once __DIR__ . '/../controladores/PessoaControlador.php';
require_once __DIR__ . '/../controladores/ImovelControlador.php';
require_once __DIR__ . '/../controladores/ClausulaControlador.php';
require_once __DIR__ . '/../controladores/ContratoControlador.php';

try {
    $pdo = Conexao::obterConexao();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro na conexão com o MySQL: ' . $e->getMessage()]);
    exit;
}

$entidade = $_GET['entidade'] ?? '';
$acao     = $_GET['acao'] ?? null;
$metodo   = $_SERVER['REQUEST_METHOD'];
$dados    = json_decode(file_get_contents('php://input'), true) ?? [];
$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;

$pessoaRepositorio   = new PessoaRepositorio($pdo);
$imovelRepositorio   = new ImovelRepositorio($pdo);
$clausulaRepositorio = new ClausulaRepositorio($pdo);
$contratoRepositorio = new ContratoRepositorio($pdo, $clausulaRepositorio);

try {
    switch ($entidade) {
        case 'pessoas':
            (new PessoaControlador($pessoaRepositorio))->processar($metodo, $dados, $id);
            break;

        case 'imoveis':
            (new ImovelControlador($imovelRepositorio))->processar($metodo, $dados, $id);
            break;

        case 'clausulas':
            (new ClausulaControlador($clausulaRepositorio))->processar($metodo, $dados, $id);
            break;

        case 'contratos':
            $controlador = new ContratoControlador(
                $contratoRepositorio,
                $pessoaRepositorio,
                $imovelRepositorio,
                $clausulaRepositorio
            );
            $controlador->processar($metodo, $dados, $id, $acao);
            break;

        default:
            http_response_code(404);
            echo json_encode(['erro' => 'Entidade inválida.']);
    }
} catch (PDOException $e) {
    http_response_code(400);
    echo json_encode(['erro' => 'Operação bloqueada (verifique vínculos existentes): ' . $e->getMessage()]);
}
