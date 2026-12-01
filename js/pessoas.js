// Tela de pessoas (locadores e locatários)

function listarPessoas() {
    document.getElementById('lista-pessoas').innerHTML = dados.pessoas.map(p => `
        <tr>
            <td>${p.id}</td>
            <td>${p.nome}</td>
            <td>${p.documento}</td>
            <td>${p.papel}</td>
            <td>
                <span class="badge ${p.ficha_aprovada == 1 ? 'badge-ok' : 'badge-erro'}">
                    ${p.ficha_aprovada == 1 ? 'Aprovada' : 'Pendente'}
                </span>
            </td>
            <td>
                <button class="btn-secundario btn-mini" onclick="editarPessoa(${p.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('pessoas', ${p.id})">Excluir</button>
            </td>
        </tr>
    `).join('');
}

async function salvarPessoa(e) {
    e.preventDefault();
    const id = document.getElementById('pessoa-id').value;
    const corpo = {
        nome: document.getElementById('pessoa-nome').value,
        documento: document.getElementById('pessoa-documento').value,
        papel: document.getElementById('pessoa-papel').value,
        ficha_aprovada: document.getElementById('pessoa-aprovada').value
    };

    try {
        const res = await requisitar('pessoas', id ? 'PUT' : 'POST', corpo, id || null);
        mostrarAlerta(res.mensagem);
        limparForm('pessoa');
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

function editarPessoa(id) {
    const p = dados.pessoas.find(x => x.id == id);
    if (!p) return;

    document.getElementById('pessoa-id').value = p.id;
    document.getElementById('pessoa-nome').value = p.nome;
    document.getElementById('pessoa-documento').value = p.documento;
    document.getElementById('pessoa-papel').value = p.papel;
    document.getElementById('pessoa-aprovada').value = p.ficha_aprovada;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
