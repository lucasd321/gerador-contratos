# Gerador de Contratos Automatizado

Sistema web para gestão e formalização de contratos de locação residencial e comercial, desenvolvido em **PHP 8 (Orientado a Objetos)**, **MySQL (PDO)**, **HTML5**, **CSS3** e **JavaScript**.

## Funcionalidades

- **Cadastro de Pessoas:** gerenciamento de Locadores e Locatários com controle de aprovação da ficha cadastral.
- **Cadastro de Imóveis:** registro de endereço, finalidade (`Residencial` ou `Comercial`) e valor mensal do aluguel.
- **Cláusulas Padrão:** cadastro de cláusulas classificadas como `Geral`, `Residencial` ou `Comercial`.
- **Geração de Contratos:**
  - Bloqueio automático caso o locatário esteja com a ficha cadastral pendente.
  - Aplicação automática das cláusulas compatíveis com a finalidade do imóvel (`Geral` + `Residencial` ou `Comercial`).
  - Campo opcional para cláusulas específicas/adaptadas.
  - Controle do ciclo de vida do contrato (`Rascunho`, `Cláusulas aplicadas`, `Em revisão`, `PDF gerado`, `Aguardando assinatura física/eletrônica`, `Assinado` e `Cancelado`).
- **Revisão A4, PDF e Assinatura:** visualização do contrato em formato folha A4, impressão limpa / exportação para PDF via `@media print` e atualização para assinatura eletrônica.
- **Banco de dados automático:** no primeiro acesso, o sistema cria o banco `bd_contratos`, as 5 tabelas e insere registros iniciais de exemplo automaticamente.

## Tecnologias utilizadas

- **Back-end:** PHP 8.2 (POO + PDO)
- **Banco de dados:** MySQL / MariaDB
- **Front-end:** HTML5, CSS3 e JavaScript (Fetch API)
- **Servidor local:** XAMPP (Apache + MySQL)

## Estrutura do projeto

```text
contratos/
├── index.php              # Porta de entrada: inicializa o banco e exibe a tela principal
├── banco/
│   └── Conexao.php        # Classe Singleton PDO + criação automática do banco e tabelas
├── modelos/               # Classes de domínio (POO)
│   ├── Pessoa.php         # Classe abstrata base (id, nome, documento)
│   ├── Locador.php        # Subclasse de Pessoa
│   ├── Locatario.php      # Subclasse de Pessoa (adiciona fichaAprovada)
│   ├── Imovel.php         # Dados e finalidade do imóvel
│   ├── Clausula.php       # Cláusulas padrão por tipo
│   └── Contrato.php       # Associações, agregação de cláusulas e regras de negócio
├── php/
│   └── api.php            # Endpoints JSON (GET, POST, PUT, DELETE) integrados aos modelos
├── telas/
│   └── principal.html     # Interface completa (cabeçalho, 4 abas e modal A4)
├── estilos/
│   └── estilo.css         # Estilos da aplicação, folha A4 e regras de impressão (@media print)
└── js/
    └── sistema.js         # Comunicação com php/api.php, tabelas, formulários e modal/PDF
```

## Modelagem Orientada a Objetos

- **`Pessoa` (abstrata):** define `id`, `nome`, `documento` e o método abstrato `getPapel()`.
- **`Locador` e `Locatario`:** herdam de `Pessoa`; `Locatario` inclui o atributo `fichaAprovada`.
- **`Imovel` e `Clausula`:** encapsulam os dados de imóveis e cláusulas.
- **`Contrato`:** associa `Locador`, `Locatario` e `Imovel`, agrega uma lista de `Clausula` (`contrato_clausula`) e implementa os métodos:
  - `verificarCadastro()`
  - `aplicarClausulas()`
  - `revisarContrato()`
  - `gerarPDF()`
  - `assinar()`
- **`Conexao`:** implementa o padrão **Singleton** para reutilizar a conexão PDO.

## Como instalar e executar

1. Instale e abra o **XAMPP Control Panel**.
2. Inicie os serviços **Apache** e **MySQL**.
3. Copie a pasta do projeto para o diretório `htdocs` do XAMPP (exemplo: `C:\xampp\htdocs\contratos`).
4. Caso seu MySQL use usuário ou senha diferentes do padrão do XAMPP (`root` sem senha), ajuste as constantes em `banco/Conexao.php`.
5. Acesse no navegador:

```text
http://localhost/contratos/
```

No primeiro acesso, o banco `bd_contratos` e todas as tabelas (`pessoa`, `imovel`, `clausula`, `contrato` e `contrato_clausula`) serão criados automaticamente.

## Como usar

1. **Pessoas:** cadastre locadores e locatários (marcando a ficha como *Aprovada* para liberar a criação de contratos).
2. **Imóveis:** cadastre os imóveis informando endereço, finalidade e valor do aluguel.
3. **Cláusulas Padrão:** adicione ou edite cláusulas gerais, residenciais ou comerciais.
4. **Contratos:** selecione as partes e o imóvel, salve o contrato e clique em **Revisar / PDF** para visualizar em folha A4, salvar em PDF ou encaminhar para assinatura eletrônica.
