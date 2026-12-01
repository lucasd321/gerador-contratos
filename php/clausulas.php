<?php
// Operações de cadastro, edição, listagem e exclusão de cláusulas padrão

function gerenciarClausulas(PDO $pdo, string $metodo, array $dados, ?int $id): void
{
    if ($metodo === 'GET') {
        echo json_encode($pdo->query("SELECT * FROM clausula ORDER BY tipo, id")->fetchAll());
        return;
    }

    if ($metodo === 'POST') {
        $stmt = $pdo->prepare("INSERT INTO clausula (titulo, texto, tipo) VALUES (?, ?, ?)");
        $stmt->execute([
            $dados['titulo'],
            $dados['texto'],
            $dados['tipo'],
        ]);
        echo json_encode(['mensagem' => 'Cláusula cadastrada com sucesso!']);
        return;
    }

    if ($metodo === 'PUT' && $id) {
        $stmt = $pdo->prepare("UPDATE clausula SET titulo = ?, texto = ?, tipo = ? WHERE id = ?");
        $stmt->execute([
            $dados['titulo'],
            $dados['texto'],
            $dados['tipo'],
            $id,
        ]);
        echo json_encode(['mensagem' => 'Cláusula atualizada!']);
        return;
    }

    if ($metodo === 'DELETE' && $id) {
        $stmt = $pdo->prepare("DELETE FROM clausula WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['mensagem' => 'Cláusula removida!']);
    }
}
