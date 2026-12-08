<?php
// Classe Clausula representando cada cláusula padrão aplicada aos contratos

class Clausula
{
    private ?int $id;
    private string $titulo;
    private string $texto;
    private string $tipo;

    public function __construct(?int $id, string $titulo, string $texto, string $tipo)
    {
        $this->id = $id;
        $this->titulo = $titulo;
        $this->texto = $texto;
        $this->tipo = $tipo;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getTitulo(): string
    {
        return $this->titulo;
    }

    public function setTitulo(string $titulo): void
    {
        $this->titulo = $titulo;
    }

    public function getTexto(): string
    {
        return $this->texto;
    }

    public function setTexto(string $texto): void
    {
        $this->texto = $texto;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): void
    {
        $this->tipo = $tipo;
    }

    public function toArray(): array
    {
        return [
            'id'     => $this->id,
            'titulo' => $this->titulo,
            'texto'  => $this->texto,
            'tipo'   => $this->tipo,
        ];
    }
}
