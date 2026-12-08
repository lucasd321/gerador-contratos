<?php
// Controlador orientado a objetos para Contratos e seus métodos de negócio

require_once __DIR__ . '/../repositorios/PessoaRepositorio.php';
require_once __DIR__ . '/../repositorios/ImovelRepositorio.php';
require_once __DIR__ . '/../repositorios/ClausulaRepositorio.php';
require_once __DIR__ . '/../repositorios/ContratoRepositorio.php';

class ContratoControlador
{
    private ContratoRepositorio $contratoRepositorio;
    private PessoaRepositorio $pessoaRepositorio;
    private ImovelRepositorio $imovelRepositorio;
    private ClausulaRepositorio $clausulaRepositorio;

    public function __construct(
        ContratoRepositorio $contratoRepositorio,
        PessoaRepositorio $pessoaRepositorio,
        ImovelRepositorio $imovelRepositorio,
        ClausulaRepositorio $clausulaRepositorio
    ) {
        $this->contratoRepositorio = $contratoRepositorio;
        $this->pessoaRepositorio = $pessoaRepositorio;
        $this->imovelRepositorio = $imovelRepositorio;
        $this->clausulaRepositorio = $clausulaRepositorio;
    }

    public function processar(string $metodo, array $dados, ?int $id, ?string $acao = null): void
    {
        if ($metodo === 'GET') {
            $contratos = $this->contratoRepositorio->listarTodos();
            echo json_encode(array_map(fn(Contrato $c) => $c->toArray(), $contratos));
            return;
        }

        // Ações específicas executando os métodos do diagrama da classe Contrato
        if ($metodo === 'PUT' && $id && $acao) {
            $this->executarAcaoContrato($id, $acao, $dados);
            return;
        }

        if ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
            $locador = $this->pessoaRepositorio->buscarPorId((int)($dados['locador_id'] ?? 0));
            $locatario = $this->pessoaRepositorio->buscarPorId((int)($dados['locatario_id'] ?? 0));
            $imovel = $this->imovelRepositorio->buscarPorId((int)($dados['imovel_id'] ?? 0));

            if (!$locador instanceof Locador || !$locatario instanceof Locatario || !$imovel instanceof Imovel) {
                http_response_code(400);
                echo json_encode(['erro' => 'Locador, locatário ou imóvel inválido!']);
                return;
            }

            $statusInformado = $dados['status'] ?? 'Rascunho';
            $contrato = new Contrato(
                $id,
                $locador,
                $locatario,
                $imovel,
                $statusInformado,
                $dados['modalidade_assinatura'] ?? 'Eletrônica',
                $dados['clausulas_adaptadas'] ?? ''
            );

            // Método verificarCadastro() da classe Contrato
            if (!$contrato->verificarCadastro()) {
                http_response_code(400);
                echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
                return;
            }

            // Método aplicarClausulas() da classe Contrato
            $contrato->aplicarClausulas($this->clausulaRepositorio->listarTodos());

            if ($metodo === 'POST') {
                $this->contratoRepositorio->salvar($contrato);
                echo json_encode(['mensagem' => 'Contrato gerado e salvo com sucesso!']);
                return;
            }

            // Na edição manual, preserva o status escolhido no formulário
            $contrato->setStatus($statusInformado);
            $this->contratoRepositorio->atualizar($contrato);
            echo json_encode(['mensagem' => 'Contrato atualizado com sucesso!']);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            $this->contratoRepositorio->excluir($id);
            echo json_encode(['mensagem' => 'Contrato excluído!']);
        }
    }

    private function executarAcaoContrato(int $id, string $acao, array $dados): void
    {
        $contrato = $this->contratoRepositorio->buscarPorId($id);

        if (!$contrato instanceof Contrato) {
            http_response_code(404);
            echo json_encode(['erro' => 'Contrato não encontrado.']);
            return;
        }

        if (!$contrato->verificarCadastro()) {
            http_response_code(400);
            echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
            return;
        }

        switch ($acao) {
            case 'revisar':
                $contrato->aplicarClausulas($this->clausulaRepositorio->listarTodos());
                $contrato->revisarContrato();
                $this->contratoRepositorio->atualizar($contrato);
                echo json_encode(['contrato' => $contrato->toArray()]);
                break;

            case 'gerarPDF':
                $contrato->gerarPDF();
                $this->contratoRepositorio->atualizar($contrato);
                echo json_encode([
                    'mensagem' => 'Status atualizado para PDF gerado!',
                    'contrato' => $contrato->toArray(),
                ]);
                break;

            case 'assinar':
                $contrato->assinar($dados['modalidade_assinatura'] ?? null);
                $this->contratoRepositorio->atualizar($contrato);
                echo json_encode([
                    'mensagem' => 'Contrato encaminhado ao Serviço de Assinatura Eletrônica! Status atualizado.',
                    'contrato' => $contrato->toArray(),
                ]);
                break;

            default:
                http_response_code(400);
                echo json_encode(['erro' => 'Ação inválida para contrato.']);
        }
    }
}
