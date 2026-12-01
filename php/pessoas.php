<?php
// Operações de cadastro, edição, listagem e exclusão de pessoas

function gerenciarPessoas(PDO $pdo, string $metodo, array $dados, ?int $id): void
{
    if ($metodo === 'GET') {
        echo json_encode($pdo->query("SELECT * FROM pessoa ORDER BY id DESC")->fetchAll());
        return;
    }

    if ($metodo === 'POST') {
        $stmt = $pdo->prepare("INSERT INTO pessoa (nome, documento, papel, ficha_aprovada) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $dados['nome'],
            $dados['documento'],
            $dados['papel'],
            (int)$dados['ficha_aprovada'],
        ]);
        echo json_encode(['mensagem' => 'Pessoa cadastrada com sucesso!']);
        return;
    }

    if ($metodo === 'PUT' && $id) {
        $stmt = $pdo->prepare("UPDATE pessoa SET nome = ?, documento = ?, papel = ?, ficha_aprovada = ? WHERE id = ?");
        $stmt->execute([
            $dados['nome'],
            $dados['documento'],
            $dados['papel'],
            (int)$dados['ficha_aprovada'],
            $id,
        ]);
        echo json_encode(['mensagem' => 'Pessoa atualizada com sucesso!']);
        return;
    }

    if ($metodo === 'DELETE' && $id) {
        $stmt = $pdo->prepare("DELETE FROM pessoa WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['mensagem' => 'Pessoa removida!']);
    }
}
