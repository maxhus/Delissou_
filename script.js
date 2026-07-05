(function(){
  const body = document.body;
  const buttons = document.querySelectorAll('.switcher button');
  let coulissesUnlocked = false;

  const gateOverlay = document.getElementById('gateOverlay');
  const gateForm = document.getElementById('gateForm');
  const gatePassword = document.getElementById('gatePassword');
  const gateError = document.getElementById('gateError');
  const gateCancel = document.getElementById('gateCancel');

  function switchTo(mode){
    body.className = 'mode-' + mode;
    buttons.forEach(b=>{
      b.classList.toggle('active', b.dataset.mode===mode);
      b.setAttribute('aria-selected', b.dataset.mode===mode ? 'true':'false');
    });
  }

  function openGate(){
    gateError.style.display = 'none';
    gatePassword.value = '';
    gateOverlay.classList.add('open');
    setTimeout(()=>gatePassword.focus(), 50);
  }
  function closeGate(){ gateOverlay.classList.remove('open'); }

  buttons.forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const mode = btn.dataset.mode;
      if(mode === 'coulisses' && !coulissesUnlocked){
        openGate();
        return;
      }
      switchTo(mode);
    });
  });

  const ADMIN_PASSWORD = 'delissou2026';

  if(gateForm){
    gateForm.addEventListener('submit', (e)=>{
      e.preventDefault();
      if(gatePassword.value === ADMIN_PASSWORD){
        coulissesUnlocked = true;
        closeGate();
        switchTo('coulisses');
      }else{
        gateError.style.display = 'block';
        gatePassword.value = '';
        gatePassword.focus();
      }
    });
  }
  if(gateCancel){ gateCancel.addEventListener('click', closeGate); }
  if(gateOverlay){
    gateOverlay.addEventListener('click', (e)=>{ if(e.target===gateOverlay) closeGate(); });
  }

  function formatCFA(value, suffix = '') {
    const number = Number(value) || 0;
    const formatted = number.toLocaleString('fr-FR');
    return `${formatted} CFA${suffix ? ' ' + suffix : ''}`;
  }

  async function loadMenu() {
    const response = await fetch('api/menu.php');
    if (!response.ok) {
      throw new Error('Impossible de charger le menu.');
    }
    return response.json();
  }

  async function addOrder(order) {
    const response = await fetch('api/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(order),
    });
    const json = await response.json();
    if (!response.ok) {
      throw new Error(json.error || 'Erreur lors de l\'envoi de la commande.');
    }
    return json;
  }

  function getCurrentWeekDates() {
    const labels = ['lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'];
    const today = new Date();
    const day = today.getDay();
    const monday = new Date(today);
    monday.setDate(today.getDate() - ((day + 6) % 7));
    return labels.reduce((acc, label, index) => {
      const d = new Date(monday);
      d.setDate(monday.getDate() + index);
      acc[label] = d.toISOString().slice(0, 10);
      return acc;
    }, {});
  }

  async function loadSales() {
    const response = await fetch('api/sales.php');
    if (!response.ok) {
      return null;
    }
    const json = await response.json();
    return json.sales || null;
  }

  async function saveSales(sales) {
    const response = await fetch('api/sales.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ sales }),
    });
    const json = await response.json();
    if (!response.ok) {
      throw new Error(json.error || 'Impossible d\'enregistrer les ventes.');
    }
    return json;
  }

  // ================= Menu rendering (source: API / database) =================
  function packIcon(id){
    const icons = {
      crepes: '<path d="M13 22c0-5 5-9 11-9s11 4 11 9-5 9-11 9-11-4-11-9z" fill="none" stroke="#E5266E" stroke-width="2.4"/>',
      beignets: '<circle cx="24" cy="24" r="11" fill="none" stroke="#E5266E" stroke-width="2.4"/>',
      mixte: '<path d="M14 18h20M14 24h20M14 30h20" stroke="#E5266E" stroke-width="2.4" stroke-linecap="round"/>',
      boisson: '<path d="M24 14v20M18 20l6-6 6 6" fill="none" stroke="#E5266E" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
    };
    return '<svg class="card-icon" viewBox="0 0 48 48"><circle cx="24" cy="24" r="22" fill="#FDE3ED"/>' + (icons[id]||icons.beignets) + '</svg>';
  }

  let currentMenu = null;

  function renderMenu(menu){
    currentMenu = menu;
    const bestBox = document.getElementById('bestsellerBox');
    if(bestBox){
      bestBox.innerHTML =
        '<div><span class="ribbon">★ Pack best seller</span>' +
        '<h3>' + menu.bestseller.label + '</h3>' +
        '<p>' + menu.bestseller.note + '</p></div>' +
        '<div class="price">' + formatCFA(menu.bestseller.price) + '</div>';
    }

    const packsGrid = document.getElementById('packsGrid');
    if(packsGrid){
      packsGrid.innerHTML = menu.packs.map(pack =>
        '<div class="card">' + packIcon(pack.id) +
        '<h4>' + pack.title + '</h4><ul>' +
        pack.items.map(it => '<li>' + it.label + ' <b>' + formatCFA(it.price) + '</b></li>').join('') +
        '</ul></div>'
      ).join('');
    }

    const uaGrid = document.getElementById('uniteAnniversaireGrid');
    if(uaGrid){
      uaGrid.innerHTML =
        '<div class="card"><h4>' + menu.unite.title + '</h4><ul>' +
        menu.unite.items.map(it => '<li>' + it.label + ' <b>' + formatCFA(it.price) + '</b></li>').join('') +
        '</ul></div>' +
        '<div class="card"><h4>🎂 ' + menu.anniversaire.title + '</h4>' +
        '<p style="font-size:.82rem;opacity:.65;margin:-6px 0 12px;">' + menu.anniversaire.note + '</p><ul>' +
        menu.anniversaire.items.map(it => '<li>' + it.label + ' <b>' + formatCFA(it.price, it.plus) + '</b></li>').join('') +
        '</ul><p style="font-size:.8rem;opacity:.6;margin-top:10px;">Parfums : ' + menu.anniversaire.parfums + '</p></div>';
    }

    const boissonsGrid = document.getElementById('boissonsGrid');
    if(boissonsGrid){
      boissonsGrid.innerHTML =
        '<div class="card"><h4>☕ Boissons chaudes</h4><ul>' +
        menu.boissons.chaudes.map(it => '<li>' + it.label + ' <b>' + formatCFA(it.price) + '</b></li>').join('') +
        '</ul></div>' +
        '<div class="card"><h4>🧃 Jus frais</h4><ul>' +
        menu.boissons.jus.map(it => '<li>' + it.label + ' <b>' + formatCFA(it.price) + '</b></li>').join('') +
        '</ul></div>' +
        '<div class="card"><h4>🥤 Boissons simples</h4><ul>' +
        menu.boissons.simples.map(it => '<li>' + it.label + ' <b>' + formatCFA(it.price) + '</b></li>').join('') +
        '</ul></div>';
    }

    renderOrderProducts(menu);
  }

  function renderOrderProducts(menu) {
    const container = document.getElementById('orderProducts');
    if (!container) return;

    const groups = [];

    if (menu.packs.length) {
      groups.push({ title: 'Packs', items: menu.packs.flatMap(pack => pack.items) });
    }
    if (menu.unite.items.length) {
      groups.push({ title: menu.unite.title, items: menu.unite.items });
    }
    if (menu.anniversaire.items.length) {
      groups.push({ title: menu.anniversaire.title, items: menu.anniversaire.items });
    }
    if (menu.boissons.chaudes.length) {
      groups.push({ title: 'Boissons chaudes', items: menu.boissons.chaudes });
    }
    if (menu.boissons.jus.length) {
      groups.push({ title: 'Jus frais', items: menu.boissons.jus });
    }
    if (menu.boissons.simples.length) {
      groups.push({ title: 'Boissons simples', items: menu.boissons.simples });
    }

    container.innerHTML = groups.map(group =>
      '<div class="order-product-group"><h4>' + group.title + '</h4>' +
      group.items.map(item =>
        '<label class="product-row">' +
          '<span class="product-label"><span>' + item.label + '</span><span class="product-price">' + formatCFA(item.price) + '</span></span>' +
          '<input type="number" min="0" value="0" class="product-qty" data-product-id="' + item.id + '" aria-label="Quantité ' + item.label + '">' +
        '</label>'
      ).join('') +
      '</div>'
    ).join('');
  }

  function getSelectedOrderItems() {
    return Array.from(document.querySelectorAll('.product-qty'))
      .map(input => ({
        id: parseInt(input.dataset.productId, 10),
        qty: Math.max(0, parseInt(input.value, 10) || 0),
      }))
      .filter(item => item.qty > 0);
  }

  function buildOrderMessage(items, details) {
    const lines = items.map(item => item.qty + '× ' + currentMenuItemsLabel(item.id));
    if (details) {
      lines.push('Infos : ' + details);
    }
    return lines.join('\n');
  }

  function currentMenuItemsLabel(productId) {
    if (!currentMenu) return '';
    const allItems = [
      ...currentMenu.packs.flatMap(pack => pack.items),
      ...currentMenu.unite.items,
      ...currentMenu.anniversaire.items,
      ...currentMenu.boissons.chaudes,
      ...currentMenu.boissons.jus,
      ...currentMenu.boissons.simples,
    ];
    const item = allItems.find(i => parseInt(i.id, 10) === productId);
    return item ? item.label : '';
  }

  loadMenu().then(renderMenu).catch((error)=>{
    console.error(error);
  });

  // ================= Order form =================
  const orderForm = document.getElementById('orderForm');
  const orderConfirm = document.getElementById('orderConfirm');
  if(orderForm){
    orderForm.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const nom = document.getElementById('ordNom').value.trim();
      const telephone = document.getElementById('ordTel').value.trim();
      const details = document.getElementById('ordDetails').value.trim();
      const items = getSelectedOrderItems();

      if(!nom || !telephone){
        orderConfirm.textContent = 'Merci d\'indiquer votre nom et votre téléphone.';
        orderConfirm.classList.add('show');
        return;
      }
      if(items.length === 0 && !details){
        orderConfirm.textContent = 'Sélectionnez au moins un produit ou décrivez votre commande.';
        orderConfirm.classList.add('show');
        return;
      }

      orderConfirm.textContent = 'Enregistrement de votre commande…';
      orderConfirm.classList.add('show');

      try{
        await addOrder({ nom, telephone, details, items });
        orderConfirm.textContent = 'Commande enregistrée ✓ Ouverture de WhatsApp…';
      } catch (error) {
        orderConfirm.textContent = 'Erreur lors de l\'enregistrement, la commande sera tout de même envoyée par WhatsApp.';
        console.error(error);
      }

      const message = 'Bonjour Delissou ! Je suis ' + nom + ' (' + telephone + ').\n' + buildOrderMessage(items, details);
      const waUrl = 'https://wa.me/2250749123456?text=' + encodeURIComponent(message);
      orderForm.reset();
      window.open(waUrl, '_blank', 'noopener');
    });
  }

  // ================= Margin calculator =================
  // Reference points from the batch log: [tours, gateaux, depense, gains]
  const points = [
    {t:2, g:25, d:3150, gain:1000},
    {t:4, g:50, d:6600, gain:2000},
    {t:6, g:75, d:9750, gain:3000},
    {t:8, g:100, d:13200, gain:4000},
    {t:10, g:125, d:15000, gain:5000}
  ];
  function interp(t){
    if(t<=points[0].t){
      const ratio = t/points[0].t;
      return {g: points[0].g*ratio, d: points[0].d*ratio, gain: points[0].gain*ratio};
    }
    for(let i=0;i<points.length-1;i++){
      const a=points[i], b=points[i+1];
      if(t>=a.t && t<=b.t){
        const ratio = (t-a.t)/(b.t-a.t);
        return {
          g: a.g + (b.g-a.g)*ratio,
          d: a.d + (b.d-a.d)*ratio,
          gain: a.gain + (b.gain-a.gain)*ratio
        };
      }
    }
    const last = points[points.length-1];
    const prev = points[points.length-2];
    const perTour = {g:(last.g-prev.g)/(last.t-prev.t), d:(last.d-prev.d)/(last.t-prev.t), gain:(last.gain-prev.gain)/(last.t-prev.t)};
    const extra = t-last.t;
    return {g: last.g+perTour.g*extra, d: last.d+perTour.d*extra, gain: last.gain+perTour.gain*extra};
  }
  function fmt(n){ return Math.round(n).toLocaleString('fr-FR'); }

  const toursRange = document.getElementById('toursRange');
  const toursVal = document.getElementById('toursVal');
  const resGateaux = document.getElementById('resGateaux');
  const resDepense = document.getElementById('resDepense');
  const resGains = document.getElementById('resGains');
  const extrasNote = document.getElementById('extrasNote');

  function updateCalc(){
    const t = parseInt(toursRange.value,10);
    const r = interp(t);
    toursVal.textContent = t + (t>1 ? ' tours':' tour');
    resGateaux.textContent = fmt(r.g);
    resDepense.textContent = fmt(r.d) + ' CFA';
    resGains.textContent = fmt(r.gain) + ' CFA';
    extrasNote.style.display = t>=4 ? 'block' : 'none';
  }
  if(toursRange){
    toursRange.addEventListener('input', updateCalc);
    updateCalc();
  }

  // ================= Weekly sales tracker =================
  const dayInputs = document.querySelectorAll('#weekGrid input');
  const weekTotal = document.getElementById('weekTotal');
  const saveNote = document.getElementById('saveNote');

  function computeTotal(){
    let total = 0;
    dayInputs.forEach(inp=>{ total += parseInt(inp.value,10) || 0; });
    weekTotal.textContent = total.toLocaleString('fr-FR') + ' CFA';
  }

  let saveTimer = null;
  async function saveWeek(){
    const weekDates = getCurrentWeekDates();
    const sales = {};
    dayInputs.forEach(inp=>{
      const date = weekDates[inp.dataset.day];
      sales[date] = { amount: parseInt(inp.value, 10) || 0, note: '' };
    });
    try {
      await saveSales(sales);
      saveNote.textContent = 'Enregistré ✓';
    } catch (error) {
      console.error(error);
      saveNote.textContent = 'Impossible d\'enregistrer dans la base. Vérifiez la connexion.';
    }
  }

  async function loadWeek(){
    const sales = await loadSales();
    const weekDates = getCurrentWeekDates();
    if (sales) {
      dayInputs.forEach(inp=>{
        const date = weekDates[inp.dataset.day];
        if (sales[date] !== undefined) {
          inp.value = sales[date].amount ?? 0;
        }
      });
    }
    computeTotal();
  }

  dayInputs.forEach(inp=>{
    inp.addEventListener('input', ()=>{
      computeTotal();
      clearTimeout(saveTimer);
      saveNote.textContent = 'Enregistrement…';
      saveTimer = setTimeout(saveWeek, 500);
    });
  });

  if(dayInputs.length) loadWeek();
})();
