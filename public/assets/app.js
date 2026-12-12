'use strict';

// Navegación lateral
const collapseButton = document.querySelector('.collapse-sidebar');
const mobileMenuButton = document.querySelector('.menu-toggle');
const sidebarClose = document.querySelector('.sidebar-close');
const navBackdrop = document.querySelector('.nav-backdrop');
const sidebar = document.querySelector('#sidebar');
const appShell = document.querySelector('.shell');
const mobileLayout = window.matchMedia('(max-width: 700px)');

function setSidebarCollapsed(collapsed) {
  document.body.classList.toggle('sidebar-collapsed', collapsed);
  if (collapseButton) {
    collapseButton.setAttribute('aria-expanded', String(!collapsed));
    const label = collapsed ? 'Expandir menú lateral' : 'Contraer menú lateral';
    collapseButton.setAttribute('aria-label', label);
    collapseButton.title = label;
  }
}

try {
  const saved = localStorage.getItem('cococho-sidebar-collapsed');
  if (saved === 'yes') {
    setSidebarCollapsed(true);
  }
} catch (e) {
  // localStorage no disponible
}

collapseButton?.addEventListener('click', () => {
  const isCollapsed = !document.body.classList.contains('sidebar-collapsed');
  setSidebarCollapsed(isCollapsed);
  try {
    localStorage.setItem('cococho-sidebar-collapsed', isCollapsed ? 'yes' : 'no');
  } catch (e) {}
});

function openMobileNavigation() {
  if (!mobileLayout.matches) return;
  document.body.classList.add('nav-open');
  mobileMenuButton?.setAttribute('aria-expanded', 'true');
  sidebar?.removeAttribute('inert');
  appShell?.setAttribute('inert', '');
  sidebarClose?.focus();
}

function closeMobileNavigation(restoreFocus = false) {
  if (!document.body.classList.contains('nav-open')) return;
  document.body.classList.remove('nav-open');
  mobileMenuButton?.setAttribute('aria-expanded', 'false');
  appShell?.removeAttribute('inert');
  if (mobileLayout.matches) sidebar?.setAttribute('inert', '');
  if (restoreFocus) mobileMenuButton?.focus();
}

function syncMobileNavigation() {
  if (mobileLayout.matches) {
    closeMobileNavigation();
    if (!document.body.classList.contains('nav-open')) sidebar?.setAttribute('inert', '');
  } else {
    document.body.classList.remove('nav-open');
    mobileMenuButton?.setAttribute('aria-expanded', 'false');
    sidebar?.removeAttribute('inert');
    appShell?.removeAttribute('inert');
  }
}

mobileMenuButton?.addEventListener('click', () => {
  if (document.body.classList.contains('nav-open')) {
    closeMobileNavigation(true);
  } else {
    openMobileNavigation();
  }
});

sidebarClose?.addEventListener('click', () => closeMobileNavigation(true));
navBackdrop?.addEventListener('click', () => closeMobileNavigation(true));

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') {
    closeMobileNavigation(true);
  }
});

mobileLayout.addEventListener('change', syncMobileNavigation);
syncMobileNavigation();

// Impresión de comprobante
document.querySelector('[data-print]')?.addEventListener('click', () => {
  window.print();
});

const flashError = document.querySelector('.notice.error[role="alert"]');
if (flashError) {
  flashError.setAttribute('tabindex', '-1');
  flashError.focus();
}

document.querySelectorAll('form').forEach((form) => {
  form.addEventListener('invalid', (event) => {
    if (event.target instanceof HTMLElement) {
      event.target.setAttribute('aria-invalid', 'true');
    }
  }, true);
  form.addEventListener('input', (event) => {
    const field = event.target;
    if (field instanceof HTMLElement && field.getAttribute('aria-invalid') === 'true' && field.checkValidity()) {
      field.removeAttribute('aria-invalid');
    }
  });
});

// Registrar venta
const saleForm = document.querySelector('#sale-form');
if (saleForm) {
  const linesBody = document.querySelector('#sale-lines');
  const productOptionsHtml = document.querySelector('#product-options')?.innerHTML || '';
  const clientSelect = document.querySelector('#client-select');
  const deliverySelect = document.querySelector('#delivery-select');
  const shippingBox = document.querySelector('#shipping-box');
  const shipRecipient = document.querySelector('#ship-recipient');
  const shipDni = document.querySelector('#ship-dni');
  const shipAddress = document.querySelector('#ship-address');
  const btnCopyClient = document.querySelector('#btn-copy-client');
  const summaryDelivery = document.querySelector('#summary-delivery');
  const warningEl = document.querySelector('#sale-warning');
  const confirmBtn = document.querySelector('#confirm-sale');
  const totalEl = document.querySelector('#sale-total');
  const weightEl = document.querySelector('#weight-total');
  const countEl = document.querySelector('#line-count');

  const parseScaled = (value, scale) => {
    const match = String(value).trim().match(/^(\d{1,6})(?:\.(\d+))?$/);
    if (!match || (match[2] || '').length > scale) return null;
    return Number(match[1]) * 10 ** scale + Number((match[2] || '').padEnd(scale, '0'));
  };

  const formatPEN = (cents) => {
    return new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' }).format(cents / 100);
  };

  function syncDeliveryMode() {
    const isShipping = deliverySelect?.value === 'shipping';
    if (shippingBox) {
      shippingBox.classList.toggle('active', isShipping);
      shippingBox.hidden = !isShipping;
      shippingBox.inert = !isShipping;
    }
    if (summaryDelivery) {
      summaryDelivery.textContent = isShipping ? 'Envío a domicilio' : 'En local';
      summaryDelivery.className = isShipping ? 'summary-badge shipping' : 'summary-badge local';
    }
    if (shipRecipient) shipRecipient.required = isShipping;
    if (shipDni) shipDni.required = isShipping;
    if (shipAddress) shipAddress.required = isShipping;
    update();
  }

  deliverySelect?.addEventListener('change', syncDeliveryMode);

  btnCopyClient?.addEventListener('click', () => {
    const opt = clientSelect?.selectedOptions[0];
    if (!opt || !opt.value) {
      if (warningEl) warningEl.textContent = 'Seleccione primero un cliente para copiar sus datos.';
      return;
    }
    if (opt.dataset.name && shipRecipient) {
      shipRecipient.value = opt.dataset.name;
    }
    if (opt.dataset.document && shipDni) {
      const doc = opt.dataset.document.trim();
      if (/^\d{8}$/.test(doc)) {
        shipDni.value = doc;
      }
    }
    if (opt.dataset.address && shipAddress) {
      shipAddress.value = opt.dataset.address;
    }
    update();
  });

  function update() {
    let grandTotalCents = 0;
    let totalWeightGrams = 0;
    let error = '';
    const seenProducts = new Set();
    const rows = linesBody.querySelectorAll('tr');

    if (rows.length === 0) {
      error = 'Agregue al menos un producto a la venta.';
    }

    rows.forEach((row) => {
      const select = row.querySelector('select[name="product_id[]"]');
      const opt = select?.selectedOptions[0];
      const qtyInput = row.querySelector('input[name="quantity[]"]');
      const priceInput = row.querySelector('input[name="price[]"]');
      const lineTotalCell = row.querySelector('.line-total');

      const qty = parseScaled(qtyInput?.value, 3);
      const price = parseScaled(priceInput?.value, 2);

      if (!select?.value) {
        error = 'Seleccione una variedad de café en cada fila.';
      } else if (seenProducts.has(select.value)) {
        error = 'Cada producto debe aparecer una sola vez en la venta.';
      }
      if (select?.value) seenProducts.add(select.value);

      if (qty === null || price === null || qty <= 0 || price <= 0) {
        if (!error) error = 'Complete cantidades y precios con valores válidos mayores a cero.';
      }

      if (opt?.dataset.stock && qty !== null) {
        const availableStock = parseScaled(opt.dataset.stock, 3);
        if (availableStock !== null && qty > availableStock) {
          error = `Stock insuficiente para ${opt.dataset.name || 'el producto'}. Disponible: ${opt.dataset.stock} kg.`;
        }
      }

      const subtotalCents = (qty !== null && price !== null) ? Math.floor((qty * price + 500) / 1000) : 0;
      if (lineTotalCell) lineTotalCell.textContent = formatPEN(subtotalCents);
      grandTotalCents += subtotalCents;
      totalWeightGrams += (qty || 0);

      // Sincronizar estado visual de los chips de presentación
      const presetBtns = row.querySelectorAll('.chip-btn');
      const currentQty = qtyInput?.value;
      presetBtns.forEach((btn) => {
        const btnQty = btn.dataset.qty;
        if (btnQty) {
          const presetCents = price !== null ? Math.floor((parseScaled(btnQty, 3) * price + 500) / 1000) : 0;
          btn.title = `${Math.round(Number(btnQty) * 1000)} g a ${formatPEN(presetCents)}`;
        }
        const matches = btnQty ? btnQty === currentQty : Boolean(btn.dataset.custom);
        btn.classList.toggle('active', matches);
      });
    });

    // Validar datos de cliente
    if (!clientSelect?.value) {
      if (!error) error = 'Seleccione un cliente para la venta.';
    }

    // Validar datos de envío si corresponde
    if (deliverySelect?.value === 'shipping') {
      const rec = shipRecipient?.value.trim() || '';
      const dni = shipDni?.value.trim() || '';
      const addr = shipAddress?.value.trim() || '';
      if (!rec || !addr || !/^\d{8}$/.test(dni)) {
        if (!error) error = 'Para envíos a domicilio, ingrese nombre completo, DNI de 8 dígitos y dirección.';
      }
    }

    if (totalEl) totalEl.textContent = formatPEN(grandTotalCents);
    if (weightEl) weightEl.textContent = (totalWeightGrams / 1000).toFixed(3) + ' kg';
    if (countEl) countEl.textContent = String(rows.length);
    if (warningEl) warningEl.textContent = error;
    if (confirmBtn) confirmBtn.disabled = Boolean(error) || grandTotalCents <= 0;

    return !error && grandTotalCents > 0;
  }

  function addSaleLine(data) {
    if (linesBody.children.length >= 50) return;
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>
        <select name="product_id[]" aria-label="Variedad de café" required class="sale-product-select">
          <option value="">Seleccionar café</option>
          ${productOptionsHtml}
        </select>
      </td>
      <td>
        <div class="row-preset-chips">
          <button type="button" class="chip-btn" data-qty="0.250" title="250 g">250g</button>
          <button type="button" class="chip-btn" data-qty="0.500" title="500 g">500g</button>
          <button type="button" class="chip-btn" data-qty="1.000" title="1 kg">1kg</button>
          <button type="button" class="chip-btn" data-custom="1" title="Peso libre">Libre</button>
        </div>
      </td>
      <td>
        <input type="number" name="quantity[]" aria-label="Kilogramos" min="0.001" max="999999.999" step="0.001" value="0.250" required class="qty-field">
      </td>
      <td>
        <input type="number" name="price[]" aria-label="Precio por kilogramo" min="0.01" max="999999.99" step="0.01" required class="price-field">
      </td>
      <td class="numeric line-total strong">S/ 0.00</td>
      <td>
        <button type="button" class="remove-line-btn" aria-label="Quitar producto" title="Quitar">×</button>
      </td>
    `;
    linesBody.appendChild(row);

    const select = row.querySelector('select[name="product_id[]"]');
    const qtyInput = row.querySelector('input[name="quantity[]"]');
    const priceInput = row.querySelector('input[name="price[]"]');
    const chips = row.querySelectorAll('.chip-btn');
    const removeBtn = row.querySelector('.remove-line-btn');

    if (data) {
      if (data.id) select.value = data.id;
      if (data.quantity) qtyInput.value = data.quantity;
      if (data.price) priceInput.value = data.price;
    } else {
      const firstOpt = [...select.options].slice(1).find((opt) => !opt.disabled);
      if (firstOpt) {
        select.value = firstOpt.value;
        priceInput.value = firstOpt.dataset.price || '';
      }
    }

    select.addEventListener('change', () => {
      const opt = select.selectedOptions[0];
      if (opt?.dataset.price) {
        priceInput.value = opt.dataset.price;
      }
      update();
    });

    chips.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (btn.dataset.qty) {
          qtyInput.value = btn.dataset.qty;
          const opt = select.selectedOptions[0];
          priceInput.value = opt?.dataset.price || '';
        }
        update();
      });
    });

    removeBtn.addEventListener('click', () => {
      row.remove();
      update();
    });

    update();
  }

  // Atajos rápidos de la barra superior del catálogo
  document.querySelectorAll('.btn-quick-add').forEach((btn) => {
    btn.addEventListener('click', () => {
      const prodId = btn.dataset.id;
      const qty = btn.dataset.qty;
      const price = btn.dataset.price || '';

      let existingRow = null;
      linesBody.querySelectorAll('tr').forEach((r) => {
        const s = r.querySelector('select[name="product_id[]"]');
        if (s && s.value === prodId) existingRow = r;
      });

      if (existingRow) {
        const qInput = existingRow.querySelector('input[name="quantity[]"]');
        const pInput = existingRow.querySelector('input[name="price[]"]');
        const current = parseScaled(qInput?.value, 3);
        const added = parseScaled(qty, 3);
        if (qInput && current !== null && added !== null) {
          qInput.value = ((current + added) / 1000).toFixed(3);
        }
        if (pInput) pInput.value = price;
        update();
      } else {
        // Si hay una fila única vacía, úsala; de lo contrario agrega una nueva
        const rows = linesBody.querySelectorAll('tr');
        if (rows.length === 1 && !rows[0].querySelector('select[name="product_id[]"]').value) {
          const r = rows[0];
          r.querySelector('select[name="product_id[]"]').value = prodId;
          r.querySelector('input[name="quantity[]"]').value = qty;
          r.querySelector('input[name="price[]"]').value = price;
          update();
        } else {
          addSaleLine({ id: prodId, quantity: qty, price: price });
        }
      }
    });
  });

  // Cargar líneas previas (en caso de error de validación o una fila inicial)
  try {
    const rawPrevious = document.querySelector('#previous-lines')?.dataset.lines;
    const previous = rawPrevious ? JSON.parse(rawPrevious) : [];
    if (previous.length > 0) {
      previous.forEach((p) => addSaleLine(p));
    } else {
      addSaleLine();
    }
  } catch (e) {
    addSaleLine();
  }

  document.querySelector('#add-line')?.addEventListener('click', () => addSaleLine());

  saleForm.addEventListener('input', update);
  saleForm.addEventListener('change', update);

  saleForm.addEventListener('submit', (event) => {
    if (!update()) {
      event.preventDefault();
      return;
    }
    if (confirmBtn) {
      confirmBtn.disabled = true;
      confirmBtn.textContent = 'Guardando venta…';
    }
  });

  syncDeliveryMode();
}

const helpPanel=document.querySelector('#assistant-panel'),helpLaunch=document.querySelector('#assistant-launch');
if(helpPanel){const answers=JSON.parse(helpPanel.dataset.answers),answer=document.querySelector('#assistant-answer');function toggleHelp(open){helpPanel.hidden=!open;helpLaunch.setAttribute('aria-expanded',String(open));if(open)document.querySelector('#assistant-query').focus();else helpLaunch.focus();}helpLaunch.addEventListener('click',()=>toggleHelp(helpPanel.hidden));document.querySelector('#assistant-close').addEventListener('click',()=>toggleHelp(false));document.querySelectorAll('[data-help-topic]').forEach(b=>b.addEventListener('click',()=>{answer.textContent=answers[b.dataset.helpTopic];}));document.querySelector('#assistant-query').addEventListener('local-help',event=>{const text=event.target.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');const topics=[['usuarios',/usuario|operador|personal|cuenta nueva|administrador/],['contrasena',/contrasena|clave|password/],['clientes',/cliente|historial de compra/],['comprobante',/comprobante|imprim|boleta|pdf/],['vender',/como.*vend|como.*venta|registr.*venta|hacer.*venta/],['stock',/stock|existencia|disponib|kilo/],['ventas',/venta|vend|ingreso de hoy/],['precios',/precio|presentacion|cuesta|250|500/],['envios',/envio|dni|destinatario|domicilio/],['inventario',/entrada|merma|inventario|movimiento/],['reportes',/reporte|csv|respaldo/]];const match=topics.find(([,regex])=>regex.test(text));answer.textContent=match?answers[match[0]]:'Selecciona uno de los temas disponibles. Puedo ayudarte con stock, ventas, presentaciones, envíos, inventario y reportes.';});document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!helpPanel.hidden)toggleHelp(false);});}

const assistantSend=document.querySelector('#assistant-send'),assistantQuery=document.querySelector('#assistant-query');
if(assistantSend){
 assistantSend.addEventListener('click',async()=>{
  const message=assistantQuery.value.trim();if(!message || assistantSend.disabled)return;
  const output=document.querySelector('#assistant-answer');assistantSend.disabled=true;assistantSend.textContent='Consultando…';output.textContent='Estoy preparando tu respuesta…';
  try{const response=await fetch('index.php?r=assistant.ask',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({csrf:helpPanel.dataset.csrf,message})});const data=await response.json();output.textContent=data.answer||data.error||'No hubo respuesta.';}
  catch{output.textContent='No se pudo conectar con el asistente. Recarga la página si tu sesión ha vencido.';}
  finally{assistantSend.disabled=false;assistantSend.textContent='Preguntar';}
 });
 assistantQuery.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();assistantSend.click();}});
}

const welcomeTitle=document.querySelector('.welcome-typewriter');
if(welcomeTitle && !window.matchMedia('(prefers-reduced-motion: reduce)').matches && document.documentElement.dataset.motion!=='reduced'){
 const phrases=[['Un buen café.','Un gran día por delante.'],['Cada taza cuenta.','Cada logro también.'],['El aroma nos inspira.','Tu esfuerzo nos mueve.'],['De nuestro origen,','a nuevas oportunidades.'],['Hoy es un buen día','para seguir creciendo.']];
 const lines=[...welcomeTitle.querySelectorAll('.type-line')];let phraseIndex=0,lineIndex=0,charIndex=0;
 function schedule(fn,delay){setTimeout(()=>{if(!document.contains(welcomeTitle))return;if(document.hidden){schedule(fn,800);return;}fn();},delay);}
 function startPhrase(){welcomeTitle.classList.remove('phrase-fade');lines.forEach(line=>{line.textContent='';line.classList.remove('typing');});lineIndex=0;charIndex=0;typePhrase();}
 function typePhrase(){if(document.documentElement.dataset.motion==='reduced'){welcomeTitle.classList.remove('phrase-fade');lines[0].textContent='Un buen café.';lines[1].textContent='Un gran día por delante.';return;}const line=lines[lineIndex],text=phrases[phraseIndex][lineIndex];line.classList.add('typing');line.textContent=text.slice(0,++charIndex);if(charIndex<text.length){schedule(typePhrase,55);return;}line.classList.remove('typing');if(++lineIndex<lines.length){charIndex=0;schedule(typePhrase,180);}else{schedule(()=>{welcomeTitle.classList.add('phrase-fade');schedule(()=>{phraseIndex=(phraseIndex+1)%phrases.length;startPhrase();},450);},5200);}}
 schedule(startPhrase,250);
}


// Indicadores: animar una sola vez al entrar en pantalla, conservando el valor final.
if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches && document.documentElement.dataset.motion!=='reduced'){
 const counters=document.querySelectorAll('.page-dashboard .count-up');
 const animateCounter=element=>{const target=Number(element.dataset.value),decimals=Number(element.dataset.decimals||0),prefix=element.dataset.prefix||'';if(!Number.isFinite(target))return;const original=element.textContent;const parent=element.parentElement;parent.setAttribute('aria-label',parent.textContent.trim());element.setAttribute('aria-hidden','true');const format=n=>prefix+n.toLocaleString('en-US',{minimumFractionDigits:decimals,maximumFractionDigits:decimals});let start=null;element.textContent=format(0);function tick(now){start??=now;const progress=Math.min((now-start)/1250,1),eased=1-Math.pow(1-progress,3);element.textContent=progress===1?original:format(target*eased);if(progress<1)requestAnimationFrame(tick);}requestAnimationFrame(tick);};
 if('IntersectionObserver' in window){const observer=new IntersectionObserver(entries=>{entries.forEach(entry=>{if(entry.isIntersecting){observer.unobserve(entry.target);animateCounter(entry.target);}});},{threshold:.25});counters.forEach(element=>observer.observe(element));}else counters.forEach(animateCounter);
}

const coffeeHoverButton=document.querySelector('#assistant-launch'),coffeeGreeting=coffeeHoverButton?.querySelector('.cafecito-greeting');
if(coffeeHoverButton && coffeeGreeting){const greet=()=>coffeeGreeting.textContent='¡Aquí estoy!';const rest=()=>coffeeGreeting.textContent='¿Te ayudo?';coffeeHoverButton.addEventListener('mouseenter',greet);coffeeHoverButton.addEventListener('mouseleave',rest);coffeeHoverButton.addEventListener('focus',greet);coffeeHoverButton.addEventListener('blur',rest);}
