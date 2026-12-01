// Tela de cláusulas padrão

function listarClausulas() {
    document.getElementById('lista-clausulas').innerHTML = dados.clausulas.map(c => `
        <tr>
            <td>${c.id}</td>
            <td>${c.titulo}</td>
            <td>${c.tipo}</td>
            <td>${c.texto.substring(0, 75)}...</td>
            <td>
                <button class="btn-secundario btn-mini" onclick="editarClausula(${c.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('clausulas', ${c.id})">Excluir</button>
            </td>
        </tr>
    `).join('');
}

async function salvarClausula(e) {
    e.preventDefault();
    const id = document.getElementById('clausula-id').value;
    const corpo = {
        titulo: document.getElementById('clausula-titulo').value,
        tipo: document.getElementById('clausula-tipo').value,
        texto: document.getElementById('clausula-texto').value
    };

    try {
        const res = await requisitar('clausulas', id ? 'PUT' : 'POST', corpo, id || null);
        mostrarAlerta(res.mensagem);
        limparForm('clausula');
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

function editarClausula(id) {
    const c = dados.clausulas.find(x => x.id == id);
    if (!c) return;

    document.getElementById('clausula-id').value = c.id;
    document.getElementById('clausula-titulo').value = c.titulo;
    document.getElementById('clausula-tipo').value = c.tipo;
    document.getElementById('clausula-texto').value = c.texto;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
