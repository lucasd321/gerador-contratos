// Comunicação com o back-end PHP e cache local dos registros

const URL_ROTAS = 'php/rotas.php';

const dados = {
    pessoas: [],
    imoveis: [],
    clausulas: [],
    contratos: []
};

async function requisitar(entidade, metodo = 'GET', corpo = null, id = null, acao = null) {
    let url = `${URL_ROTAS}?entidade=${entidade}`;
    if (id) url += `&id=${id}`;
    if (acao) url += `&acao=${acao}`;

    const opcoes = {
        method: metodo,
        headers: { 'Content-Type': 'application/json' }
    };

    if (corpo) {
        opcoes.body = JSON.stringify(corpo);
    }

    const resposta = await fetch(url, opcoes);
    const retorno = await resposta.json();

    if (!resposta.ok) {
        throw new Error(retorno.erro || 'Erro na operação');
    }

    return retorno;
}

async function excluir(entidade, id) {
    if (!confirm('Deseja realmente excluir este registro?')) return;

    try {
        const res = await requisitar(entidade, 'DELETE', null, id);
        mostrarAlerta(res.mensagem);
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}
