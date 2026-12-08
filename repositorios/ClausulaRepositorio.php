<?php
// Repositório responsável pela persistência da classe Clausula

require_once __DIR__ . '/../modelos/Clausula.php';

class ClausulaRepositorio
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return Clausula[]
     */
    public function listarTodos(): array
    {
        $linhas = $this->pdo->query("SELECT * FROM clausula ORDER BY tipo, id")->fetchAll();
        return array_map(fn(array $linha) => $this->instanciarClausula($linha), $linhas);
    }

    /**
     * @return Clausula[]
     */
    public function listarPorContrato(int $contratoId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT cl.*
             FROM clausula cl
             JOIN contrato_clausula cc ON cc.clausula_id = cl.id
             WHERE cc.contrato_id = ?
             ORDER BY cl.tipo, cl.id"
        );
        $stmt->execute([$contratoId]);
        $linhas = $stmt->fetchAll();

        return array_map(fn(array $linha) => $this->instanciarClausula($linha), $linhas);
    }

    public function salvar(Clausula $clausula): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO clausula (titulo, texto, tipo) VALUES (?, ?, ?)");
        $stmt->execute([
            $clausula->getTitulo(),
            $clausula->getTexto(),
            $clausula->getTipo(),
        ]);

        $clausula->setId((int)$this->pdo->lastInsertId());
    }

    public function atualizar(Clausula $clausula): void
    {
        $stmt = $this->pdo->prepare("UPDATE clausula SET titulo = ?, texto = ?, tipo = ? WHERE id = ?");
        $stmt->execute([
            $clausula->getTitulo(),
            $clausula->getTexto(),
            $clausula->getTipo(),
            $clausula->getId(),
        ]);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM clausula WHERE id = ?");
        $stmt->execute([$id]);
    }

    private function instanciarClausula(array $linha): Clausula
    {
        return new Clausula(
            (int)$linha['id'],
            $linha['titulo'],
            $linha['texto'],
            $linha['tipo']
        );
    }
}
