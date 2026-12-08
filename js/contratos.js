// Tela de contratos, pré-visualização A4, geração de PDF e assinatura eletrônica

let contratoAtual = null;

function preencherSelectsContrato() {
    const selLocador = document.getElementById('contrato-locador');
    const selLocatario = document.getElementById('contrato-locatario');
    const selImovel = document.getElementById('contrato-imovel');

    selLocador.innerHTML = dados.pessoas
        .filter(p => p.papel === 'LOCADOR')
        .map(p => `<option value="${p.id}">${p.nome} (${p.documento})</option>`)
        .join('');

    selLocatario.innerHTML = dados.pessoas
        .filter(p => p.papel === 'LOCATARIO')
        .map(p => `<option value="${p.id}">${p.nome} - ${p.ficha_aprovada == 1 ? 'Aprovado' : 'PENDENTE / REPROVADO'}</option>`)
        .join('');

    selImovel.innerHTML = dados.imoveis
        .map(i => `<option value="${i.id}">${i.endereco} [${i.finalidade} - R$ ${Number(i.valor_aluguel).toFixed(2)}]</option>`)
        .join('');
}

function listarContratos() {
    document.getElementById('lista-contratos').innerHTML = dados.contratos.map(c => `
        <tr>
            <td>${c.id}</td>
            <td>${c.locador_nome}</td>
            <td>${c.locatario_nome}</td>
            <td>${c.imovel_endereco} <strong>(${c.imovel_finalidade})</strong></td>
            <td><span class="badge badge-ok">${c.status}</span></td>
            <td>${c.modalidade_assinatura}</td>
            <td>
                <button class="btn-sucesso btn-mini" onclick="visualizarContrato(${c.id})">Revisar / PDF</button>
                <button class="btn-secundario btn-mini" onclick="editarContrato(${c.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('contratos', ${c.id})">Excluir</button>
            </td>
        </tr>
    `).join('');
}

async function salvarContrato(e) {
    e.preventDefault();
    const id = document.getElementById('contrato-id').value;
    const corpo = {
        locador_id: document.getElementById('contrato-locador').value,
        locatario_id: document.getElementById('contrato-locatario').value,
        imovel_id: document.getElementById('contrato-imovel').value,
        modalidade_assinatura: document.getElementById('contrato-modalidade').value,
        status: document.getElementById('contrato-status').value,
        clausulas_adaptadas: document.getElementById('contrato-adaptadas').value
    };

    try {
        const res = await requisitar('contratos', id ? 'PUT' : 'POST', corpo, id || null);
        mostrarAlerta(res.mensagem);
        limparForm('contrato');
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

function editarContrato(id) {
    const c = dados.contratos.find(x => x.id == id);
    if (!c) return;

    document.getElementById('contrato-id').value = c.id;
    document.getElementById('contrato-locador').value = c.locador_id;
    document.getElementById('contrato-locatario').value = c.locatario_id;
    document.getElementById('contrato-imovel').value = c.imovel_id;
    document.getElementById('contrato-modalidade').value = c.modalidade_assinatura;
    document.getElementById('contrato-status').value = c.status;
    document.getElementById('contrato-adaptadas').value = c.clausulas_adaptadas || '';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function visualizarContrato(id) {
    try {
        // Executa aplicarClausulas() e revisarContrato() no back-end OO
        const resposta = await requisitar('contratos', 'PUT', null, id, 'revisar');
        contratoAtual = resposta.contrato;
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
        return;
    }

    const clausulasAplicaveis = Array.isArray(contratoAtual.clausulas) ? contratoAtual.clausulas : [];

    const dataHoje = new Date().toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    });
    const valorFormatado = Number(contratoAtual.valor_aluguel).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    });

    let htmlClausulas = clausulasAplicaveis.map((cl, idx) => `
        <h4>CLÁUSULA ${idx + 1}ª - ${cl.titulo}</h4>
        <p>${cl.texto}</p>
    `).join('');

    if (contratoAtual.clausulas_adaptadas && contratoAtual.clausulas_adaptadas.trim() !== '') {
        htmlClausulas += `
            <h4>CLÁUSULA ${clausulasAplicaveis.length + 1}ª - DISPOSIÇÕES ESPECÍFICAS</h4>
            <p>${contratoAtual.clausulas_adaptadas}</p>
        `;
    }

    document.getElementById('documento-contrato').innerHTML = `
        <h2>CONTRATO DE LOCAÇÃO DE IMÓVEL ${contratoAtual.imovel_finalidade.toUpperCase()}</h2>
        <p>Pelo presente instrumento particular de locação de imóvel, as partes abaixo qualificadas:</p>
        <p><strong>LOCADOR:</strong> ${contratoAtual.locador_nome}, inscrito no CPF/CNPJ sob o nº <strong>${contratoAtual.locador_doc}</strong>.</p>
        <p><strong>LOCATÁRIO:</strong> ${contratoAtual.locatario_nome}, inscrito no CPF/CNPJ sob o nº <strong>${contratoAtual.locatario_doc}</strong>, com ficha cadastral devidamente aprovada.</p>
        <p><strong>OBJETO:</strong> O LOCADOR dá em locação ao LOCATÁRIO o imóvel situado em <strong>${contratoAtual.imovel_endereco}</strong>, com finalidade estritamente <strong>${contratoAtual.imovel_finalidade}</strong>, pelo valor mensal de <strong>${valorFormatado}</strong>.</p>
        ${htmlClausulas}
        <h4>FORO E FORMALIZAÇÃO</h4>
        <p>Fica eleito o foro da comarca de Patrocínio/MG para dirimir quaisquer dúvidas oriundas deste contrato. Modalidade de assinatura definida: <strong>${contratoAtual.modalidade_assinatura}</strong>.</p>
        <p style="margin-top: 25px;">Patrocínio/MG, ${dataHoje}.</p>
        <div class="assinaturas">
            <div><strong>${contratoAtual.locador_nome}</strong><br>LOCADOR</div>
            <div><strong>${contratoAtual.locatario_nome}</strong><br>LOCATÁRIO</div>
        </div>
    `;

    document.getElementById('modal-contrato').classList.remove('oculto');
}

async function gerarPDF() {
    if (contratoAtual) {
        try {
            const resposta = await requisitar('contratos', 'PUT', null, contratoAtual.id, 'gerarPDF');
            contratoAtual = resposta.contrato;
            carregarTudo();
        } catch (err) {
            mostrarAlerta(err.message, 'erro');
            return;
        }
    }
    window.print();
}

async function simularAssinaturaEletronica() {
    if (!contratoAtual) return;

    try {
        const resposta = await requisitar(
            'contratos',
            'PUT',
            { modalidade_assinatura: 'Eletrônica' },
            contratoAtual.id,
            'assinar'
        );
        mostrarAlerta(resposta.mensagem);
        fecharModal();
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}
