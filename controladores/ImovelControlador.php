<?php
// Controlador orientado a objetos para Imoveis

require_once __DIR__ . '/../repositorios/ImovelRepositorio.php';

class ImovelControlador
{
    private ImovelRepositorio $repositorio;

    public function __construct(ImovelRepositorio $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    public function processar(string $metodo, array $dados, ?int $id): void
    {
        if ($metodo === 'GET') {
            $imoveis = $this->repositorio->listarTodos();
            echo json_encode(array_map(fn(Imovel $i) => $i->toArray(), $imoveis));
            return;
        }

        if ($metodo === 'POST') {
            $imovel = new Imovel(
                null,
                $dados['endereco'],
                $dados['finalidade'],
                (float)$dados['valor_aluguel']
            );
            $this->repositorio->salvar($imovel);
            echo json_encode(['mensagem' => 'Imóvel cadastrado com sucesso!']);
            return;
        }

        if ($metodo === 'PUT' && $id) {
            $imovel = new Imovel(
                $id,
                $dados['endereco'],
                $dados['finalidade'],
                (float)$dados['valor_aluguel']
            );
            $this->repositorio->atualizar($imovel);
            echo json_encode(['mensagem' => 'Imóvel atualizado com sucesso!']);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            $this->repositorio->excluir($id);
            echo json_encode(['mensagem' => 'Imóvel removido!']);
        }
    }
}
