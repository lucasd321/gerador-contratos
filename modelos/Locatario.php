<?php
//herda id, nome e documento da classe Pessoa e adiciona o controle de ficha cadastral aprovada (inquilino)

require_once __DIR__ . '/Pessoa.php';

class Locatario extends Pessoa
{
    public function __construct(
        ?int $id,
        string $nome,
        string $documento,
        private bool $fichaAprovada = false
    ) {
        // envia id, nome e documento para o construtor da classe pai (Pessoa)
        parent::__construct($id, $nome, $documento);
    }

    public function isFichaAprovada(): bool { return $this->fichaAprovada; }
    public function getPapel(): string { return 'LOCATARIO'; }

    public function toArray(): array
    {
        return parent::toArray() + [
            'ficha_aprovada' => $this->fichaAprovada ? 1 : 0,
        ];
    }
}
