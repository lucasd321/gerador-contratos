<?php
// Classe Contrato com associações (Locador, Locatario, Imovel), agregação (Clausula[]) e regras de negócio

require_once __DIR__ . '/Locador.php';
require_once __DIR__ . '/Locatario.php';
require_once __DIR__ . '/Imovel.php';
require_once __DIR__ . '/Clausula.php';

class Contrato
{
    private ?int $id;
    private string $status;
    private string $modalidadeAssinatura;
    private string $clausulasAdaptadas;
    private Locador $locador;
    private Locatario $locatario;
    private Imovel $imovel;

    /** @var Clausula[] */
    private array $clausulas = [];

    public function __construct(
        ?int $id,
        Locador $locador,
        Locatario $locatario,
        Imovel $imovel,
        string $status = 'Rascunho',
        string $modalidadeAssinatura = 'Eletrônica',
        string $clausulasAdaptadas = '',
        array $clausulas = []
    ) {
        $this->id = $id;
        $this->locador = $locador;
        $this->locatario = $locatario;
        $this->imovel = $imovel;
        $this->status = $status !== '' ? $status : 'Rascunho';
        $this->modalidadeAssinatura = $modalidadeAssinatura !== '' ? $modalidadeAssinatura : 'Eletrônica';
        $this->clausulasAdaptadas = $clausulasAdaptadas;
        $this->clausulas = $clausulas;
    }

    // Verifica se a ficha cadastral do locatário está aprovada
    public function verificarCadastro(): bool
    {
        return $this->locatario->isFichaAprovada();
    }

    /**
     * Filtra e agrega ao contrato as cláusulas Gerais e as compatíveis com a finalidade do imóvel.
     *
     * @param Clausula[] $clausulasDisponiveis
     */
    public function aplicarClausulas(array $clausulasDisponiveis = []): void
    {
        $finalidade = $this->imovel->getFinalidade();
        $this->clausulas = [];

        foreach ($clausulasDisponiveis as $clausula) {
            if ($clausula instanceof Clausula) {
                if ($clausula->getTipo() === 'Geral' || $clausula->getTipo() === $finalidade) {
                    $this->clausulas[] = $clausula;
                }
            }
        }

        if ($this->status === 'Rascunho') {
            $this->status = 'Cláusulas aplicadas';
        }
    }

    // Coloca o contrato em revisão quando ainda estiver nas etapas iniciais
    public function revisarContrato(): void
    {
        if (in_array($this->status, ['Rascunho', 'Cláusulas aplicadas'], true)) {
            $this->status = 'Em revisão';
        }
    }

    // Atualiza o status do contrato ao gerar o PDF / impressão
    public function gerarPDF(): void
    {
        $this->status = 'PDF gerado';
    }

    // Atualiza a modalidade e o status de assinatura do contrato
    public function assinar(?string $modalidade = null): void
    {
        if ($modalidade !== null && $modalidade !== '') {
            $this->modalidadeAssinatura = $modalidade;
        }

        if ($this->modalidadeAssinatura === 'Eletrônica') {
            $this->status = 'Aguardando assinatura eletrônica';
        } else {
            $this->status = 'Aguardando assinatura física';
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getModalidadeAssinatura(): string
    {
        return $this->modalidadeAssinatura;
    }

    public function setModalidadeAssinatura(string $modalidadeAssinatura): void
    {
        $this->modalidadeAssinatura = $modalidadeAssinatura;
    }

    public function getClausulasAdaptadas(): string
    {
        return $this->clausulasAdaptadas;
    }

    public function setClausulasAdaptadas(string $clausulasAdaptadas): void
    {
        $this->clausulasAdaptadas = $clausulasAdaptadas;
    }

    public function getLocador(): Locador
    {
        return $this->locador;
    }

    public function getLocatario(): Locatario
    {
        return $this->locatario;
    }

    public function getImovel(): Imovel
    {
        return $this->imovel;
    }

    /**
     * @return Clausula[]
     */
    public function getClausulas(): array
    {
        return $this->clausulas;
    }

    /**
     * @param Clausula[] $clausulas
     */
    public function setClausulas(array $clausulas): void
    {
        $this->clausulas = $clausulas;
    }

    public function toArray(): array
    {
        return [
            'id'                    => $this->id,
            'locador_id'            => $this->locador->getId(),
            'locatario_id'          => $this->locatario->getId(),
            'imovel_id'             => $this->imovel->getId(),
            'status'                => $this->status,
            'modalidade_assinatura' => $this->modalidadeAssinatura,
            'clausulas_adaptadas'   => $this->clausulasAdaptadas,
            'locador_nome'          => $this->locador->getNome(),
            'locador_doc'           => $this->locador->getDocumento(),
            'locatario_nome'        => $this->locatario->getNome(),
            'locatario_doc'         => $this->locatario->getDocumento(),
            'ficha_aprovada'        => $this->locatario->isFichaAprovada() ? 1 : 0,
            'imovel_endereco'       => $this->imovel->getEndereco(),
            'imovel_finalidade'     => $this->imovel->getFinalidade(),
            'valor_aluguel'         => $this->imovel->getValorAluguel(),
            'clausulas'             => array_map(fn(Clausula $c) => $c->toArray(), $this->clausulas),
        ];
    }
}
