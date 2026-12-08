<?php
// Classe Imovel representando o bem objeto do contrato de locação

class Imovel
{
    private ?int $id;
    private string $endereco;
    private string $finalidade;
    private float $valorAluguel;

    public function __construct(?int $id, string $endereco, string $finalidade, float $valorAluguel)
    {
        $this->id = $id;
        $this->endereco = $endereco;
        $this->finalidade = $finalidade;
        $this->valorAluguel = $valorAluguel;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getEndereco(): string
    {
        return $this->endereco;
    }

    public function setEndereco(string $endereco): void
    {
        $this->endereco = $endereco;
    }

    public function getFinalidade(): string
    {
        return $this->finalidade;
    }

    public function setFinalidade(string $finalidade): void
    {
        $this->finalidade = $finalidade;
    }

    public function getValorAluguel(): float
    {
        return $this->valorAluguel;
    }

    public function setValorAluguel(float $valorAluguel): void
    {
        $this->valorAluguel = $valorAluguel;
    }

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
