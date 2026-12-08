<?php
// Controlador orientado a objetos para Clausulas

require_once __DIR__ . '/../repositorios/ClausulaRepositorio.php';

class ClausulaControlador
{
    private ClausulaRepositorio $repositorio;

    public function __construct(ClausulaRepositorio $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    public function processar(string $metodo, array $dados, ?int $id): void
    {
        if ($metodo === 'GET') {
            $clausulas = $this->repositorio->listarTodos();
            echo json_encode(array_map(fn(Clausula $c) => $c->toArray(), $clausulas));
            return;
        }

        if ($metodo === 'POST') {
            $clausula = new Clausula(
                null,
                $dados['titulo'],
                $dados['texto'],
                $dados['tipo']
            );
            $this->repositorio->salvar($clausula);
            echo json_encode(['mensagem' => 'Cláusula cadastrada com sucesso!']);
            return;
        }

        if ($metodo === 'PUT' && $id) {
            $clausula = new Clausula(
                $id,
                $dados['titulo'],
                $dados['texto'],
                $dados['tipo']
            );
            $this->repositorio->atualizar($clausula);
            echo json_encode(['mensagem' => 'Cláusula atualizada!']);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            $this->repositorio->excluir($id);
            echo json_encode(['mensagem' => 'Cláusula removida!']);
        }
    }
}
