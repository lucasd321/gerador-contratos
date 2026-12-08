<?php
// classe abstrata para Locador e Locatario.

abstract class Pessoa
{
    // no php 8 construtor já cria os atributos dá classe
    public function __construct(
        private ?int $id, //? pode ser nulo
        private string $nome,
        private string $documento
    ) {}

    //getters e setters
    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getNome(): string { return $this->nome; }
    public function getDocumento(): string { return $this->documento; }

    //papel (LOCADOR ou LOCATARIO)
    abstract public function getPapel(): string;

    // transforma o objeto em array 
    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'nome'      => $this->nome,
            'documento' => $this->documento,
            'papel'     => $this->getPapel(),
        ];
    }
}
