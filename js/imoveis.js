// Tela de imóveis

function listarImoveis() {
    document.getElementById('lista-imoveis').innerHTML = dados.imoveis.map(i => `
        <tr>
            <td>${i.id}</td>
            <td>${i.endereco}</td>
            <td>${i.finalidade}</td>
            <td>R$ ${Number(i.valor_aluguel).toFixed(2)}</td>
            <td>
                <button class="btn-secundario btn-mini" onclick="editarImovel(${i.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('imoveis', ${i.id})">Excluir</button>
            </td>
        </tr>
    `).join('');
}

async function salvarImovel(e) {
    e.preventDefault();
    const id = document.getElementById('imovel-id').value;
    const corpo = {
        endereco: document.getElementById('imovel-endereco').value,
        finalidade: document.getElementById('imovel-finalidade').value,
        valor_aluguel: document.getElementById('imovel-valor').value
    };

    try {
        const res = await requisitar('imoveis', id ? 'PUT' : 'POST', corpo, id || null);
        mostrarAlerta(res.mensagem);
        limparForm('imovel');
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

function editarImovel(id) {
    const i = dados.imoveis.find(x => x.id == id);
    if (!i) return;

    document.getElementById('imovel-id').value = i.id;
    document.getElementById('imovel-endereco').value = i.endereco;
    document.getElementById('imovel-finalidade').value = i.finalidade;
    document.getElementById('imovel-valor').value = i.valor_aluguel;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
