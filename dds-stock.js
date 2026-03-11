// ════════════════════════════════════════
// API HELPER
// ════════════════════════════════════════
const API_URL = 'api.php';

async function api(action, data = null) {
  const opts = data
    ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) }
    : { method: 'GET' };
  const res = await fetch(`${API_URL}?action=${action}`, opts);
  if (res.status === 401) { window.location.href = 'login.php'; return null; }
  if (!res.ok) throw new Error(`Erreur serveur: ${res.status}`);
  return res.json();
}

async function logout() {
  try { await fetch('api.php?action=logout', { method: 'POST' }); } catch(e) {}
  window.location.href = 'login.php';
}

// ════════════════════════════════════════
// STATE (chargé depuis la DB)
// ════════════════════════════════════════
let DDS_PRODUCTS = [];
let stock        = {};
let doctors      = [];
let history      = [];
let invoices     = [];
let currentDocId  = null;
let editingDocId  = null;

async function init() {
  try {
    const [products, docs, hist, invs] = await Promise.all([
      api('get_products'),
      api('get_doctors'),
      api('get_history'),
      api('get_invoices'),
    ]);
    DDS_PRODUCTS = products.map(p => ({ ...p, id: +p.id, price: +p.price }));
    stock        = {};
    DDS_PRODUCTS.forEach(p => { stock[p.id] = +(p.stock_qty ?? 0); });
    doctors  = docs.map(d => ({ ...d, id: +d.id }));
    history  = hist;
    invoices = invs;
    renderDashboard();
    renderStock();
  } catch (e) {
    console.error(e);
    showToast('❌ Erreur connexion base de données — vérifiez XAMPP & la DB', 'error');
  }
}

// ════════════════════════════════════════
// NAVIGATION
// ════════════════════════════════════════
function goPage(page, btn) {
  document.querySelectorAll('[id^=page-]').forEach(el => el.style.display = 'none');
  document.getElementById('page-' + page).style.display = 'block';
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const renders = {
    dashboard: renderDashboard, stock: renderStock, doctors: renderDoctors,
    dispatch: renderDispatch, history: renderHistory, invoices: renderInvoices
  };
  if (renders[page]) renders[page]();
}

// ════════════════════════════════════════
// STOCK
// ════════════════════════════════════════
function getStockStatus(qty) {
  if (qty <= 0) return { label: 'Épuisé',    cls: 'chip-red'   };
  if (qty <= 3) return { label: 'Stock Bas', cls: 'chip-amber' };
  return              { label: 'En Stock',   cls: 'chip-green' };
}

function renderStock(list) {
  const data = list || DDS_PRODUCTS;
  document.getElementById('stock-sub').textContent = `${data.length} produits`;
  document.getElementById('stock-table').innerHTML = data.map(p => {
    const qty = stock[p.id] || 0;
    const st  = getStockStatus(qty);
    return `<tr>
      <td><div class="prod-cell">
        <div class="prod-thumb"><img src="${p.img}" onerror="this.style.display='none'"></div>
        <div><div class="prod-name">${p.name}</div><div class="prod-cat">#${p.id}</div></div>
      </div></td>
      <td><span class="chip chip-blue" style="font-size:11px;">${p.cat}</span></td>
      <td><span class="price-cell">${p.price.toLocaleString('fr-TN')} TND</span></td>
      <td><span class="qty-num">${qty}</span></td>
      <td><span class="chip ${st.cls}">${st.label}</span></td>
      <td><div class="action-row">
        <button class="btn btn-ghost btn-xs" onclick="quickAddStock(${p.id})">+ Stock</button>
      </div></td>
    </tr>`;
  }).join('');
}

function filterStock() {
  const q   = document.getElementById('s-search').value.toLowerCase();
  const cat = document.getElementById('s-cat').value;
  const st  = document.getElementById('s-status').value;
  const filtered = DDS_PRODUCTS.filter(p => {
    const qty    = stock[p.id] || 0;
    const status = qty <= 0 ? 'empty' : qty <= 3 ? 'low' : 'ok';
    return (!q || p.name.toLowerCase().includes(q)) && (!cat || p.cat === cat) && (!st || status === st);
  });
  renderStock(filtered);
}

function quickAddStock(prodId) {
  document.getElementById('ms-prod').value = prodId;
  openStockModal();
}

function openStockModal() {
  const sel = document.getElementById('ms-prod');
  sel.innerHTML = DDS_PRODUCTS.map(p => `<option value="${p.id}">${p.name}</option>`).join('');
  openM('modal-stock');
}

async function saveStockEntry() {
  const pid  = parseInt(document.getElementById('ms-prod').value);
  const qty  = parseInt(document.getElementById('ms-qty').value) || 0;
  const note = document.getElementById('ms-note').value;
  if (!qty || qty < 1) { showToast('⚠️ Quantité invalide', 'error'); return; }
  const p = DDS_PRODUCTS.find(x => x.id === pid);
  try {
    const result = await api('add_stock', { prodId: pid, qty, note: note || 'Entrée stock' });
    stock[pid]   = result.newQty;
    closeM('modal-stock');
    document.getElementById('ms-qty').value  = '';
    document.getElementById('ms-note').value = '';
    renderStock();
    renderDashboard();
    showToast(`📦 +${qty} ${p.name}`, 'success');
  } catch (e) {
    showToast('❌ Erreur sauvegarde stock', 'error');
  }
}

// ════════════════════════════════════════
// DOCTORS
// ════════════════════════════════════════
function renderDoctors() {
  const grid = document.getElementById('doctors-grid');
  if (!doctors.length) {
    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:60px;color:var(--gray-400);">
      <div style="font-size:48px;margin-bottom:12px;">🦷</div>
      <div style="font-size:16px;font-weight:600;">Aucun dentiste enregistré</div>
      <div style="margin-top:8px;">Ajoutez votre premier client!</div>
    </div>`;
    return;
  }
  grid.innerHTML = doctors.map((d, i) => {
    const offerCount = d.offer.length;
    const offerTotal = d.offer.reduce((s, o) => s + o.qty, 0);
    return `<div class="doc-card" style="animation-delay:${i * .07}s" onclick="openDocDetail(${d.id})">
      <div class="doc-card-head">
        <div class="doc-avatar">${d.fn[0]}${d.ln[0]}</div>
        <div><div class="doc-name">Dr. ${d.fn} ${d.ln}</div><div class="doc-loc">📍 ${d.city} · ${d.clinic}</div></div>
      </div>
      <div class="doc-stats">
        <div class="doc-stat"><div class="doc-stat-val" style="color:var(--blue);">${offerCount}</div><div class="doc-stat-lbl">Produits offre</div></div>
        <div class="doc-stat"><div class="doc-stat-val" style="color:var(--green);">${offerTotal}</div><div class="doc-stat-lbl">Unités incluses</div></div>
        <div class="doc-stat"><div class="doc-stat-val" style="color:var(--amber);">${invoices.filter(inv => inv.docId === d.id).length}</div><div class="doc-stat-lbl">Factures</div></div>
      </div>
    </div>`;
  }).join('');
}

function openDocModal(id) {
  editingDocId = id || null;
  document.getElementById('doc-modal-title').textContent = id ? 'Modifier Dentiste' : 'Nouveau Dentiste';
  document.getElementById('doc-save-btn').textContent    = id ? '✏️ Mettre à jour' : '💾 Enregistrer';
  const d = id ? doctors.find(x => x.id === id) : null;
  ['doc-fn', 'doc-ln', 'doc-clinic', 'doc-tel', 'doc-city', 'doc-addr'].forEach(fid => {
    const map = { 'doc-fn': 'fn', 'doc-ln': 'ln', 'doc-clinic': 'clinic', 'doc-tel': 'tel', 'doc-city': 'city', 'doc-addr': 'addr' };
    document.getElementById(fid).value = d ? (d[map[fid]] || '') : '';
  });
  document.getElementById('doc-offer-list').innerHTML = DDS_PRODUCTS.map(p => {
    const offerItem = d?.offer?.find(o => o.prodId === p.id);
    return `<div style="display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid var(--gray-100);">
      <div style="flex:1;font-size:13px;font-weight:500;">${p.name}</div>
      <div style="font-size:11px;color:var(--gray-400);">${p.price} TND</div>
      <input type="number" min="0" placeholder="0" value="${offerItem ? offerItem.qty : ''}"
        id="offer-${p.id}" style="width:65px;padding:5px 8px;border:1.5px solid var(--gray-200);border-radius:7px;font-size:12px;text-align:center;outline:none;">
    </div>`;
  }).join('');
  openM('modal-doc');
}

async function saveDoctor() {
  const fn = document.getElementById('doc-fn').value.trim();
  const ln = document.getElementById('doc-ln').value.trim();
  if (!fn || !ln) { showToast('⚠️ Nom requis', 'error'); return; }

  const offer = DDS_PRODUCTS.map(p => {
    const v = parseInt(document.getElementById(`offer-${p.id}`).value) || 0;
    if (!v) return null;
    if (editingDocId) {
      const old = doctors.find(d => d.id === editingDocId)?.offer?.find(x => x.prodId === p.id);
      return { prodId: p.id, qty: v, remaining: old ? Math.min(old.remaining ?? v, v) : v };
    }
    return { prodId: p.id, qty: v, remaining: v };
  }).filter(Boolean);

  const docData = {
    id:     editingDocId || null,
    fn, ln,
    clinic: document.getElementById('doc-clinic').value,
    tel:    document.getElementById('doc-tel').value,
    city:   document.getElementById('doc-city').value,
    addr:   document.getElementById('doc-addr').value,
    offer,
  };

  try {
    const result = await api('save_doctor', docData);
    if (editingDocId) {
      const idx = doctors.findIndex(d => d.id === editingDocId);
      doctors[idx] = { ...doctors[idx], ...docData, id: editingDocId };
      showToast('✏️ Dentiste mis à jour!', 'success');
    } else {
      docData.id = result.id;
      doctors.push(docData);
      showToast('✅ Dentiste ajouté!', 'success');
    }
    closeM('modal-doc');
    renderDoctors();
    renderDashboard();
  } catch (e) {
    showToast('❌ Erreur sauvegarde dentiste', 'error');
  }
}

function openDocDetail(id) {
  currentDocId = id;
  const d = doctors.find(x => x.id === id);
  document.getElementById('ddd-title').textContent = `Dr. ${d.fn} ${d.ln}`;
  document.getElementById('ddd-sub').textContent   = `${d.clinic} · ${d.city} · ${d.tel}`;
  renderDocOffer(d);
  renderDocHistory(d);
  openM('modal-doc-detail');
}

function renderDocOffer(d) {
  document.getElementById('ddd-offer').innerHTML = d.offer.length
    ? `<div style="margin-bottom:12px;">
        <div style="font-size:12px;color:var(--gray-600);background:var(--blue-light);padding:10px 14px;border-radius:9px;">
          ✅ Produits à <strong>0 TND</strong> (inclus dans l'offre) · Autres produits au tarif normal DDS
        </div>
      </div>
      ${d.offer.map(o => {
        const p   = DDS_PRODUCTS.find(x => x.id === o.prodId);
        const rem = o.remaining ?? o.qty;
        const pct = Math.round((rem / o.qty) * 100);
        return `<div class="offer-item">
          <div style="flex:1;">
            <div style="font-size:13px;font-weight:600;">${p?.name}</div>
            <div style="font-size:11px;color:var(--gray-400);margin-top:3px;">
              Offre initiale: ${o.qty} unités · Restant: <strong style="color:${rem > 0 ? 'var(--green)' : 'var(--red)'};">${rem}</strong>
            </div>
            <div style="margin-top:6px;height:4px;background:var(--gray-200);border-radius:4px;overflow:hidden;">
              <div style="width:${pct}%;height:100%;background:${rem > 0 ? 'var(--green)' : 'var(--red)'};border-radius:4px;transition:width .4s;"></div>
            </div>
          </div>
          <span class="price-tag price-free">0 TND</span>
        </div>`;
      }).join('')}
      <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--gray-100);">
        <div style="font-size:12px;color:var(--gray-400);">Tous les autres produits du catalogue seront facturés au tarif normal DDS.</div>
      </div>`
    : `<div style="text-align:center;padding:30px;color:var(--gray-400);">Ce dentiste n'a pas d'offre spéciale. Tous les produits sont au tarif normal.</div>`;
}

function renderDocHistory(d) {
  const docHist = history.filter(h => h.docId === d.id);
  document.getElementById('ddd-history').innerHTML = docHist.length
    ? docHist.map(h => `<div class="hist-item">
        <div class="hist-dot out">📤</div>
        <div class="hist-main"><div class="hist-title">${h.items.length} produit(s) envoyé(s)</div>
          <div class="hist-sub">${h.items.map(i => i.name + '×' + i.qty).join(', ')}</div></div>
        <div><div class="hist-time">${h.time}</div>
          <div style="font-size:12px;font-weight:700;color:var(--blue);margin-top:3px;">${(+h.total).toFixed(2)} TND TTC</div></div>
      </div>`).join('')
    : '<div style="text-align:center;padding:30px;color:var(--gray-400);">Aucune livraison pour ce dentiste.</div>';
}

function docTab(tab, btn) {
  document.querySelectorAll('#modal-doc-detail .tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('ddd-offer').style.display   = tab === 'offer'   ? 'block' : 'none';
  document.getElementById('ddd-history').style.display = tab === 'history' ? 'block' : 'none';
}

// ════════════════════════════════════════
// DISPATCH
// ════════════════════════════════════════
function renderDispatch() {
  const sel = document.getElementById('dispatch-doc');
  sel.innerHTML = '<option value="">— Sélectionner un dentiste —</option>'
    + doctors.map(d => `<option value="${d.id}">Dr. ${d.fn} ${d.ln} · ${d.city}</option>`).join('');
}

function preselectDoc() {
  if (currentDocId) {
    document.getElementById('dispatch-doc').value = currentDocId;
    loadDispatch();
  }
}

function loadDispatch() {
  const docId = parseInt(document.getElementById('dispatch-doc').value);
  if (!docId) {
    document.getElementById('dispatch-doc-info').style.display = 'none';
    document.getElementById('dispatch-prods-wrap').innerHTML = '<div style="text-align:center;padding:30px;color:var(--gray-400);font-size:13px;">Sélectionnez d\'abord un dentiste</div>';
    updateDispatchSummary();
    return;
  }
  const d = doctors.find(x => x.id === docId);
  document.getElementById('ddi-name').textContent  = `Dr. ${d.fn} ${d.ln} · ${d.clinic}`;
  document.getElementById('ddi-offer').textContent = d.offer.length
    ? `${d.offer.length} produit(s) inclus dans l'offre (0 TND)`
    : 'Aucune offre spéciale — tarification normale';
  document.getElementById('dispatch-doc-info').style.display = 'block';

  document.getElementById('dispatch-prods-wrap').innerHTML = DDS_PRODUCTS.map(p => {
    const offerItem = d.offer.find(o => o.prodId === p.id);
    const remaining = offerItem ? (offerItem.remaining ?? offerItem.qty) : 0;
    const inStock   = stock[p.id] || 0;
    const isFree    = offerItem && remaining > 0;
    return `<div class="dispatch-prod-row">
      <div class="prod-thumb"><img src="${p.img}" onerror="this.parentNode.innerHTML='🦷'" style="width:100%;height:100%;object-fit:contain;"></div>
      <div style="flex:1;">
        <div style="font-size:13px;font-weight:600;">${p.name}</div>
        <div style="font-size:11px;color:var(--gray-400);margin-top:2px;">
          Stock: ${inStock} · ${isFree ? `<span style="color:var(--green);font-weight:700;">Offre: ${remaining} restant(s)</span>` : 'Hors offre'}
        </div>
      </div>
      <span class="price-tag ${isFree ? 'price-free' : 'price-paid'}">${isFree ? '0 TND' : p.price + ' TND'}</span>
      <input class="dispatch-qty-input" type="number" min="0" max="${inStock}" value="0"
        id="dqty-${p.id}" oninput="updateDispatchSummary()" placeholder="0"
        ${inStock <= 0 ? 'disabled title="Rupture de stock"' : ''}>
    </div>`;
  }).join('');
  updateDispatchSummary();
}

function updateDispatchSummary() {
  const docId = parseInt(document.getElementById('dispatch-doc').value);
  const d     = docId ? doctors.find(x => x.id === docId) : null;
  const items = [];
  let ht = 0;
  DDS_PRODUCTS.forEach(p => {
    const el  = document.getElementById(`dqty-${p.id}`);
    if (!el) return;
    const qty = parseInt(el.value) || 0;
    if (!qty) return;
    const offerItem  = d?.offer?.find(o => o.prodId === p.id);
    const remaining  = offerItem ? (offerItem.remaining ?? offerItem.qty) : 0;
    const freeQty    = Math.min(qty, remaining);
    const paidQty    = qty - freeQty;
    const linePrice  = paidQty * p.price;
    ht += linePrice;
    items.push({ id: p.id, name: p.name, qty, freeQty, paidQty, unitPrice: p.price, linePrice, img: p.img });
  });

  const tva = ht * 0.19;
  const ttc = ht + tva;
  const btn = document.getElementById('dispatch-confirm-btn');

  if (!items.length || !d) {
    document.getElementById('dispatch-summary').innerHTML = '<div style="text-align:center;color:var(--gray-400);font-size:13px;padding:20px 0;">Aucun produit sélectionné</div>';
    btn.disabled = true; return;
  }
  document.getElementById('dispatch-summary').innerHTML = `
    <div style="max-height:260px;overflow-y:auto;margin-bottom:14px;">
    ${items.map(it => `<div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--gray-100);font-size:12.5px;">
      <div>
        <div style="font-weight:600;">${it.name}</div>
        <div style="color:var(--gray-400);font-size:11px;">×${it.qty} ${it.freeQty ? `· <span style="color:var(--green)">${it.freeQty} offert(s)</span>` : ''}
        ${it.paidQty ? `· ${it.paidQty} facturé(s)` : ''}</div>
      </div>
      <div style="font-weight:700;color:${it.linePrice === 0 ? 'var(--green)' : 'var(--blue)'};">${it.linePrice === 0 ? '0.00' : it.linePrice.toFixed(2)} TND</div>
    </div>`).join('')}
    </div>
    <div style="border-top:2px solid var(--gray-200);padding-top:12px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;"><span>Sous-total HT</span><span>${ht.toFixed(2)} TND</span></div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;color:var(--gray-400);"><span>TVA 19%</span><span>${tva.toFixed(2)} TND</span></div>
      <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;padding:8px 0;color:var(--blue);border-top:1px solid var(--gray-200);margin-top:4px;"><span>TOTAL TTC</span><span>${ttc.toFixed(2)} TND</span></div>
    </div>`;
  btn.disabled = false;
}

async function confirmDispatch() {
  const docId = parseInt(document.getElementById('dispatch-doc').value);
  const d     = doctors.find(x => x.id === docId);
  const items = [];
  let ht = 0;
  DDS_PRODUCTS.forEach(p => {
    const el  = document.getElementById(`dqty-${p.id}`);
    if (!el) return;
    const qty = parseInt(el.value) || 0;
    if (!qty) return;
    const offerItem = d.offer.find(o => o.prodId === p.id);
    const remaining = offerItem ? (offerItem.remaining ?? offerItem.qty) : 0;
    const freeQty   = Math.min(qty, remaining);
    const paidQty   = qty - freeQty;
    const linePrice = paidQty * p.price;
    ht += linePrice;
    items.push({ id: p.id, name: p.name, qty, freeQty, paidQty, unitPrice: p.price, linePrice, img: p.img });
  });
  const tva = ht * 0.19;
  const ttc = ht + tva;

  try {
    const result = await api('confirm_dispatch', { docId, items, ht, tva, ttc });
    const inv    = result.invoice;
    // Mise à jour locale immédiate
    items.forEach(item => {
      stock[item.id] = (stock[item.id] || 0) - item.qty;
      if (item.freeQty > 0) {
        const oi = d.offer.find(o => o.prodId === item.id);
        if (oi) oi.remaining = (oi.remaining ?? oi.qty) - item.freeQty;
      }
    });
    invoices.unshift(inv);
    history.unshift({
      docId, docName: inv.docName,
      items: items.map(i => ({ name: i.name, qty: i.qty })),
      total: ttc, time: `${inv.date} ${inv.time}`, invId: inv.id
    });
    showInvoice(inv);
    renderDispatch();
    renderDashboard();
    showToast(`🧾 Facture ${inv.id} générée!`, 'success');
  } catch (e) {
    showToast('❌ Erreur lors de la confirmation', 'error');
  }
}

// ════════════════════════════════════════
// INVOICE
// ════════════════════════════════════════
function showInvoice(inv) {
  const d = inv.doc;
  document.getElementById('invoice-print').innerHTML = `
    <div class="inv-head">
      <div class="inv-logo-block">
        <div class="inv-logo">DDS<span> Company</span></div>
        <div class="inv-logo-sub">Fournisseur d'Implants Dentaires DIO — Tunisie</div>
        <div style="margin-top:12px;font-size:12px;color:#475569;line-height:1.7;">
          Residence Simpar Lilia, Jardin D'el Menzah 2<br>
          Ariana 2094, Tunisie<br>
          Tél: 55 664 142 / 54 669 053<br>
          Email: dds@dds.tn
        </div>
      </div>
      <div class="inv-meta">
        <div class="inv-num">${inv.id}</div>
        <div class="inv-date">Date: ${inv.date}</div>
        <div class="inv-date">Heure: ${inv.time}</div>
        <div style="margin-top:16px;"><span class="inv-stamp">FACTURE ORIGINALE</span></div>
      </div>
    </div>
    <div class="inv-parties">
      <div>
        <div class="inv-party-label">Vendeur (Fournisseur)</div>
        <div class="inv-party-name">DDS Company</div>
        <div class="inv-party-detail">Residence Simpar Lilia, Jardin D'el Menzah 2<br>Ariana 2094, Tunisie<br>Tél: 55 664 142</div>
      </div>
      <div>
        <div class="inv-party-label">Client (Dentiste)</div>
        <div class="inv-party-name">Dr. ${d.fn} ${d.ln}</div>
        <div class="inv-party-detail">${d.clinic}<br>${d.addr || ''}<br>${d.city}<br>Tél: ${d.tel}</div>
      </div>
    </div>
    <table class="inv-table">
      <thead><tr><th>#</th><th>Produit</th><th>Qté</th><th>Prix Unit. (TND)</th><th>Remise Offre</th><th>Montant (TND)</th></tr></thead>
      <tbody>
        ${inv.items.map((item, i) => `<tr>
          <td style="color:#94A3B8;">${i + 1}</td>
          <td><div style="font-weight:600;font-size:13px;">${item.name}</div>
            ${item.freeQty ? `<div style="font-size:11px;color:#059669;margin-top:2px;">${item.freeQty} unité(s) incluse(s) dans l'offre</div>` : ''}
          </td>
          <td style="font-weight:700;">${item.qty}</td>
          <td>${item.paidQty > 0 ? (+item.unitPrice).toFixed(2) : '—'}</td>
          <td>${item.freeQty ? `<span class="inv-free-tag">${item.freeQty}×0 TND</span>` : '—'}</td>
          <td style="font-weight:700;color:${item.linePrice == 0 ? '#059669' : '#0B1F3A'};">${(+item.linePrice).toFixed(2)}</td>
        </tr>`).join('')}
      </tbody>
    </table>
    <div style="display:flex;justify-content:flex-end;">
      <div class="inv-totals">
        <div class="inv-total-row"><span>Sous-total HT</span><span>${(+inv.ht).toFixed(2)} TND</span></div>
        <div class="inv-total-row"><span>TVA (19%)</span><span>${(+inv.tva).toFixed(2)} TND</span></div>
        <div class="inv-total-row total"><span>TOTAL TTC</span><span>${(+inv.ttc).toFixed(2)} TND</span></div>
      </div>
    </div>
    <div class="inv-footer">
      DDS Company · Fournisseur Officiel DIO Implants Tunisie<br>
      Merci pour votre confiance — dds@dds.tn · www.dds.tn<br>
      <div style="margin-top:12px;font-size:10px;color:#CBD5E1;">Facture générée le ${inv.date} à ${inv.time} · Réf: ${inv.id}</div>
    </div>`;
  openM('modal-invoice');
}

function printInvoice() { window.print(); }

// ════════════════════════════════════════
// HISTORY & INVOICES PAGES
// ════════════════════════════════════════
function renderHistory() {
  document.getElementById('history-list').innerHTML = history.length
    ? history.map(h => `<div class="hist-item">
        <div class="hist-dot out">📤</div>
        <div class="hist-main">
          <div class="hist-title">${h.docName} · ${h.invId}</div>
          <div class="hist-sub">${h.items.map(i => i.name + '×' + i.qty).join(' · ')}</div>
        </div>
        <div style="text-align:right;">
          <div class="hist-time">${h.time}</div>
          <div style="font-size:13px;font-weight:800;color:var(--blue);margin-top:3px;">${(+h.total).toFixed(2)} TND</div>
        </div>
      </div>`).join('')
    : '<div style="text-align:center;padding:50px;color:var(--gray-400);">Aucun mouvement enregistré</div>';
}

function renderInvoices() {
  document.getElementById('inv-table').innerHTML = invoices.length
    ? invoices.map(inv => `<tr>
        <td style="font-weight:700;color:var(--blue);">${inv.id}</td>
        <td>${inv.docName}</td>
        <td>${inv.date}</td>
        <td>${inv.items.length} produit(s)</td>
        <td>${(+inv.ht).toFixed(2)} TND</td>
        <td>${(+inv.tva).toFixed(2)} TND</td>
        <td style="font-weight:800;">${(+inv.ttc).toFixed(2)} TND</td>
        <td><button class="btn btn-ghost btn-xs" onclick='showInvoice(${JSON.stringify(inv).replace(/'/g, "&#39;")})'>🧾 Voir</button></td>
      </tr>`).join('')
    : '<tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune facture</td></tr>';
}

// ════════════════════════════════════════
// DASHBOARD
// ════════════════════════════════════════
function renderDashboard() {
  document.getElementById('kpi-docs').textContent     = doctors.length;
  document.getElementById('kpi-invoices').textContent = invoices.length;
  const lowCount = DDS_PRODUCTS.filter(p => (stock[p.id] || 0) <= 3).length;
  document.getElementById('kpi-low').textContent = lowCount;

  const top6 = [...DDS_PRODUCTS].sort((a, b) => (stock[a.id] || 0) - (stock[b.id] || 0)).slice(0, 6);
  document.getElementById('dash-stock-table').innerHTML = top6.map(p => {
    const qty = stock[p.id] || 0;
    const st  = getStockStatus(qty);
    return `<tr><td><div class="prod-cell"><div class="prod-thumb"><img src="${p.img}" onerror="this.style.display='none'" style="width:100%;height:100%;object-fit:contain;"></div><div><div class="prod-name" style="font-size:12.5px;">${p.name}</div></div></div></td><td><span class="chip chip-blue" style="font-size:10px;">${p.cat}</span></td><td><span class="qty-num" style="font-size:14px;">${qty}</span></td><td><span class="chip ${st.cls}" style="font-size:11px;">${st.label}</span></td></tr>`;
  }).join('');

  document.getElementById('dash-docs-list').innerHTML = doctors.slice(0, 4).map(d => `
    <div style="display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:1px solid var(--gray-100);cursor:pointer;" onclick="openDocDetail(${d.id})">
      <div class="sb-avatar" style="width:30px;height:30px;font-size:11px;">${d.fn[0]}${d.ln[0]}</div>
      <div style="flex:1;font-size:13px;font-weight:600;">Dr. ${d.fn} ${d.ln}</div>
      <div style="font-size:11px;color:var(--gray-400);">${d.city}</div>
    </div>`).join('') || '<div style="padding:16px 18px;font-size:13px;color:var(--gray-400);">Aucun dentiste enregistré</div>';

  document.getElementById('dash-hist').innerHTML = history.slice(0, 5).map(h => `
    <div class="hist-item" style="padding:9px 18px;">
      <div class="hist-dot out" style="width:28px;height:28px;font-size:13px;">📤</div>
      <div class="hist-main"><div class="hist-title" style="font-size:12.5px;">${h.docName}</div><div class="hist-sub">${h.invId}</div></div>
      <div style="font-size:11px;font-weight:700;color:var(--blue);">${(+h.total).toFixed(0)} TND</div>
    </div>`).join('') || '<div style="padding:16px 18px;font-size:13px;color:var(--gray-400);">Aucune activité</div>';
}

// ════════════════════════════════════════
// UTILS
// ════════════════════════════════════════
function openM(id)  { document.getElementById(id).classList.add('open');    }
function closeM(id) { document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('.backdrop').forEach(el => {
  el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); });
});

let toastT;
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  document.getElementById('toast-ico').textContent = type === 'error' ? '❌' : '✅';
  document.getElementById('toast-msg').textContent = msg;
  t.classList.add('show');
  clearTimeout(toastT);
  toastT = setTimeout(() => t.classList.remove('show'), 3000);
}

function exportCSV() {
  const rows = ['Produit,Catégorie,Prix TND,Stock,Statut',
    ...DDS_PRODUCTS.map(p => `"${p.name}",${p.cat},${p.price},${stock[p.id] || 0},${getStockStatus(stock[p.id] || 0).label}`)
  ].join('\n');
  const a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,\uFEFF' + encodeURIComponent(rows);
  a.download = 'dds_stock.csv'; a.click();
  showToast('📊 Export CSV prêt!');
}

// INIT
init();
