<?php
// Repositório responsável pela persistência de Contrato e da agregação contrato_clausula

require_once __DIR__ . '/../modelos/Contrato.php';
require_once __DIR__ . '/ClausulaRepositorio.php';

class ContratoRepositorio
{
    private PDO $pdo;
    private ClausulaRepositorio $clausulaRepositorio;

    public function __construct(PDO $pdo, ClausulaRepositorio $clausulaRepositorio)
    {
        $this->pdo = $pdo;
        $this->clausulaRepositorio = $clausulaRepositorio;
    }

    /**
     * @return Contrato[]
     */
    public function listarTodos(): array
    {
        $sql = "SELECT c.*,
                       loc.nome AS locador_nome, loc.documento AS locador_doc,
                       inq.nome AS locatario_nome, inq.documento AS locatario_doc, inq.ficha_aprovada,
                       i.endereco AS imovel_endereco, i.finalidade AS imovel_finalidade, i.valor_aluguel
                FROM contrato c
                JOIN pessoa loc ON c.locador_id = loc.id
                JOIN pessoa inq ON c.locatario_id = inq.id
                JOIN imovel i ON c.imovel_id = i.id
                ORDER BY c.id DESC";

        $linhas = $this->pdo->query($sql)->fetchAll();
        return array_map(fn(array $linha) => $this->instanciarContrato($linha), $linhas);
    }

    public function buscarPorId(int $id): ?Contrato
    {
        $sql = "SELECT c.*,
                       loc.nome AS locador_nome, loc.documento AS locador_doc,
                       inq.nome AS locatario_nome, inq.documento AS locatario_doc, inq.ficha_aprovada,
                       i.endereco AS imovel_endereco, i.finalidade AS imovel_finalidade, i.valor_aluguel
                FROM contrato c
                JOIN pessoa loc ON c.locador_id = loc.id
                JOIN pessoa inq ON c.locatario_id = inq.id
                JOIN imovel i ON c.imovel_id = i.id
                WHERE c.id = ?";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $linha = $stmt->fetch();

        return $linha ? $this->instanciarContrato($linha) : null;
    }

    public function salvar(Contrato $contrato): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO contrato (locador_id, locatario_id, imovel_id, status, modalidade_assinatura, clausulas_adaptadas)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $contrato->getLocador()->getId(),
            $contrato->getLocatario()->getId(),
            $contrato->getImovel()->getId(),
            $contrato->getStatus(),
            $contrato->getModalidadeAssinatura(),
            $contrato->getClausulasAdaptadas(),
        ]);

        $contrato->setId((int)$this->pdo->lastInsertId());
        $this->sincronizarClausulas($contrato);
    }

    public function atualizar(Contrato $contrato): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE contrato
             SET locador_id = ?, locatario_id = ?, imovel_id = ?, status = ?, modalidade_assinatura = ?, clausulas_adaptadas = ?
             WHERE id = ?"
        );
        $stmt->execute([
            $contrato->getLocador()->getId(),
            $contrato->getLocatario()->getId(),
            $contrato->getImovel()->getId(),
            $contrato->getStatus(),
            $contrato->getModalidadeAssinatura(),
            $contrato->getClausulasAdaptadas(),
            $contrato->getId(),
        ]);

        $this->sincronizarClausulas($contrato);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM contrato WHERE id = ?");
        $stmt->execute([$id]);
    }

    private function sincronizarClausulas(Contrato $contrato): void
    {
        $contratoId = $contrato->getId();
        if ($contratoId === null) {
            return;
        }

        $limpar = $this->pdo->prepare("DELETE FROM contrato_clausula WHERE contrato_id = ?");
        $limpar->execute([$contratoId]);

        $inserir = $this->pdo->prepare(
            "INSERT IGNORE INTO contrato_clausula (contrato_id, clausula_id) VALUES (?, ?)"
        );
        foreach ($contrato->getClausulas() as $clausula) {
            if ($clausula->getId() !== null) {
                $inserir->execute([$contratoId, $clausula->getId()]);
            }
        }
    }

    private function instanciarContrato(array $linha): Contrato
    {
        $locador = new Locador(
            (int)$linha['locador_id'],
            $linha['locador_nome'],
            $linha['locador_doc']
        );

        $locatario = new Locatario(
            (int)$linha['locatario_id'],
            $linha['locatario_nome'],
            $linha['locatario_doc'],
            (int)$linha['ficha_aprovada'] === 1
        );

        $imovel = new Imovel(
            (int)$linha['imovel_id'],
            $linha['imovel_endereco'],
            $linha['imovel_finalidade'],
            (float)$linha['valor_aluguel']
        );

        $clausulas = $this->clausulaRepositorio->listarPorContrato((int)$linha['id']);

        $contrato = new Contrato(
            (int)$linha['id'],
            $locador,
            $locatario,
            $imovel,
            $linha['status'],
            $linha['modalidade_assinatura'],
            $linha['clausulas_adaptadas'] ?? '',
            $clausulas
        );

        // Caso seja um contrato anterior à tabela contrato_clausula, aplica as cláusulas compatíveis preservando o status
        if (empty($clausulas)) {
            $statusAtual = $contrato->getStatus();
            $contrato->aplicarClausulas($this->clausulaRepositorio->listarTodos());
            $contrato->setStatus($statusAtual);
        }

        return $contrato;
    }
}
