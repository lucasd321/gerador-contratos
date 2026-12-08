<?php
//recebe pedidos do js
//instancia e aplica regras nas classes.

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../banco/Conexao.php';
require_once __DIR__ . '/../modelos/Contrato.php'; // Já carrega Pessoa, Locador, Locatario, Imovel e Clausula

// 1. Conecta ao banco de dados
try {
    $pdo = Conexao::obterConexao();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro na conexão com o MySQL: ' . $e->getMessage()]);
    exit;
}

// 2. Lê os dados enviados pelo navegador
$entidade = $_GET['entidade'] ?? '';
$acao = $_GET['acao'] ?? null; // Ações especiais do contrato: revisar, gerarPDF, assinar
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$metodo = $_SERVER['REQUEST_METHOD'];
$dados = json_decode(file_get_contents('php://input'), true) ?? [];

//converter linhas do mysql em objetos

//linha da tabela pessoa em um objeto Locador ou Locatario
function instanciarPessoa(array $linha): Pessoa
{
    $id = isset($linha['id']) ? (int)$linha['id'] : null;

    if (($linha['papel'] ?? '') === 'LOCATARIO') {
        return new Locatario($id, $linha['nome'], $linha['documento'], (int)($linha['ficha_aprovada'] ?? 0) === 1);
    }
    return new Locador($id, $linha['nome'], $linha['documento']);
}

//buscar todas as cláusulas do banco já como objetos Clausula
function buscarTodasClausulas(PDO $pdo): array
{
    $linhas = $pdo->query("SELECT * FROM clausula ORDER BY tipo, id")->fetchAll(); //pega todas as linhas retornadas
    return array_map(fn($l) => new Clausula((int)$l['id'], $l['titulo'], $l['texto'], $l['tipo']), $linhas);
}

//buscar um contrato (ou todos, se $id for null) já montado com seus objetos associados
function buscarContratos(PDO $pdo, ?int $id = null): array
{
    $sql = "SELECT c.*,
                   loc.nome AS locador_nome, loc.documento AS locador_doc,
                   inq.nome AS locatario_nome, inq.documento AS locatario_doc, inq.ficha_aprovada,
                   i.endereco AS imovel_endereco, i.finalidade AS imovel_finalidade, i.valor_aluguel
            FROM contrato c
            JOIN pessoa loc ON c.locador_id = loc.id
            JOIN pessoa inq ON c.locatario_id = inq.id
            JOIN imovel i   ON c.imovel_id = i.id";

    if ($id !== null) {
        $stmt = $pdo->prepare($sql . " WHERE c.id = ?");
        $stmt->execute([$id]);
        $linhas = $stmt->fetchAll();
    } else {
        $linhas = $pdo->query($sql . " ORDER BY c.id DESC")->fetchAll();
    }

    $clausulasGerais = null;
    $lista = [];

    foreach ($linhas as $l) {
        $locador   = new Locador((int)$l['locador_id'], $l['locador_nome'], $l['locador_doc']);
        $locatario = new Locatario((int)$l['locatario_id'], $l['locatario_nome'], $l['locatario_doc'], (int)$l['ficha_aprovada'] === 1);
        $imovel    = new Imovel((int)$l['imovel_id'], $l['imovel_endereco'], $l['imovel_finalidade'], (float)$l['valor_aluguel']);

        //carrega as cláusulas salvas na tabela intermediária contrato_clausula
        $stCl = $pdo->prepare(
            "SELECT cl.* FROM clausula cl
             JOIN contrato_clausula cc ON cc.clausula_id = cl.id
             WHERE cc.contrato_id = ? ORDER BY cl.tipo, cl.id"
        );
        $stCl->execute([(int)$l['id']]);
        $clausulas = array_map(
            fn($c) => new Clausula((int)$c['id'], $c['titulo'], $c['texto'], $c['tipo']),
            $stCl->fetchAll()
        );

        $contrato = new Contrato(
            (int)$l['id'], $locador, $locatario, $imovel,
            $l['status'], $l['modalidade_assinatura'], $l['clausulas_adaptadas'] ?? '', $clausulas
        );

        //se for um contrato antigo sem vínculos na tabela contrato_clausula, aplica as cláusulas compatíveis
        if (empty($clausulas)) {
            $clausulasGerais ??= buscarTodasClausulas($pdo);
            $statusSalvo = $contrato->getStatus();
            $contrato->aplicarClausulas($clausulasGerais);
            $contrato->setStatus($statusSalvo);
        }

        $lista[] = $contrato;
    }

    return $lista;
}

// atualiza os vínculos na tabela contrato_clausula sempre que um contrato é salvo
function sincronizarClausulas(PDO $pdo, Contrato $contrato): void
{
    $pdo->prepare("DELETE FROM contrato_clausula WHERE contrato_id = ?")->execute([$contrato->getId()]);

    $st = $pdo->prepare("INSERT IGNORE INTO contrato_clausula (contrato_id, clausula_id) VALUES (?, ?)");
    foreach ($contrato->getClausulas() as $clausula) {
        $st->execute([$contrato->getId(), $clausula->getId()]);
    }
}

//roteamento das entidades (pessoas, imoveis, clausulas e contratos)
try {
    switch ($entidade) {
        // Pessoas (Locador e Locatario)
        case 'pessoas':
            if ($metodo === 'GET') {
                $linhas = $pdo->query("SELECT * FROM pessoa ORDER BY id DESC")->fetchAll();
                echo json_encode(array_map(fn($l) => instanciarPessoa($l)->toArray(), $linhas));
            } elseif ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
                $pessoa = instanciarPessoa($dados + ['id' => $id]);
                $ficha  = ($pessoa instanceof Locatario) ? ($pessoa->isFichaAprovada() ? 1 : 0) : 1;

                if ($metodo === 'POST') {
                    $st = $pdo->prepare("INSERT INTO pessoa (nome, documento, papel, ficha_aprovada) VALUES (?, ?, ?, ?)");
                    $st->execute([$pessoa->getNome(), $pessoa->getDocumento(), $pessoa->getPapel(), $ficha]);
                    echo json_encode(['mensagem' => 'Pessoa cadastrada com sucesso!']);
                } else {
                    $st = $pdo->prepare("UPDATE pessoa SET nome = ?, documento = ?, papel = ?, ficha_aprovada = ? WHERE id = ?");
                    $st->execute([$pessoa->getNome(), $pessoa->getDocumento(), $pessoa->getPapel(), $ficha, $id]);
                    echo json_encode(['mensagem' => 'Pessoa atualizada com sucesso!']);
                }
            } elseif ($metodo === 'DELETE' && $id) {
                $pdo->prepare("DELETE FROM pessoa WHERE id = ?")->execute([$id]);
                echo json_encode(['mensagem' => 'Pessoa removida!']);
            }
            break;

        //imoveis
        case 'imoveis':
            if ($metodo === 'GET') {
                //select
                $linhas = $pdo->query("SELECT * FROM imovel ORDER BY id DESC")->fetchAll();
                $objetos = array_map(fn($l) => new Imovel((int)$l['id'], $l['endereco'], $l['finalidade'], (float)$l['valor_aluguel']), $linhas);
                echo json_encode(array_map(fn(Imovel $i) => $i->toArray(), $objetos));
            } elseif ($metodo === 'POST' || ($metodo === 'PUT' && $id)) { //instanciar
                $imovel = new Imovel($id, $dados['endereco'], $dados['finalidade'], (float)$dados['valor_aluguel']);

                if ($metodo === 'POST') { //insert
                    $st = $pdo->prepare("INSERT INTO imovel (endereco, finalidade, valor_aluguel) VALUES (?, ?, ?)");
                    $st->execute([$imovel->getEndereco(), $imovel->getFinalidade(), $imovel->getValorAluguel()]);
                    echo json_encode(['mensagem' => 'Imóvel cadastrado com sucesso!']);
                } else { //update
                    $st = $pdo->prepare("UPDATE imovel SET endereco = ?, finalidade = ?, valor_aluguel = ? WHERE id = ?");
                    $st->execute([$imovel->getEndereco(), $imovel->getFinalidade(), $imovel->getValorAluguel(), $id]);
                    echo json_encode(['mensagem' => 'Imóvel atualizado com sucesso!']);
                }
            } elseif ($metodo === 'DELETE' && $id) {//delete
                $pdo->prepare("DELETE FROM imovel WHERE id = ?")->execute([$id]);
                echo json_encode(['mensagem' => 'Imóvel removido!']);
            }
            break;

        //clausulas
        case 'clausulas':
            if ($metodo === 'GET') { //select
                echo json_encode(array_map(fn(Clausula $c) => $c->toArray(), buscarTodasClausulas($pdo)));
            } elseif ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
                $clausula = new Clausula($id, $dados['titulo'], $dados['texto'], $dados['tipo']);

                if ($metodo === 'POST') { //insert
                    $st = $pdo->prepare("INSERT INTO clausula (titulo, texto, tipo) VALUES (?, ?, ?)");
                    $st->execute([$clausula->getTitulo(), $clausula->getTexto(), $clausula->getTipo()]);
                    echo json_encode(['mensagem' => 'Cláusula cadastrada com sucesso!']);
                } else {
                    $st = $pdo->prepare("UPDATE clausula SET titulo = ?, texto = ?, tipo = ? WHERE id = ?");
                    $st->execute([$clausula->getTitulo(), $clausula->getTexto(), $clausula->getTipo(), $id]);
                    echo json_encode(['mensagem' => 'Cláusula atualizada!']);
                }
            } elseif ($metodo === 'DELETE' && $id) {
                $pdo->prepare("DELETE FROM clausula WHERE id = ?")->execute([$id]);
                echo json_encode(['mensagem' => 'Cláusula removida!']);
            }
            break;

        //contratos 
        case 'contratos':
            if ($metodo === 'GET') {
                echo json_encode(array_map(fn(Contrato $c) => $c->toArray(), buscarContratos($pdo)));
            } elseif ($metodo === 'PUT' && $id && $acao) {
                // Executa as ações específicas da classe Contrato: revisarContrato, gerarPDF e assinar
                $encontrados = buscarContratos($pdo, $id);
                if (empty($encontrados)) {
                    http_response_code(404);
                    echo json_encode(['erro' => 'Contrato não encontrado.']);
                    break;
                }

                $contrato = $encontrados[0];
                if (!$contrato->verificarCadastro()) {
                    http_response_code(400);
                    echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
                    break;
                }

                $msg = 'Contrato atualizado!';
                if ($acao === 'revisar') {
                    $contrato->aplicarClausulas(buscarTodasClausulas($pdo));
                    $contrato->revisarContrato();
                } elseif ($acao === 'gerarPDF') {
                    $contrato->gerarPDF();
                    $msg = 'Status atualizado para PDF gerado!';
                } elseif ($acao === 'assinar') {
                    $contrato->assinar($dados['modalidade_assinatura'] ?? null);
                    $msg = 'Contrato encaminhado ao Serviço de Assinatura Eletrônica! Status atualizado.';
                } else {
                    http_response_code(400);
                    echo json_encode(['erro' => 'Ação inválida.']);
                    break;
                }

                $st = $pdo->prepare("UPDATE contrato SET status = ?, modalidade_assinatura = ? WHERE id = ?");
                $st->execute([$contrato->getStatus(), $contrato->getModalidadeAssinatura(), $id]);
                sincronizarClausulas($pdo, $contrato);

                echo json_encode(['mensagem' => $msg, 'contrato' => $contrato->toArray()]);
            } elseif ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
                // Busca os objetos Locador, Locatario e Imovel selecionados no formulário
                $stP = $pdo->prepare("SELECT * FROM pessoa WHERE id = ?");
                $stP->execute([(int)($dados['locador_id'] ?? 0)]);
                $rowLoc = $stP->fetch();

                $stP->execute([(int)($dados['locatario_id'] ?? 0)]);
                $rowInq = $stP->fetch();

                $stI = $pdo->prepare("SELECT * FROM imovel WHERE id = ?");
                $stI->execute([(int)($dados['imovel_id'] ?? 0)]);
                $rowImv = $stI->fetch();

                $locador   = $rowLoc ? instanciarPessoa($rowLoc) : null;
                $locatario = $rowInq ? instanciarPessoa($rowInq) : null;
                $imovel    = $rowImv ? new Imovel((int)$rowImv['id'], $rowImv['endereco'], $rowImv['finalidade'], (float)$rowImv['valor_aluguel']) : null;

                if (!$locador instanceof Locador || !$locatario instanceof Locatario || !$imovel instanceof Imovel) {
                    http_response_code(400);
                    echo json_encode(['erro' => 'Locador, locatário ou imóvel inválido!']);
                    break;
                }

                $statusForm = $dados['status'] ?? 'Rascunho';
                $contrato = new Contrato(
                    $id, $locador, $locatario, $imovel,
                    $statusForm, $dados['modalidade_assinatura'] ?? 'Eletrônica', $dados['clausulas_adaptadas'] ?? ''
                );

                // Valida o locatário e aplica as cláusulas usando os métodos da classe Contrato
                if (!$contrato->verificarCadastro()) {
                    http_response_code(400);
                    echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
                    break;
                }
                $contrato->aplicarClausulas(buscarTodasClausulas($pdo));

                if ($metodo === 'POST') {
                    $st = $pdo->prepare(
                        "INSERT INTO contrato (locador_id, locatario_id, imovel_id, status, modalidade_assinatura, clausulas_adaptadas)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    $st->execute([
                        $locador->getId(), $locatario->getId(), $imovel->getId(),
                        $contrato->getStatus(), $contrato->getModalidadeAssinatura(), $contrato->getClausulasAdaptadas()
                    ]);
                    $contrato->setId((int)$pdo->lastInsertId());
                    sincronizarClausulas($pdo, $contrato);
                    echo json_encode(['mensagem' => 'Contrato gerado e salvo com sucesso!']);
                } else {
                    $contrato->setStatus($statusForm); // Na edição, mantém o status escolhido manualmente
                    $st = $pdo->prepare(
                        "UPDATE contrato SET locador_id = ?, locatario_id = ?, imovel_id = ?, status = ?, modalidade_assinatura = ?, clausulas_adaptadas = ?
                         WHERE id = ?"
                    );
                    $st->execute([
                        $locador->getId(), $locatario->getId(), $imovel->getId(),
                        $contrato->getStatus(), $contrato->getModalidadeAssinatura(), $contrato->getClausulasAdaptadas(), $id
                    ]);
                    sincronizarClausulas($pdo, $contrato);
                    echo json_encode(['mensagem' => 'Contrato atualizado com sucesso!']);
                }
            } elseif ($metodo === 'DELETE' && $id) {
                $pdo->prepare("DELETE FROM contrato WHERE id = ?")->execute([$id]);
                echo json_encode(['mensagem' => 'Contrato excluído!']);
            }
            break;

        default:
            http_response_code(404);
            echo json_encode(['erro' => 'Entidade inválida.']);
    }
} catch (PDOException $e) {
    // tipo se tentar excluir pessoa/imovel vinculado a um contrato
    http_response_code(400);
    echo json_encode(['erro' => 'Operação bloqueada (verifique vínculos existentes): ' . $e->getMessage()]);
}
