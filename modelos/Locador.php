<?php
//herda id, nome e documento da classe Pessoa (dono do imóvel)

require_once __DIR__ . '/Pessoa.php';

class Locador extends Pessoa
{
    public function getPapel(): string
    {
        return 'LOCADOR';
    }

    //não tem construtor propio porque herda de Pessoa

    public function toArray(): array
    {
        // retorna dados de pessoa e ficha aprovada
        return parent::toArray() + ['ficha_aprovada' => 1];
    }
}
