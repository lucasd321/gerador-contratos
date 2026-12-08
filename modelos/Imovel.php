<?php
// imóvel que será alugado (Residencial ou Comercial)

class Imovel
{
    public function __construct(
        private ?int $id,
        private string $endereco,
        private string $finalidade,
        private float $valorAluguel
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getEndereco(): string { return $this->endereco; }
    public function getFinalidade(): string { return $this->finalidade; }
    public function getValorAluguel(): float { return $this->valorAluguel; }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'endereco'      => $this->endereco,
            'finalidade'    => $this->finalidade,
            'valor_aluguel' => $this->valorAluguel,
        ];
    }
}
