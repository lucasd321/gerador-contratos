<?php
// Classe Locador que herda os atributos e métodos de Pessoa

require_once __DIR__ . '/Pessoa.php';

class Locador extends Pessoa
{
    public function __construct(?int $id, string $nome, string $documento)
    {
        parent::__construct($id, $nome, $documento);
    }

    public function getPapel(): string
    {
        return 'LOCADOR';
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'ficha_aprovada' => 1,
        ]);
    }
}
