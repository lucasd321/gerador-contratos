// Funções gerais da interface: troca de abas, alertas, formulários e modal

function abrirAba(nome, btn) {
    document.querySelectorAll('.aba').forEach(el => el.classList.remove('ativa'));
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    document.getElementById(`aba-${nome}`).classList.add('ativa');
    btn.classList.add('active');
}

function mostrarAlerta(msg, tipo = 'ok') {
    const el = document.getElementById('alerta');
    el.textContent = msg;
    el.className = `alerta ${tipo}`;
    setTimeout(() => el.classList.add('oculto'), 4500);
}

function limparForm(tipo) {
    document.getElementById(`form-${tipo}`).reset();
    document.getElementById(`${tipo}-id`).value = '';
}

function fecharModal() {
    document.getElementById('modal-contrato').classList.add('oculto');
}
