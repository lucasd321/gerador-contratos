<?php
// Repositório responsável pela persistência da classe Imovel

require_once __DIR__ . '/../modelos/Imovel.php';

class ImovelRepositorio
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return Imovel[]
     */
    public function listarTodos(): array
    {
        $linhas = $this->pdo->query("SELECT * FROM imovel ORDER BY id DESC")->fetchAll();
        return array_map(fn(array $linha) => $this->instanciarImovel($linha), $linhas);
    }

    public function buscarPorId(int $id): ?Imovel
    {
        $stmt = $this->pdo->prepare("SELECT * FROM imovel WHERE id = ?");
        $stmt->execute([$id]);
        $linha = $stmt->fetch();

        return $linha ? $this->instanciarImovel($linha) : null;
    }

    public function salvar(Imovel $imovel): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO imovel (endereco, finalidade, valor_aluguel) VALUES (?, ?, ?)"
        );
        $stmt->execute([
            $imovel->getEndereco(),
            $imovel->getFinalidade(),
            $imovel->getValorAluguel(),
        ]);

        $imovel->setId((int)$this->pdo->lastInsertId());
    }

    public function atualizar(Imovel $imovel): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE imovel SET endereco = ?, finalidade = ?, valor_aluguel = ? WHERE id = ?"
        );
        $stmt->execute([
            $imovel->getEndereco(),
            $imovel->getFinalidade(),
            $imovel->getValorAluguel(),
            $imovel->getId(),
        ]);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM imovel WHERE id = ?");
        $stmt->execute([$id]);
    }

    private function instanciarImovel(array $linha): Imovel
    {
        return new Imovel(
            (int)$linha['id'],
            $linha['endereco'],
            $linha['finalidade'],
            (float)$linha['valor_aluguel']
        );
    }
}
