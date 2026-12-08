<?php
// Classe Locatario que herda de Pessoa e controla a aprovação cadastral

require_once __DIR__ . '/Pessoa.php';

class Locatario extends Pessoa
{
    private bool $fichaAprovada;

    public function __construct(?int $id, string $nome, string $documento, bool $fichaAprovada = false)
    {
        parent::__construct($id, $nome, $documento);
        $this->fichaAprovada = $fichaAprovada;
    }

    public function isFichaAprovada(): bool
    {
        return $this->fichaAprovada;
    }

    public function setFichaAprovada(bool $fichaAprovada): void
    {
        $this->fichaAprovada = $fichaAprovada;
    }

    public function getPapel(): string
    {
        return 'LOCATARIO';
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'ficha_aprovada' => $this->fichaAprovada ? 1 : 0,
        ]);
    }
}
