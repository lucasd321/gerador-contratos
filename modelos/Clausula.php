<?php
// cláusula padrão (Geral, Residencial ou Comercial)

class Clausula
{
    public function __construct(
        private ?int $id,
        private string $titulo,
        private string $texto,
        private string $tipo
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getTitulo(): string { return $this->titulo; }
    public function getTexto(): string { return $this->texto; }
    public function getTipo(): string { return $this->tipo; }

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
