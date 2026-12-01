<?php
// Conexão com o MySQL e criação automática do banco e tabelas

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Padrão do XAMPP
define('DB_NAME', 'bd_contratos');

function obterConexao(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $db = DB_NAME;
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$db}`");

    criarTabelas($pdo);
    inserirDadosIniciais($pdo);

    return $pdo;
}

function criarTabelas(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pessoa (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            documento VARCHAR(20) NOT NULL,
            papel ENUM('LOCADOR', 'LOCATARIO') NOT NULL,
            ficha_aprovada TINYINT(1) DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS imovel (
            id INT AUTO_INCREMENT PRIMARY KEY,
            endereco VARCHAR(200) NOT NULL,
            finalidade ENUM('Residencial', 'Comercial') NOT NULL,
            valor_aluguel DECIMAL(10,2) NOT NULL
        );

        CREATE TABLE IF NOT EXISTS clausula (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titulo VARCHAR(120) NOT NULL,
            texto TEXT NOT NULL,
            tipo ENUM('Geral', 'Residencial', 'Comercial') NOT NULL
        );

        CREATE TABLE IF NOT EXISTS contrato (
            id INT AUTO_INCREMENT PRIMARY KEY,
            locador_id INT NOT NULL,
            locatario_id INT NOT NULL,
            imovel_id INT NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'Rascunho',
            modalidade_assinatura ENUM('Física', 'Eletrônica') NOT NULL DEFAULT 'Eletrônica',
            clausulas_adaptadas TEXT,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (locador_id) REFERENCES pessoa(id) ON DELETE RESTRICT,
            FOREIGN KEY (locatario_id) REFERENCES pessoa(id) ON DELETE RESTRICT,
            FOREIGN KEY (imovel_id) REFERENCES imovel(id) ON DELETE RESTRICT
        );
    ");
}

function inserirDadosIniciais(PDO $pdo): void
{
    if ((int)$pdo->query("SELECT COUNT(*) FROM pessoa")->fetchColumn() > 0) {
        return;
    }

    $pdo->exec("
        INSERT INTO pessoa (nome, documento, papel, ficha_aprovada) VALUES
        ('Carlos Silva', '111.222.333-44', 'LOCADOR', 1),
        ('Ana Souza', '555.444.777-88', 'LOCATARIO', 1),
        ('João Pereira (Pendente)', '999.888.777-66', 'LOCATARIO', 0);

        INSERT INTO imovel (endereco, finalidade, valor_aluguel) VALUES
        ('Rua das Flores, 123 - Centro, Patrocínio/MG', 'Residencial', 1500.00),
        ('Av. Rui Barbosa, 450 - Sala 02, Patrocínio/MG', 'Comercial', 3200.00);

        INSERT INTO clausula (titulo, texto, tipo) VALUES
        ('Valor e Vencimento', 'O pagamento do aluguel mensal deverá ser efetuado até o dia 05 (cinco) de cada mês subsequente ao vencido, sob pena de multa moratória de 10% e juros de 1% ao mês.', 'Geral'),
        ('Conservação e Entrega', 'O LOCATÁRIO compromete-se a zelar pela conservação do imóvel, devolvendo-o nas mesmas condições em que o recebeu, conforme termo de vistoria anexo.', 'Geral'),
        ('Destinação Residencial', 'O imóvel objeto deste contrato destina-se exclusivamente para fins residenciais e uso estritamente familiar, sendo vedada a sublocação ou uso comercial sem autorização expressa.', 'Residencial'),
        ('Destinação Comercial e Alvará', 'O imóvel destina-se exclusivamente ao exercício de atividades comerciais lícitas, sendo de inteira responsabilidade do LOCATÁRIO a obtenção de alvarás, licenças sanitárias e vistorias junto aos órgãos públicos.', 'Comercial');

        INSERT INTO contrato (locador_id, locatario_id, imovel_id, status, modalidade_assinatura, clausulas_adaptadas) VALUES
        (1, 2, 1, 'Aguardando assinatura eletrônica', 'Eletrônica', 'Permitido animal de estimação de pequeno porte no imóvel.');
    ");
}
