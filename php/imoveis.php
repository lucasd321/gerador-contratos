<?php
// Operações de cadastro, edição, listagem e exclusão de imóveis

function gerenciarImoveis(PDO $pdo, string $metodo, array $dados, ?int $id): void
{
    if ($metodo === 'GET') {
        echo json_encode($pdo->query("SELECT * FROM imovel ORDER BY id DESC")->fetchAll());
        return;
    }

    if ($metodo === 'POST') {
        $stmt = $pdo->prepare("INSERT INTO imovel (endereco, finalidade, valor_aluguel) VALUES (?, ?, ?)");
        $stmt->execute([
            $dados['endereco'],
            $dados['finalidade'],
            $dados['valor_aluguel'],
        ]);
        echo json_encode(['mensagem' => 'Imóvel cadastrado com sucesso!']);
        return;
    }

    if ($metodo === 'PUT' && $id) {
        $stmt = $pdo->prepare("UPDATE imovel SET endereco = ?, finalidade = ?, valor_aluguel = ? WHERE id = ?");
        $stmt->execute([
            $dados['endereco'],
            $dados['finalidade'],
            $dados['valor_aluguel'],
            $id,
        ]);
        echo json_encode(['mensagem' => 'Imóvel atualizado com sucesso!']);
        return;
    }

    if ($metodo === 'DELETE' && $id) {
        $stmt = $pdo->prepare("DELETE FROM imovel WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['mensagem' => 'Imóvel removido!']);
    }
}
