<?php
// classe principal do sistema: junta tudo
// tem também regras de negócio.

require_once __DIR__ . '/Locador.php';
require_once __DIR__ . '/Locatario.php';
require_once __DIR__ . '/Imovel.php';
require_once __DIR__ . '/Clausula.php';

class Contrato
{
    public function __construct(
        private ?int $id,
        private Locador $locador,
        private Locatario $locatario,
        private Imovel $imovel,
        private string $status = 'Rascunho',
        private string $modalidadeAssinatura = 'Eletrônica',
        private string $clausulasAdaptadas = '',
        private array $clausulas = [] //(1..*)
    ) {}

    // regra 1: só permite seguir se a ficha cadastral do locatário estiver aprovada
    public function verificarCadastro(): bool
    {
        return $this->locatario->isFichaAprovada();
    }

    // r2: filtra e adiciona ao contrato as cláusulas Gerais + as da finalidade do imóvel
    public function aplicarClausulas(array $todasClausulas = []): void
    {
        $finalidade = $this->imovel->getFinalidade();
        $this->clausulas = array_values(array_filter(
            $todasClausulas,
            fn(Clausula $c) => $c->getTipo() === 'Geral' || $c->getTipo() === $finalidade
        ));

        if ($this->status === 'Rascunho' || $this->status === '') {
            $this->status = 'Cláusulas aplicadas';
        }
    }

    // r3: muda para "Em revisão" quando o contrato ainda está no início do fluxo
    public function revisarContrato(): void
    {
        if (in_array($this->status, ['Rascunho', 'Cláusulas aplicadas'], true)) {
            $this->status = 'Em revisão';
        }
    }

    // r4: atualiza o status ao gerar o PDF para impressão
    public function gerarPDF(): void
    {
        $this->status = 'PDF gerado';
    }

    // r5: define a modalidade (Eletrônica ou Física) e o status de aguardando assinatura
    public function assinar(?string $modalidade = null): void
    {
        if ($modalidade) {
            $this->modalidadeAssinatura = $modalidade;
        }

        $this->status = ($this->modalidadeAssinatura === 'Eletrônica')
            ? 'Aguardando assinatura eletrônica'
            : 'Aguardando assinatura física';
    }

    // getters e setters na hora de salvar no banco
    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getModalidadeAssinatura(): string { return $this->modalidadeAssinatura; }
    public function getClausulasAdaptadas(): string { return $this->clausulasAdaptadas; }
    public function getLocador(): Locador { return $this->locador; }
    public function getLocatario(): Locatario { return $this->locatario; }
    public function getImovel(): Imovel { return $this->imovel; }
    public function getClausulas(): array { return $this->clausulas; }

    //Monta o pacote completo em array para retornar como JSON
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'locador_id' => $this->locador->getId(),
            'locatario_id'=> $this->locatario->getId(),
            'imovel_id' => $this->imovel->getId(),
            'status' => $this->status,
            'modalidade_assinatura' => $this->modalidadeAssinatura,
            'clausulas_adaptadas' => $this->clausulasAdaptadas,
            'locador_nome'  => $this->locador->getNome(),
            'locador_doc' => $this->locador->getDocumento(),
            'locatario_nome' => $this->locatario->getNome(),
            'locatario_doc' => $this->locatario->getDocumento(),
            'ficha_aprovada' => $this->locatario->isFichaAprovada() ? 1 : 0,
            'imovel_endereco' => $this->imovel->getEndereco(),
            'imovel_finalidade' => $this->imovel->getFinalidade(),
            'valor_aluguel' => $this->imovel->getValorAluguel(),
            'clausulas' => array_map(fn(Clausula $c) => $c->toArray(), $this->clausulas),
        ];
    }
}
