// Carregamento inicial da página e configuração dos formulários

async function carregarTudo() {
    try {
        [dados.pessoas, dados.imoveis, dados.clausulas, dados.contratos] = await Promise.all([
            requisitar('pessoas'),
            requisitar('imoveis'),
            requisitar('clausulas'),
            requisitar('contratos')
        ]);

        listarPessoas();
        listarImoveis();
        listarClausulas();
        listarContratos();
        preencherSelectsContrato();
    } catch (e) {
        mostrarAlerta(e.message, 'erro');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    carregarTudo();
    document.getElementById('form-pessoa').addEventListener('submit', salvarPessoa);
    document.getElementById('form-imovel').addEventListener('submit', salvarImovel);
    document.getElementById('form-clausula').addEventListener('submit', salvarClausula);
    document.getElementById('form-contrato').addEventListener('submit', salvarContrato);
});
