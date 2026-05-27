let stepAtual = 1;
const totalSteps = 4;

// ── Navegação entre steps ──
function updateStepIndicators() {
  for (let i = 1; i <= totalSteps; i++) {
    const ind = document.getElementById(`step-ind-${i}`);
    if (!ind) continue;
    ind.classList.toggle('active', i === stepAtual);
    ind.classList.toggle('done',   i < stepAtual);
  }
}

function showStep(n) {
  document.querySelectorAll('.form-step').forEach(el => el.classList.remove('active'));
  const el = document.getElementById(`step-${n}`);
  if (el) el.classList.add('active');
  stepAtual = n;
  updateStepIndicators();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function nextStep(current) {
  if (!validarStep(current)) return;
  if (current === 3) preencherResumo();
  showStep(current + 1);
}
function prevStep(current) {
  showStep(current - 1);
}

// ── Validação por step ──
function validarStep(step) {
  if (step === 1) {
    const selecionado = document.querySelector('input[name="servico_id"]:checked');
    if (!selecionado) {
      showToast('Selecione um serviço para continuar.', 'error');
      return false;
    }
    // Marca visualmente
    document.querySelectorAll('.service-option').forEach(opt => {
      const radio = opt.querySelector('input');
      opt.classList.toggle('selected', radio.checked);
    });
    return true;
  }

  if (step === 2) {
    const selecionado = document.querySelector('input[name="profissional_id"]:checked');
    if (!selecionado) {
      showToast('Selecione um profissional para continuar.', 'error');
      return false;
    }
    document.querySelectorAll('.team-option').forEach(opt => {
      opt.classList.toggle('selected', opt.querySelector('input').checked);
    });
    return true;
  }

  if (step === 3) {
    const data = document.getElementById('data').value;
    const hora = document.getElementById('hora_selecionada').value;
    if (!data) {
      showToast('Escolha uma data.', 'error');
      return false;
    }
    if (!hora) {
      showToast('Selecione um horário disponível.', 'error');
      return false;
    }
    return true;
  }

  return true;
}

// ── Busca de horários via AJAX ──
document.getElementById('data')?.addEventListener('change', function () {
  const data = this.value;
  const profId  = document.querySelector('input[name="profissional_id"]:checked')?.value;
  const servico = document.querySelector('input[name="servico_id"]:checked');
  const duracao = servico?.dataset.duracao ?? 30;

  const container = document.getElementById('horarios-container');
  container.innerHTML = '<p class="horarios-hint">⏳ Carregando horários...</p>';

  // Limpar hora selecionada
  document.getElementById('hora_selecionada').value = '';

  const url = `php/horarios_disponiveis.php?profissional_id=${profId}&data=${data}&duracao=${duracao}`;

  fetch(url)
    .then(r => r.json())
    .then(data => {
      if (!data.ok || !data.horarios.length) {
        container.innerHTML = '<p class="horarios-hint">Nenhum horário disponível nesta data.</p>';
        return;
      }

      container.innerHTML = '';
      container.classList.add('horarios-grid');

      data.horarios.forEach(h => {
        const btn = document.createElement('button');
        btn.type      = 'button';
        btn.className = `hora-btn${h.disponivel ? '' : ' ocupado'}`;
        btn.textContent = h.hora;
        btn.disabled  = !h.disponivel;

        if (h.disponivel) {
          btn.addEventListener('click', () => selecionarHora(h.hora, btn));
        }

        container.appendChild(btn);
      });
    })
    .catch(() => {
      container.innerHTML = '<p class="horarios-hint" style="color:#e57373">Erro ao carregar horários. Tente novamente.</p>';
    });
});

function selecionarHora(hora, btnEl) {
  document.querySelectorAll('.hora-btn').forEach(b => b.classList.remove('selected'));
  btnEl.classList.add('selected');
  document.getElementById('hora_selecionada').value = hora;
}

// ── Preencher resumo de confirmação ──
function preencherResumo() {
  const servicoInput = document.querySelector('input[name="servico_id"]:checked');
  const profId = document.querySelector('input[name="profissional_id"]:checked')?.value;
  const data   = document.getElementById('data').value;
  const hora   = document.getElementById('hora_selecionada').value;

  if (servicoInput) {
    const s = SERVICOS_DATA[servicoInput.value];
    document.getElementById('conf-servico').textContent = s ? s.nome : '—';
    document.getElementById('conf-preco').textContent   = s ? `R$ ${parseFloat(s.preco).toFixed(2).replace('.', ',')}` : '—';
  }

  if (profId && PROFISSIONAIS[profId]) {
    document.getElementById('conf-profissional').textContent = PROFISSIONAIS[profId];
  }

  if (data) {
    const [y, m, d] = data.split('-');
    const meses = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
    document.getElementById('conf-data').textContent = `${d} de ${meses[parseInt(m)]} de ${y}`;
  }

  if (hora) {
    document.getElementById('conf-hora').textContent = hora;
  }
}

document.getElementById('form-agendamento')?.addEventListener('submit', async function (e) {
  e.preventDefault();

  const btn = document.getElementById('btn-confirmar');
  btn.disabled = true;
  btn.textContent = 'Confirmando...';

  const formData = new FormData(this);

  try {
    const res  = await fetch('php/salvar_agendamento.php', { method: 'POST', body: formData });
    const data = await res.json();

    if (data.ok) {
      showToast('✓ ' + data.msg, 'success', 2000);
      setTimeout(() => {
        window.location.href = data.redirect;
      }, 1500);
    } else {
      showToast(data.erro || 'Erro ao salvar agendamento.', 'error');
      btn.disabled    = false;
      btn.textContent = '✓ Confirmar Agendamento';
    }
  } catch (err) {
    showToast('Falha de conexão. Tente novamente.', 'error');
    btn.disabled    = false;
    btn.textContent = '✓ Confirmar Agendamento';
  }
});

// ── Seleção visual ao clicar nos cards ──
document.querySelectorAll('.service-option input').forEach(radio => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.service-option').forEach(o => o.classList.remove('selected'));
    radio.closest('.service-option').classList.add('selected');
  });
});

document.querySelectorAll('.team-option input').forEach(radio => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.team-option').forEach(o => o.classList.remove('selected'));
    radio.closest('.team-option').classList.add('selected');
    // Recarregar horários se data já estiver selecionada
    const dataInput = document.getElementById('data');
    if (dataInput.value) dataInput.dispatchEvent(new Event('change'));
  });
});

showStep(1);
