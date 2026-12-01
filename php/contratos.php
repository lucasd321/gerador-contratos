<?php
// Operações de cadastro, edição, listagem e exclusão de contratos

function gerenciarContratos(PDO $pdo, string $metodo, array $dados, ?int $id): void
{
    if ($metodo === 'GET') {
        $sql = "SELECT c.*,
                       loc.nome AS locador_nome, loc.documento AS locador_doc,
                       inq.nome AS locatario_nome, inq.documento AS locatario_doc, inq.ficha_aprovada,
                       i.endereco AS imovel_endereco, i.finalidade AS imovel_finalidade, i.valor_aluguel
                FROM contrato c
                JOIN pessoa loc ON c.locador_id = loc.id
                JOIN pessoa inq ON c.locatario_id = inq.id
                JOIN imovel i ON c.imovel_id = i.id
                ORDER BY c.id DESC";
        echo json_encode($pdo->query($sql)->fetchAll());
        return;
    }

    if ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
        // Só permite salvar o contrato se a ficha cadastral do locatário estiver aprovada
        $consulta = $pdo->prepare("SELECT ficha_aprovada FROM pessoa WHERE id = ? AND papel = 'LOCATARIO'");
        $consulta->execute([$dados['locatario_id']]);
        $locatario = $consulta->fetch();

        if (!$locatario || (int)$locatario['ficha_aprovada'] !== 1) {
            http_response_code(400);
            echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
            return;
        }

        if ($metodo === 'POST') {
            $stmt = $pdo->prepare(
                "INSERT INTO contrato (locador_id, locatario_id, imovel_id, status, modalidade_assinatura, clausulas_adaptadas)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $dados['locador_id'],
                $dados['locatario_id'],
                $dados['imovel_id'],
                ($dados['status'] ?? '') ?: 'Cláusulas aplicadas',
                $dados['modalidade_assinatura'],
                $dados['clausulas_adaptadas'] ?? '',
            ]);
            echo json_encode(['mensagem' => 'Contrato gerado e salvo com sucesso!']);
            return;
        }

        $stmt = $pdo->prepare(
            "UPDATE contrato
             SET locador_id = ?, locatario_id = ?, imovel_id = ?, status = ?, modalidade_assinatura = ?, clausulas_adaptadas = ?
             WHERE id = ?"
        );
        $stmt->execute([
            $dados['locador_id'],
            $dados['locatario_id'],
            $dados['imovel_id'],
            $dados['status'],
            $dados['modalidade_assinatura'],
            $dados['clausulas_adaptadas'] ?? '',
            $id,
        ]);
        echo json_encode(['mensagem' => 'Contrato atualizado com sucesso!']);
        return;
    }

    if ($metodo === 'DELETE' && $id) {
        $stmt = $pdo->prepare("DELETE FROM contrato WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['mensagem' => 'Contrato excluído!']);
    }
}
