// Tema visual local: nenhuma preferência de tema é enviada ao MySQL.
const themeButtons = document.querySelectorAll('[data-theme-toggle]');
function applyTheme(theme) {
  const selected = theme === 'light' ? 'light' : 'dark';
  document.documentElement.dataset.theme = selected;
  const toLight = selected === 'dark';
  themeButtons.forEach(button => {
    button.setAttribute('aria-label', toLight ? 'Ativar modo claro' : 'Ativar modo escuro');
    button.setAttribute('aria-pressed', selected === 'light' ? 'true' : 'false');
    button.title = toLight ? 'Ativar modo claro' : 'Ativar modo escuro';
    const glyph = button.querySelector('.theme-glyph');
    const label = button.querySelector('.theme-label');
    if (glyph) glyph.textContent = toLight ? '☀' : '☾';
    if (label) label.textContent = toLight ? 'Modo claro' : 'Modo escuro';
  });
  const meta = document.getElementById('theme-color-meta');
  if (meta) meta.content = selected === 'light' ? '#f6f8fc' : '#0a1220';
}
applyTheme(document.documentElement.dataset.theme);
themeButtons.forEach(button => button.addEventListener('click', () => {
  const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  applyTheme(next);
  try { localStorage.setItem('fitzone-theme', next); } catch (e) { /* Sem armazenamento: tema vale só nesta página. */ }
}));

'use strict';
document.querySelectorAll('[data-open-modal]').forEach(button => {
  button.addEventListener('click', () => {
    const dialog = document.getElementById(button.dataset.openModal);
    if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
  });
});
document.querySelectorAll('[data-close-modal]').forEach(button => {
  button.addEventListener('click', () => {
    const dialog = document.getElementById(button.dataset.closeModal);
    if (dialog) dialog.close();
  });
});
document.querySelectorAll('dialog.modal').forEach(dialog => {
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
});
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});
const sidebarToggle = document.querySelector('[data-toggle-sidebar]');
if (sidebarToggle) sidebarToggle.addEventListener('click', () => document.querySelector('#sidebar')?.classList.toggle('open'));
document.querySelectorAll('[data-ai-suggest]').forEach(button => {
  button.addEventListener('click', () => {
    const field = document.querySelector('textarea[name="message"]');
    if (field && !field.disabled) { field.value = button.dataset.aiSuggest; field.focus(); }
  });
});
const chatThread=document.getElementById('chat-thread');
if (chatThread) chatThread.scrollTop=chatThread.scrollHeight;
const imgInputs=document.querySelectorAll('input[type="file"]');
imgInputs.forEach(input=>input.addEventListener('change',()=>{
  const file=input.files?.[0];
  if(file && file.size > 4*1024*1024) { alert('A imagem deve ter até 4 MB.'); input.value=''; }
}));

// Modal: montar treino em uma etapa, sem passar por vários formulários.
const quickList = document.getElementById('quick-exercises');
document.querySelector('[data-add-exercise]')?.addEventListener('click', () => {
  if (!quickList) return;
  const rows = quickList.querySelectorAll('.quick-exercise-row');
  if (rows.length >= 12) { alert('Máximo de 12 exercícios por rotina.'); return; }
  const clone = rows[0].cloneNode(true);
  clone.querySelectorAll('input').forEach(input => {
    if (input.name === 'sets_list[]') input.value = '3';
    else if (input.name === 'reps_list[]') input.value = '10';
    else if (input.name === 'rest_list[]') input.value = '60';
  });
  quickList.append(clone);
});
quickList?.addEventListener('click', event => {
  const button = event.target.closest('[data-remove-exercise]');
  if (!button) return;
  if (quickList.querySelectorAll('.quick-exercise-row').length <= 1) {
    alert('O treino precisa de pelo menos um exercício.'); return;
  }
  button.closest('.quick-exercise-row')?.remove();
});
// O total do dia é definido pelo servidor (MySQL CURDATE) e nunca soma dias anteriores.
// Se a aba permanecer aberta ao atravessar a meia-noite de São Paulo, atualiza a página.
const waterPanel = document.querySelector('[data-water-date]');
if (waterPanel) {
  function todaySaoPaulo() {
    const parts = new Intl.DateTimeFormat('en-US',{timeZone:'America/Sao_Paulo',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
    const get = type => parts.find(part => part.type===type)?.value || '';
    return `${get('year')}-${get('month')}-${get('day')}`;
  }
  const checkNewDay = () => {
    if (waterPanel.dataset.waterDate !== todaySaoPaulo()) window.location.reload();
  };
  setInterval(checkNewDay, 10000);
  window.addEventListener('focus',checkNewDay);
}

// Idade informativa ao editar a data de nascimento. O backend recalcula e valida.
const birthDateInput=document.querySelector('input[name="birth_date"]');
const displayAge=document.getElementById('onboarding-age');
if (birthDateInput && displayAge) birthDateInput.addEventListener('change',() => {
  const value=birthDateInput.value;
  if(!/^\d{4}-\d{2}-\d{2}$/.test(value)){displayAge.value='Data inválida';return;}
  const [year,month,day]=value.split('-').map(Number);
  const now=new Date();
  const parts=new Intl.DateTimeFormat('en-US',{timeZone:'America/Sao_Paulo',year:'numeric',month:'numeric',day:'numeric'}).formatToParts(now);
  const at=type=>Number(parts.find(x=>x.type===type)?.value||0);
  const age=at('year')-year-(at('month')<month||(at('month')===month&&at('day')<day)?1:0);
  displayAge.value=age>=0&&age<=110?`${age} anos`:'Data inválida';
});

// Central de solicitações: uma ação do aluno aparece no sino do administrador.
// Polling leve (12s), requer sessão ADM; não envia dados a terceiros.
const pendingWidget = document.querySelector('[data-pending-widget]');
if (pendingWidget) {
  const countEl = pendingWidget.querySelector('[data-pending-count]');
  let known = Number(pendingWidget.dataset.initialCount || 0);
  const setBadge = value => {
    if (countEl) {countEl.textContent = String(value); countEl.hidden = value <= 0;}
    pendingWidget.setAttribute('aria-label', `${value} solicitações de planos pendentes`);
  };
  const showAlert = value => {
    document.querySelector('.live-request-alert')?.remove();
    const toast = document.createElement('div');
    toast.className = 'live-request-alert';
    const message = document.createElement('span');
    message.textContent = `🔔 ${value} ${value === 1 ? 'solicitação aguardando aprovação' : 'solicitações aguardando aprovação'}`;
    const link = document.createElement('a');
    link.href = pendingWidget.href;
    link.textContent = 'Ver solicitações →';
    toast.append(message, link);
    document.body.append(toast);
    toast.addEventListener('click', () => toast.remove(), {once: true});
  };
  const checkRequests = async () => {
    if (document.hidden) return;
    try {
      const response = await fetch(pendingWidget.dataset.countUrl, {credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json'}});
      if (!response.ok) return;
      const json = await response.json();
      const count = Math.max(0,Number(json.pending) || 0);
      if (count > known) showAlert(count);
      known = count;
      setBadge(count);
    } catch (err) { /* Página continua funcional se conexão cair. */ }
  };
  setBadge(known);
  setInterval(checkRequests, 12000);
  document.addEventListener('visibilitychange', () => {if (!document.hidden) checkRequests();});
}

// Pedido de plano em formulário único: preço estimado com base em ofertas do MySQL.
const offerSelect = document.getElementById('plan-offer-select');
if (offerSelect) {
  const addonRow = document.getElementById('personal-addon-field');
  const addonBox = document.getElementById('personal-addon-checkbox');
  const totalLabel = document.getElementById('order-total');
  const moneyBR = value => new Intl.NumberFormat('pt-BR', {style:'currency',currency:'BRL'}).format(value);
  const updateOffer = () => {
    const option = offerSelect.selectedOptions?.[0];
    const isPlus = option?.dataset.plan === 'plus';
    if (addonRow) addonRow.hidden = !isPlus;
    if (addonBox && !isPlus) addonBox.checked = false;
    const price = Number(option?.dataset.price || 0);
    const months = Number(option?.dataset.months || 1);
    const addon = isPlus && addonBox?.checked ? 40 * months : 0;
    if (totalLabel) totalLabel.textContent = price > 0 ? `Valor da oferta: ${moneyBR(price + addon)}${months === 1 ? ' por mês' : ' no período (pagamento único)'}` : 'Escolha um plano para visualizar o valor.';
  };
  offerSelect.addEventListener('change', updateOffer);
  addonBox?.addEventListener('change', updateOffer);
  updateOffer();
}

// FIT ZONE v5 — onboarding leve para a rotina semanal de IA.
const wizard = document.getElementById('ai-workout-wizard');
if (wizard) {
  const form = document.getElementById('ai-workout-form');
  const stages = Array.from(wizard.querySelectorAll('[data-wizard-step]'));
  const indicators = Array.from(wizard.querySelectorAll('.wizard-step-dot'));
  const summary = wizard.querySelector('[data-workout-summary]');
  const loading = document.getElementById('ai-workout-loading');
  let stageIndex = 0;
  const setStep = next => {
    stageIndex = next;
    stages.forEach((stage,index) => { stage.hidden = index !== next; });
    indicators.forEach((dot,index) => dot.classList.toggle('active',index <= next));
    wizard.scrollTo({top:0,behavior:'smooth'});
  };
  const details = () => {
    const selected = form?.querySelector('[name="goal"]:checked');
    const n = Number(form?.querySelector('[name="training_days"]')?.value || 3);
    const goalName = selected?.closest('label')?.querySelector('b')?.textContent.trim() || 'seu objetivo';
    if (summary) summary.textContent = `${n} ${n===1?'dia':'dias'} de treino por semana, com foco em ${goalName.toLowerCase()}.`;
  };
  wizard.querySelector('[data-wizard-next]')?.addEventListener('click', () => {
    const checked = form?.querySelector('[name="goal"]:checked');
    if (!checked) {
      const first = form?.querySelector('[name="goal"]');
      first?.setCustomValidity('Escolha seu objetivo primeiro.');
      first?.reportValidity();
      return;
    }
    form?.querySelectorAll('[name="goal"]').forEach(radio => radio.setCustomValidity(''));
    const days = form?.querySelector('[name="training_days"]');
    if (days && !days.reportValidity()) return;
    details();
    setStep(1);
  });
  form?.querySelectorAll('[name="goal"]').forEach(radio => radio.addEventListener('change', () => {
    form.querySelectorAll('[name="goal"]').forEach(item => item.setCustomValidity(''));
    details();
  }));
  form?.querySelector('[name="training_days"]')?.addEventListener('change',details);
  wizard.querySelector('[data-wizard-back]')?.addEventListener('click', () => setStep(0));
  wizard.addEventListener('close', () => {
    if (loading) loading.hidden = true;
    if (form) form.removeAttribute('aria-busy');
    setStep(0);
  });
  form?.addEventListener('submit', event => {
    if (stageIndex===0) {
      event.preventDefault(); wizard.querySelector('[data-wizard-next]')?.click(); return;
    }
    if (!form.checkValidity()) return;
    stages.forEach(step => {step.hidden = true;});
    if (loading) loading.hidden = false;
    form.setAttribute('aria-busy','true');
    const submit = form.querySelector('[data-workout-submit]');
    if (submit) submit.disabled = true;
    const msg=loading?.querySelector('[data-loading-message]');
    if (msg) msg.textContent='Enviando suas preferências para a Groq...';
  });
}

// FIT ZONE v5 — chat responsivo em AJAX, com histórico salvo no PHP/MySQL.
const aiChatForm = document.getElementById('ai-chat-form');
if (aiChatForm) {
  const input = aiChatForm.querySelector('textarea[name="message"]');
  const button = aiChatForm.querySelector('button[type="submit"], button:not([type])');
  const thread = document.getElementById('chat-thread');
  const thinking = document.getElementById('ai-typing');
  const feedback = document.getElementById('ai-chat-feedback');
  let sending = false;
  const scrollToEnd = () => { if (thread) thread.scrollTop = thread.scrollHeight; };
  const addBubble = (role,content,time) => {
    if (!thread) return null;
    const bubble=document.createElement('div');
    bubble.className=`chat-message ${role==='user'?'from-user':'from-ai'}`;
    const heading=document.createElement('span');
    heading.textContent=role==='user'?'VOCÊ':'✦ FIT ZONE AI';
    const body=document.createElement('p');
    body.textContent=content;
    body.style.whiteSpace='pre-line';
    const timestamp=document.createElement('small');
    timestamp.textContent=time;
    bubble.append(heading,body,timestamp);
    thread.insertBefore(bubble,thinking);
    document.getElementById('chat-welcome')?.remove();
    scrollToEnd();
    return bubble;
  };
  aiChatForm.addEventListener('submit',async event => {
    if (!('fetch' in window)) return;
    event.preventDefault();
    if (sending || input?.disabled) return;
    const message=input?.value.trim();
    if (!message) {input?.focus();return;}
    sending=true;
    aiChatForm.setAttribute('aria-busy','true');
    if (button) {button.disabled=true;button.innerHTML='<span class="ai-button-spinner" aria-hidden="true"></span> Enviando';}
    if (feedback) {feedback.hidden=true;feedback.textContent='';}
    const pendingBubble=addBubble('user',message,new Intl.DateTimeFormat('pt-BR',{hour:'2-digit',minute:'2-digit'}).format(new Date()));
    if (thinking) thinking.hidden=false;
    input.value='';
    scrollToEnd();
    try {
      const data=new FormData(aiChatForm);
      data.set('message',message);
      data.set('ajax','1');
      // IMPORTANTE: existe um <input name="action"> no formulário.
      // Esse campo pode sobrescrever aiChatForm.action no DOM, fazendo o
      // fetch acessar uma URL incorreta e receber uma página HTML/404.
      const endpoint=aiChatForm.getAttribute('action');
      if (!endpoint) throw new Error('Endereço do chat não encontrado. Atualize a página.');
      const response=await fetch(endpoint,{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}});
      const contentType=(response.headers.get('content-type') || '').toLowerCase();
      if (!contentType.includes('application/json')) {
        if (response.redirected) throw new Error('Sua sessão pode ter expirado. Atualize a página e entre novamente.');
        if (response.status===404) throw new Error('O endereço do chat não foi encontrado (HTTP 404). Confira a instalação da Fit Zone.');
        if (response.status>=500) throw new Error('O servidor PHP retornou uma página de erro (HTTP '+response.status+'). Verifique o error.log do Apache.');
        throw new Error('O servidor retornou uma página em vez da resposta da IA (HTTP '+response.status+').');
      }
      let result;
      try { result=await response.json(); }
      catch (_) { throw new Error('O PHP retornou JSON inválido. Verifique o error.log do Apache.'); }
      if (!response.ok || !result || !result.ok) throw new Error(result?.error || 'Não foi possível receber a resposta.');
      if (thinking) thinking.hidden=true;
      addBubble('assistant',result.answer,result.time || 'Agora');
    } catch (error) {
      if (thinking) thinking.hidden=true;
      pendingBubble?.remove();
      if (feedback) {feedback.textContent=`${error.message || 'Sem conexão com a IA.'} Você pode tentar novamente.`;feedback.hidden=false;}
      // Restaura a pergunta para que o aluno possa repetir sem reescrever.
      input.value=message;
    } finally {
      sending=false;
      aiChatForm.removeAttribute('aria-busy');
      if (button) {button.disabled=false;button.textContent='Enviar ↗';}
      input?.focus();
      scrollToEnd();
    }
  });
  input?.addEventListener('keydown',event => {
    if (event.key==='Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      if (!sending) aiChatForm.requestSubmit();
    }
  });
  input?.addEventListener('input',() => {
    input.style.height='auto';
    input.style.height=Math.min(input.scrollHeight,154)+'px';
  });
}

// Animação de feedback também nos formulários padrão de geração de IA.
document.querySelectorAll('form').forEach(form => {
  const action = form.querySelector('input[name="action"]')?.value;
  if (action!=='ai_generate_meals') return;
  form.addEventListener('submit',() => {
    const btn=form.querySelector('button[type="submit"],button:not([type])');
    if (btn) {btn.disabled=true;btn.textContent='✧ Gerando sugestões...';}
  });
});
