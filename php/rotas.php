<?php
// Recebe as requisições do front-end e direciona para o arquivo da entidade certa

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../banco/conexao.php';
require_once __DIR__ . '/pessoas.php';
require_once __DIR__ . '/imoveis.php';
require_once __DIR__ . '/clausulas.php';
require_once __DIR__ . '/contratos.php';

try {
    $pdo = obterConexao();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro na conexão com o MySQL: ' . $e->getMessage()]);
    exit;
}

$entidade = $_GET['entidade'] ?? '';
$metodo   = $_SERVER['REQUEST_METHOD'];
$dados    = json_decode(file_get_contents('php://input'), true) ?? [];
$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;

try {
    switch ($entidade) {
        case 'pessoas':
            gerenciarPessoas($pdo, $metodo, $dados, $id);
            break;

        case 'imoveis':
            gerenciarImoveis($pdo, $metodo, $dados, $id);
            break;

        case 'clausulas':
            gerenciarClausulas($pdo, $metodo, $dados, $id);
            break;

        case 'contratos':
            gerenciarContratos($pdo, $metodo, $dados, $id);
            break;

        default:
            http_response_code(404);
            echo json_encode(['erro' => 'Entidade inválida.']);
    }
} catch (PDOException $e) {
    http_response_code(400);
    echo json_encode(['erro' => 'Operação bloqueada (verifique vínculos existentes): ' . $e->getMessage()]);
}
