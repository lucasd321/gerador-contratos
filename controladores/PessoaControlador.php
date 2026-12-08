<?php
// Controlador orientado a objetos para Pessoas (Locador e Locatario)

require_once __DIR__ . '/../repositorios/PessoaRepositorio.php';

class PessoaControlador
{
    private PessoaRepositorio $repositorio;

    public function __construct(PessoaRepositorio $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    public function processar(string $metodo, array $dados, ?int $id): void
    {
        if ($metodo === 'GET') {
            $pessoas = $this->repositorio->listarTodos();
            echo json_encode(array_map(fn(Pessoa $p) => $p->toArray(), $pessoas));
            return;
        }

        if ($metodo === 'POST') {
            $pessoa = $this->montarObjeto(null, $dados);
            $this->repositorio->salvar($pessoa);
            echo json_encode(['mensagem' => 'Pessoa cadastrada com sucesso!']);
            return;
        }

        if ($metodo === 'PUT' && $id) {
            $pessoa = $this->montarObjeto($id, $dados);
            $this->repositorio->atualizar($pessoa);
            echo json_encode(['mensagem' => 'Pessoa atualizada com sucesso!']);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            $this->repositorio->excluir($id);
            echo json_encode(['mensagem' => 'Pessoa removida!']);
        }
    }

    private function montarObjeto(?int $id, array $dados): Pessoa
    {
        if (($dados['papel'] ?? '') === 'LOCATARIO') {
            return new Locatario(
                $id,
                $dados['nome'],
                $dados['documento'],
                (int)($dados['ficha_aprovada'] ?? 0) === 1
            );
        }

        return new Locador(
            $id,
            $dados['nome'],
            $dados['documento']
        );
    }
}
