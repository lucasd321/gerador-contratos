<?php
// Repositório responsável pela persistência de Locador e Locatario

require_once __DIR__ . '/../modelos/Locador.php';
require_once __DIR__ . '/../modelos/Locatario.php';

class PessoaRepositorio
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return Pessoa[]
     */
    public function listarTodos(): array
    {
        $linhas = $this->pdo->query("SELECT * FROM pessoa ORDER BY id DESC")->fetchAll();
        return array_map(fn(array $linha) => $this->instanciarPessoa($linha), $linhas);
    }

    public function buscarPorId(int $id): ?Pessoa
    {
        $stmt = $this->pdo->prepare("SELECT * FROM pessoa WHERE id = ?");
        $stmt->execute([$id]);
        $linha = $stmt->fetch();

        return $linha ? $this->instanciarPessoa($linha) : null;
    }

    public function salvar(Pessoa $pessoa): void
    {
        $fichaAprovada = ($pessoa instanceof Locatario) ? ($pessoa->isFichaAprovada() ? 1 : 0) : 1;

        $stmt = $this->pdo->prepare(
            "INSERT INTO pessoa (nome, documento, papel, ficha_aprovada) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $pessoa->getNome(),
            $pessoa->getDocumento(),
            $pessoa->getPapel(),
            $fichaAprovada,
        ]);

        $pessoa->setId((int)$this->pdo->lastInsertId());
    }

    public function atualizar(Pessoa $pessoa): void
    {
        $fichaAprovada = ($pessoa instanceof Locatario) ? ($pessoa->isFichaAprovada() ? 1 : 0) : 1;

        $stmt = $this->pdo->prepare(
            "UPDATE pessoa SET nome = ?, documento = ?, papel = ?, ficha_aprovada = ? WHERE id = ?"
        );
        $stmt->execute([
            $pessoa->getNome(),
            $pessoa->getDocumento(),
            $pessoa->getPapel(),
            $fichaAprovada,
            $pessoa->getId(),
        ]);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM pessoa WHERE id = ?");
        $stmt->execute([$id]);
    }

    private function instanciarPessoa(array $linha): Pessoa
    {
        if ($linha['papel'] === 'LOCATARIO') {
            return new Locatario(
                (int)$linha['id'],
                $linha['nome'],
                $linha['documento'],
                (int)$linha['ficha_aprovada'] === 1
            );
        }

        return new Locador(
            (int)$linha['id'],
            $linha['nome'],
            $linha['documento']
        );
    }
}
