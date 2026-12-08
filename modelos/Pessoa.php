<?php
// Será utilizada para Locador e Locatario

abstract class Pessoa
{
    private ?int $id;
    private string $nome;
    private string $documento;

    public function __construct(?int $id, string $nome, string $documento)
    {
        $this->id = $id;
        $this->nome = $nome;
        $this->documento = $documento;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    public function getDocumento(): string
    {
        return $this->documento;
    }

    public function setDocumento(string $documento): void
    {
        $this->documento = $documento;
    }

    abstract public function getPapel(): string;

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
