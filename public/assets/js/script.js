// ============================================================
// MediPos POS - Main Script
// ============================================================

// ============================================================
// STORAGE HELPERS
// ============================================================
const memoryStore = {};
const store = {
  get: (key, def = []) => { 
      if (memoryStore['mp_' + key] !== undefined) return memoryStore['mp_' + key];
      try { return JSON.parse(localStorage.getItem('mp_' + key)) ?? def; } catch { return def; } 
  },
  set: (key, val) => { 
      memoryStore['mp_' + key] = val;
      try {
          localStorage.setItem('mp_' + key, JSON.stringify(val));
      } catch (e) {
          console.warn('localStorage quota exceeded, using memory store for', key);
      }
  },
};

// ============================================================
// DEMO DATA SEED
// ============================================================
function seedDemoData() {
  if (store.get('seeded', false)) return;

  const categories = [
    { id: 1, name: 'Antibiotics', desc: 'Bacterial infection medicines', color: '#ef4444' },
    { id: 2, name: 'Analgesics', desc: 'Pain relief medicines', color: '#f59e0b' },
    { id: 3, name: 'Antacids', desc: 'Stomach and acidity medicines', color: '#10b981' },
    { id: 4, name: 'Vitamins & Supplements', desc: 'Nutritional supplements', color: '#6366f1' },
    { id: 5, name: 'Antihistamines', desc: 'Allergy medicines', color: '#ec4899' },
    { id: 6, name: 'Antidiabetics', desc: 'Diabetes management', color: '#0066cc' },
    { id: 7, name: 'Cardiovascular', desc: 'Heart and BP medicines', color: '#dc2626' },
    { id: 8, name: 'Dermatology', desc: 'Skin care products', color: '#8b5cf6' },
  ];

  const suppliers = [
    { id: 1, name: 'Ahmed Ali', company: 'PharmaCo Ltd', phone: '0300-1234567', email: 'ahmed@pharmaco.pk', address: 'G-9, Islamabad', notes: 'Best for antibiotics' },
    { id: 2, name: 'Sara Khan', company: 'MedSupply Corp', phone: '0321-9876543', email: 'sara@medsupply.pk', address: 'Gulberg III, Lahore', notes: 'Fast delivery' },
    { id: 3, name: 'Zafar Iqbal', company: 'National Pharma', phone: '0333-4567890', email: 'zafar@natpharma.pk', address: 'SITE Area, Karachi', notes: 'Reliable supplier' },
  ];

  const today = new Date();
  const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x.toISOString().split('T')[0]; };

  const medicines = [
    { id: 1, name: 'Amoxil 500mg', generic: 'Amoxicillin', catId: 1, company: 'GSK', batch: 'B2024001', barcode: '123456789', purchase: 120, sale: 180, stock: 5, lowStock: 10, expiry: addDays(today, 365), mfg: addDays(today, -365), supplierId: 1, rack: 'A-1', rx: 'yes', desc: 'Broad-spectrum antibiotic' },
    { id: 2, name: 'Panadol 500mg', generic: 'Paracetamol', catId: 2, company: 'GSK', batch: 'B2024002', barcode: '234567890', purchase: 20, sale: 35, stock: 200, lowStock: 20, expiry: addDays(today, 730), mfg: addDays(today, -30), supplierId: 2, rack: 'B-2', rx: 'no', desc: 'Pain and fever relief' },
    { id: 3, name: 'Flagyl 400mg', generic: 'Metronidazole', catId: 1, company: 'Pfizer', batch: 'B2024003', barcode: '345678901', purchase: 80, sale: 120, stock: 3, lowStock: 15, expiry: addDays(today, -10), mfg: addDays(today, -400), supplierId: 1, rack: 'A-2', rx: 'yes', desc: 'Antiprotozoal antibiotic' },
    { id: 4, name: 'Gaviscon Syrup', generic: 'Sodium Alginate', catId: 3, company: 'Reckitt', batch: 'B2024004', barcode: '456789012', purchase: 150, sale: 220, stock: 45, lowStock: 10, expiry: addDays(today, 500), mfg: addDays(today, -60), supplierId: 2, rack: 'C-1', rx: 'no', desc: 'Heartburn and reflux' },
    { id: 5, name: 'Centrum Adult', generic: 'Multivitamins', catId: 4, company: 'Pfizer', batch: 'B2024005', barcode: '567890123', purchase: 600, sale: 850, stock: 60, lowStock: 15, expiry: addDays(today, 600), mfg: addDays(today, -90), supplierId: 3, rack: 'D-1', rx: 'no', desc: 'Complete daily multivitamin' },
    { id: 6, name: 'Claritin 10mg', generic: 'Loratadine', catId: 5, company: 'Bayer', batch: 'B2024006', barcode: '678901234', purchase: 200, sale: 320, stock: 8, lowStock: 10, expiry: addDays(today, 15), mfg: addDays(today, -350), supplierId: 2, rack: 'E-1', rx: 'no', desc: 'Antihistamine for allergies' },
    { id: 7, name: 'Glucophage 500mg', generic: 'Metformin', catId: 6, company: 'Merck', batch: 'B2024007', barcode: '789012345', purchase: 90, sale: 140, stock: 120, lowStock: 25, expiry: addDays(today, 400), mfg: addDays(today, -50), supplierId: 3, rack: 'F-1', rx: 'yes', desc: 'Type 2 diabetes management' },
    { id: 8, name: 'Concor 5mg', generic: 'Bisoprolol', catId: 7, company: 'Merck', batch: 'B2024008', barcode: '890123456', purchase: 180, sale: 280, stock: 7, lowStock: 10, expiry: addDays(today, 20), mfg: addDays(today, -300), supplierId: 1, rack: 'G-1', rx: 'yes', desc: 'Beta-blocker for hypertension' },
    { id: 9, name: 'Betadine Solution', generic: 'Povidone-Iodine', catId: 8, company: 'Purdue', batch: 'B2024009', barcode: '901234567', purchase: 110, sale: 170, stock: 35, lowStock: 10, expiry: addDays(today, 800), mfg: addDays(today, -120), supplierId: 2, rack: 'H-1', rx: 'no', desc: 'Antiseptic solution' },
    { id: 10, name: 'Vitamin C 1000mg', generic: 'Ascorbic Acid', catId: 4, company: 'Nutrifactor', batch: 'B2024010', barcode: '012345678', purchase: 250, sale: 380, stock: 80, lowStock: 20, expiry: addDays(today, 550), mfg: addDays(today, -70), supplierId: 3, rack: 'D-2', rx: 'no', desc: 'Immunity booster' },
  ];

  const customers = [
    { id: 1, name: 'Muhammad Usman', phone: '0311-2345678', email: 'usman@email.com', age: 35, gender: 'male', address: 'Block A, DHA Lahore' },
    { id: 2, name: 'Fatima Malik', phone: '0322-3456789', email: 'fatima@email.com', age: 28, gender: 'female', address: 'Gulshan-e-Iqbal, Karachi' },
    { id: 3, name: 'Bilal Ahmed', phone: '0333-4567891', email: 'bilal@email.com', age: 42, gender: 'male', address: 'F-7, Islamabad' },
    { id: 4, name: 'Ayesha Siddiqui', phone: '0344-5678901', email: 'ayesha@email.com', age: 55, gender: 'female', address: 'Cantt, Rawalpindi' },
  ];

  // Generate demo invoices
  const invoices = [];
  const sampleItems = [
    [{ medId: 2, name: 'Panadol 500mg', qty: 3, price: 35, sub: 105 }, { medId: 5, name: 'Centrum Adult', qty: 1, price: 850, sub: 850 }],
    [{ medId: 7, name: 'Glucophage 500mg', qty: 2, price: 140, sub: 280 }, { medId: 4, name: 'Gaviscon Syrup', qty: 1, price: 220, sub: 220 }],
    [{ medId: 9, name: 'Betadine Solution', qty: 1, price: 170, sub: 170 }, { medId: 10, name: 'Vitamin C 1000mg', qty: 2, price: 380, sub: 760 }],
  ];

  for (let i = 0; i < 3; i++) {
    const d = new Date(); d.setDate(d.getDate() - i);
    const items = sampleItems[i];
    const subtotal = items.reduce((s, x) => s + x.sub, 0);
    const discount = 5;
    const tax = 0;
    const discAmt = subtotal * discount / 100;
    const grand = subtotal - discAmt;
    invoices.push({
      id: 'INV' + String(1001 + i).padStart(4, '0'),
      custId: i + 1,
      custName: customers[i].name,
      items,
      subtotal,
      discount,
      tax,
      discAmt,
      taxAmt: 0,
      grand,
      paid: grand,
      due: 0,
      ret: 0,
      payment: ['cash', 'card', 'online'][i],
      notes: '',
      date: d.toISOString(),
      cashier: 'Admin',
    });
  }

  store.set('categories', categories);
  store.set('suppliers', suppliers);
  store.set('medicines', medicines);
  store.set('customers', customers);
  store.set('invoices', invoices);
  store.set('nextInvNum', 1004);
  store.set('seeded', true);
}


async function api(url, method = 'GET', body = null) {
    const opts = {
        method,
        cache: 'no-store',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(url, opts);
    if (!res.ok) {
        let errMsg = 'API Error';
        try {
            const errData = await res.json();
            errMsg = errData.message || errMsg;
        } catch(err) {}
        throw new Error(errMsg);
    }
    if (method !== 'DELETE') return await res.json();
    return true;
}

let initialSyncComplete = false;

async function syncData() {
    try {
        if (document.getElementById('page-categories')) renderCategories();
        if (document.getElementById('page-medicines')) renderMedicines();
        if (document.getElementById('page-suppliers')) renderSuppliers();
        if (document.getElementById('page-customers')) renderCustomers();
        if (document.getElementById('page-alerts')) renderAlerts();
        if (document.getElementById('page-sales')) renderSales();
        if (document.getElementById('page-invoices')) renderInvoices();
        if (document.getElementById('page-pos')) renderPOS();
        if (document.getElementById('page-staff')) renderStaff();

        const [cats, meds, supps, custs, sales, staffData, exps] = await Promise.all([
            api('/api/categories'),
            api('/api/medicines'),
            api('/api/suppliers'),
            api('/api/customers'),
            api('/api/sales'),
            api('/api/staff').catch(() => []),
            api('/api/expenses').catch(() => [])
        ]);
        
        // Map DB columns to frontend expected fields if necessary
        const mappedMeds = meds.map(m => ({...m, catId: m.category_id, supplierId: m.supplier_id, stock: m.stock_quantity, lowStock: m.low_stock_level, sale: m.sale_price, purchase: m.purchase_price, expiry: m.expiry_date, mfg: m.mfg_date, generic: m.generic_name, batch: m.batch_number, desc: m.description, rx: m.requires_prescription ? 'yes' : 'no', packPurchase: m.pack_purchase_price, packSale: m.pack_sale_price, packStock: m.pack_stock_quantity, itemsPerPack: m.items_per_pack }));
        const mappedExps = exps ? exps.map(e => ({...e, date: e.created_at})) : [];
        
        store.set('categories', cats);
        store.set('medicines', mappedMeds);
        store.set('suppliers', supps);
        store.set('customers', custs);
        store.set('invoices', sales);
        store.set('staff', staffData);
        store.set('expenses', mappedExps);
        
        if (document.getElementById('page-categories')) renderCategories();
        if (document.getElementById('page-medicines')) renderMedicines();
        if (document.getElementById('page-suppliers')) renderSuppliers();
        if (document.getElementById('page-customers')) renderCustomers();
        if (document.getElementById('page-alerts')) renderAlerts();
        if (document.getElementById('page-sales')) renderSales();
        if (document.getElementById('page-invoices')) renderInvoices();
        if (document.getElementById('page-pos')) renderPOS();
        if (document.getElementById('page-staff')) renderStaff();
        
        initialSyncComplete = true;

    } catch(e) {
        console.error('Failed to sync data', e);
     toast('Database connection error: ' + (e.message || e), 'danger');
        initialSyncComplete = true; // prevent infinite loading state
    }
}

// ============================================================
// STATE
// ============================================================
let cart = [];
if (sessionStorage.getItem('editInvoiceId') || sessionStorage.getItem('loadInvoiceData')) {
    cart = store.get('cart') || [];
} else {
    store.set('cart', []);
}
let currentPage = 'dashboard';

// ============================================================
// NAVIGATION
// ============================================================
function navigate(page) { window.location.href = '/' + page; }

function renderPage(page) {
  const r = {
    dashboard: renderDashboard,
    pos: renderPOS,
    invoices: renderInvoices,
    sales: renderSales,
    medicines: renderMedicines,
    categories: renderCategories,
    suppliers: renderSuppliers,
    customers: renderCustomers,
    alerts: renderAlerts,
  };
  if (r[page]) r[page]();
}

// ============================================================
// SIDEBAR TOGGLE
// ============================================================
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('overlay').classList.add('visible');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('overlay').classList.remove('visible');
}

// ============================================================
// THEME
// ============================================================
function initTheme() {
  const saved = localStorage.getItem('mp_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
  updateThemeIcon(saved);
}
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-theme');
  const next = cur === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('mp_theme', next);
  updateThemeIcon(next);
}
function updateThemeIcon(theme) {
  const icon = document.getElementById('themeIcon');
  if (theme === 'dark') {
    icon.innerHTML = '<path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>';
  } else {
    icon.innerHTML = '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>';
  }
}

// ============================================================
// TOAST
// ============================================================
function toast(msg, type = 'success') {
  const icons = { success: '✓', warning: '⚠', danger: '✕', info: 'ℹ' };
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<span class="toast-icon">${icons[type] || '✓'}</span><span class="toast-msg">${msg}</span><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
  document.getElementById('toastContainer').appendChild(el);
  setTimeout(() => { el.style.animation = 'fadeOut 0.3s ease forwards'; setTimeout(() => el.remove(), 300); }, 3500);
}

// ============================================================
// CONFIRM MODAL
// ============================================================
let confirmCallback = null;
function confirmDelete(msg, cb) {
  document.getElementById('confirmMsg').textContent = msg || 'Are you sure?';
  confirmCallback = cb;
  document.getElementById('confirmModal').classList.remove('hidden');
  document.getElementById('confirmOkBtn').onclick = () => { cb(); closeConfirmModal(); };
}
function closeConfirmModal() { document.getElementById('confirmModal').classList.add('hidden'); confirmCallback = null; }

// ============================================================
// HELPERS
// ============================================================
function fmtCur(n) { return 'PKR ' + Number(n).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function fmtDate(d) { if (!d) return '-'; return new Date(d).toLocaleDateString('en-GB'); }
function fmtDateTime(d) { if (!d) return '-'; return new Date(d).toLocaleString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }).toUpperCase(); }
function daysDiff(dateStr) { return Math.ceil((new Date(dateStr) - new Date()) / 86400000); }
function isExpired(d) { return new Date(d) < new Date(); }
function isLowStock(m) { return m.stock <= m.lowStock; }
function getCategory(id) { return store.get('categories').find(c => c.id == id) || {}; }
function getSupplier(id) { return store.get('suppliers').find(s => s.id == id) || {}; }
function getCustomer(id) { return store.get('customers').find(c => c.id == id) || {}; }
function nextId(arr) { return arr.length ? Math.max(...arr.map(x => x.id)) + 1 : 1; }
function svgIcon(path, size = 13) { return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${path}</svg>`; }

const EDIT_SVG = svgIcon('<path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>');
const WASTAGE_SVG = svgIcon('<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>');
const QR_SVG = svgIcon('<rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect>');
const DEL_SVG = svgIcon('<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a1 1 0 011-1h4a1 1 0 011 1v2"/>');
const ORDER_SVG = svgIcon('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline>');
const VIEW_SVG = svgIcon('<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>');
const REFUND_SVG = svgIcon('<path d="M3 7v6h6"></path><path d="M21 17a9 9 0 00-9-9 9 9 0 00-6 2.3L3 13"></path>');
const OTP_SVG = svgIcon('<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>');
const LOGOUT_SVG = svgIcon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line>');

// ============================================================
// ALERT BADGE UPDATE
// ============================================================
function updateAlertBadge() {
  const meds = store.get('medicines');
  const count = meds.filter(m => isExpired(m.expiry) || isLowStock(m)).length;
  const badge = document.getElementById('alertBadge');
  badge.textContent = count;
  badge.style.display = count > 0 ? 'inline-flex' : 'none';
}

// ============================================================
// DASHBOARD
// ============================================================
function renderDashboard() {
  // Now rendered dynamically via Laravel Blade from DashboardController
  // The frontend script no longer overwrites the dashboard HTML.
}

// ============================================================
// POS
// ============================================================
function renderPOS() {
  // Populate customer dropdown
  const custSel = document.getElementById('posCustomer');
  const currentCust = custSel ? custSel.value : '';
  if (custSel) {
    custSel.innerHTML = '<option value="">Walk-in Customer</option>' +
      store.get('customers').map(c => `<option value="${c.id}">${c.name} — ${c.phone || ''}</option>`).join('');
    if (currentCust) custSel.value = currentCust;
  }

  // Populate category tabs
  const cats = store.get('categories');
  const tabs = document.getElementById('posCatTabs');
  if (tabs) {
    tabs.innerHTML = `<button class="cat-tab active" data-cat="" onclick="filterPosCat(this,'')">All</button>` +
      cats.map(c => {
        const dot = c.color_tag ? `<span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:${c.color_tag}; margin-right:6px;"></span>` : '';
        return `<button class="cat-tab" data-cat="${c.id}" onclick="filterPosCat(this,${c.id})" style="--cat-color:${c.color_tag || '#ccc'}; display:flex; align-items:center;">${dot}${c.name}</button>`;
      }).join('');
  }

  // Populate category select (dropdown)
  const catSel = document.getElementById('posCatFilter');
  const currentCat = catSel ? catSel.value : '';
  if (catSel) {
    catSel.innerHTML = '<option value="">All Categories</option>' +
      cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
    if (currentCat) catSel.value = currentCat;
  }

  const loadDataStr = sessionStorage.getItem('loadInvoiceData');
  if (loadDataStr) {
      try {
          const loadData = JSON.parse(loadDataStr);
          if (loadData.customerId) document.getElementById('posCustomer').value = loadData.customerId;
          if (loadData.discount) document.getElementById('posDiscount').value = loadData.discount;
          if (loadData.tax) document.getElementById('posTax').value = loadData.tax;
          if (loadData.paymentMethod) document.getElementById('posPayment').value = loadData.paymentMethod;
          if (loadData.notes) document.getElementById('posNotes').value = loadData.notes;
          if (loadData.paid !== undefined) document.getElementById('posPaid').value = loadData.paid;
      } catch (e) {}
      sessionStorage.removeItem('loadInvoiceData');
  }

  const editInvId = sessionStorage.getItem('editInvoiceId');
  const btn = document.getElementById('checkoutBtn');
  const title = document.getElementById('billSummaryTitle');
  const refundBtn = document.getElementById('posRefundBtn');
  const clearBtn = document.getElementById('posClearBtn');
  
  if (editInvId && btn) {
      btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg> Update Invoice`;
      if (title) title.innerHTML = `Bill Summary <span class="badge" style="background-color: var(--danger); color: white; margin-left: 8px; font-size: 0.8rem; padding: 4px 8px;">Editing ${editInvId}</span>`;
      if (refundBtn) {
          refundBtn.classList.remove('hidden');
          refundBtn.onclick = () => openRefundModal(editInvId);
      }
      if (clearBtn) {
          clearBtn.classList.remove('hidden');
          clearBtn.innerHTML = 'Cancel Edit';
      }
  } else {
      if (btn) btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/></svg> Generate Invoice`;
      if (title) title.innerHTML = `Bill Summary`;
      if (refundBtn) refundBtn.classList.add('hidden');
      if (clearBtn) {
          clearBtn.classList.remove('hidden');
          clearBtn.innerHTML = 'Clear Cart';
      }
  }

  renderMedGrid();
  renderCart();
}

async function loadInvoiceToPOS(invId, isEditMode = false) {
  try {
    toast('Loading invoice to POS...', 'info');
    const response = await fetch('/api/sales');
    const sales = await response.json();
    const invoice = sales.find(s => s.id == invId);
    if (!invoice) {
      toast('Invoice not found', 'error');
      return;
    }
    
    // Map items to cart format
    const cart = invoice.items.map(item => ({
      medId: parseInt(item.medicine_id, 10),
      name: item.name,
      qty: parseInt(item.qty, 10),
      price: parseFloat(item.price),
      sub: parseFloat(item.sub)
    }));
    
    // Save to store
    store.set('cart', cart);
    
    const netPaid = parseFloat(invoice.paid) - parseFloat(invoice.ret || 0);

    // Save POS settings to apply after navigation
    sessionStorage.setItem('loadInvoiceData', JSON.stringify({
      customerId: invoice.customer_id || invoice.custId,
      discount: invoice.discount_percent || invoice.discount || 0,
      tax: invoice.tax_percent || invoice.tax || 0,
      paid: netPaid,
      paymentMethod: invoice.payment_method || 'Cash',
      notes: invoice.notes || ''
    }));
    
    if (isEditMode) {
      sessionStorage.setItem('editInvoiceId', invId);
      sessionStorage.setItem('editInvoicePaid', netPaid);
    } else {
      sessionStorage.removeItem('editInvoiceId');
      sessionStorage.removeItem('editInvoicePaid');
    }
    
    navigate('pos');
  } catch (e) {
    toast('Failed to load invoice', 'error');
    console.error(e);
  }
}

// State for POS filters
let posFilter = { q: '', catId: '', view: 'grid' };

function filterPosCat(btn, catId) {
  posFilter.catId = catId;
  document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  const sel = document.getElementById('posCatFilter');
  if (sel) sel.value = catId;
  renderMedGrid();
}

function setPosView(v) {
  posFilter.view = v;
  document.getElementById('viewGrid').classList.toggle('active', v === 'grid');
  document.getElementById('viewList').classList.toggle('active', v === 'list');
  const grid = document.getElementById('posMedGrid');
  grid.classList.toggle('list-view', v === 'list');
  renderMedGrid();
}

function clearPosSearch() {
  document.getElementById('posSearch').value = '';
  posFilter.q = '';
  document.getElementById('posSearchClear').classList.add('hidden');
  renderMedGrid();
}

function startVoiceSearch() {
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) {
    alert("Voice search is not supported in this browser (try Chrome/Edge).");
    return;
  }
  const btn = document.getElementById('posSearchVoice');
  const input = document.getElementById('posSearch');
  
  const recognition = new SpeechRecognition();
  recognition.lang = 'en-US';
  recognition.interimResults = false;
  
  recognition.onstart = function() {
    if (btn) btn.classList.add('recording');
  };
  
  recognition.onresult = function(event) {
    const transcript = event.results[0][0].transcript;
    // Remove trailing periods often added by speech API
    const cleanTranscript = transcript.replace(/\.$/, '');
    if (input) input.value = cleanTranscript;
    posFilter.q = cleanTranscript;
    const clearBtn = document.getElementById('posSearchClear');
    if (clearBtn) clearBtn.classList.remove('hidden');
    renderMedGrid();
  };
  
  recognition.onerror = function(event) {
    console.error("Voice search error", event.error);
  };
  
  recognition.onend = function() {
    if (btn) btn.classList.remove('recording');
  };
  
  recognition.start();
}

let currentSearchFocusIndex = -1;
function renderMedGrid() {
  currentSearchFocusIndex = -1;
  const dropdown = document.getElementById('posSearchDropdown');
  if (!dropdown) return;

  const q = posFilter.q.toLowerCase();
  if (!q && !posFilter.catId) {
    dropdown.classList.add('hidden');
    dropdown.innerHTML = '';
    return;
  }
  
  let meds = store.get('medicines');
  if (q) meds = meds.filter(m =>
    m.name.toLowerCase().includes(q) ||
    (m.generic || '').toLowerCase().includes(q) ||
    (m.barcode || '').includes(q) ||
    (m.company || '').toLowerCase().includes(q)
  );
  if (posFilter.catId) meds = meds.filter(m => m.catId == posFilter.catId);

  dropdown.classList.remove('hidden');

  if (!meds.length) {
    dropdown.innerHTML = `<div style="padding: 16px; text-align: center; color: var(--text-muted);">No medicines found</div>`;
    return;
  }

  // Show up to 50 results to prevent massive DOM
  dropdown.innerHTML = meds.slice(0, 50).map(m => {
      const exp = isExpired(m.expiry);
      const low = isLowStock(m);
      const oos = m.stock <= 0 || exp;
      
      let onClickHtml = `onclick="selectSearchItem(${m.id})"`;

      return `<div style="padding: 10px 14px; border-bottom: 1px solid var(--border-light); cursor: pointer; display: flex; justify-content: space-between; align-items: center; transition: background 0.15s;" 
           class="pos-dropdown-item dropdown-item-hover ${oos ? 'opacity-60' : ''}"
           data-name="${m.name.replace(/"/g, '&quot;')}"
           ${onClickHtml}>
        <div>
          <div style="font-weight: 600; font-size: 14px; color: var(--text);">${m.name}</div>
          ${m.generic ? `<div style="font-size: 11px; color: var(--text-muted);">${m.generic}</div>` : ''}
        </div>
        <div style="text-align: right;">
          <div style="font-weight: 700; color: var(--primary);">${fmtCur(m.sale)}</div>
          <div style="font-size: 10px; font-weight: 600; padding: 2px 6px; border-radius: 4px; display: inline-block; background: ${oos ? '#fee2e2' : (low ? '#fef3c7' : '#d1fae5')}; color: ${oos ? '#991b1b' : (low ? '#92400e' : '#065f46')};">${oos ? 'Out of Stock' : (m.stock + ' in stock')}</div>
        </div>
      </div>`;
  }).join('');
}

document.addEventListener('click', function(e) {
  if (!e.target.closest('.pos-search-box')) {
    const dropdown = document.getElementById('posSearchDropdown');
    if (dropdown) dropdown.classList.add('hidden');
  }
});

function buildMedCard(m) {
  const exp = isExpired(m.expiry);
  const low = isLowStock(m);
  const oos = m.stock <= 0 || exp;
  const cat = getCategory(m.catId);
  const inCart = cart.find(c => c.medId == m.id);
  const cartQty = inCart ? inCart.qty : 0;

  let stockBg = '#d1fae5'; let stockColor = '#065f46';
  if (oos) { stockBg = '#fee2e2'; stockColor = '#991b1b'; }
  else if (low) { stockBg = '#fef3c7'; stockColor = '#92400e'; }

  return `<div class="med-card${oos ? ' out-of-stock' : ''}${inCart ? ' in-cart' : ''}" onclick="addToCart(${m.id})" tabindex="0">
    ${inCart ? `<div class="med-card-incart">${cartQty}</div>` : ''}
    ${exp ? '<span class="med-card-badge" style="background:#fee2e2;color:#991b1b">Expired</span>' :
      low && !oos ? '<span class="med-card-badge" style="background:#fef3c7;color:#92400e">Low</span>' : ''}
    ${cat.name ? `<div class="med-card-cat" style="color:${cat.color || 'var(--text-muted)'}">${cat.name}</div>` : ''}
    <div class="med-card-name">${m.name}</div>
    ${m.generic ? `<div class="med-card-generic">${m.generic}</div>` : ''}
    <div class="med-card-footer">
      <span class="med-card-price">${fmtCur(m.sale)}</span>
      <span class="med-card-stock" style="background:${stockBg};color:${stockColor}">${oos ? 'Out' : m.stock}</span>
    </div>
  </div>`;
}

function buildMedRow(m) {
  const exp = isExpired(m.expiry);
  const low = isLowStock(m);
  const oos = m.stock <= 0 || exp;
  const cat = getCategory(m.catId);
  const inCart = cart.find(c => c.medId == m.id);

  return `<div class="med-row${oos ? ' out-of-stock' : ''}${inCart ? ' in-cart' : ''}" onclick="addToCart(${m.id})" tabindex="0">
    <div class="med-row-info">
      <div class="med-row-name">${m.name} ${inCart ? `<span class="badge badge-success" style="font-size:10px">In cart ×${inCart.qty}</span>` : ''}
        ${exp ? '<span class="badge badge-danger" style="font-size:10px">Expired</span>' : ''}
      </div>
      <div class="med-row-meta">
        ${m.generic ? m.generic + ' · ' : ''}
        ${cat.name ? `<span style="color:${cat.color || 'inherit'}">${cat.name}</span> · ` : ''}
        Stock: <strong>${m.stock}</strong>
        ${low && !oos ? ' · <span style="color:var(--warning)">Low stock</span>' : ''}
      </div>
    </div>
    <div class="med-row-price">${fmtCur(m.sale)}</div>
  </div>`;
}

// POS Search
let posSearchTimeout = null;
document.addEventListener('DOMContentLoaded', () => {
  const posSearchEl = document.getElementById('posSearch');
  if (posSearchEl) {
    posSearchEl.addEventListener('input', function () {
      posFilter.q = this.value;
      const clearBtn = document.getElementById('posSearchClear');
      if (clearBtn) clearBtn.classList.toggle('hidden', !this.value);
      clearTimeout(posSearchTimeout);
      posSearchTimeout = setTimeout(renderMedGrid, 150);
    });

    posSearchEl.addEventListener('keydown', function(e) {
      const dropdown = document.getElementById('posSearchDropdown');
      if (!dropdown || dropdown.classList.contains('hidden')) return;
      const items = dropdown.querySelectorAll('.pos-dropdown-item');
      if (!items.length) return;

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        currentSearchFocusIndex++;
        if (currentSearchFocusIndex >= items.length) currentSearchFocusIndex = -1;
        updateSearchFocus(items);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        currentSearchFocusIndex--;
        if (currentSearchFocusIndex < -1) currentSearchFocusIndex = items.length - 1;
        updateSearchFocus(items);
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (currentSearchFocusIndex >= 0 && currentSearchFocusIndex < items.length) {
          items[currentSearchFocusIndex].click();
        } else if (items.length > 0) {
          // If none focused but user hits enter, add the first item
          items[0].click();
        }
      }
    });

    function updateSearchFocus(items) {
      items.forEach(item => {
        item.style.background = '';
      });
      if (currentSearchFocusIndex >= 0 && currentSearchFocusIndex < items.length) {
        items[currentSearchFocusIndex].style.background = 'var(--primary-light)';
        items[currentSearchFocusIndex].scrollIntoView({ block: 'nearest' });
      }
    }
  }

  window.selectSearchItem = function(medId) {
    const searchEl = document.getElementById('posSearch');
    if (searchEl) searchEl.value = '';
    posFilter.q = '';
    
    addToCart(medId);
    
    const dropdown = document.getElementById('posSearchDropdown');
    if (dropdown) {
      dropdown.classList.add('hidden');
      dropdown.innerHTML = '';
    }
    
    // Hide clear button
    const clearBtn = document.getElementById('posSearchClear');
    if (clearBtn) clearBtn.classList.add('hidden');
  };

  const catSel = document.getElementById('posCatFilter');
  if (catSel) {
    catSel.addEventListener('change', function () {
      posFilter.catId = this.value;
      // Sync tab highlight
      document.querySelectorAll('.cat-tab').forEach(t => {
        t.classList.toggle('active', t.dataset.cat == this.value || (!this.value && t.dataset.cat === ''));
      });
      renderMedGrid();
    });
  }

  // Live summary updates
  ['posDiscount', 'posTax', 'posPaid'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', renderCartSummary);
  });
  const posCustomerEl = document.getElementById('posCustomer');
  if (posCustomerEl) posCustomerEl.addEventListener('change', renderCartSummary);

  // Global Modal Navigation
  document.addEventListener('keydown', function(e) {
    // Similar Medicines Modal Navigation
    const similarModal = document.getElementById('similarMedModal');
    if (similarModal && !similarModal.classList.contains('hidden')) {
      const btns = Array.from(similarModal.querySelectorAll('#similarMedTbody button:not([disabled])'));
      if (!btns.length) return;
      
      let currentIndex = btns.findIndex(b => b === document.activeElement);
      
      if (e.key === 'ArrowDown') {
          e.preventDefault();
          if (currentIndex === -1) currentIndex = 0;
          else currentIndex = Math.min(btns.length - 1, currentIndex + 1);
          btns[currentIndex].focus();
          return;
      }
      if (e.key === 'ArrowUp') {
          e.preventDefault();
          if (currentIndex === -1) currentIndex = 0;
          else currentIndex = Math.max(0, currentIndex - 1);
          btns[currentIndex].focus();
          return;
      }
      if (e.key === 'Escape') {
          e.preventDefault();
          closeSimilarMedModal();
          return;
      }
      // Enter is natively handled by the focused button!
      return;
    }

    if (e.key === 'Escape') {
      const openModal = document.querySelector('.modal-overlay:not(.hidden)');
      if (openModal) {
        e.preventDefault();
        const closeBtn = openModal.querySelector('.modal-close, .btn-danger.btn-sm');
        if (closeBtn) {
          closeBtn.click();
        } else {
          openModal.classList.add('hidden');
        }
        return;
      }
    }
    
    // Specifically for Invoice Modal Print on Enter
    const invoiceModal = document.getElementById('invoiceModal');
    if (invoiceModal && !invoiceModal.classList.contains('hidden')) {
      if (e.key === 'Enter') {
        e.preventDefault();
        printInvoice();
      }
      return;
    }

    // Navigation for Held Bills Modal
    const heldBillsModal = document.getElementById('heldBillsModal');
    if (heldBillsModal && !heldBillsModal.classList.contains('hidden')) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        const rows = Array.from(heldBillsModal.querySelectorAll('.held-bill-row'));
        if (!rows.length) return;
        let currentIndex = rows.findIndex(r => r.classList.contains('selected-bill'));
        if (currentIndex === -1) currentIndex = 0;
        
        let newIndex = currentIndex;
        if (e.key === 'ArrowDown') newIndex = Math.min(rows.length - 1, currentIndex + 1);
        if (e.key === 'ArrowUp') newIndex = Math.max(0, currentIndex - 1);
        
        // Deselect current
        rows[currentIndex].classList.remove('selected-bill');
        rows[currentIndex].style.border = '1px solid var(--border)';
        rows[currentIndex].style.background = '#fff';
        rows[currentIndex].querySelector('div > div:first-child').style.color = 'inherit';
        
        // Select new
        rows[newIndex].classList.add('selected-bill');
        rows[newIndex].style.border = '1px solid var(--primary)';
        rows[newIndex].style.background = '#f0f7ff';
        rows[newIndex].querySelector('div > div:first-child').style.color = 'var(--primary)';
        
        rows[newIndex].scrollIntoView({ block: 'nearest' });
      }

      if (e.key === 'Enter') {
        e.preventDefault();
        const selectedRow = heldBillsModal.querySelector('.selected-bill');
        if (selectedRow) {
          const restoreBtn = selectedRow.querySelector('.restore-btn');
          if (restoreBtn) restoreBtn.click();
        } else {
          const firstRestoreBtn = heldBillsModal.querySelector('.btn-outline');
          if (firstRestoreBtn) firstRestoreBtn.click();
        }
      }

      if (e.key === 'Delete' || e.key === 'Backspace') {
        e.preventDefault();
        const selectedRow = heldBillsModal.querySelector('.selected-bill');
        if (selectedRow) {
          const deleteBtn = selectedRow.querySelector('.btn-danger');
          if (deleteBtn) deleteBtn.click();
        }
      }
      return;
    }
  });

  // Close modal when clicking outside (on the overlay)
  document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
      const closeBtn = e.target.querySelector('.modal-close, .btn-danger.btn-sm');
      if (closeBtn) {
        closeBtn.click();
      } else {
        e.target.classList.add('hidden');
      }
    }
  });

  // POS Keyboard Navigation
  document.addEventListener('keydown', function(e) {
    const searchEl = document.getElementById('posSearch');
    if (!searchEl) return; // Only active if search element exists (meaning we are on POS page)
    
    // Block POS keyboard shortcuts if ANY modal is open
    const anyModalOpen = document.querySelector('.modal-overlay:not(.hidden)');
    if (anyModalOpen) return;

    const isSearchFocused = document.activeElement === searchEl;

    // Control: Cycle focus through Discount, Tax, Paid Amount
    if (e.key === 'Control') {
      e.preventDefault();
      const fields = [
        document.getElementById('posDiscount'),
        document.getElementById('posTax'),
        document.getElementById('posPaid'),
        document.getElementById('heldBillsBtn1'),
        document.getElementById('heldBillsBtn2'),
        document.getElementById('holdBillBtn')
      ].filter(Boolean);

      if (fields.length > 0) {
        const currentIndex = fields.indexOf(document.activeElement);
        if (currentIndex === -1 || currentIndex === fields.length - 1) {
          fields[0].focus();
          fields[0].select();
        } else {
          fields[currentIndex + 1].focus();
          fields[currentIndex + 1].select();
        }
      }
      return;
    }

    // Alt: Cycle focus through Customer, Quick Add, Payment Method, Invoice Notes
    if (e.key === 'Alt') {
      e.preventDefault();
      const fields = [
        document.getElementById('posCustomer'),
        document.getElementById('posQuickCustomerBtn'),
        document.getElementById('posPayment'),
        document.getElementById('posNotes')
      ].filter(Boolean);

      if (fields.length > 0) {
        const currentIndex = fields.indexOf(document.activeElement);
        if (currentIndex === -1 || currentIndex === fields.length - 1) {
          fields[0].focus();
          // if it's a select or input, we can't always select(), but for text inputs we can
          if(fields[0].select) fields[0].select();
        } else {
          fields[currentIndex + 1].focus();
          if(fields[currentIndex + 1].select) fields[currentIndex + 1].select();
        }
      }
      return;
    }



    // Enter in payment fields -> Checkout
    if (e.key === 'Enter') {
      const activeId = document.activeElement ? document.activeElement.id : '';
      if (['posDiscount', 'posTax', 'posPaid'].includes(activeId)) {
        e.preventDefault();
        checkout();
        return;
      }
    }

    // F8: Generate Invoice
    if (e.key === 'F8') {
      e.preventDefault();
      checkout();
      return;
    }

    // F9 or Shift+Delete: Clear Cart
    if (e.key === 'F9' || (e.key === 'Delete' && e.shiftKey)) {
      e.preventDefault();
      clearCart();
      return;
    }

    // Escape: Clear Search or Cart Selection
    if (e.key === 'Escape') {
      e.preventDefault();
      if (searchEl) {
        searchEl.value = '';
        posFilter.q = '';
        renderMedGrid();
        searchEl.focus();
      }
      return;
    }

    // Auto-focus search if typing alphanumeric and nothing else focused
    if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
      if (document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'SELECT' && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'BUTTON') {
        if (searchEl) {
          searchEl.focus();
        }
      }
    }

    // Arrow Down or Right from search or body -> focus first cart row
    if ((e.key === 'ArrowDown' || e.key === 'ArrowRight') && (isSearchFocused || document.activeElement === document.body)) {
      const dropdown = document.getElementById('posSearchDropdown');
      if (dropdown && !dropdown.classList.contains('hidden') && e.key === 'ArrowDown') {
        // Dropdown is visible and ArrowDown was pressed, do nothing (posSearchEl listener handles it)
        return;
      }
      e.preventDefault();
      const firstRow = document.querySelector('.cart-row');
      if (firstRow) firstRow.focus();
    }

    // Cart Navigation
    if (document.activeElement.classList.contains('cart-row')) {
      const rows = Array.from(document.querySelectorAll('.cart-row'));
      const index = rows.indexOf(document.activeElement);
      
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (index < rows.length - 1) rows[index + 1].focus();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (index > 0) rows[index - 1].focus();
        else if (searchEl) searchEl.focus();
      } else if (e.key === 'Enter') {
        e.preventDefault();
        // Focus the qty input inside this row
        const qtyInput = document.activeElement.querySelector('.qty-display');
        if (qtyInput) {
          qtyInput.focus();
          qtyInput.select();
        }
      } else if (e.key === 'Delete' || e.key === 'Backspace') {
        e.preventDefault();
        const id = document.activeElement.getAttribute('data-id');
        if (id) {
          const delIndex = index; // using the index variable already defined above
          removeFromCart(parseInt(id, 10));
          
          // Re-evaluate rows after deletion
          setTimeout(() => {
            const newRows = Array.from(document.querySelectorAll('.cart-row'));
            if (newRows.length === 0) {
              if (searchEl) searchEl.focus();
            } else if (delIndex > 0) {
              newRows[delIndex - 1].focus();
            } else {
              newRows[0].focus();
            }
          }, 10);
        }
      }
      return;
    }
  });
});

function addToCart(medId) {
  const med = store.get('medicines').find(m => m.id == medId);
  if (!med) return;
  const isExp = isExpired(med.expiry);
  const isOos = med.stock <= 0;
  
  if (isExp || isOos) {
      if (med.alternatives && med.alternatives.length > 0) {
          showSimilarMedicinesModal(med, isExp ? 'expired' : 'out of stock');
      } else {
          toast(isExp ? 'Cannot sell expired medicine!' : 'Out of stock!', 'danger');
      }
      return; 
  }

  const existing = cart.find(c => c.medId == medId);
  if (existing) {
    if (existing.qty >= med.stock) { toast('Not enough stock!', 'warning'); return; }
    existing.qty++;
    existing.sub = existing.qty * existing.price;
  } else {
    cart.push({ medId: med.id, name: med.name, price: parseFloat(med.sale), qty: 1, sub: parseFloat(med.sale), maxStock: parseFloat(med.stock) });
    if (med.requires_prescription) {
      Swal.fire({
        title: 'Prescription Required',
        text: `Please verify prescription for ${med.name}`,
        icon: 'warning',
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000
      });
    }
  }
  renderCart();
  renderMedGrid();
  toast(`${med.name} added`, 'success');

  setTimeout(() => {
    const qtyInput = document.getElementById(`cart-qty-${medId}`);
    if (qtyInput) {
      qtyInput.focus();
      qtyInput.select();
    }
  }, 50);
}

function showSimilarMedicinesModal(med, reason = 'out of stock') {
    document.getElementById('outOfStockMedName').textContent = med.name;
    document.getElementById('outOfStockMedReason').textContent = reason;
    const tbody = document.getElementById('similarMedTbody');
    let html = '';
    
    med.alternatives.forEach(alt => {
        const altMed = store.get('medicines').find(m => m.id == alt.id);
        if (altMed) {
            const isAltExp = isExpired(altMed.expiry);
            const isAltOos = altMed.stock <= 0;
            const disabled = isAltExp || isAltOos;
            
            html += `<tr>
                <td>${altMed.name} <small style="color:var(--text-muted);">${altMed.generic ? '('+altMed.generic+')' : ''}</small>
                ${isAltExp ? '<br><small style="color:var(--danger)">Expired</small>' : ''}
                </td>
                <td>PKR ${parseFloat(altMed.sale).toFixed(2)}</td>
                <td style="color:${isAltOos ? 'var(--danger)' : 'var(--success)'}; font-weight:bold;">${altMed.stock}</td>
                <td>
                    <button class="btn btn-primary btn-sm" onclick="addToCartAndCloseSimilar(${altMed.id})" ${disabled ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : 'tabindex="0"'}>
                        Add to Cart
                    </button>
                </td>
            </tr>`;
        }
    });
    
    if (!html) {
        html = `<tr><td colspan="4" class="text-center py-4 text-muted">No alternatives found in local system.</td></tr>`;
    }
    
    tbody.innerHTML = html;
    document.getElementById('similarMedModal').classList.remove('hidden');
}

function closeSimilarMedModal() {
    document.getElementById('similarMedModal').classList.add('hidden');
}

function addToCartAndCloseSimilar(medId) {
    addToCart(medId);
    closeSimilarMedModal();
}

function changeQty(medId, delta) {
  const item = cart.find(c => c.medId == medId);
  if (!item) return;
  const newQty = item.qty + delta;
  if (newQty <= 0) { removeFromCart(medId); return; }
  if (newQty > item.maxStock) { toast('Not enough stock!', 'warning'); return; }
  item.qty = newQty;
  item.sub = item.qty * item.price;
  renderCart();
  renderMedGrid();
}

function setQty(medId, qtyValue) {
  const item = cart.find(c => c.medId == medId);
  if (!item) return;
  const newQty = parseInt(qtyValue, 10);
  if (isNaN(newQty) || newQty <= 0) { 
    item.qty = 1; 
  } else if (newQty > item.maxStock) { 
    toast('Not enough stock!', 'warning'); 
    item.qty = item.maxStock;
  } else {
    item.qty = newQty;
  }
  item.sub = item.qty * item.price;
  renderCart();
  renderMedGrid();
}

function setPrice(medId, priceValue) {
  const item = cart.find(c => c.medId == medId);
  if (!item) return;
  const newPrice = parseFloat(priceValue);
  if (isNaN(newPrice) || newPrice < 0) {
    toast('Invalid amount', 'warning');
    renderCart();
    return;
  }
  item.price = newPrice;
  item.sub = item.qty > 0 ? (newPrice * item.qty) : 0;
  renderCart();
  renderMedGrid();
}

function removeFromCart(medId) {
  cart = cart.filter(c => c.medId != medId);
  renderCart();
  renderMedGrid();
}

function clearCart() {
  cart = [];
  store.set('cart', []);
  renderCart();
  renderMedGrid();
  document.getElementById('posDiscount').value = 0;
  document.getElementById('posTax').value = 0;
  document.getElementById('posPaid').value = 0;
  document.getElementById('posNotes').value = '';
  
  sessionStorage.removeItem('editInvoiceId');
  const btn = document.getElementById('checkoutBtn');
  if (btn) {
      btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/></svg> Generate Invoice`;
  }
  const title = document.getElementById('billSummaryTitle');
  if (title) title.innerHTML = `Bill Summary`;
  const refundBtn = document.getElementById('posRefundBtn');
  const clearBtn = document.getElementById('posClearBtn');
  if (refundBtn) refundBtn.classList.add('hidden');
  if (clearBtn) {
      clearBtn.classList.remove('hidden');
      clearBtn.innerHTML = 'Clear Cart';
  }
}

// State for the active dosage editing
let activeDosageState = {
  morning: false,
  afternoon: false,
  evening: false,
  night: false,
  meal: '', // 'Before Meal', 'After Meal', 'Any Time'
};

function openDosageModal(medId) {
  const item = cart.find(c => c.medId == medId);
  if (!item) return;
  
  document.getElementById('dosageMedId').value = medId;
  document.getElementById('dosageInput').value = item.dosage || '';
  
  // Reset state
  activeDosageState = {
    morning: false,
    afternoon: false,
    evening: false,
    night: false,
    meal: ''
  };
  document.getElementById('dosageQty').value = '1';
  document.getElementById('dosageUnit').value = 'Tablet';
  document.getElementById('dosageDays').value = '';
  
  // Parse existing dosage if any
  if (item.dosage) {
    const dosageStr = item.dosage.toLowerCase();
    
    // Parse Qty (e.g. "1.5 Tablet" or "2 Capsule")
    const qtyMatch = item.dosage.match(/^([\d\/\.]+)\s*([A-Za-z]+)?/);
    if (qtyMatch) {
      document.getElementById('dosageQty').value = qtyMatch[1];
      if (qtyMatch[2]) {
        const unit = qtyMatch[2].charAt(0).toUpperCase() + qtyMatch[2].slice(1);
        if (['Tablet', 'Capsule', 'Spoon', 'Drops', 'Injection', 'Ml'].includes(unit)) {
          document.getElementById('dosageUnit').value = unit === 'Ml' ? 'ml' : unit;
        }
      }
    }
    
    // Parse timing checkboxes
    const patterns = dosageStr.match(/([0-9])\s*[-–—\/]\s*([0-9])\s*[-–—\/]\s*([0-9])(?:\s*[-–—\/]\s*([0-9]))?/);
    if (patterns) {
      activeDosageState.morning = parseInt(patterns[1]) > 0;
      activeDosageState.afternoon = parseInt(patterns[2]) > 0;
      activeDosageState.evening = parseInt(patterns[3]) > 0;
      if (patterns[4]) {
        activeDosageState.night = parseInt(patterns[4]) > 0;
      }
    } else {
      if (dosageStr.includes('morning') || dosageStr.includes('صبح')) activeDosageState.morning = true;
      if (dosageStr.includes('afternoon') || dosageStr.includes('noon') || dosageStr.includes('دوپہر')) activeDosageState.afternoon = true;
      if (dosageStr.includes('evening') || dosageStr.includes('شام')) activeDosageState.evening = true;
      if (dosageStr.includes('night') || dosageStr.includes('رات')) activeDosageState.night = true;
    }
    
    // Parse meal
    if (dosageStr.includes('before meal') || dosageStr.includes('قبل')) {
      activeDosageState.meal = 'Before Meal';
    } else if (dosageStr.includes('after meal') || dosageStr.includes('بعد')) {
      activeDosageState.meal = 'After Meal';
    } else if (dosageStr.includes('any time')) {
      activeDosageState.meal = 'Any Time';
    }
    
    // Parse days
    const dayMatch = dosageStr.match(/(\d+)\s*(?:day|days|din|دن)/i);
    if (dayMatch) {
      document.getElementById('dosageDays').value = dayMatch[1];
    }
  }
  
  // Render visual states
  updateDosageButtonStates();
  
  // Attach listeners if not already attached
  if (!window.dosageListenersAttached) {
    const qtyEl = document.getElementById('dosageQty');
    const unitEl = document.getElementById('dosageUnit');
    const daysEl = document.getElementById('dosageDays');
    if (qtyEl) qtyEl.addEventListener('input', () => updateDosagePreview(false));
    if (unitEl) unitEl.addEventListener('change', () => updateDosagePreview(false));
    if (daysEl) daysEl.addEventListener('input', () => updateDosagePreview(true));
    window.dosageListenersAttached = true;
  }
  
  // Update preview on open, but triggeredByDaysInput = true to preserve existing days values
  updateDosagePreview(true);
  
  document.getElementById('dosageModal').classList.remove('hidden');
  document.getElementById('dosageInput').focus();
}

function updateDosageButtonStates() {
  const times = ['morning', 'afternoon', 'evening', 'night'];
  times.forEach(t => {
    const btn = document.getElementById('btnDose' + t.charAt(0).toUpperCase() + t.slice(1));
    if (btn) {
      if (activeDosageState[t]) {
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-outline');
      } else {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline');
      }
    }
  });
  
  const meals = {
    'Before Meal': 'btnMealBefore',
    'After Meal': 'btnMealAfter',
    'Any Time': 'btnMealAny'
  };
  
  Object.keys(meals).forEach(m => {
    const btn = document.getElementById(meals[m]);
    if (btn) {
      if (activeDosageState.meal === m) {
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-outline');
      } else {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline');
      }
    }
  });
}

function toggleDoseTime(time) {
  activeDosageState[time] = !activeDosageState[time];
  updateDosageButtonStates();
  updateDosagePreview(false);
}

function toggleMealDose(meal) {
  if (activeDosageState.meal === meal) {
    activeDosageState.meal = ''; // untoggle
  } else {
    activeDosageState.meal = meal;
  }
  updateDosageButtonStates();
  updateDosagePreview(false);
}

function applyDosagePreset(preset) {
  if (preset === '1-0-1') {
    activeDosageState.morning = true;
    activeDosageState.afternoon = false;
    activeDosageState.evening = false;
    activeDosageState.night = true;
  } else if (preset === '1-1-1') {
    activeDosageState.morning = true;
    activeDosageState.afternoon = true;
    activeDosageState.evening = true;
    activeDosageState.night = false;
  }
  updateDosageButtonStates();
  updateDosagePreview(false);
}

function updateDosagePreview(triggeredByDaysInput = false) {
  const medId = document.getElementById('dosageMedId').value;
  const item = cart.find(c => c.medId == medId);
  const totalQty = item ? item.qty : 1;
  
  // Custom parsing to handle fractions like 1/2
  let qtyVal = 0;
  const qtyStr = document.getElementById('dosageQty').value.trim();
  if (qtyStr.includes('/')) {
    const parts = qtyStr.split('/');
    if (parts.length === 2) {
      const num = parseFloat(parts[0]);
      const den = parseFloat(parts[1]);
      if (den > 0) qtyVal = num / den;
    }
  } else {
    qtyVal = parseFloat(qtyStr) || 0;
  }
  
  // Validation for Qty Per Dose
  const warningEl = document.getElementById('dosageQtyWarning');
  const saveBtn = document.querySelector('#dosageModal .modal-footer button.btn-primary');
  
  if (qtyVal > totalQty) {
    if (warningEl) {
      warningEl.textContent = `Qty per dose cannot exceed total quantity in cart (${totalQty})`;
      warningEl.style.display = 'block';
    }
    if (saveBtn) saveBtn.disabled = true;
  } else {
    if (warningEl) {
      warningEl.style.display = 'none';
    }
    if (saveBtn) saveBtn.disabled = false;
  }
  
  // Calculate days automatically if not triggered by days input
  if (!triggeredByDaysInput) {
    let dosesPerDay = 0;
    if (activeDosageState.morning) dosesPerDay += 1;
    if (activeDosageState.afternoon) dosesPerDay += 1;
    if (activeDosageState.evening) dosesPerDay += 1;
    if (activeDosageState.night) dosesPerDay += 1;
    
    if (qtyVal > 0 && dosesPerDay > 0 && item) {
      const calculatedDays = item.qty / (qtyVal * dosesPerDay);
      // Round to 1 decimal place
      const roundedDays = Math.round(calculatedDays * 10) / 10;
      document.getElementById('dosageDays').value = roundedDays;
    } else {
      document.getElementById('dosageDays').value = '';
    }
  }
  
  const qty = document.getElementById('dosageQty').value.trim();
  const unit = document.getElementById('dosageUnit').value;
  const days = document.getElementById('dosageDays').value.trim();
  
  let times = [];
  if (activeDosageState.morning) times.push('Morning');
  if (activeDosageState.afternoon) times.push('Afternoon');
  if (activeDosageState.evening) times.push('Evening');
  if (activeDosageState.night) times.push('Night');
  
  let text = '';
  if (qty) {
    text += qty;
    if (unit) text += ' ' + unit;
  }
  
  if (times.length > 0) {
    if (text) text += ' - ';
    text += times.map(t => '1 ' + t).join(', ');
  }
  
  if (activeDosageState.meal) {
    if (text) text += ', ';
    text += activeDosageState.meal;
  }
  
  if (days) {
    if (text) text += ', ';
    text += days + (parseFloat(days) === 1 ? ' Day' : ' Days');
  }
  
  document.getElementById('dosageInput').value = text;
}

function closeDosageModal() {
  document.getElementById('dosageModal').classList.add('hidden');
}

function saveDosage() {
  const medId = document.getElementById('dosageMedId').value;
  const text = document.getElementById('dosageInput').value.trim();
  const item = cart.find(c => c.medId == medId);
  if (item) {
    item.dosage = text;
    renderCart();
  }
  closeDosageModal();
}

function renderCart() {
  store.set('cart', cart);
  const totalQty = cart.reduce((s, c) => s + c.qty, 0);
  const badge = document.getElementById('cartBadge');
  if (badge) badge.textContent = totalQty + ' item' + (totalQty !== 1 ? 's' : '');

  const tbody = document.getElementById('cartTbody');
  if (!cart.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty-cell">Cart is empty — click any medicine to add</td></tr>';
    renderCartSummary();
    return;
  }
  tbody.innerHTML = cart.map(item =>
    `<tr class="cart-row" tabindex="0" data-id="${item.medId}">
      <td>
        <div style="font-weight:500">${item.name}</div>
        ${item.dosage ? `<div style="font-size:11px;color:var(--text-muted);font-style:italic">Dosage: ${item.dosage}</div>` : ''}
        <button class="btn btn-sm btn-ghost" style="padding:0;font-size:11px;height:auto;margin-top:2px;color:var(--primary)" onclick="openDosageModal(${item.medId})">${item.dosage ? 'Edit Dosage' : '+ Add Dosage'}</button>
      </td>
      <td>
        <div style="display:flex; align-items:center; gap:4px;">
          <span style="font-size:13px;">PKR</span>
          <input type="number" step="1" min="0" value="${Number(item.price).toFixed(2)}" style="border: 1px solid var(--border); background: var(--surface); color: var(--text); padding: 0 4px; text-align: left; border-radius: 4px; height: 26px; width: 75px; font-weight: 500; outline: none; transition: border-color 0.2s;" onchange="setPrice(${item.medId}, this.value)" onfocus="this.select()" onkeydown="handlePriceKeydown(event, this, ${item.medId})">
        </div>
      </td>
      <td>
        <div class="qty-control">
          <button class="qty-btn" onclick="changeQty(${item.medId}, -1)">−</button>
          <input type="number" id="cart-qty-${item.medId}" class="qty-display" style="border: 1px solid var(--border); background: var(--surface); color: var(--text); padding: 0; text-align: center; border-radius: 4px; height: 24px; width: 50px;" min="1" value="${item.qty}" onchange="setQty(${item.medId}, this.value)" onkeydown="handleQtyKeydown(event, this, ${item.medId})">
          <button class="qty-btn" onclick="changeQty(${item.medId}, 1)">+</button>
        </div>
      </td>
      <td style="font-weight:600;color:var(--primary)">${fmtCur(item.sub)}</td>
      <td><button class="action-btn del" onclick="removeFromCart(${item.medId})">${DEL_SVG}</button></td>
    </tr>`
  ).join('');
  renderCartSummary();
}

window.handleQtyKeydown = function(e, inputEl, medId) {
  if (e.key === 'Enter') {
    e.preventDefault();
    setQty(medId, inputEl.value);
    document.getElementById('posSearch').focus();
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    inputEl.value = parseInt(inputEl.value || 0) + 1;
    inputEl.select();
  } else if (e.key === 'ArrowDown') {
    e.preventDefault();
    const val = parseInt(inputEl.value || 0);
    if (val > 1) {
      inputEl.value = val - 1;
    }
    inputEl.select();
  }
};

window.handlePriceKeydown = function(e, inputEl, medId) {
  if (e.key === 'Enter') {
    e.preventDefault();
    setPrice(medId, inputEl.value);
    document.getElementById('posSearch').focus();
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    inputEl.value = (parseFloat(inputEl.value || 0) + 1).toFixed(2);
    inputEl.select();
  } else if (e.key === 'ArrowDown') {
    e.preventDefault();
    const val = parseFloat(inputEl.value || 0);
    if (val >= 1) {
      inputEl.value = (val - 1).toFixed(2);
    } else {
      inputEl.value = "0.00";
    }
    inputEl.select();
  }
};

function renderCartSummary() {
  const subtotal = cart.reduce((s, c) => s + c.sub, 0);
  const discount = parseFloat(document.getElementById('posDiscount')?.value || 0);
  const tax = parseFloat(document.getElementById('posTax')?.value || 0);

  const discAmt = subtotal * discount / 100;
  const taxAmt = (subtotal - discAmt) * tax / 100;
  const grand = subtotal - discAmt + taxAmt;

  const editInvId = sessionStorage.getItem('editInvoiceId');
  const paidEl = document.getElementById('posPaid');
  if (paidEl && paidEl.value === '') {
    paidEl.value = 0;
  }

  const alreadyPaidRow = document.getElementById('alreadyPaidRow');
  const sumAlreadyPaid = document.getElementById('sumAlreadyPaid');
  if (editInvId && alreadyPaidRow && sumAlreadyPaid) {
    alreadyPaidRow.style.display = 'flex';
    sumAlreadyPaid.textContent = fmtCur(sessionStorage.getItem('editInvoicePaid') || 0);
  } else if (alreadyPaidRow) {
    alreadyPaidRow.style.display = 'none';
  }

  const paid = parseFloat(paidEl?.value || 0);
  const realDue = Math.max(0, grand - paid);
  const realRet = Math.max(0, paid - grand);
  
  let dispDue = realDue;
  let dispRet = realRet;
  
  const custIdForLedger = document.getElementById('posCustomer')?.value;
  const custObj = custIdForLedger ? store.get('customers')?.find(c => c.id == custIdForLedger) : null;
  const bal = custObj ? parseFloat(custObj.balance || 0) : 0;
  
  let dispBal = bal;
  
  const adjustLedgerCb = document.getElementById('adjustLedgerCb');
  if (adjustLedgerCb && adjustLedgerCb.checked) {
      dispDue = 0;
      dispRet = 0;
      // Visually calculate new balance based on the net difference
      dispBal = bal + (grand - paid);
  }

  document.getElementById('sumItems').textContent = cart.reduce((s, c) => s + c.qty, 0);
  document.getElementById('sumSubtotal').textContent = fmtCur(subtotal);
  document.getElementById('sumGrandTotal').textContent = fmtCur(grand);
  document.getElementById('sumDue').textContent = fmtCur(dispDue);
  document.getElementById('sumReturn').textContent = fmtCur(dispRet);

  // Show/Hide adjust ledger checkbox
  const adjustRow = document.getElementById('adjustLedgerRow');
  const balRow = document.getElementById('custBalanceRow');
  
  if (adjustRow) {
    if (custIdForLedger) {
      if (balRow) {
          if (dispBal > 0) {
              document.getElementById('custBalanceLabel').textContent = 'Customer will pay';
              document.getElementById('sumCustBalance').textContent = fmtCur(dispBal);
          } else if (dispBal < 0) {
              document.getElementById('custBalanceLabel').textContent = 'Store will pay';
              document.getElementById('sumCustBalance').textContent = fmtCur(Math.abs(dispBal));
          } else {
              document.getElementById('custBalanceLabel').textContent = 'Settled';
              document.getElementById('sumCustBalance').textContent = fmtCur(0);
          }
          balRow.style.display = 'flex';
      }
      adjustRow.style.display = 'flex';
      const lbl = adjustRow.querySelector('label');
      if (lbl) {
        if (realRet > 0) {
          lbl.lastChild.textContent = ' Adjust Return in Ledger';
        } else if (realDue > 0) {
          lbl.lastChild.textContent = ' Charge Due to Ledger';
        } else {
          lbl.lastChild.textContent = ' Adjust Ledger';
        }
      }
    } else {
      if (balRow) balRow.style.display = 'none';
      adjustRow.style.display = 'none';
      const cb = document.getElementById('adjustLedgerCb');
      if (cb) cb.checked = false;
    }
  }
}

async function checkout() {
  if (!cart.length) { toast('Cart is empty!', 'warning'); return; }

  const discount = parseFloat(document.getElementById('posDiscount').value || 0);
  const tax = parseFloat(document.getElementById('posTax').value || 0);
  const paid = parseFloat(document.getElementById('posPaid').value || 0);
  const custId = document.getElementById('posCustomer').value || null;
  const payment = document.getElementById('posPayment').value;
  const notes = document.getElementById('posNotes').value;

  const adjustLedgerCb = document.getElementById('adjustLedgerCb');
  const adjust_ledger = (adjustLedgerCb && adjustLedgerCb.checked) ? 1 : 0;
  
  // Calculate grand to check due
  const subtotal = cart.reduce((s, c) => s + (c.qty * c.price), 0);
  const discAmt = subtotal * (discount / 100);
  const taxAmt = (subtotal - discAmt) * (tax / 100);
  const grand = subtotal - discAmt + taxAmt;
  const due = Math.max(0, grand - paid);

  if (due > 0 && !custId) {
      toast('Walk-in Customer must pay the full amount.', 'warning');
      return;
  }

  const payload = {
      invoice_id: sessionStorage.getItem('editInvoiceId') || null,
      customer_id: custId,
      discount_percent: discount,
      tax_percent: tax,
      paid_amount: paid,
      payment_method: payment,
      notes: notes,
      adjust_ledger: adjust_ledger,
      items: cart.map(c => ({
          medicine_id: c.medId,
          name: c.name,
          quantity: c.qty,
          unit_price: c.price,
          dosage: c.dosage || null
      }))
  };

  try {
      const btn = document.getElementById('checkoutBtn');
      const origText = btn.innerHTML;
      btn.innerHTML = 'Processing...';
      btn.disabled = true;

      const invoice = await api('/pos/checkout', 'POST', payload);
      
      sessionStorage.removeItem('editInvoiceId');
      clearCart();
      await syncData();
      
      toast(`Invoice generated successfully!`, 'success');
      showInvoiceModal(invoice);

      if (document.getElementById('autoPrint')?.checked) {
          setTimeout(printInvoice, 300);
      }
      btn.innerHTML = origText;
      btn.disabled = false;

  } catch(e) {
      toast(e.message, 'danger');
      const btn = document.getElementById('checkoutBtn');
      btn.innerHTML = 'Generate Invoice';
      btn.disabled = false;
  }
}

// ============================================================
// HOLD BILL FUNCTIONALITY
// ============================================================
function holdBill() {
  if (!cart.length) { toast('Cart is empty!', 'warning'); return; }
  let heldBills = JSON.parse(localStorage.getItem('heldBills') || '[]');
  const bill = {
    id: Date.now(),
    date: new Date().toLocaleString(),
    cart: [...cart],
    customer_id: document.getElementById('posCustomer').value,
    discount: document.getElementById('posDiscount').value,
    tax: document.getElementById('posTax').value,
    payment_method: document.getElementById('posPayment').value,
    notes: document.getElementById('posNotes').value,
    total: document.getElementById('sumGrandTotal').innerText
  };
  heldBills.push(bill);
  localStorage.setItem('heldBills', JSON.stringify(heldBills));
  clearCart();
  updateHeldBillsCount();
  toast('Bill held successfully!', 'success');
}

function updateHeldBillsCount() {
  let heldBills = JSON.parse(localStorage.getItem('heldBills') || '[]');
  const btns = document.querySelectorAll('.held-bills-btn');
  btns.forEach(btn => {
    btn.innerText = `Held Bills (${heldBills.length})`;
  });
}

function showHeldBills() {
  let heldBills = JSON.parse(localStorage.getItem('heldBills') || '[]');
  const list = document.getElementById('heldBillsList');
  if (!heldBills.length) {
    list.innerHTML = '<div style="padding:20px; text-align:center; color:var(--text-muted)">No held bills.</div>';
  } else {
    let html = '';
    // Reverse loop to show most recent first, while keeping original index
    for (let i = heldBills.length - 1; i >= 0; i--) {
      const b = heldBills[i];
      const isSelected = (i === heldBills.length - 1);
      html += `
      <div class="held-bill-row ${isSelected ? 'selected-bill' : ''}" data-index="${i}" style="padding:12px; border:1px solid ${isSelected ? 'var(--primary)' : 'var(--border)'}; border-radius:6px; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center; background:${isSelected ? '#f0f7ff' : '#fff'}; transition: all 0.2s;">
        <div>
          <div style="font-weight:600; margin-bottom:4px; color:${isSelected ? 'var(--primary)' : 'inherit'}">Bill #${b.id} - ${b.date}</div>
          <div style="font-size:13px; color:var(--text-muted)">Items: ${b.cart.length} | Total: ${b.total}</div>
        </div>
        <div style="display:flex; gap:8px;">
          <button type="button" class="btn btn-outline btn-sm restore-btn" onclick="restoreHeldBill(${i})">Restore</button>
          <button type="button" class="btn btn-danger btn-sm" onclick="deleteHeldBill(${i})">&times;</button>
        </div>
      </div>
      `;
    }
    list.innerHTML = html;
  }
  document.getElementById('heldBillsModal').classList.remove('hidden');
}

function closeHeldBillsModal() {
  document.getElementById('heldBillsModal').classList.add('hidden');
}

function restoreHeldBill(index) {
  if (cart.length) {
    if (!confirm('Current cart will be cleared. Continue?')) return;
  }
  let heldBills = JSON.parse(localStorage.getItem('heldBills') || '[]');
  const b = heldBills[index];
  if (!b) return;

  cart = b.cart;
  try { if (document.getElementById('posCustomer')) document.getElementById('posCustomer').value = b.customer_id || ""; } catch(e){}
  try { if (document.getElementById('posDiscount')) document.getElementById('posDiscount').value = b.discount || 0; } catch(e){}
  try { if (document.getElementById('posTax')) document.getElementById('posTax').value = b.tax || 0; } catch(e){}
  try { if (document.getElementById('posPayment')) document.getElementById('posPayment').value = b.payment_method || "Cash"; } catch(e){}
  try { if (document.getElementById('posNotes')) document.getElementById('posNotes').value = b.notes || ""; } catch(e){}
  
  renderCart();
  closeHeldBillsModal();
  deleteHeldBill(index);
  toast('Bill restored!', 'success');
}

function deleteHeldBill(index) {
  let heldBills = JSON.parse(localStorage.getItem('heldBills') || '[]');
  heldBills.splice(index, 1);
  localStorage.setItem('heldBills', JSON.stringify(heldBills));
  updateHeldBillsCount();
  const modal = document.getElementById('heldBillsModal');
  if (modal && !modal.classList.contains('hidden')) {
    showHeldBills();
  }
}

// Call update on load
document.addEventListener('DOMContentLoaded', () => {
    updateHeldBillsCount();
});

// ============================================================
// INVOICE MODAL
// ============================================================
let currentPreviewInvoice = null;
function showInvoiceModal(invoice) {
  currentPreviewInvoice = invoice;
  document.getElementById('invoicePreview').innerHTML = buildInvoiceHTML(invoice);
  document.getElementById('invoiceModal').classList.remove('hidden');
}
function closeInvoiceModal() { document.getElementById('invoiceModal').classList.add('hidden'); }

// Thermal receipt CSS — 80mm roll width (~302px usable)
const THERMAL_CSS = `
  * { box-sizing: border-box; margin: 0; padding: 0; }
  @page { size: 77mm auto; margin: 0; }
  body { background: #fff; margin: 0; padding: 0; }
  .receipt {
    width: 100%;
    padding: 0;
    margin: 0;
    font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: 11px;
    font-weight: normal;
    color: #000;
    background: #fff;
    line-height: 1.4;
  }
  .r-center { text-align: center; }
  .r-logo {
    width: 36px; height: 36px;
    background: #000 !important;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 4px;
    color: #fff !important;
    font-size: 16px;
    font-weight: normal;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .r-store-name {
    font-size: 18px;
    font-weight: normal;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
  }
  .r-store-sub { font-size: 10px; font-weight: normal; color: #000; line-height: 1.5; }
  .r-divider { border: none; border-top: 1px dashed #000; margin: 4px 0; }
  .r-divider-solid { border: none; border-top: 1px solid #000; margin: 4px 0; }
  .r-divider-double { border: none; border-top: 2px solid #000; margin: 4px 0; }
  .r-row { display: flex; justify-content: space-between; font-size: 11px; font-weight: normal; padding: 1px 0; }
  .r-row .label { color: #000; }
  .r-row .val { font-weight: normal; }
  .r-inv-num { font-size: 12px; font-weight: normal; letter-spacing: 1px; }
  /* Items table */
  .r-items { width: 100%; border-collapse: collapse; margin: 3px 0; }
  .r-items thead tr { border-bottom: 1px solid #000; border-top: 1px solid #000; }
  .r-items th {
    font-size: 10px;
    font-weight: normal;
    padding: 2px 2px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  .r-items th:last-child, .r-items td:last-child { text-align: right; }
  .r-items th:nth-child(2), .r-items td:nth-child(2) { text-align: center; }
  .r-items th:nth-child(3), .r-items td:nth-child(3) { text-align: right; }
  .r-items td {
    font-size: 11px;
    font-weight: normal;
    padding: 2px 2px;
    vertical-align: top;
    border-bottom: 1px dashed #666;
  }
  .r-items tbody tr:last-child td { border-bottom: none; }
  .r-item-name { font-size: 11px; font-weight: normal; line-height: 1.25; }
  /* Totals */
  .r-totals { width: 100%; font-size: 11px; font-weight: normal; margin-top: 2px; }
  .r-totals td { padding: 1px 0; }
  .r-totals td:last-child { text-align: right; font-weight: normal; }
  .r-grand { font-size: 14px; font-weight: normal; }
  .r-grand td:last-child { font-size: 14px; font-weight: normal; }
  /* Paid / Due */
  .r-paid { font-size: 12px; font-weight: normal; }
  .r-due { color: #000; font-weight: normal; }
  .r-ret { color: #000; font-weight: normal; }
  /* Notes */
  .r-notes { font-size: 10px; font-weight: normal; color: #000; border-left: 2px solid #000; padding-left: 5px; margin: 3px 0; }
  /* Footer */
  .r-footer { text-align: center; font-size: 11px; font-weight: normal; color: #000; margin-top: 3px; line-height: 1.6; }
  .r-footer .r-thanks { font-size: 9px; font-weight: bold; color: #000; }
  .r-barcode { font-family: 'Courier New', Courier, monospace; font-size: 11px; font-weight: normal; letter-spacing: 2px; color: #000; }
  @media print {
    @page { size: 77mm auto; margin: 0; }
    body { margin: 0; font-smooth: never; -webkit-font-smoothing: none; }
  }
`;

function buildInvoiceHTML(inv) {
  // Build item rows — wrap long name to second line
  const itemRows = inv.items.map(it => `
    <tr>
      <td>
        <div class="r-item-name">${it.name}</div>
      </td>
      <td style="text-align:center">${it.qty}</td>
      <td style="text-align:right">${parseFloat(it.price).toFixed(2)}</td>
      <td style="text-align:right">${parseFloat(it.sub).toFixed(2)}</td>
    </tr>
    ${it.dosage ? `<tr><td colspan="4"><div style="font-size:10px;font-style:italic;color:#555;padding-bottom:3px;border-bottom:1px solid transparent;">Dosage: ${it.dosage}</div></td></tr>` : ''}`).join('');

  const customerObj = inv.custId ? getCustomer(inv.custId) : null;
  const custPhone = customerObj ? (customerObj.phone || '') : '';
  const custBalance = customerObj ? parseFloat(customerObj.balance || 0) : 0;

  const sName = window.printSettings?.name || 'MediPos Pharmacy';
  const sDesc = (window.printSettings?.desc || "Shop #12, Main Market").replace(/\\n/g, '<br>');
  const sAddress = (window.printSettings?.address || "Faisalabad, Punjab, Pakistan\\nPh: 041-1234567").replace(/\\n/g, '<br>');
  const sHeading = window.printSettings?.heading || 'INVOICE';
 const sFooter = (window.printSettings?.footer || "Thank You!\nGet Well Soon.").replace(/\n/g, '<br>');
  const sLogo = window.printSettings?.logo ? `<img src="${window.printSettings.logo}" style="max-height:40px; margin-bottom: 5px;">` : `<div class="r-logo">${sName.charAt(0)}</div>`;

  const isRefund = String(inv.id).startsWith('REF-') || inv.payment === 'refund' || inv.status === 'refunded';
  const refundBanner = inv.status === 'refunded' ? `<div style="text-align:center; color:red; border:2px solid red; font-size:14px; font-weight:bold; padding:6px; margin: 8px 0; border-radius:4px; text-transform:uppercase; letter-spacing:1px;">Refunded Invoice</div>` : '';

  return `<div class="receipt" id="invoicePrintArea">

    <!-- Header -->
    <div class="r-center">
      ${sLogo}
      <div class="r-store-name">${sName}</div>
      <div class="r-store-sub">
        ${sDesc}
        ${sDesc && sAddress ? '<br>' : ''}
        ${sAddress}
      </div>
      <div style="font-weight:bold; font-size:14px; margin-top:5px;">${sHeading}</div>
    </div>
    ${refundBanner}

    <hr class="r-divider-solid"/>

    <!-- Invoice meta -->
    <div class="r-row"><span class="label">Invoice#</span><span class="val r-inv-num">${inv.id}</span></div>
    <div class="r-row"><span class="label">Date</span><span class="val">${fmtDateTime(inv.date)}</span></div>
    <div class="r-row"><span class="label">Cashier</span><span class="val">${inv.cashier}</span></div>
    <div class="r-row"><span class="label">Payment</span><span class="val" style="text-transform:capitalize">${inv.payment}</span></div>

    <hr class="r-divider"/>

    <!-- Customer -->
    <div class="r-row"><span class="label">Customer</span><span class="val">${inv.custName}</span></div>
    ${custPhone ? `<div class="r-row"><span class="label">Phone</span><span class="val">${custPhone}</span></div>` : ''}

    <hr class="r-divider-solid"/>

    <!-- Items -->
    <table class="r-items">
      <thead>
        <tr>
          <th style="width:42%">Item</th>
          <th style="width:10%;text-align:center">Qty</th>
          <th style="width:22%;text-align:right">Price</th>
          <th style="width:26%;text-align:right">Amt</th>
        </tr>
      </thead>
      <tbody>${itemRows}</tbody>
    </table>

    <hr class="r-divider-solid"/>

    <!-- Totals -->
    <table class="r-totals">
      <tr><td>Subtotal</td><td>${fmtCur(Math.abs(inv.subtotal))}</td></tr>
      ${inv.discount > 0 ? `<tr><td>Discount (${inv.discount}%)</td><td>- ${fmtCur(Math.abs(inv.discAmt))}</td></tr>` : ''}
      ${inv.tax > 0 ? `<tr><td>Tax (${inv.tax}%)</td><td>+ ${fmtCur(Math.abs(inv.taxAmt))}</td></tr>` : ''}
    </table>

    <hr class="r-divider-double"/>

    <table class="r-totals">
      <tr class="r-grand"><td ${isRefund ? 'style="color:red; font-weight:bold;"' : ''}>${isRefund ? 'REFUND TOTAL' : 'GRAND TOTAL'}</td><td ${isRefund ? 'style="color:red; font-weight:bold;"' : ''}>${fmtCur(Math.abs(inv.grand))}</td></tr>
    </table>

    <hr class="r-divider"/>

    <table class="r-totals">
      <tr class="r-paid"><td>Paid (${inv.payment})</td><td>${fmtCur(inv.paid)}</td></tr>
      ${inv.due > 0 ? `<tr class="r-due"><td>Due Amount</td><td>${fmtCur(inv.due)}</td></tr>` : ''}
      ${inv.ledger_deduction > 0 ? `<tr><td style="font-size:11px; color:#555;">Deducted from Balance</td><td style="font-size:11px; color:#555;">${fmtCur(inv.ledger_deduction)}</td></tr>` : ''}
      ${inv.ret > 0 ? `<tr class="r-ret"><td ${isRefund ? 'style="color:red; font-weight:bold;"' : ''}>${isRefund ? 'Refunded Amount' : 'Return'}</td><td ${isRefund ? 'style="color:red; font-weight:bold;"' : ''}>${isRefund ? '- ' : ''}${fmtCur(inv.ret)}</td></tr>` : ''}
      ${inv.ledger_advance > 0 ? `<tr><td style="font-size:11px; color:#555;">Added to Balance</td><td style="font-size:11px; color:#555;">${fmtCur(inv.ledger_advance)}</td></tr>` : ''}
    </table>

    ${inv.notes ? `<hr class="r-divider"/><div class="r-notes"><strong>Note:</strong> ${inv.notes}</div>` : ''}

    <hr class="r-divider"/>

    <!-- Footer -->
    <div class="r-footer">
      <div class="r-thanks">${sFooter}</div>
      ${customerObj ? `
      <div style="margin-top: 15px; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 5px 0;">
         <div style="font-weight:bold; font-size: 12px; margin-bottom:3px; text-transform:uppercase;">Customer Ledger</div>
         <table style="width:100%; font-size: 11px; text-align: left;">
             <tr><td>Debit (Bill)</td><td style="text-align:right">${fmtCur(Math.abs(inv.grand))}</td></tr>
             <tr><td>Credit (Paid)</td><td style="text-align:right">${fmtCur(Math.abs(inv.paid))}</td></tr>
             <tr><td style="font-weight:bold">${custBalance > 0 ? 'Remaining Payable' : (custBalance < 0 ? 'Advance Balance' : 'Current Balance')}</td><td style="text-align:right; font-weight:bold">${fmtCur(Math.abs(custBalance))}</td></tr>
         </table>
      </div>
      ` : ''}
      <div style="margin-top: 12px; padding-top: 10px; border-top: 1px dashed #000; font-size: 11px; color: #000; text-align: center;">
        Developed with <span style="font-size: 12px;">&hearts;</span> by <strong style="font-size: 12px;">MUtech-Studio</strong><br>
       <strong style="font-size: 13px;">0308-6452242</strong>
       ${(inv.payment && inv.payment.toLowerCase().includes('online')) && window.printSettings?.qr_code ? `
       <div style="margin-top: 15px; text-align: center;">
           <div style="font-weight: bold; font-size: 14px; margin-bottom: 5px; color: #000;">Scan to pay</div>
           <img src="/storage/${window.printSettings.qr_code}" style="width: 120px; height: 120px; border: 1px solid #000; padding: 2px; margin: 0 auto; display: block;">
       </div>
       ` : ''}
       ${inv.fbr_invoice_number ? `
        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px dashed #000; text-align: center;">
            <div style="font-weight: bold; font-size: 16px; margin-bottom: 5px; color: #000;">FBR POS Invoice</div>
            <div style="font-size: 13px; margin-bottom: 5px; word-break: break-all; color: #000;">USIN: ${inv.fbr_invoice_number}</div>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${inv.fbr_invoice_number}" style="width: 100px; height: 100px; margin: 5px auto; display: block; border: 1px solid #000; padding: 2px;">
            <div style="font-size: 12px; color: #000;">Verify receipt via FBR Asaan Tax App</div>
        </div>
       ` : ''}
      </div>
    </div>

    <div style="height:12px"></div>
  </div>`;
}

function printInvoice() {
  const content = document.getElementById('invoicePrintArea').outerHTML;
  const title = document.getElementById('invoicePrintArea')?.querySelector?.('.r-inv-num')?.textContent || 'Invoice';
  
  let printFrame = document.getElementById('printFrame');
  if (!printFrame) {
    printFrame = document.createElement('iframe');
    printFrame.id = 'printFrame';
    printFrame.style.display = 'none';
    document.body.appendChild(printFrame);
  }

  const doc = printFrame.contentWindow.document;
  doc.open();
  doc.write(`<!DOCTYPE html><html><head><title>Receipt — ${title}</title><style>${THERMAL_CSS}</style></head><body>${content}</body></html>`);
  doc.close();

  setTimeout(() => {
    printFrame.contentWindow.focus();
    printFrame.contentWindow.print();
  }, 800);
}

function printDosageCard() {
  if (!currentPreviewInvoice) return;
  const inv = currentPreviewInvoice;
  
  const isEnglish = (window.printSettings?.dosage_card_lang || 'urdu') === 'english';
  
  const dateObj = new Date(inv.date);
  const formattedDate = `${String(dateObj.getDate()).padStart(2, '0')} / ${String(dateObj.getMonth() + 1).padStart(2, '0')} / ${dateObj.getFullYear()}`;
  
  const labelBefore = isEnglish ? 'Before' : 'قبل';
  const labelAfter = isEnglish ? 'After' : 'بعد';
  const labelAny = isEnglish ? 'Any Time' : 'کسی بھی وقت';
  const labelBeforeAfter = isEnglish ? 'Before/After' : 'قبل / بعد';
  
  const rows = inv.items.map(it => {
    let morning = false;
    let afternoon = false;
    let evening = false;
    let night = false;
    let meal = labelBeforeAfter;
    let days = '___';
    let qtyPerDose = '✓';
    
    if (it.dosage) {
      const dosageStr = it.dosage.toLowerCase();
      
      // Parse Qty (e.g. "2 Tablet" -> "2", "1/2 Tablet" -> "1/2", "0.5 Capsule" -> "0.5")
      const qtyMatch = it.dosage.match(/^([\d\/\.]+)/);
      if (qtyMatch) {
        qtyPerDose = qtyMatch[1];
      }
      
      const patterns = dosageStr.match(/([0-9])\s*[-–—\/]\s*([0-9])\s*[-–—\/]\s*([0-9])(?:\s*[-–—\/]\s*([0-9]))?/);
      if (patterns) {
        morning = parseInt(patterns[1]) > 0;
        afternoon = parseInt(patterns[2]) > 0;
        evening = parseInt(patterns[3]) > 0;
        if (patterns[4]) {
          night = parseInt(patterns[4]) > 0;
        }
      } else {
        if (dosageStr.includes('morning') || dosageStr.includes('صبح')) morning = true;
        if (dosageStr.includes('afternoon') || dosageStr.includes('noon') || dosageStr.includes('دوپہر')) afternoon = true;
        if (dosageStr.includes('evening') || dosageStr.includes('شام')) evening = true;
        if (dosageStr.includes('night') || dosageStr.includes('رات')) night = true;
      }
      
      if (dosageStr.includes('before') || dosageStr.includes('قبل') || dosageStr.includes('khali') || dosageStr.includes('empty')) {
        meal = labelBefore;
      } else if (dosageStr.includes('after') || dosageStr.includes('بعد')) {
        meal = labelAfter;
      } else if (dosageStr.includes('any') || dosageStr.includes('کسی') || dosageStr.includes('har waqt')) {
        meal = labelAny;
      }
      
      const dayMatch = dosageStr.match(/(\d+)\s*(?:day|days|din|دن)/);
      if (dayMatch) {
        days = dayMatch[1];
      }
    }
    
    const boxStyle = 'border: 1px solid #000; display: inline-block; width: 14px; height: 14px; line-height: 11px; text-align: center; font-size: 10px; font-weight: bold; vertical-align: middle;';
    
    const morningBox = `<span style="${boxStyle}">${morning ? qtyPerDose : '&nbsp;'}</span>`;
    const afternoonBox = `<span style="${boxStyle}">${afternoon ? qtyPerDose : '&nbsp;'}</span>`;
    const eveningBox = `<span style="${boxStyle}">${evening ? qtyPerDose : '&nbsp;'}</span>`;
    const nightBox = `<span style="${boxStyle}">${night ? qtyPerDose : '&nbsp;'}</span>`;
    
    const alignment = isEnglish ? 'text-align:left;' : 'text-align:right;';
    
    return `
      <tr>
        <td style="${alignment} font-weight:bold; padding: 6px 4px;">${it.name}</td>
        <td style="text-align:center;">${morningBox}</td>
        <td style="text-align:center;">${afternoonBox}</td>
        <td style="text-align:center;">${eveningBox}</td>
        <td style="text-align:center;">${nightBox}</td>
        <td style="text-align:center; font-weight: 500;">${meal}</td>
        <td style="text-align:center; font-weight: bold;">${days}</td>
      </tr>
    `;
  }).join('');
  
  const textTitle = isEnglish ? 'Medicine Dosage Card' : 'ادویات یاد رکھنے کا کارڈ';
  const textPatientName = isEnglish ? 'Patient Name' : 'مریض کا نام';
  const textDate = isEnglish ? 'Date' : 'تاریخ';
  const textMedName = isEnglish ? 'Medicine Name' : 'دوا کا نام';
  const textMorning = isEnglish ? 'Morn' : 'صبح';
  const textAfternoon = isEnglish ? 'Noon' : 'دوپہر';
  const textEvening = isEnglish ? 'Eve' : 'شام';
  const textNight = isEnglish ? 'Night' : 'رات';
  const textMeal = isEnglish ? 'Before/After' : 'کھانے سے قبل/بعد';
  const textDays = isEnglish ? 'Days' : 'دن';
  const textNotes = isEnglish ? 'Notes' : 'نوٹس';
  
  const textDirection = isEnglish ? 'ltr' : 'rtl';
  const textAlignment = isEnglish ? 'left' : 'right';

  const cardHTML = `
    <div class="dosage-card" dir="${textDirection}">
      <div class="card-header">${textTitle}</div>
      
      <div class="meta-row">
        <span>${textPatientName}: <span class="meta-val">${inv.custName || '_________________'}</span></span>
        <span>${textDate}: <span class="meta-val" style="direction: ltr; display: inline-block;">${formattedDate}</span></span>
      </div>
      
      <table class="dosage-table">
        <thead>
          <tr>
            <th style="width: 38%; text-align:${textAlignment};">${textMedName}</th>
            <th style="width: 8%;">${textMorning}</th>
            <th style="width: 8%;">${textAfternoon}</th>
            <th style="width: 8%;">${textEvening}</th>
            <th style="width: 8%;">${textNight}</th>
            <th style="width: 22%;">${textMeal}</th>
            <th style="width: 8%;">${textDays}</th>
          </tr>
        </thead>
        <tbody>
          ${rows}
        </tbody>
      </table>
      
      <div class="notes-section">
        <strong>${textNotes}:</strong>
        <div class="notes-line"></div>
        <div class="notes-line"></div>
      </div>
    </div>
  `;

  const cardCSS = `
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { background: #fff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; color: #000; }
    .dosage-card {
      width: 100%;
      border: 1px dashed #000;
      padding: 8px 6px;
      direction: ${textDirection};
      text-align: ${textAlignment};
    }
    .card-header {
      text-align: center;
      font-size: 13px;
      font-weight: bold;
      margin-bottom: 6px;
      border-bottom: 2px solid #000;
      padding-bottom: 2px;
    }
    .meta-row {
      display: flex;
      justify-content: space-between;
      font-size: 10px;
      margin-bottom: 6px;
      font-weight: 500;
    }
    .meta-val {
      border-bottom: 1px dotted #000;
      padding: 0 4px;
    }
    .dosage-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 6px;
      font-size: 9px;
    }
    .dosage-table th, .dosage-table td {
      border: 1px solid #000;
      padding: 3px 1px;
      vertical-align: middle;
    }
    .dosage-table th {
      background: #f0f0f0;
      font-weight: bold;
      text-align: center;
    }
    .notes-section {
      font-size: 9.5px;
      margin-top: 6px;
    }
    .notes-line {
      border-bottom: 1px solid #ccc;
      height: 14px;
      margin-top: 3px;
    }
    @page { size: 77mm auto; margin: 0; }
  `;

  const win = window.open('', '_blank', 'width=340,height=700');
  win.document.write(`<!DOCTYPE html><html><head><title>Dosage Card — ${inv.id}</title><style>${cardCSS}</style></head><body>${cardHTML}</body></html>`);
  win.document.close();
  setTimeout(() => win.print(), 800);
}

// ============================================================
// INVOICES PAGE
// ============================================================
function setInvoiceDateRange(type) {
  const d = new Date();
  let start, end;
  if (type === 'thisMonth') {
    start = new Date(d.getFullYear(), d.getMonth(), 1);
    end = new Date(d.getFullYear(), d.getMonth() + 1, 0);
  } else if (type === 'lastMonth') {
    start = new Date(d.getFullYear(), d.getMonth() - 1, 1);
    end = new Date(d.getFullYear(), d.getMonth(), 0);
  }
  
  const formatYMD = (date) => {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  };
  
  if (document.getElementById('invoiceStartDate')) {
    document.getElementById('invoiceStartDate').value = formatYMD(start);
    document.getElementById('invoiceEndDate').value = formatYMD(end);
    renderInvoices();
  }
}

let currentInvoiceFilter = 'all';

function setInvoiceFilter(status) {
  currentInvoiceFilter = status;
  
  // Update button styles
  const btns = document.querySelectorAll('.invoice-filter-btn');
  btns.forEach(b => {
    b.classList.remove('btn-primary');
    b.classList.add('btn-outline');
  });
  const activeBtn = document.getElementById('btnFilter' + status.charAt(0).toUpperCase() + status.slice(1));
  if (activeBtn) {
    activeBtn.classList.remove('btn-outline');
    activeBtn.classList.add('btn-primary');
  }
  
  renderInvoices();
}

function renderInvoices() {
  const q = (document.getElementById('invoiceSearch')?.value || '').toLowerCase();
  const startStr = document.getElementById('invoiceStartDate')?.value;
  const endStr = document.getElementById('invoiceEndDate')?.value;
  
  const startD = startStr ? new Date(startStr) : null;
  if (startD) startD.setHours(0, 0, 0, 0);
  const endD = endStr ? new Date(endStr) : null;
  if (endD) endD.setHours(23, 59, 59, 999);

  const list = store.get('invoices').filter(i => {
    const iDate = new Date(i.date);
    let matchDate = true;
    if (startD && iDate < startD) matchDate = false;
    if (endD && iDate > endD) matchDate = false;
    
    let matchText = !q || i.id.toLowerCase().includes(q) || i.custName.toLowerCase().includes(q);
    
    const isFullyPaid = parseFloat(i.due) <= 0 && parseFloat(i.paid) >= parseFloat(i.grand);
    const isLedgerSettled = parseFloat(i.due) <= 0 && parseFloat(i.paid) < parseFloat(i.grand);
    const isPartial = parseFloat(i.due) > 0 && parseFloat(i.paid) > 0;
    const isUnpaid = parseFloat(i.due) > 0 && parseFloat(i.paid) === 0;

    let matchFilter = true;
    if (currentInvoiceFilter === 'paid') matchFilter = isFullyPaid;
    else if (currentInvoiceFilter === 'unpaid') matchFilter = isUnpaid;
    else if (currentInvoiceFilter === 'partial') matchFilter = isPartial;
    else if (currentInvoiceFilter === 'ledger') matchFilter = isLedgerSettled;

    return matchDate && matchText && matchFilter;
  }).sort((a, b) => new Date(b.date) - new Date(a.date));

  document.getElementById('invoicesTbody').innerHTML = list.length ?
    list.map(i => {
      let statusBadge = '';
      if (i.status === 'refunded' || i.items.length === 0 || parseFloat(i.grand) === 0) {
          statusBadge = '<span class="badge badge-gray" style="background:#475569;color:white;">Refunded</span>';
      } else if (parseFloat(i.due) <= 0 && parseFloat(i.paid) >= parseFloat(i.grand)) {
          statusBadge = '<span class="badge badge-success">Paid</span>';
      } else if (parseFloat(i.due) <= 0 && parseFloat(i.paid) < parseFloat(i.grand)) {
          statusBadge = '<span class="badge badge-info">Ledger</span>';
      } else if (parseFloat(i.paid) > 0) {
          statusBadge = '<span class="badge badge-warning">Partial</span>';
      } else {
          statusBadge = '<span class="badge badge-danger">Unpaid</span>';
      }
      
      const isRefunded = (i.status === 'refunded' || i.items.length === 0 || parseFloat(i.grand) === 0);
      
      return `<tr>
      <td><span class="badge badge-primary" style="font-family:var(--mono)">${i.id}</span></td>
      <td>${i.custName}</td>
      <td>${i.items.length}</td>
      <td style="font-weight:600">${fmtCur(i.grand)}</td>
      <td style="color:var(--success)">${fmtCur(i.paid)}</td>
      <td style="color:${i.due > 0 ? 'var(--danger)' : 'var(--text-muted)'}">${fmtCur(i.due)}</td>
      <td style="color:${i.ret > 0 ? 'var(--info)' : 'var(--text-muted)'}">${fmtCur(i.ret)}</td>
      <td>${statusBadge}</td>
      <td>${fmtDateTime(i.date)}</td>
      <td>
        <button class="action-btn view" onclick="viewInvoice('${i.id}')" title="View">${VIEW_SVG}</button>
        ${!isRefunded ? `<button class="action-btn" style="color:var(--warning)" onclick="openRefundModal('${i.id}')" title="Refund">${REFUND_SVG}</button>` : ''}
        ${!isRefunded ? `<button class="action-btn edit" style="color:var(--primary)" onclick="loadInvoiceToPOS('${i.id}', true)" title="Edit">${EDIT_SVG}</button>` : ''}
        ${!isRefunded ? `<button class="action-btn" style="color:#0ea5e9" onclick="loadInvoiceToPOS('${i.id}')" title="Open in POS">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
        </button>` : ''}
        <button class="action-btn del" onclick="deleteInvoice('${i.id}')" title="Delete">${DEL_SVG}</button>
      </td>
    </tr>`;
    }).join('') :
    '<tr><td colspan="10" class="empty-cell">No invoices found</td></tr>';
}

function viewInvoice(invId) {
  const inv = store.get('invoices').find(i => i.id == invId);
  if (inv) showInvoiceModal(inv);
}

function deleteInvoice(invId) {
  confirmDelete('Delete invoice ' + invId + '? This cannot be undone.', () => {
    let invoices = store.get('invoices').filter(i => i.id != invId);
    store.set('invoices', invoices);
    toast('Invoice deleted', 'danger');
    renderInvoices();
  });
}

function openRefundModal(invId) {
  const inv = store.get('invoices').find(i => i.id == invId);
  if (!inv) return;
  
  document.getElementById('refundInvoiceNumber').textContent = inv.id;
  document.getElementById('refundInvoiceId').value = inv.id;
  
  const tbody = document.getElementById('refundItemsTbody');
  if (inv.items.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty-cell">No items in this invoice</td></tr>';
  } else {
    tbody.innerHTML = inv.items.map(item => `
      <tr data-med-id="${item.medicine_id}" data-price="${item.price}">
        <td style="font-weight:500">${item.name}</td>
        <td>${fmtCur(item.price)}</td>
        <td>${item.qty}</td>
        <td>
          <input type="number" class="input input-sm refund-qty" min="0" max="${item.qty}" value="0" style="width:70px" oninput="calculateRefundTotal()">
        </td>
        <td>
          <button class="action-btn del" onclick="this.closest('tr').querySelector('.refund-qty').value = ${item.qty}; calculateRefundTotal();" title="Refund All">${DEL_SVG}</button>
        </td>
      </tr>
    `).join('');
  }
  
  document.getElementById('refundModal').classList.remove('hidden');
  
  const inputPaidAmt = document.getElementById('refInputPaidAmt');
  if (inputPaidAmt) {
    inputPaidAmt.value = inv.paid;
  }
  
  // Store original grand total on modal for calculations
  document.getElementById('refundModal').dataset.grandTotal = inv.grand;
  document.getElementById('refundModal').dataset.originalReturn = inv.ret;
  
  const alreadyRetElem = document.getElementById('refAlreadyReturned');
  if (alreadyRetElem) alreadyRetElem.textContent = fmtCur(inv.ret);
  
  calculateRefundTotal();
}

function calculateRefundTotal() {
  const rows = document.querySelectorAll('#refundItemsTbody tr');
  let totalRefund = 0;
  
  rows.forEach(tr => {
    const price = parseFloat(tr.getAttribute('data-price')) || 0;
    const refQty = parseInt(tr.querySelector('.refund-qty')?.value) || 0;
    totalRefund += price * refQty;
  });
  
  const modal = document.getElementById('refundModal');
  const originalGrandTotal = parseFloat(modal.dataset.grandTotal) || 0;
  const newGrandTotal = Math.max(0, originalGrandTotal - totalRefund);

  const totalElem = document.getElementById('refTotalAmountToReturn');
  if (totalElem) totalElem.textContent = fmtCur(newGrandTotal);

  const inputPaidAmt = document.getElementById('refInputPaidAmt');
  const returnElem = document.getElementById('refChangeAmt');

  if (inputPaidAmt && returnElem) {
    const paidAmount = parseFloat(inputPaidAmt.value) || 0;
    const originalReturnAmount = parseFloat(modal.dataset.originalReturn) || 0;
    
    // The amount of cash the customer effectively gave us, after accounting for the initial change we handed back
    const netPaid = paidAmount - originalReturnAmount;
    
    // Any remaining surplus over the new grand total is the NEW return/refund amount
    const newReturnAmount = Math.max(0, netPaid - newGrandTotal);
    
    returnElem.textContent = fmtCur(newReturnAmount);
  }
}

async function saveRefundChanges() {
  const invId = document.getElementById('refundInvoiceId').value;
  const rows = document.querySelectorAll('#refundItemsTbody tr');
  const refunds = [];
  let hasRefund = false;
  
  rows.forEach(tr => {
    const medId = tr.getAttribute('data-med-id');
    if (!medId) return;
    const refQty = parseInt(tr.querySelector('.refund-qty').value) || 0;
    if (refQty > 0) {
      refunds.push({ medicine_id: medId, refund_qty: refQty });
    }
  });
  
  const inputPaidAmt = document.getElementById('refInputPaidAmt');
  const newPaidAmount = inputPaidAmt ? parseFloat(inputPaidAmt.value) || 0 : 0;
  
  Swal.fire({
    title: 'Save Invoice Changes?',
    text: 'Are you sure you want to update this invoice?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#3085d6',
    cancelButtonColor: '#d33',
    confirmButtonText: 'Yes, save it!'
  }).then(async (result) => {
    if (result.isConfirmed) {
      try {
        const response = await fetch('/api/sales/' + invId + '/refund', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
          },
          body: JSON.stringify({ type: 'partial', items: refunds, paid_amount: newPaidAmount })
        });
        
        const data = await response.json();
        if (response.ok && data.success) {
          toast(data.message, 'success');
          document.getElementById('refundModal').classList.add('hidden');
          api('/api/sales').then(res => {
            store.set('invoices', res);
            renderInvoices();
          });
        } else {
          toast(data.message || 'Refund failed', 'error');
        }
      } catch(e) {
        toast('Error processing refund', 'error');
      }
    }
  });
}

async function completeFullRefund() {
  const invId = document.getElementById('refundInvoiceId').value;
  Swal.fire({
    title: 'Refund ENTIRE Invoice?',
    text: 'Are you sure you want to refund this entire invoice? This will restock all items.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: 'Yes, refund everything!'
  }).then(async (result) => {
    if (result.isConfirmed) {
      try {
        const response = await fetch('/api/sales/' + invId + '/refund', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
          },
          body: JSON.stringify({ type: 'full' })
        });
        
        const data = await response.json();
        if (response.ok && data.success) {
          toast(data.message, 'success');
          document.getElementById('refundModal').classList.add('hidden');
          api('/api/sales').then(res => {
            store.set('invoices', res);
            renderInvoices();
          });
        } else {
          toast(data.message || 'Refund failed', 'error');
        }
      } catch(e) {
        toast('Error processing refund', 'error');
      }
    }
  });
}


document.addEventListener('DOMContentLoaded', () => {
  const invSearch = document.getElementById('invoiceSearch');
  if (invSearch) invSearch.addEventListener('input', renderInvoices);
});

// ============================================================
// SALES PAGE
// ============================================================

window.toggleExpenseStatus = function(id, checkbox) {
    const status = checkbox.checked ? 'paid' : 'pending';
    const textSpan = document.getElementById('status-text-' + id);
    
    fetch(`/expenses/${id}/status`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ status: status })
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            if(textSpan) {
                textSpan.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                textSpan.style.color = status === 'paid' ? '#28a745' : '#ffc107';
            }
            const editBtn = document.querySelector(`button[data-id="${id}"]`);
            if(editBtn) editBtn.setAttribute('data-status', status);
            const paidAt = document.getElementById('paid-at-' + id);
            if(paidAt) paidAt.textContent = data.paid_at;
            
            // Update local store to prevent UI flicker
            let exps = store.get('expenses') || [];
            let expIndex = exps.findIndex(e => e.id == id);
            if (expIndex > -1) {
                exps[expIndex].status = status;
                store.set('expenses', exps);
            }
            
            // Re-render sales table if on the sales page
            if (document.getElementById('page-sales') && typeof renderSales === 'function') {
                renderSales();
            } else if (typeof syncData === 'function') {
                syncData();
            }
        } else {
            checkbox.checked = !checkbox.checked;
            toast('Failed to update status', 'error');
        }
    })
    .catch(err => {
        checkbox.checked = !checkbox.checked;
        console.error(err);
        toast('An error occurred', 'error');
    });
};

let salesCurrentPage = 1;
function goToSalesPage(page) {
  salesCurrentPage = page;
  renderSales();
}

function setSalesDateRange(type) {
  const d = new Date();
  let start, end;
  if (type === 'today') {
    start = new Date(); start.setHours(0,0,0,0);
    end = new Date(); end.setHours(23,59,59,999);
  } else if (type === 'thisWeek') {
    const day = d.getDay() || 7; 
    start = new Date(d.getFullYear(), d.getMonth(), d.getDate() - day + 1); start.setHours(0,0,0,0);
    end = new Date(d.getFullYear(), d.getMonth(), start.getDate() + 6); end.setHours(23,59,59,999);
  } else if (type === 'thisMonth') {
    start = new Date(d.getFullYear(), d.getMonth(), 1); start.setHours(0,0,0,0);
    end = new Date(d.getFullYear(), d.getMonth() + 1, 0); end.setHours(23,59,59,999);
  } else if (type === 'lastMonth') {
    start = new Date(d.getFullYear(), d.getMonth() - 1, 1); start.setHours(0,0,0,0);
    end = new Date(d.getFullYear(), d.getMonth(), 0); end.setHours(23,59,59,999);
  }
  
  const formatYMDHM = (date) => {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const h = String(date.getHours()).padStart(2, '0');
    const min = String(date.getMinutes()).padStart(2, '0');
    return `${y}-${m}-${day}T${h}:${min}`;
  };
  
  if (document.getElementById('salesStartDate')) {
    document.getElementById('salesStartDate').value = formatYMDHM(start);
    document.getElementById('salesEndDate').value = formatYMDHM(end);
    salesCurrentPage = 1;
    renderSales();
  }
}

function renderSales() {
  const q = (document.getElementById('salesSearch')?.value || '').toLowerCase();
  const startStr = document.getElementById('salesStartDate')?.value;
  const endStr = document.getElementById('salesEndDate')?.value;
  
  const startD = startStr ? new Date(startStr) : null;
  const endD = endStr ? new Date(endStr) : null;

  let list = store.get('invoices');
  if (q) list = list.filter(i => i.custName.toLowerCase().includes(q) || i.id.toLowerCase().includes(q));
  
  list = list.filter(i => {
    const iDate = new Date(i.date);
    let matchDate = true;
    if (startD && iDate < startD) matchDate = false;
    if (endD && iDate > endD) matchDate = false;
    return matchDate;
  });

  list.sort((a, b) => new Date(b.date) - new Date(a.date));

  let totalSale = 0;
  let totalProfit = 0;
  let totalRefund = 0;
  list.forEach(i => {
    totalSale += parseFloat(i.grand || 0);
    
    if (i.status === 'refunded') {
      totalRefund += parseFloat(i.grand || 0);
    } else {
      totalProfit += parseFloat(i.profit || 0);
    }
  });
  
  let actualSale = totalSale - totalRefund;

  let expenses = store.get('expenses') || [];
  if (q) expenses = expenses.filter(e => e.name.toLowerCase().includes(q) || (e.desc && e.desc.toLowerCase().includes(q)));

  let totalExpense = 0;
  let filteredExpenses = [];
  expenses.forEach(e => {
    const eDate = new Date(e.date);
    let matchDate = true;
    if (startD && eDate < startD) matchDate = false;
    if (endD && eDate > endD) matchDate = false;
    if (matchDate) {
      if (e.status === 'paid') {
        totalExpense += parseFloat(e.amount || 0);
      }
      filteredExpenses.push(e);
    }
  });

  let netProfit = totalProfit - totalExpense;

  const elTotal = document.getElementById('salesSummaryTotal');
  const elProfit = document.getElementById('salesSummaryProfit');
  const elRefund = document.getElementById('salesSummaryRefund');
  const elActual = document.getElementById('salesSummaryActual');
  const elExpense = document.getElementById('salesSummaryExpense');
  const elNetProfit = document.getElementById('salesSummaryNetProfit');
  
  if (elTotal) elTotal.innerText = fmtCur(totalSale);
  if (elProfit) elProfit.innerText = fmtCur(totalProfit);
  if (elRefund) elRefund.innerText = fmtCur(totalRefund);
  if (elActual) elActual.innerText = fmtCur(actualSale);
  if (elExpense) elExpense.innerText = fmtCur(totalExpense);
  if (elNetProfit) elNetProfit.innerText = fmtCur(netProfit);

  let combinedList = [];
  list.forEach(i => combinedList.push({ ...i, type: 'sale' }));
  filteredExpenses.forEach(e => combinedList.push({ ...e, type: 'expense' }));
  combinedList.sort((a, b) => new Date(b.date) - new Date(a.date));

  const perPageSelect = document.getElementById('salesPerPage');
  const salesItemsPerPage = perPageSelect ? parseInt(perPageSelect.value) : 25;
  const totalPages = Math.ceil(combinedList.length / salesItemsPerPage);
  
  if (salesCurrentPage > totalPages) salesCurrentPage = Math.max(1, totalPages);
  
  const paginatedList = combinedList.slice((salesCurrentPage - 1) * salesItemsPerPage, salesCurrentPage * salesItemsPerPage);

  document.getElementById('salesTbody').innerHTML = paginatedList.length ?
    paginatedList.map(item => {
      if (item.type === 'expense') {
        const badgeColor = item.status === 'paid' ? '#10B981' : '#D97706';
        const badgeBg = item.status === 'paid' ? '#D1FAE5' : '#FEF3C7';
        return `<tr>
          <td><span class="badge badge-warning" style="font-family:var(--mono)">EXP-${item.id}</span></td>
          <td>${item.name}</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td style="font-weight:700;color:#f59e0b">${fmtCur(item.amount)}</td>
          <td>${fmtCur(item.status === 'paid' ? item.amount : 0)}</td>
          <td><span class="badge badge-gray" style="text-transform:capitalize">Cash</span></td>
          <td>
            <label class="switch" style="margin-bottom:0; width:36px; height:20px; display:inline-block; position:relative;">
              <input type="checkbox" onchange="toggleExpenseStatus(${item.id}, this)" ${item.status === 'paid' ? 'checked' : ''} style="opacity:0; width:0; height:0;">
              <span class="slider round"></span>
            </label>
            <span id="status-text-${item.id}" style="margin-left: 8px; font-size: 12px; font-weight: 500; color: ${item.status === 'paid' ? '#28a745' : '#ffc107'}; vertical-align: super;">
                ${item.status === 'paid' ? 'Paid' : 'Pending'}
            </span>
          </td>
          <td>${fmtDateTime(item.date)}</td>
          <td>-</td>
        </tr>`;
      } else {
        const i = item;
        const isRefunded = i.status === 'refunded';
        const gtColor = isRefunded ? 'color:#EF4444' : 'color:var(--primary)';
        const statusBadge = isRefunded 
          ? '<span class="badge" style="background:#FEE2E2;color:#EF4444;">Refunded</span>'
          : '<span class="badge" style="background:#D1FAE5;color:#10B981;">Completed</span>';

        return `<tr>
          <td><span class="badge badge-primary" style="font-family:var(--mono)">${i.id}</span></td>
          <td>${i.custName}</td>
          <td>${i.items.reduce((s, x) => s + x.qty, 0)}</td>
          <td>${fmtCur(i.subtotal)}</td>
          <td>${i.discount}%  </td>
          <td>${i.tax}%</td>
          <td style="font-weight:700;${gtColor}">${fmtCur(i.grand)}</td>
          <td>${fmtCur(i.paid)}</td>
          <td><span class="badge badge-gray" style="text-transform:capitalize">${i.payment}</span></td>
          <td>${statusBadge}</td>
          <td>${fmtDateTime(i.date)}</td>
          <td>
            <button class="action-btn view" onclick="viewInvoice('${i.id}')" title="View">${VIEW_SVG}</button>
            ${!isRefunded ? `<button class="action-btn" style="color:#0ea5e9" onclick="loadInvoiceToPOS('${i.id}')" title="Open in POS">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </button>` : ''}
          </td>
        </tr>`;
      }
    }).join('') :
    '<tr><td colspan="12" class="empty-cell">No records found</td></tr>';

  const paginationContainer = document.getElementById('salesPagination');
  if (paginationContainer) {
      if (totalPages > 1) {
          let html = '';
          html += `<button class="btn btn-sm ${salesCurrentPage === 1 ? 'btn-outline-gray' : 'btn-outline-primary'}" ${salesCurrentPage === 1 ? 'disabled' : ''} onclick="goToSalesPage(${salesCurrentPage - 1})">Prev</button>`;
          
          let startPage = Math.max(1, salesCurrentPage - 2);
          let endPage = Math.min(totalPages, salesCurrentPage + 2);
          
          if (startPage > 1) {
              html += `<button class="btn btn-sm btn-outline-primary" onclick="goToSalesPage(1)">1</button>`;
              if (startPage > 2) html += `<span style="padding: 5px;">...</span>`;
          }
          
          for (let i = startPage; i <= endPage; i++) {
              html += `<button class="btn btn-sm ${i === salesCurrentPage ? 'btn-primary' : 'btn-outline-primary'}" onclick="goToSalesPage(${i})">${i}</button>`;
          }
          
          if (endPage < totalPages) {
              if (endPage < totalPages - 1) html += `<span style="padding: 5px;">...</span>`;
              html += `<button class="btn btn-sm btn-outline-primary" onclick="goToSalesPage(${totalPages})">${totalPages}</button>`;
          }
          
          html += `<button class="btn btn-sm ${salesCurrentPage === totalPages ? 'btn-outline-gray' : 'btn-outline-primary'}" ${salesCurrentPage === totalPages ? 'disabled' : ''} onclick="goToSalesPage(${salesCurrentPage + 1})">Next</button>`;
          
          paginationContainer.innerHTML = html;
      } else {
          paginationContainer.innerHTML = '';
      }
  }
}

async function printSalesSummary() {
  const startStr = document.getElementById('salesStartDate')?.value;
  const endStr = document.getElementById('salesEndDate')?.value;
  
  const startD = startStr ? new Date(startStr) : null;
  if (startD) startD.setHours(0, 0, 0, 0);
  const endD = endStr ? new Date(endStr) : null;
  if (endD) endD.setHours(23, 59, 59, 999);

  // Filter Sales
  let sales = store.get('invoices');
  sales = sales.filter(i => {
    const iDate = new Date(i.date);
    let matchDate = true;
    if (startD && iDate < startD) matchDate = false;
    if (endD && iDate > endD) matchDate = false;
    return matchDate;
  });

  const allMeds = store.get('medicines');
  let totalSale = 0;
  let totalCostOfGoods = 0;
  const medsSold = {};

  sales.forEach(sale => {
    totalSale += Number(sale.grand || 0);
    
    // We also need to factor in discounts and tax into profit, but for exact profit, 
    // it's easier to calculate total purchase cost of items sold, and subtract from final revenue.
    sale.items.forEach(item => {
      if (!medsSold[item.name]) medsSold[item.name] = 0;
      const qty = Number(item.qty || 0);
      medsSold[item.name] += qty;
      
      const med = allMeds.find(m => m.id == item.medId);
      if (med && med.purchase) {
        totalCostOfGoods += Number(med.purchase) * qty;
      }
    });
  });

  // Open window immediately to avoid popup blocker
  const printWin = window.open('', '_blank', 'width=400,height=600');
  if (!printWin) {
    alert("Please allow pop-ups to print the summary!");
    return;
  }
  printWin.document.open();
  printWin.document.write('<div style="font-family:sans-serif;text-align:center;margin-top:50px;">Generating summary, please wait...</div>');

  // Fetch and filter Expenses
  let totalExpense = 0;
  try {
    const res = await fetch('/api/expenses');
    if (res.ok) {
      const expenses = await res.json();
      expenses.forEach(exp => {
        const expDate = new Date(exp.paid_at || exp.created_at);
        let matchDate = true;
        if (startD && expDate < startD) matchDate = false;
        if (endD && expDate > endD) matchDate = false;
        if (exp.status === 'paid' && matchDate) {
          totalExpense += Number(exp.amount || 0);
        }
      });
    }
  } catch (err) {
    console.error("Error fetching expenses", err);
  }

  const grossProfit = totalSale - totalCostOfGoods;
  const netProfit = grossProfit - totalExpense;

  let medsHTML = '';
  // Sort medicines by count descending
  const sortedMeds = Object.entries(medsSold).sort((a, b) => b[1] - a[1]);
  
  for (const [name, qty] of sortedMeds) {
    medsHTML += `
      <div style="display:flex; justify-content:space-between; margin-bottom: 4px;">
        <span style="font-size: 13px;">${name}</span>
        <span style="font-size: 13px; font-weight: bold;">${qty}</span>
      </div>
    `;
  }

  if (!medsHTML) medsHTML = '<div style="font-size:12px; color:#666;">No medicines sold in this period.</div>';

  const dateRangeStr = (startStr || endStr) 
    ? `${startStr ? startStr : 'Beginning'} to ${endStr ? endStr : 'Today'}`
    : 'All Time';

  const html = `
    <!DOCTYPE html>
    <html>
    <head>
      <title>Sales Summary</title>
      <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        @page { size: 80mm auto; margin: 4mm 3mm; }
        body { background: #fff; width: 76mm; padding: 0; color: #000; font-size: 13px; }
        .center { text-align: center; }
        h2 { font-size: 20px; font-weight: normal; margin-bottom: 5px; }
        .date { font-size: 11px; color: #444; margin-bottom: 15px; border-bottom: 1px dashed #000; padding-bottom: 5px; }
        .row { display: flex; justify-content: space-between; margin-bottom: 6px; }
        .total-row { display: flex; justify-content: space-between; margin-top: 10px; padding-top: 10px; border-top: 2px dashed #000; font-size: 16px; font-weight: bold; }
        .profit-row { display: flex; justify-content: space-between; margin-top: 5px; padding: 10px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; font-size: 18px; font-weight: bold; }
        .meds-header { font-weight: bold; font-size: 14px; margin-top: 15px; margin-bottom: 8px; text-decoration: underline; }
      </style>
    </head>
    <body onload="setTimeout(function(){ window.print(); window.close(); }, 500);">
      <div class="center">
        <h2>Sales Summary</h2>
        <div class="date">${dateRangeStr}</div>
      </div>
      
      <div class="row">
        <span>Total Sales (Revenue)</span>
        <span>PKR ${totalSale.toFixed(2)}</span>
      </div>
      <div class="row">
        <span>Total Purchase Cost</span>
        <span>PKR ${totalCostOfGoods.toFixed(2)}</span>
      </div>
      <div class="row" style="font-weight:bold; margin-top:5px; margin-bottom:10px;">
        <span>Gross Profit</span>
        <span>PKR ${grossProfit.toFixed(2)}</span>
      </div>
      <div class="row">
        <span>Total Expenses</span>
        <span>PKR ${totalExpense.toFixed(2)}</span>
      </div>
      
      <div class="profit-row">
        <span>Net Profit</span>
        <span>PKR ${netProfit.toFixed(2)}</span>
      </div>

      <div class="meds-header">Medicines Sold (By Count)</div>
      ${medsHTML}
      
      <div class="center" style="margin-top: 20px; font-size: 11px; color: #555;">
        Printed on: ${new Date().toLocaleString()}
      </div>
    </body>
    </html>
  `;

  printWin.document.open();
  printWin.document.write(html);
  printWin.document.close();
}

function exportSalesCSV() {
  const list = store.get('invoices');
  const rows = [['Invoice#', 'Customer', 'Grand Total', 'Paid', 'Due', 'Payment', 'Date']];
  list.forEach(i => rows.push([i.id, i.custName, i.grand, i.paid, i.due, i.payment, fmtDateTime(i.date)]));
  const csv = rows.map(r => r.join(',')).join('\n');
  const a = document.createElement('a');
  a.href = 'data:text/csv,' + encodeURIComponent(csv);
  a.download = 'sales_export.csv';
  a.click();
  toast('Sales exported as CSV', 'success');
}

document.addEventListener('DOMContentLoaded', () => {
  const ss = document.getElementById('salesSearch');
  if (ss) ss.addEventListener('input', renderSales);
  const sd = document.getElementById('salesDateFilter');
  if (sd) sd.addEventListener('input', renderSales);
});

// ============================================================
// MEDICINES
// ============================================================
let medStockFilterType = 'all';

function toggleMedStockFilter(type) {
    medStockFilterType = medStockFilterType === type ? 'all' : type;
    
    const btnLow = document.getElementById('btnFilterLowStock');
    const btnExp = document.getElementById('btnFilterExpiry');
    
    if (btnLow) {
        btnLow.style.background = medStockFilterType === 'lowStock' ? 'var(--warning)' : 'transparent';
        btnLow.style.color = medStockFilterType === 'lowStock' ? '#fff' : 'var(--warning)';
    }
    if (btnExp) {
        btnExp.style.background = medStockFilterType === 'expiry' ? 'var(--danger)' : 'transparent';
        btnExp.style.color = medStockFilterType === 'expiry' ? '#fff' : 'var(--danger)';
    }
    
    renderMedicines();
}

let medCurrentPage = 1;
const medItemsPerPage = 50;
let lastMedSearch = '';
let lastMedCat = '';
let lastMedStockFilter = '';

function goToMedPage(page) {
    medCurrentPage = page;
    renderMedicines();
}

function renderMedicines() {
  const q = (document.getElementById('medSearch')?.value || '').toLowerCase();
  const catF = document.getElementById('medCatFilter')?.value;

  // Populate category filter
  const catSel = document.getElementById('medCatFilter');
  const prevVal = catSel.value;
  catSel.innerHTML = '<option value="">All Categories</option>' +
    store.get('categories').map(c => `<option value="${c.id}" ${prevVal == c.id ? 'selected' : ''}>${c.name}</option>`).join('');

  let meds = store.get('medicines');
  if (q) meds = meds.filter(m => m.name.toLowerCase().includes(q) || (m.generic || '').toLowerCase().includes(q) || (m.barcode || '').includes(q));
  if (catF) meds = meds.filter(m => m.catId == catF);
  
  if (medStockFilterType === 'lowStock') {
      meds = meds.filter(m => isLowStock(m));
  } else if (medStockFilterType === 'expiry') {
      meds = meds.filter(m => {
          const exp = isExpired(m.expiry);
          const d = daysDiff(m.expiry);
          return exp || (d !== null && d <= 30);
      });
  }

  if (q !== lastMedSearch || catF !== lastMedCat || medStockFilterType !== lastMedStockFilter) {
      medCurrentPage = 1;
      lastMedSearch = q;
      lastMedCat = catF;
      lastMedStockFilter = medStockFilterType;
  }

  const totalItems = meds.length;
  const totalPages = Math.ceil(totalItems / medItemsPerPage);
  if (medCurrentPage > totalPages) medCurrentPage = Math.max(1, totalPages);

  const paginatedMeds = meds.slice((medCurrentPage - 1) * medItemsPerPage, medCurrentPage * medItemsPerPage);

  if (paginatedMeds.length) {
      document.getElementById('medTbody').innerHTML = paginatedMeds.map(m => {
        const exp = isExpired(m.expiry);
        const low = isLowStock(m);
        const cat = getCategory(m.catId);
        const d = daysDiff(m.expiry);
        return `<tr class="${exp ? 'row-expired' : low ? 'row-lowstock' : ''}">
          <td>
            <div style="font-weight:500">${m.name}</div>
            ${m.barcode ? `<div style="font-size:11px;color:var(--text-muted);font-family:var(--mono)">${m.barcode}</div>` : ''}
            ${m.rack ? `<div style="font-size:11px;color:var(--text-muted);font-family:var(--mono)">${m.rack}</div>` : ''}
          </td>
          <td>${m.generic || '-'}</td>
          <td>${cat.name ? `<span class="badge" style="background:${cat.color}22;color:${cat.color}">${cat.name}</span>` : '-'}</td>
          <td>${m.company || '-'}</td>
          <td style="font-family:var(--mono);font-size:12px">${m.batch || '-'}</td>
          <td style="font-weight:600">${fmtCur(m.sale)}</td>
          <td>
            <span class="badge ${low ? 'badge-warning' : Math.floor(m.stock / (m.itemsPerPack || 1)) <= 0 ? 'badge-danger' : 'badge-success'}">
              ${Math.floor(m.stock / (m.itemsPerPack || 1))} <span style="font-size: 0.9em; opacity: 0.8; margin-left: 3px;">(${m.stock % (m.itemsPerPack || 1)})</span>
            </span>
          </td>
          <td style="text-align: center;">${m.itemsPerPack || 1}</td>
          <td>
            <span class="badge ${exp ? 'badge-danger' : d <= 30 ? 'badge-warning' : 'badge-success'}">${fmtDate(m.expiry)}</span>
          </td>
          <td>${m.rx === 'yes' ? '<span class="badge badge-info">Rx</span>' : '<span class="badge badge-gray">OTC</span>'}</td>
          <td>
            <button class="action-btn" style="color:var(--info)" onclick="openQrModal(${m.id})" title="Print Barcode">${QR_SVG}</button>
            <button class="action-btn edit" onclick="openMedModal(${m.id})" title="Edit">${EDIT_SVG}</button>
            <button class="action-btn" style="color:var(--danger)" onclick="openWastageModal(${m.id})" title="Wastage / Loss">${WASTAGE_SVG}</button>
            <button class="action-btn del" onclick="deleteMedicine(${m.id})" title="Delete">${DEL_SVG}</button>
          </td>
        </tr>`;
      }).join('');
  } else {
      if (!initialSyncComplete) {
          document.getElementById('medTbody').innerHTML = `<tr><td colspan="11" style="text-align: center; padding: 40px;">
              <svg width="40" height="40" viewBox="0 0 50 50" style="animation: spin 1s linear infinite; margin: 0 auto; display: block;">
                  <circle cx="25" cy="25" r="20" fill="none" stroke="var(--primary)" stroke-width="4" stroke-dasharray="31.4 31.4" stroke-linecap="round"></circle>
              </svg>
              <div style="margin-top: 15px; color: var(--text-muted); font-size: 16px; font-weight: 500;">Loading Medicines...</div>
              <style>@keyframes spin { 100% { transform: rotate(360deg); } }</style>
          </td></tr>`;
      } else {
          document.getElementById('medTbody').innerHTML = '<tr><td colspan="11" class="empty-cell">No medicines found</td></tr>';
      }
  }

  const paginationContainer = document.getElementById('medPagination');
  if (paginationContainer) {
      if (totalPages > 1) {
          let html = '';
          html += `<button class="btn btn-sm ${medCurrentPage === 1 ? 'btn-outline-gray' : 'btn-outline-primary'}" ${medCurrentPage === 1 ? 'disabled' : ''} onclick="goToMedPage(${medCurrentPage - 1})">Prev</button>`;
          
          let startPage = Math.max(1, medCurrentPage - 2);
          let endPage = Math.min(totalPages, medCurrentPage + 2);
          
          if (startPage > 1) {
              html += `<button class="btn btn-sm btn-outline-primary" onclick="goToMedPage(1)">1</button>`;
              if (startPage > 2) html += `<span style="padding: 5px;">...</span>`;
          }
          
          for (let i = startPage; i <= endPage; i++) {
              html += `<button class="btn btn-sm ${i === medCurrentPage ? 'btn-primary' : 'btn-outline-primary'}" onclick="goToMedPage(${i})">${i}</button>`;
          }
          
          if (endPage < totalPages) {
              if (endPage < totalPages - 1) html += `<span style="padding: 5px;">...</span>`;
              html += `<button class="btn btn-sm btn-outline-primary" onclick="goToMedPage(${totalPages})">${totalPages}</button>`;
          }
          
          html += `<button class="btn btn-sm ${medCurrentPage === totalPages ? 'btn-outline-gray' : 'btn-outline-primary'}" ${medCurrentPage === totalPages ? 'disabled' : ''} onclick="goToMedPage(${medCurrentPage + 1})">Next</button>`;
          
          paginationContainer.innerHTML = html;
      } else {
          paginationContainer.innerHTML = '';
      }
  }
}

let medAlternativesSelect = null;

function openMedModal(id) {
  const cats = store.get('categories');
  const supps = store.get('suppliers');
  document.getElementById('medCat').innerHTML = '<option value="">Select category</option>' + cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
  document.getElementById('medSupplier').innerHTML = '<option value="">Select supplier</option>' + supps.map(s => `<option value="${s.id}">${s.name}</option>`).join('');

  const allMeds = store.get('medicines');
  let altHtml = '';
  allMeds.forEach(med => {
      if (!id || med.id != id) {
          altHtml += `<option value="${med.id}">${med.name} ${med.generic ? '('+med.generic+')' : ''}</option>`;
      }
  });
  document.getElementById('medAlternatives').innerHTML = altHtml;

  if (id) {
    const m = store.get('medicines').find(x => x.id == id);
    if (!m) return;
    document.getElementById('medModalTitle').textContent = 'Edit Medicine';
    document.getElementById('medId').value = m.id;
    document.getElementById('medName').value = m.name;
    document.getElementById('medGeneric').value = m.generic || '';
    document.getElementById('medCat').value = m.catId || '';
    document.getElementById('medCompany').value = m.company || '';
    document.getElementById('medBatch').value = m.batch || '';
    document.getElementById('medBarcode').value = m.barcode || '';
    document.getElementById('medPurchase').value = m.purchase || '';
    document.getElementById('medSale').value = m.sale;
    document.getElementById('medStock').value = m.stock;
    document.getElementById('medLowStock').value = (m.lowStock !== undefined && m.lowStock !== null) ? Math.floor(m.lowStock / (m.itemsPerPack || 1)) : 10;
    document.getElementById('medExpiry').value = m.expiry;
    document.getElementById('medMfg').value = m.mfg || '';
    document.getElementById('medSupplier').value = m.supplierId || '';
    document.getElementById('medRack').value = m.rack || '';
    document.getElementById('medRx').value = m.rx || 'no';
    document.getElementById('medDesc').value = m.desc || '';
    document.getElementById('medPackPurchase').value = m.packPurchase || '';
    document.getElementById('medPackSale').value = m.packSale || '';
    document.getElementById('medPackStock').value = Math.floor(m.stock / (m.itemsPerPack || 1));
    document.getElementById('medLooseStock').value = m.stock % (m.itemsPerPack || 1);
    document.getElementById('medPackStock').readOnly = false;
    document.getElementById('medPackStock').style.backgroundColor = '';
    document.getElementById('medPackStock').title = '';
    document.getElementById('medItemsPerPack').value = m.itemsPerPack || 1;
    
    const alts = m.alternatives ? m.alternatives.map(a => a.id) : [];
    Array.from(document.getElementById('medAlternatives').options).forEach(opt => {
        opt.selected = alts.includes(parseInt(opt.value));
    });
  } else {
    document.getElementById('medModalTitle').textContent = 'Add Medicine';
    document.getElementById('medId').value = '';
    ['medName','medGeneric','medCompany','medBatch','medBarcode','medPurchase','medSale','medStock','medExpiry','medMfg','medRack','medDesc','medPackPurchase','medPackSale','medPackStock','medLooseStock'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('medPackStock').readOnly = false;
    document.getElementById('medPackStock').style.backgroundColor = '';
    document.getElementById('medPackStock').title = '';
    document.getElementById('medLowStock').value = 10;
    document.getElementById('medRx').value = 'no';
    document.getElementById('medItemsPerPack').value = 1;
    Array.from(document.getElementById('medAlternatives').options).forEach(opt => opt.selected = false);
  }
  
  if (medAlternativesSelect) {
      medAlternativesSelect.destroy();
  }
  medAlternativesSelect = new TomSelect('#medAlternatives', {
      plugins: ['remove_button'],
      placeholder: 'Search and select alternatives...',
      maxOptions: null
  });

  document.getElementById('medModal').classList.remove('hidden');
}
function closeMedModal() { document.getElementById('medModal').classList.add('hidden'); }

async function saveMedicine() {
  const name = document.getElementById('medName').value.trim();
  const catId = document.getElementById('medCat').value;
  const packSale = parseFloat(document.getElementById('medPackSale').value) || 0;
  const itemsPerPack = parseInt(document.getElementById('medItemsPerPack').value) || 1;
  const sale = packSale / itemsPerPack;
  
  if (!name || !catId || !packSale) { toast('Name, Category, and Pack Sale Price required!', 'warning'); return; }
  
  const editId = document.getElementById('medId').value;
  const data = {
    name,
    category_id: catId,
    supplier_id: document.getElementById('medSupplier').value || null,
    generic_name: document.getElementById('medGeneric').value.trim(),
    company: document.getElementById('medCompany').value.trim(),
    batch_number: document.getElementById('medBatch').value.trim(),
    barcode: document.getElementById('medBarcode').value.trim(),
    pack_purchase_price: parseFloat(document.getElementById('medPackPurchase').value) || 0,
    pack_sale_price: packSale,
    pack_stock_quantity: parseInt(document.getElementById('medPackStock').value) || 0,
    items_per_pack: itemsPerPack,
    purchase_price: (parseFloat(document.getElementById('medPackPurchase').value) || 0) / itemsPerPack,
    sale_price: sale,
    stock_quantity: ((parseInt(document.getElementById('medPackStock').value) || 0) * itemsPerPack) + (parseInt(document.getElementById('medLooseStock').value) || 0),
    low_stock_level: (document.getElementById('medLowStock').value !== '' ? parseInt(document.getElementById('medLowStock').value) : 10) * itemsPerPack,
    expiry_date: document.getElementById('medExpiry').value || null,
    mfg_date: document.getElementById('medMfg').value || null,
    rack: document.getElementById('medRack').value.trim(),
    requires_prescription: document.getElementById('medRx').value === 'yes' ? 1 : 0,
    description: document.getElementById('medDesc').value.trim(),
    alternatives: medAlternativesSelect ? medAlternativesSelect.getValue().map(v => parseInt(v)) : []
  };
  
  try {
      if (editId) {
          await api('/medicines/' + editId, 'PUT', data);
          toast('Medicine updated!', 'success');
      } else {
          await api('/medicines', 'POST', data);
          toast('Medicine added!', 'success');
      }
      closeMedModal();
      await syncData();
  } catch(e) { toast('Error saving medicine', 'danger'); }
}

function deleteMedicine(id) {
  confirmDelete('Delete this medicine?', async () => {
    try {
        await api('/medicines/' + id, 'DELETE');
        toast('Medicine deleted', 'danger');
        await syncData();
    } catch(e) { toast('Error deleting', 'danger'); }
  });
}

function openWastageModal(id) {
    const m = store.get('medicines').find(x => x.id == id);
    if (!m) return;
    document.getElementById('wastageMedId').value = m.id;
    document.getElementById('wastageMedName').value = m.name + (m.generic ? ` (${m.generic})` : '');
    document.getElementById('wastagePackStock').value = '0';
    document.getElementById('wastageLooseStock').value = '0';
    document.getElementById('wastageReason').value = '';
    document.getElementById('wastageModal').classList.remove('hidden');
}

function closeWastageModal() {
    document.getElementById('wastageModal').classList.add('hidden');
}

async function saveWastage() {
    const id = document.getElementById('wastageMedId').value;
    const packs = parseInt(document.getElementById('wastagePackStock').value) || 0;
    const loose = parseInt(document.getElementById('wastageLooseStock').value) || 0;
    const reason = document.getElementById('wastageReason').value.trim();

    if (packs === 0 && loose === 0) {
        toast('Please enter the wasted quantity.', 'warning');
        return;
    }

    try {
        await api('/medicines/' + id + '/wastage', 'POST', {
            pack_quantity: packs,
            loose_quantity: loose,
            reason: reason
        });
        toast('Wastage recorded successfully!', 'success');
        closeWastageModal();
        await syncData();
    } catch(e) {
        toast('Error recording wastage', 'danger');
    }
}

document.addEventListener('DOMContentLoaded', () => {
  const ms = document.getElementById('medSearch');
  if (ms) ms.addEventListener('input', renderMedicines);
  const mf = document.getElementById('medCatFilter');
  if (mf) mf.addEventListener('change', renderMedicines);

  // Auto-calculate Purchase Price from Sale Price using Purchase Discount
  const mps = document.getElementById('medPackSale');
  const mpp = document.getElementById('medPackPurchase');
  const mppLabel = document.getElementById('medPackPurchaseLabel');
  
  if (mps && mpp) {
      const disc = window.businessSettings ? parseFloat(window.businessSettings.purchase_discount) || 0 : 0;
      
      if (mppLabel && disc > 0) {
          mppLabel.textContent = `Purchase Price Per Pack (-${disc}%)`;
      }

      mps.addEventListener('input', () => {
          const salePrice = parseFloat(mps.value) || 0;
          if (salePrice > 0 && disc > 0) {
              const pp = salePrice - (salePrice * (disc / 100));
              mpp.value = pp.toFixed(2);
          }
      });
  }
});

// ============================================================
// CATEGORIES
// ============================================================
function renderCategories() {
  const q = (document.getElementById('catSearch')?.value || '').toLowerCase();
  const meds = store.get('medicines');
  let cats = store.get('categories');
  if (q) cats = cats.filter(c => c.name.toLowerCase().includes(q));

  document.getElementById('catTbody').innerHTML = cats.length ?
    cats.map(c => {
      const count = meds.filter(m => m.catId == c.id).length;
      return `<tr>
        <td><span class="color-dot" style="background:${c.color_tag || '#00b4d8'}"></span></td>
        <td style="font-weight:500">${c.name}</td>
        <td>${c.desc || c.description || '-'}</td>
        <td><span class="badge badge-primary">${count}</span></td>
        <td>
          <button class="action-btn edit" onclick="editCategory(${c.id})">${EDIT_SVG}</button>
          <button class="action-btn del" onclick="deleteCategory(${c.id})">${DEL_SVG}</button>
        </td>
      </tr>`;
    }).join('') :
    '<tr><td colspan="5" class="empty-cell">No categories found</td></tr>';
}

async function saveCategory() {
  const name = document.getElementById('catName').value.trim();
  if (!name) { toast('Category name is required!', 'warning'); return; }
  
  const editId = document.getElementById('catEditId').value;
  const data = {
    name,
    description: document.getElementById('catDesc').value.trim(),
    color_tag: document.getElementById('catColor').value
  };
  
  try {
      if (editId) {
          await api('/categories/' + editId, 'PUT', data);
          toast('Category updated!', 'success');
      } else {
          await api('/categories', 'POST', data);
          toast('Category added!', 'success');
      }
      resetCatForm();
      await syncData();
  } catch(e) { toast('Error saving category', 'danger'); }
}

function editCategory(id) {
  const c = store.get('categories').find(x => x.id == id);
  if (!c) return;
  document.getElementById('catFormTitle').textContent = 'Edit Category';
  document.getElementById('catEditId').value = c.id;
  document.getElementById('catName').value = c.name;
  document.getElementById('catDesc').value = c.desc || c.description || '';
  document.getElementById('catColor').value = c.color_tag || '#00b4d8';
}

function deleteCategory(id) {
  confirmDelete('Delete this category?', async () => {
    try {
        await api('/categories/' + id, 'DELETE');
        toast('Category deleted', 'danger');
        await syncData();
    } catch(e) { toast('Error deleting category', 'danger'); }
  });
}

function resetCatForm() {
  document.getElementById('catFormTitle').textContent = 'Add Category';
  document.getElementById('catEditId').value = '';
  document.getElementById('catName').value = '';
  document.getElementById('catDesc').value = '';
  document.getElementById('catColor').value = '#00b4d8';
}

document.addEventListener('DOMContentLoaded', () => {
  const cs = document.getElementById('catSearch');
  if (cs) cs.addEventListener('input', renderCategories);
});

// ============================================================
// SUPPLIERS
// ============================================================
function renderSuppliers() {
  const q = (document.getElementById('suppSearch')?.value || '').toLowerCase();
  let list = store.get('suppliers');
  if (q) list = list.filter(s => s.name.toLowerCase().includes(q) || (s.company || '').toLowerCase().includes(q));

  let totalPayable = 0;
  let totalReceivable = 0;
  store.get('suppliers').forEach(s => {
    let bal = parseFloat(s.balance || 0);
    if (bal > 0) totalPayable += bal;
    else if (bal < 0) totalReceivable += Math.abs(bal);
  });
  let netBalance = totalPayable - totalReceivable;

  const payableEl = document.getElementById('suppTotalPayable');
  const receivableEl = document.getElementById('suppTotalReceivable');
  const netEl = document.getElementById('suppNetBalance');
  
  if (payableEl) payableEl.textContent = 'PKR ' + totalPayable.toFixed(2);
  if (receivableEl) receivableEl.textContent = 'PKR ' + totalReceivable.toFixed(2);
  if (netEl) {
    netEl.textContent = 'PKR ' + Math.abs(netBalance).toFixed(2);
    netEl.style.color = netBalance > 0 ? '#ef4444' : (netBalance < 0 ? '#10b981' : 'inherit');
    netEl.nextElementSibling.textContent = netBalance > 0 ? 'Net Payable' : (netBalance < 0 ? 'Net Receivable' : 'Net Supplier Balance');
  }

  document.getElementById('suppTbody').innerHTML = list.length ?
    list.map(s => `<tr>
      <td style="font-weight:500">${s.name}</td>
      <td>${s.company || '-'}</td>
      <td>${s.phone || '-'}</td>
      <td>${s.email || '-'}</td>
      <td>${s.address || '-'}</td>
      <td style="font-weight:bold; color:${parseFloat(s.balance || 0) > 0 ? '#ef4444' : (parseFloat(s.balance || 0) < 0 ? '#10b981' : '#334155')}">${parseFloat(s.balance || 0).toFixed(2)}</td>
      <td>
        <button class="action-btn" style="color:var(--info)" onclick="openSupplierLedgerModal(${s.id})" title="Supplier Ledger">${VIEW_SVG}</button>
        <button class="action-btn" style="color:var(--primary)" onclick="openSupplierOrderModal(${s.id})" title="Purchase Order">${ORDER_SVG}</button>
        <button class="action-btn edit" onclick="openSuppModal(${s.id})">${EDIT_SVG}</button>
        <button class="action-btn del" onclick="deleteSupplier(${s.id})">${DEL_SVG}</button>
      </td>
    </tr>`).join('') :
    '<tr><td colspan="9" class="empty-cell">No suppliers found</td></tr>';
}

function openSuppModal(id) {
  if (id) {
    const s = store.get('suppliers').find(x => x.id == id);
    if (!s) return;
    document.getElementById('suppModalTitle').textContent = 'Edit Supplier';
    document.getElementById('suppId').value = s.id;
    document.getElementById('suppName').value = s.name;
    document.getElementById('suppCompany').value = s.company || '';
    document.getElementById('suppPhone').value = s.phone || '';
    document.getElementById('suppEmail').value = s.email || '';
    document.getElementById('suppAddress').value = s.address || '';
    document.getElementById('suppNotes').value = s.notes || '';
  } else {
    document.getElementById('suppModalTitle').textContent = 'Add Supplier';
    document.getElementById('suppId').value = '';
    ['suppName','suppCompany','suppPhone','suppEmail','suppAddress','suppNotes'].forEach(id => document.getElementById(id).value = '');
  }
  document.getElementById('suppModal').classList.remove('hidden');
}
function closeSuppModal() { document.getElementById('suppModal').classList.add('hidden'); }

async function saveSupplier() {
  const name = document.getElementById('suppName').value.trim();
  const phone = document.getElementById('suppPhone').value.trim();
  if (!name || !phone) { toast('Name and phone required!', 'warning'); return; }
  
  const editId = document.getElementById('suppId').value;
  const data = {
    name, phone,
    company_name: document.getElementById('suppCompany').value.trim(),
    email: document.getElementById('suppEmail').value.trim(),
    address: document.getElementById('suppAddress').value.trim(),
    notes: document.getElementById('suppNotes').value.trim(),
  };
  
  try {
      if (editId) {
          await api('/suppliers/' + editId, 'PUT', data);
          toast('Supplier updated!', 'success');
      } else {
          await api('/suppliers', 'POST', data);
          toast('Supplier added!', 'success');
      }
      closeSuppModal();
      await syncData();
      
      if (!editId) {
          const suppliers = store.get('suppliers') || [];
          const newSupp = suppliers.find(s => s.name === name && s.phone === phone);
          if (newSupp && document.getElementById('medModal') && !document.getElementById('medModal').classList.contains('hidden')) {
              document.getElementById('medSupplier').innerHTML = '<option value="">Select supplier</option>' + suppliers.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
              document.getElementById('medSupplier').value = newSupp.id;
          }
      }
  } catch(e) { toast('Error saving supplier', 'danger'); }
}

function openSuppModalQuick() {
  document.getElementById('suppModalTitle').textContent = 'Add Supplier';
  document.getElementById('suppId').value = '';
  ['suppName','suppCompany','suppPhone','suppEmail','suppAddress','suppNotes'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('suppModal').classList.remove('hidden');
  document.getElementById('suppModal').style.zIndex = '1060';
}

function openCatModalQuick() {
  document.getElementById('catModalQuickTitle').textContent = 'Add Category';
  document.getElementById('catQuickName').value = '';
  document.getElementById('catQuickDesc').value = '';
  document.getElementById('catQuickColor').value = '#00b4d8';
  document.getElementById('catModalQuick').classList.remove('hidden');
}

function closeCatModalQuick() {
  document.getElementById('catModalQuick').classList.add('hidden');
}

async function saveCategoryQuick() {
  const name = document.getElementById('catQuickName').value.trim();
  if (!name) { toast('Category name is required!', 'warning'); return; }
  
  const data = {
    name,
    description: document.getElementById('catQuickDesc').value.trim(),
    color_tag: document.getElementById('catQuickColor').value
  };
  
  try {
      await api('/categories', 'POST', data);
      toast('Category added!', 'success');
      closeCatModalQuick();
      await syncData();
      
      const cats = store.get('categories') || [];
      const newCat = cats.find(c => c.name === name);
      if (newCat && document.getElementById('medModal') && !document.getElementById('medModal').classList.contains('hidden')) {
          document.getElementById('medCat').innerHTML = '<option value="">Select category</option>' + cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
          document.getElementById('medCat').value = newCat.id;
      }
  } catch(e) { toast('Error saving category', 'danger'); }
}

function deleteSupplier(id) {
  confirmDelete('Delete this supplier?', async () => {
    try {
        await api('/suppliers/' + id, 'DELETE');
        toast('Supplier deleted', 'danger');
        await syncData();
    } catch(e) { toast('Error deleting', 'danger'); }
  });
}

document.addEventListener('DOMContentLoaded', () => {
  const ss = document.getElementById('suppSearch');
  if (ss) ss.addEventListener('input', renderSuppliers);
});

// ============================================================
// CUSTOMERS
// ============================================================
function renderCustomers() {
  const q = (document.getElementById('custSearch')?.value || '').toLowerCase();
  let list = store.get('customers');
  if (q) list = list.filter(c => c.name.toLowerCase().includes(q) || (c.phone || '').includes(q));

  let totalDebit = 0;
  let totalCredit = 0;
  store.get('customers').forEach(c => {
    let bal = parseFloat(c.balance || 0);
    if (bal > 0) totalDebit += bal;
    else if (bal < 0) totalCredit += Math.abs(bal);
  });
  let netBalance = totalDebit - totalCredit;

  const debitEl = document.getElementById('custTotalDebit');
  const creditEl = document.getElementById('custTotalCredit');
  const netEl = document.getElementById('custNetBalance');
  
  if (debitEl) debitEl.textContent = 'PKR ' + totalDebit.toFixed(2);
  if (creditEl) creditEl.textContent = 'PKR ' + totalCredit.toFixed(2);
  if (netEl) {
    netEl.textContent = 'PKR ' + Math.abs(netBalance).toFixed(2);
    netEl.style.color = netBalance > 0 ? '#ef4444' : (netBalance < 0 ? '#10b981' : 'inherit');
    netEl.nextElementSibling.textContent = netBalance > 0 ? 'Net Receivable' : (netBalance < 0 ? 'Net Payable' : 'Net Customer Balance');
  }

  document.getElementById('custTbody').innerHTML = list.length ?
    list.map(c => `<tr>
      <td style="font-weight:500">${c.name}</td>
      <td>${c.phone}</td>
      <td>${c.email || '-'}</td>
      <td>${c.age || '-'}</td>
      <td><span class="badge badge-gray" style="text-transform:capitalize">${c.gender || '-'}</span></td>
      <td>${c.address || '-'}</td>
      <td style="font-weight:bold; color:${c.balance > 0 ? '#ef4444' : '#10b981'}">PKR ${parseFloat(c.balance || 0).toFixed(2)}</td>
      <td>
        <button class="action-btn" style="color: #3b82f6;" onclick="openLedger(${c.id}, '${c.name.replace(/'/g, "\\'")}')" title="Ledger / Khata">
          <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><path d="M12 4v16"></path><path d="M4 12h8"></path><path d="M4 8h8"></path><path d="M4 16h8"></path></svg>
        </button>
        <button class="action-btn edit" onclick="openCustModal(${c.id})">${EDIT_SVG}</button>
        <button class="action-btn del" onclick="deleteCustomer(${c.id})">${DEL_SVG}</button>
      </td>
    </tr>`).join('') :
    '<tr><td colspan="8" class="empty-cell">No customers found</td></tr>';
}

function openCustModal(id) {
  if (id) {
    const c = store.get('customers').find(x => x.id == id);
    if (!c) return;
    document.getElementById('custModalTitle').textContent = 'Edit Customer';
    document.getElementById('custId').value = c.id;
    document.getElementById('custName').value = c.name;
    document.getElementById('custPhone').value = c.phone;
    document.getElementById('custEmail').value = c.email || '';
    document.getElementById('custAge').value = c.age || '';
    document.getElementById('custGender').value = c.gender || 'male';
    document.getElementById('custAddress').value = c.address || '';
  } else {
    document.getElementById('custModalTitle').textContent = 'Add Customer';
    document.getElementById('custId').value = '';
    document.getElementById('custName').value = '';
    document.getElementById('custPhone').value = '';
    document.getElementById('custEmail').value = '';
    document.getElementById('custAge').value = '';
    document.getElementById('custGender').value = 'male';
    document.getElementById('custAddress').value = '';
  }
  document.getElementById('custModal').classList.remove('hidden');
}

let currentLedgerCustomerId = null;
let currentLedgerData = [];

function openLedger(id, name) {
  currentLedgerCustomerId = id;
  document.getElementById('ledgerCustomerName').textContent = name;
  document.getElementById('ledgerCustomerBalanceText').innerHTML = 'Loading...';
  document.getElementById('ledgerTbody').innerHTML = '<tr><td colspan="7" class="empty-cell">Loading transactions...</td></tr>';
  document.getElementById('ledgerModal').classList.remove('hidden');
  
  fetch('/customers/' + id + '/ledger')
    .then(res => res.json())
    .then(data => {
      let bal = parseFloat(data.balance || 0);
      let balText = '';
      if (bal > 0) balText = 'Customer will pay: <strong>PKR ' + bal.toFixed(2) + '</strong>';
      else if (bal < 0) balText = 'Store will pay: <strong>PKR ' + Math.abs(bal).toFixed(2) + '</strong>';
      else balText = 'Settled: <strong>PKR 0.00</strong>';
      document.getElementById('ledgerCustomerBalanceText').innerHTML = balText;
      
      if (data.ledgers && data.ledgers.length > 0) {
        currentLedgerData = data.ledgers;
        document.getElementById('ledgerTbody').innerHTML = data.ledgers.map(l => {
          let desc = l.notes || '';
          if (l.type === 'sale') desc = '<span class="badge badge-red">Sale</span> ' + desc;
          else if (l.type === 'payment') desc = '<span class="badge badge-green">Payment</span> ' + desc;
          else if (l.type === 'refund') desc = '<span class="badge badge-gray">Refund</span> ' + desc;
          
          return `<tr>
            <td style="white-space:nowrap">${new Date(l.date).toLocaleDateString()}</td>
            <td>${l.reference_id || '-'}</td>
            <td>${desc}</td>
            <td style="text-align:right; color:#ef4444">${parseFloat(l.debit) > 0 ? parseFloat(l.debit).toFixed(2) : '-'}</td>
            <td style="text-align:right; color:#10b981">${parseFloat(l.credit) > 0 ? parseFloat(l.credit).toFixed(2) : '-'}</td>
            <td style="text-align:right; font-weight:bold">${parseFloat(l.balance).toFixed(2)}</td>
            <td style="text-align:center; white-space:nowrap;">
              <button class="action-btn edit" onclick="editLedgerEntry(${l.id})" title="Edit">${EDIT_SVG}</button>
              <button class="action-btn del" onclick="deleteLedgerEntry(${l.id})" title="Delete">${DEL_SVG}</button>
            </td>
          </tr>`;
        }).join('');
      } else {
        document.getElementById('ledgerTbody').innerHTML = '<tr><td colspan="7" class="empty-cell">No transactions found</td></tr>';
      }
    })
    .catch(err => {
      console.error(err);
      document.getElementById('ledgerTbody').innerHTML = '<tr><td colspan="7" class="empty-cell" style="color:red">Error loading ledger</td></tr>';
    });
}

function closeLedgerModal() {
  document.getElementById('ledgerModal').classList.add('hidden');
}

function closeEditLedgerModal() {
  document.getElementById('editLedgerModal').classList.add('hidden');
}

function editLedgerEntry(id) {
  const entry = currentLedgerData.find(e => e.id == id);
  if (!entry) return;

  document.getElementById('elCustomerId').value = currentLedgerCustomerId;
  document.getElementById('elLedgerId').value = id;
  document.getElementById('elDate').value = entry.date;
  document.getElementById('elNotes').value = entry.notes || '';
  
  // Set the amount (could be debit or credit)
  let amount = 0;
  if (parseFloat(entry.debit) > 0) {
      amount = parseFloat(entry.debit);
  } else if (parseFloat(entry.credit) > 0) {
      amount = parseFloat(entry.credit);
  }
  document.getElementById('elAmount').value = amount;

  document.getElementById('editLedgerModal').classList.remove('hidden');
}

async function submitEditLedger(e) {
  e.preventDefault();
  const customerId = document.getElementById('elCustomerId').value;
  const ledgerId = document.getElementById('elLedgerId').value;
  const data = {
    amount: document.getElementById('elAmount').value,
    date: document.getElementById('elDate').value,
    notes: document.getElementById('elNotes').value
  };

  const btn = document.getElementById('elSubmitBtn');
  const ogText = btn.textContent;
  btn.textContent = 'Saving...';
  btn.disabled = true;

  try {
    const res = await api('/customers/' + customerId + '/ledger/' + ledgerId, 'PUT', data);
    toast(res.message || 'Ledger entry updated');
    closeEditLedgerModal();
    // Reload ledger
    openLedger(customerId, document.getElementById('ledgerCustomerName').textContent);
  } catch (err) {
    toast(err.message, 'danger');
  } finally {
    btn.textContent = ogText;
    btn.disabled = false;
  }
}

function deleteLedgerEntry(id) {
  confirmDelete('Are you sure you want to delete this transaction?', async () => {
    try {
      const res = await api('/customers/' + currentLedgerCustomerId + '/ledger/' + id, 'DELETE');
      toast(res.message || 'Ledger entry deleted');
      // Reload ledger
      openLedger(currentLedgerCustomerId, document.getElementById('ledgerCustomerName').textContent);
    } catch (err) {
      toast(err.message, 'danger');
    }
  });
}

function openReceivePaymentModal() {
  if (!currentLedgerCustomerId) return;
  document.getElementById('rpCustomerId').value = currentLedgerCustomerId;
  document.getElementById('rpAmount').value = '';
  document.getElementById('rpDate').value = new Date().toISOString().split('T')[0];
  document.getElementById('rpMethod').value = 'cash';
  document.getElementById('rpNotes').value = '';
  document.getElementById('receivePaymentModal').classList.remove('hidden');
}

function closeReceivePaymentModal() {
  document.getElementById('receivePaymentModal').classList.add('hidden');
}

async function submitReceivePayment(e) {
  e.preventDefault();
  const id = document.getElementById('rpCustomerId').value;
  const data = {
    amount: document.getElementById('rpAmount').value,
    date: document.getElementById('rpDate').value,
    payment_method: document.getElementById('rpMethod').value,
    notes: document.getElementById('rpNotes').value
  };
  
  const btn = document.getElementById('rpSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';
  
  try {
    const res = await fetch('/customers/' + id + '/ledger/payment', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(data)
    });
    
    if (res.ok) {
      toast('Payment saved successfully!', 'success');
      closeReceivePaymentModal();
      // Reload customer data and ledger
      await syncData();
      const c = store.get('customers').find(x => x.id == id);
      if (c) openLedger(id, c.name);
    } else {
      const err = await res.json();
      toast(err.message || 'Error saving payment', 'error');
    }
  } catch (err) {
    toast('Error saving payment', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Save Payment';
  }
}

function openAddBalanceModal() {
  if (!currentLedgerCustomerId) return;
  document.getElementById('abCustomerId').value = currentLedgerCustomerId;
  document.getElementById('abAmount').value = '';
  document.getElementById('abDate').value = new Date().toISOString().split('T')[0];
  document.getElementById('abNotes').value = '';
  document.getElementById('addBalanceModal').classList.remove('hidden');
}

function closeAddBalanceModal() {
  document.getElementById('addBalanceModal').classList.add('hidden');
}

async function submitAddBalance(e) {
  e.preventDefault();
  const id = document.getElementById('abCustomerId').value;
  const data = {
    amount: document.getElementById('abAmount').value,
    date: document.getElementById('abDate').value,
    notes: document.getElementById('abNotes').value
  };
  
  const btn = document.getElementById('abSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';
  
  try {
    const res = await fetch('/customers/' + id + '/ledger/add-balance', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(data)
    });
    
    if (res.ok) {
      toast('Balance added successfully!', 'success');
      closeAddBalanceModal();
      // Reload customer data and ledger
      await syncData();
      const c = store.get('customers').find(x => x.id == id);
      if (c) openLedger(id, c.name);
    } else {
      const err = await res.json();
      toast(err.message || 'Error adding balance', 'error');
    }
  } catch (err) {
    toast('Error adding balance', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Add Balance';
  }
}

function openRefundCashModal() {
  if (!currentLedgerCustomerId) return;
  document.getElementById('rcCustomerId').value = currentLedgerCustomerId;
  document.getElementById('rcAmount').value = '';
  document.getElementById('rcDate').value = new Date().toISOString().split('T')[0];
  document.getElementById('rcNotes').value = '';
  document.getElementById('refundCashModal').classList.remove('hidden');
}

function closeRefundCashModal() {
  document.getElementById('refundCashModal').classList.add('hidden');
}

async function submitRefundCash(e) {
  e.preventDefault();
  const id = document.getElementById('rcCustomerId').value;
  const data = {
    amount: document.getElementById('rcAmount').value,
    date: document.getElementById('rcDate').value,
    notes: document.getElementById('rcNotes').value
  };
  
  const btn = document.getElementById('rcSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Processing...';
  
  try {
    const res = await fetch('/customers/' + id + '/ledger/refund', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(data)
    });
    
    if (res.ok) {
      toast('Refund processed successfully!', 'success');
      closeRefundCashModal();
      // Reload customer data and ledger
      await syncData();
      const c = store.get('customers').find(x => x.id == id);
      if (c) openLedger(id, c.name);
    } else {
      const err = await res.json();
      toast(err.message || 'Error processing refund', 'error');
    }
  } catch (err) {
    toast('Error processing refund', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Refund Cash';
  }
}

function closeCustModal() { document.getElementById('custModal').classList.add('hidden'); }

async function saveCustomer() {
  const name = document.getElementById('custName').value.trim();
  const phone = document.getElementById('custPhone').value.trim();
  if (!name || !phone) { toast('Name and phone required!', 'warning'); return; }
  
  const editId = document.getElementById('custId').value;
  const data = {
    name, phone,
    email: document.getElementById('custEmail').value.trim(),
    age: parseInt(document.getElementById('custAge').value) || null,
    gender: document.getElementById('custGender').value,
    address: document.getElementById('custAddress').value.trim(),
  };
  
  try {
      if (editId) {
          await api('/customers/' + editId, 'PUT', data);
          toast('Customer updated!', 'success');
      } else {
          await api('/customers', 'POST', data);
          toast('Customer added!', 'success');
      }
      closeCustModal();
      await syncData();
  } catch(e) { toast('Error saving customer', 'danger'); }
}

function deleteCustomer(id) {
  confirmDelete('Delete this customer?', async () => {
    try {
        await api('/customers/' + id, 'DELETE');
        toast('Customer deleted', 'danger');
        await syncData();
    } catch(e) { toast('Error deleting', 'danger'); }
  });
}

document.addEventListener('DOMContentLoaded', () => {
  const cs = document.getElementById('custSearch');
  if (cs) cs.addEventListener('input', renderCustomers);
});

// ============================================================
// ALERTS
// ============================================================
function renderAlerts() {
  const meds = store.get('medicines');
  const cats = store.get('categories');
  const catName = id => (cats.find(c => c.id == id) || {}).name || '-';

  const expired = meds.filter(m => isExpired(m.expiry));
  const expiringSoon = meds.filter(m => { const d = daysDiff(m.expiry); return d >= 0 && d <= 30; });
  const outOfStock = meds.filter(m => m.stock <= 0);
  const lowStock = meds.filter(m => isLowStock(m) && m.stock > 0);

  document.getElementById('outOfStockTbody').innerHTML = outOfStock.length ?
    outOfStock.map(m => `<tr>
      <td style="font-weight:500">${m.name}</td>
      <td>${catName(m.catId)}</td>
      <td><span class="badge badge-danger">Out of Stock</span></td>
      <td>${m.rack || '-'}</td>
      <td>${(getSupplier(m.supplierId) || {}).name || '-'}</td>
      <td><button class="btn btn-sm btn-primary" onclick="openSupplierOrderModal('${m.supplierId || ''}')">New Order</button></td>
    </tr>`).join('') :
    '<tr><td colspan="6" class="empty-cell">No out of stock medicines</td></tr>';

  document.getElementById('expiredTbody').innerHTML = expired.length ?
    expired.map(m => `<tr>
      <td style="font-weight:500">${m.name}</td>
      <td>${catName(m.catId)}</td>
      <td>${m.stock}</td>
      <td>${fmtDate(m.expiry)}</td>
      <td><span class="badge badge-danger">${Math.abs(daysDiff(m.expiry))} days ago</span></td>
      <td><button class="btn btn-sm btn-primary" onclick="openSupplierOrderModal('${m.supplierId || ''}')">New Order</button></td>
    </tr>`).join('') :
    '<tr><td colspan="6" class="empty-cell">No expired medicines</td></tr>';

  document.getElementById('expiringSoonTbody').innerHTML = expiringSoon.length ?
    expiringSoon.map(m => `<tr>
      <td style="font-weight:500">${m.name}</td>
      <td>${catName(m.catId)}</td>
      <td>${m.stock}</td>
      <td>${fmtDate(m.expiry)}</td>
      <td><span class="badge badge-warning">${daysDiff(m.expiry)} days</span></td>
      <td><button class="btn btn-sm btn-primary" onclick="openSupplierOrderModal('${m.supplierId || ''}')">New Order</button></td>
    </tr>`).join('') :
    '<tr><td colspan="6" class="empty-cell">No medicines expiring soon</td></tr>';

  document.getElementById('lowStockTbody').innerHTML = lowStock.length ?
    lowStock.map(m => `<tr>
      <td style="font-weight:500">${m.name}</td>
      <td>${catName(m.catId)}</td>
      <td><span class="badge badge-warning">${m.stock} / ${m.lowStock}</span></td>
      <td>${m.rack || '-'}</td>
      <td>${(getSupplier(m.supplierId) || {}).name || '-'}</td>
      <td><button class="btn btn-sm btn-primary" onclick="openSupplierOrderModal('${m.supplierId || ''}')">New Order</button></td>
    </tr>`).join('') :
    '<tr><td colspan="6" class="empty-cell">No low stock medicines</td></tr>';
}

// Supplier Order Modal Logic
function openSupplierOrderModal(supplierId) {
  if (!supplierId) {
    toast('No supplier associated with this medicine', 'warning');
    return;
  }
  
  const supplier = getSupplier(supplierId);
  if (!supplier) {
    toast('Supplier not found', 'danger');
    return;
  }

  const meds = store.get('medicines').filter(m => m.supplierId == supplierId);
  
  document.getElementById('orderSupplierName').textContent = supplier.name;
  document.getElementById('orderSupplierId').value = supplierId;

  const tbody = document.getElementById('supplierOrderTbody');
  
  if (meds.length === 0) {
    tbody.innerHTML = '<tr><td colspan="3" class="empty-cell">No medicines found for this supplier</td></tr>';
  } else {
    tbody.innerHTML = meds.map((m, idx) => {
      let badges = [];
      if (isLowStock(m)) badges.push('<span class="badge badge-warning" style="font-size:0.7em; padding:2px 4px; margin-right:4px;">Low Stock</span>');
      if (isExpired(m.expiry)) badges.push('<span class="badge badge-danger" style="font-size:0.7em; padding:2px 4px; margin-right:4px;">Expired</span>');
      else if (daysDiff(m.expiry) >= 0 && daysDiff(m.expiry) <= 30) badges.push('<span class="badge badge-warning" style="font-size:0.7em; padding:2px 4px; margin-right:4px;">Expiring Soon</span>');
      
      const badgeHtml = badges.length ? `<div style="margin-top:4px;">${badges.join('')}</div>` : '';
      const orderQty = Math.ceil(Math.max(1, (m.lowStock * 2) - m.stock) / (m.itemsPerPack || 1));
      
      return `
      <tr>
        <td style="font-weight:500">
          ${m.name}
          <div style="font-size: 0.8em; color: var(--muted)">Remaining Packs: ${Math.floor(m.stock / (m.itemsPerPack || 1))} (${m.stock % (m.itemsPerPack || 1)} tabs)</div>
          ${badgeHtml}
        </td>
        <td>
          <input type="hidden" name="med_id[]" value="${m.id}">
          <input type="hidden" name="med_name[]" value="${m.name}">
          <input type="number" class="input order-qty" name="med_qty[]" min="0" value="${orderQty}" style="width: 80px; padding: 6px 12px; text-align: center;">
        </td>
        <td style="text-align: right;">
          <button type="button" class="action-btn del" onclick="this.closest('tr').remove()" title="Remove">${DEL_SVG}</button>
        </td>
      </tr>
      `;
    }).join('');
  }
  
  document.getElementById('supplierOrderModal').classList.remove('hidden');
}

function openMedicineOrderModal(medId) {
  const m = store.get('medicines').find(x => x.id == medId);
  if (!m) return;
  const supplierId = m.supplierId;
  const supplier = getSupplier(supplierId) || { name: 'Unknown', id: supplierId };
  
  document.getElementById('orderSupplierName').textContent = supplier.name;
  document.getElementById('orderSupplierId').value = supplier.id || '';

  const supplierMeds = store.get('medicines').filter(x => x.supplierId == supplierId && x.supplierId != null);
  const orderMeds = supplierMeds.filter(x => isLowStock(x) || isExpired(x.expiry) || (daysDiff(x.expiry) >= 0 && daysDiff(x.expiry) <= 30));
  
  if (!orderMeds.find(x => x.id == medId)) {
      orderMeds.unshift(m);
  }

  const tbody = document.getElementById('supplierOrderTbody');
  
  if (orderMeds.length === 0) {
    tbody.innerHTML = '<tr><td colspan="3" class="empty-cell">No medicines to order</td></tr>';
  } else {
    tbody.innerHTML = orderMeds.map(x => `
      <tr>
        <td style="font-weight:500">
          ${x.name}
          <div style="font-size: 0.8em; color: var(--muted)">Remaining Packs: ${Math.floor(x.stock / (x.itemsPerPack || 1))} (${x.stock % (x.itemsPerPack || 1)} tabs)</div>
        </td>
        <td>
          <input type="hidden" name="med_id[]" value="${x.id}">
          <input type="hidden" name="med_name[]" value="${x.name}">
          <input type="number" class="input order-qty" name="med_qty[]" min="1" value="${Math.ceil(Math.max(1, (x.lowStock * 2) - x.stock) / (x.itemsPerPack || 1))}" style="width: 80px; padding: 6px 12px; text-align: center;">
        </td>
        <td style="text-align: right;">
          <button type="button" class="action-btn del" onclick="this.closest('tr').remove()" title="Remove">${DEL_SVG}</button>
        </td>
      </tr>
    `).join('');
  }
  
  document.getElementById('supplierOrderModal').classList.remove('hidden');
}

async function saveSupplierOrder() {
  const supplierId = document.getElementById('orderSupplierId').value;
  const orderNotes = document.getElementById('orderNotes').value;
  const rows = document.querySelectorAll('#supplierOrderTbody tr');
  
  const items = [];
  rows.forEach(tr => {
    const qtyInput = tr.querySelector('.order-qty');
    const nameInput = tr.querySelector('input[name="med_name[]"]');
    if (qtyInput && nameInput && parseInt(qtyInput.value) > 0) {
      const name = nameInput.value;
      const id = tr.querySelector('input[name="med_id[]"]').value;
      const qty = qtyInput.value;
      items.push({ id, name, qty });
    }
  });

  try {
      const response = await fetch('/purchase-orders', {
          method: 'POST',
          headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
          },
          body: JSON.stringify({ supplier_id: supplierId, items: items, notes: orderNotes })
      });
      
      const data = await response.json();
      
      if (response.ok && data.success) {
          toast(data.message, 'success');
          document.getElementById('supplierOrderModal').classList.add('hidden');
          setTimeout(() => { window.location.href = '/purchase-orders'; }, 800);
      } else {
          toast(data.message || 'Error saving order', 'error');
      }
  } catch (err) {
      console.error(err);
      toast('Failed to save purchase order', 'error');
  }
}

async function printPurchaseOrder(id) {
    try {
        const response = await fetch(`/purchase-orders/${id}`);
        const data = await response.json();
        
        if (!response.ok) {
            toast('Failed to load order', 'error');
            return;
        }
        
        const supplier = data.supplier || { name: 'Unknown', phone: 'N/A' };
        const items = data.items || [];
        const orderNotes = data.notes || '';
        
        let html = `
            <!DOCTYPE html>
            <html>
            <head>
              <title>Purchase Order Invoice</title>
              <style>
                * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Courier New', Courier, monospace; }
                @page { size: auto; margin: 0; }
                body { 
                    background: #fff; 
                    color: #000; 
                    font-size: 14px; 
                    max-width: 80mm; 
                    margin: 0 auto; 
                    padding: 5mm;
                    text-transform: uppercase;
                }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .text-left { text-align: left; }
                .font-bold { font-weight: bold; }
                
                h2 { font-size: 22px; font-weight: bold; margin-bottom: 3px; }
                .address { font-size: 13px; margin-bottom: 5px; line-height: 1.2; }
                
                .divider { border-bottom: 1px dashed #000; margin: 8px 0; }
                .divider-solid { border-bottom: 1px solid #000; margin: 8px 0; }
                
                .receipt-title { font-size: 18px; font-weight: bold; margin: 10px 0; letter-spacing: 1px; }
                
                .info-row { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 13px; }
                
                table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                th, td { padding: 4px 2px; font-size: 13px; vertical-align: top; }
                th { border-top: 1px dashed #000; border-bottom: 1px dashed #000; font-weight: bold; }
                
                .totals { margin-top: 10px; }
                .totals-row { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 14px; font-weight: bold; }
                
                .signatures { margin-top: 30px; font-size: 13px; }
                .sig-line { margin-top: 25px; border-top: 1px solid #000; width: 100%; padding-top: 3px; }
                .sig-container { display: flex; justify-content: space-between; gap: 15px; }
                .sig-box { flex: 1; text-align: center; }
                
                .footer-note { margin-top: 15px; font-size: 11px; text-align: center; font-style: italic; }
                
                @media print {
                    body { max-width: 100%; }
                }
              </style>
            </head>
            <body>
              <div class="text-center">
                <h2>${window.printSettings?.name || 'MediPos'}</h2>
                <div class="address">${(window.printSettings?.address || '').replace(/\n/g, '<br>')}</div>
                
                <div class="divider-solid"></div>
                <div class="receipt-title">PURCHASE ORDER</div>
                <div class="divider-solid"></div>
              </div>
              
              <div class="info-row">
                <span><strong>ORDER #:</strong></span>
                <span>${data.order_number}</span>
              </div>
              <div class="info-row">
                <span><strong>DATE:</strong></span>
                <span>${new Date(data.created_at).toLocaleDateString('en-GB')} ${new Date(data.created_at).toLocaleTimeString('en-US', {hour12:true, hour:'2-digit', minute:'2-digit'})}</span>
              </div>
              <div class="info-row">
                <span><strong>SUPPLIER:</strong></span>
                <span>${supplier.name}</span>
              </div>
              <div class="info-row">
                <span><strong>PHONE:</strong></span>
                <span>${supplier.phone || 'N/A'}</span>
              </div>
              
              <table>
                <thead>
                  <tr>
                    <th class="text-left" style="width: 10%;">#</th>
                    <th class="text-left" style="width: 70%;">ITEM DESCRIPTION</th>
                    <th class="text-right" style="width: 20%;">PACKS</th>
                  </tr>
                </thead>
                <tbody>
                  ${items.map((i, index) => `
                    <tr>
                      <td class="text-left">${index + 1}</td>
                      <td class="text-left">${i.medicine?.name || i.name || 'Unknown'}</td>
                      <td class="text-right font-bold">${i.quantity}</td>
                    </tr>
                  `).join('')}
                </tbody>
              </table>
              
              <div class="divider"></div>
              
              <div class="totals">
                <div class="totals-row">
                  <span>TOTAL ITEMS:</span>
                  <span>${items.length}</span>
                </div>
                <div class="totals-row">
                  <span>TOTAL PACKS:</span>
                  <span>${items.reduce((sum, i) => sum + parseInt(i.quantity), 0)}</span>
                </div>
              </div>
              
              <div class="signatures">
                <div class="sig-container">
                  <div class="sig-box">
                    <div class="sig-line">Prepared By</div>
                  </div>
                  <div class="sig-box">
                    <div class="sig-line">Authorized By</div>
                  </div>
                </div>
              </div>
              <div class="divider"></div>
              <div class="totals" style="margin-top: 15px; border: 1px solid #000; padding: 5px;">
                <div style="font-weight: bold; text-align: center; margin-bottom: 5px; border-bottom: 1px solid #000; padding-bottom: 2px;">SUPPLIER LEDGER</div>
                <div class="totals-row" style="font-weight: normal;">
                  <span>CREDIT (Purchased):</span>
                  <span>Rs ${parseFloat(store.get('suppliers').find(s => s.id == supplier.id)?.credit || 0).toFixed(2)}</span>
                </div>
                <div class="totals-row" style="font-weight: normal;">
                  <span>DEBIT (Paid):</span>
                  <span>Rs ${parseFloat(store.get('suppliers').find(s => s.id == supplier.id)?.debit || 0).toFixed(2)}</span>
                </div>
                <div class="totals-row" style="border-top: 1px dashed #000; padding-top: 5px; margin-top: 5px;">
                  <span>CURRENT BALANCE:</span>
                  <span>Rs ${parseFloat(store.get('suppliers').find(s => s.id == supplier.id)?.balance || 0).toFixed(2)}</span>
                </div>
              </div>
              
              <div class="footer-note">
                ${orderNotes ? `<div style="margin-bottom:10px;text-align:left;"><strong>NOTES:</strong><br>${orderNotes}</div>` : ''}
                This is a system generated purchase order.
              </div>
              
              <script>
                window.onload = function() { 
                    setTimeout(() => {
                        window.print(); 
                        window.close(); 
                    }, 500);
                }
              </script>
            </body>
            </html>
        `;
        
        const win = window.open('', '_blank');
        win.document.write(html);
        win.document.close();
    } catch (err) {
        console.error(err);
        toast('Failed to load order for printing', 'error');
    }
}

function printAlerts() {
  const meds = store.get('medicines');
  const cats = store.get('categories');
  const catName = id => (cats.find(c => c.id == id) || {}).name || '-';

  const expired = meds.filter(m => isExpired(m.expiry));
  const expiringSoon = meds.filter(m => { const d = daysDiff(m.expiry); return d >= 0 && d <= 30; });
  const outOfStock = meds.filter(m => m.stock <= 0);
  const lowStock = meds.filter(m => isLowStock(m) && m.stock > 0);

  let html = `
    <!DOCTYPE html>
    <html>
    <head>
      <title>Alerts Summary Report</title>
      <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        html, body { width: 100%; }
        @page { size: auto; margin: 5mm; }
        body { background: #fff; padding: 10px; color: #000; font-size: 13px; }
        .center { text-align: center; }
        h2 { font-size: 20px; font-weight: bold; margin-bottom: 5px; }
        h3 { font-size: 16px; margin-top: 20px; margin-bottom: 10px; border-bottom: 1px solid #000; padding-bottom: 5px; }
        table { width: 100%; max-width: 100%; border-collapse: collapse; margin-bottom: 15px; table-layout: fixed; word-wrap: break-word; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; overflow: hidden; text-overflow: ellipsis; }
        th { background: #eee; font-weight: bold; }
      </style>
    </head>
    <body onload="setTimeout(function(){ window.print(); window.close(); }, 500);">
      <div class="center">
        <h2>Alerts Summary Report</h2>
        <div style="font-size:11px; color:#444;">Printed on: ${new Date().toLocaleString()}</div>
      </div>
  `;

  if (outOfStock.length) {
    html += '<h3>Out of Stock Medicines</h3><table><tr><th>Medicine</th><th>Category</th><th>Stock</th><th>Rack</th></tr>';
    outOfStock.forEach(m => {
      html += '<tr><td>' + m.name + '</td><td>' + catName(m.catId) + '</td><td>' + m.stock + '</td><td>' + (m.rack || '-') + '</td></tr>';
    });
    html += '</table>';
  }

  if (expired.length) {
    html += '<h3>Expired Medicines</h3><table><tr><th>Medicine</th><th>Category</th><th>Stock</th><th>Expiry</th><th>Days Ago</th></tr>';
    expired.forEach(m => {
      html += '<tr><td>' + m.name + '</td><td>' + catName(m.catId) + '</td><td>' + m.stock + '</td><td>' + fmtDate(m.expiry) + '</td><td>' + Math.abs(daysDiff(m.expiry)) + '</td></tr>';
    });
    html += '</table>';
  }

  if (expiringSoon.length) {
    html += '<h3>Expiring Soon (30 days)</h3><table><tr><th>Medicine</th><th>Category</th><th>Stock</th><th>Expiry</th><th>Days Left</th></tr>';
    expiringSoon.forEach(m => {
      html += '<tr><td>' + m.name + '</td><td>' + catName(m.catId) + '</td><td>' + m.stock + '</td><td>' + fmtDate(m.expiry) + '</td><td>' + daysDiff(m.expiry) + '</td></tr>';
    });
    html += '</table>';
  }

  if (lowStock.length) {
    html += '<h3>Low Stock Medicines</h3><table><tr><th>Medicine</th><th>Category</th><th>Stock</th><th>Low Stock Level</th><th>Rack</th></tr>';
    lowStock.forEach(m => {
      html += '<tr><td>' + m.name + '</td><td>' + catName(m.catId) + '</td><td>' + m.stock + '</td><td>' + m.lowStock + '</td><td>' + (m.rack || '-') + '</td></tr>';
    });
    html += '</table>';
  }

  if (!expired.length && !expiringSoon.length && !lowStock.length && !outOfStock.length) {
    html += '<div style="margin-top:20px;text-align:center;">No alerts at this time.</div>';
  }

  html += '</body></html>';

  const printWin = window.open('', '_blank', 'width=800,height=600');
  if (!printWin) {
    alert("Please allow pop-ups to print the summary!");
    return;
  }
  printWin.document.open();
  printWin.document.write(html);
  printWin.document.close();
}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  // seedDemoData();
  syncData();
  initTheme();

  // Date display
  const tick = () => {
    document.getElementById('topbarDate').textContent = new Date().toLocaleString('en-GB', {
      weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
  };
  tick();
  setInterval(tick, 60000);

  // Navigation
  document.querySelectorAll('.nav-item[data-page]').forEach(el => {
    el.addEventListener('click', () => navigate(el.dataset.page));
  });

  // Theme toggle
  document.getElementById('themeToggle').addEventListener('click', toggleTheme);

  // Menu
  document.getElementById('menuBtn').addEventListener('click', openSidebar);
  document.getElementById('sidebarClose').addEventListener('click', closeSidebar);
  document.getElementById('overlay').addEventListener('click', closeSidebar);

  updateAlertBadge();
  // navigate('dashboard'); // Removed to prevent infinite reload loop in MPA mode
});

function toggleFullscreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(err => {
      console.log(`Error attempting to enable fullscreen: ${err.message} (${err.name})`);
    });
  } else {
    document.exitFullscreen();
  }
}

async function openOrderDetails(id) {
    try {
        const response = await fetch(`/purchase-orders/${id}`);
        if (!response.ok) throw new Error('Failed to fetch order details');
        
        const order = await response.json();
        
        const tbody = document.getElementById('detailOrderItemsTbody');
        tbody.innerHTML = '';
        
        if (order.items && order.items.length > 0) {
            order.items.forEach(item => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <div class="font-medium">${item.medicine ? item.medicine.name : 'Unknown Medicine'}</div>
                     
                    </td>
                    <td>${item.quantity}</td>
                `;
                tbody.appendChild(tr);
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="2" class="text-center text-gray-500">No items found</td></tr>';
        }
        
        document.getElementById('purchaseOrderDetailsModal').classList.remove('hidden');
    } catch (error) {
        console.error(error);
        toast('Error loading order details', 'error');
    }
}

async function markOrderReceived(id) {
    let paidAmount = 0;
    if (typeof Swal !== 'undefined') {
        const result = await Swal.fire({
            title: 'Receive Order?',
            html: 'Are you sure you have received this order? This will add quantities to inventory!<br><br>' +
                  '<label style="display:block;margin-bottom:8px;font-weight:600;">Amount Paid Now (Optional, PKR)</label>' +
                  '<input id="swal-paid-amount" type="number" class="swal2-input" placeholder="0.00" min="0" step="0.01" style="margin:0 auto;width:80%;max-width:300px;">',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, receive it!',
            preConfirm: () => {
                return document.getElementById('swal-paid-amount').value;
            }
        });
        
        if (!result.isConfirmed) {
            return;
        }
        if(result.value) {
            paidAmount = parseFloat(result.value) || 0;
        }
    } else {
        if (!confirm('Are you sure you have received this order? This will automatically add the quantities to your inventory stock!')) {
            return;
        }
        let amt = prompt('Amount Paid Now (Optional, PKR):', '0.00');
        if(amt !== null) paidAmount = parseFloat(amt) || 0;
    }
    
    try {
        const response = await fetch(`/purchase-orders/${id}/receive`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ paid_amount: paidAmount })
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            if (typeof Swal !== 'undefined') {
                await Swal.fire('Received!', data.message, 'success');
                window.location.reload();
            } else {
                toast(data.message, 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        } else {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', data.message || 'Error processing order', 'error');
            } else {
                toast(data.message || 'Error processing order', 'error');
            }
        }
    } catch (error) {
        console.error(error);
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Failed to process order', 'error');
        } else {
            toast('Failed to process order', 'error');
        }
    }
}

async function editPurchaseOrder(id) {
    try {
        const response = await fetch(`/purchase-orders/${id}`);
        if (!response.ok) throw new Error('Failed to fetch order details');
        
        const order = await response.json();
        
        document.getElementById('editOrderId').value = id;
        const tbody = document.getElementById('editOrderItemsTbody');
        tbody.innerHTML = '';
        
        if (order.items && order.items.length > 0) {
            order.items.forEach(item => {
                const tr = document.createElement('tr');
                const med = item.medicine || {};
                const currentStock = med.stock_quantity || 0;
                const isExpDisabled = currentStock > 0 ? 'readonly style="background-color:#f3f4f6"' : '';
                
                tr.innerHTML = `
                    <td>
                        <div class="font-medium">${med.name || 'Unknown Medicine'}</div>
                        <input type="hidden" name="edit_med_id[]" value="${item.id}">
                        <input type="hidden" name="edit_medicine_id[]" value="${med.id}">
                    </td>
                    <td>
                        <input type="number" class="input edit-pur-price" name="edit_pur_price[]" min="0" step="0.01" value="${item.purchase_price || med.purchase_price || 0}" style="width: 100px;">
                    </td>
                    <td>
                        <input type="number" class="input edit-sale-price" name="edit_sale_price[]" min="0" step="0.01" value="${med.pack_sale_price || 0}" style="width: 100px;">
                    </td>
                    <td>
                        <input type="date" class="input edit-exp-date" name="edit_exp_date[]" value="${med.expiry_date || ''}" ${isExpDisabled}>
                    </td>
                    <td>
                        <input type="number" class="input edit-order-qty" name="edit_med_qty[]" min="1" value="${item.quantity}" style="width: 80px; text-align: center;">
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-gray-500">No items found</td></tr>';
        }
        
        document.getElementById('editPurchaseOrderModal').classList.remove('hidden');
    } catch (error) {
        console.error(error);
        toast('Error loading order for edit', 'error');
    }
}

async function savePurchaseOrderEdit() {
    const id = document.getElementById('editOrderId').value;
    const rows = document.querySelectorAll('#editOrderItemsTbody tr');
    
    const items = [];
    rows.forEach(tr => {
        const idInput = tr.querySelector('input[name="edit_med_id[]"]');
        const medIdInput = tr.querySelector('input[name="edit_medicine_id[]"]');
        const qtyInput = tr.querySelector('.edit-order-qty');
        const purPriceInput = tr.querySelector('.edit-pur-price');
        const salePriceInput = tr.querySelector('.edit-sale-price');
        const expDateInput = tr.querySelector('.edit-exp-date');
        
        if (idInput && qtyInput) {
            items.push({ 
                id: idInput.value, 
                medicine_id: medIdInput ? medIdInput.value : null,
                qty: qtyInput.value,
                purchase_price: purPriceInput ? purPriceInput.value : null,
                sale_price: salePriceInput ? salePriceInput.value : null,
                expiry_date: expDateInput ? expDateInput.value : null
            });
        }
    });
    
    try {
        const response = await fetch(`/purchase-orders/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ items: items })
        });
        
        const data = await response.json();
        if (response.ok && data.success) {
            toast(data.message, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            toast(data.message || 'Error updating order', 'error');
        }
    } catch (error) {
        console.error(error);
        toast('Failed to update order', 'error');
    }
}

async function deletePurchaseOrder(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You are about to delete this purchase order.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const response = await fetch('/purchase-orders/'+id, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                const data = await response.json();
                if(response.ok && data.success) {
                    Swal.fire('Deleted!', data.message, 'success');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    Swal.fire('Error', data.message || 'Error deleting', 'error');
                }
            } catch(e) {
                Swal.fire('Error', 'Failed to delete', 'error');
            }
        }
    });
}

// ============================================================
// STAFF
// ============================================================
function renderStaff() {
  const q = (document.getElementById('staffSearch')?.value || '').toLowerCase();
  let list = store.get('staff') || [];
  if (q) list = list.filter(s => s.name.toLowerCase().includes(q) || s.email.toLowerCase().includes(q));

  document.getElementById('staffTbody').innerHTML = list.length ?
    list.map(s => {
      const statusBadge = s.is_active ? 
        '<span style="display:inline-flex; align-items:center; gap:4px; color:var(--success); font-size:0.85rem;"><span style="width:8px;height:8px;border-radius:50%;background:var(--success);"></span>Active</span>' : 
        '<span style="display:inline-flex; align-items:center; gap:4px; color:var(--text-muted); font-size:0.85rem;"><span style="width:8px;height:8px;border-radius:50%;background:var(--text-muted);"></span>Offline</span>';
      
      const logoutBtn = s.is_active ? 
        `<button class="action-btn" style="color:var(--danger)" onclick="forceLogoutStaff(${s.id})" title="Force Logout">${LOGOUT_SVG}</button>` : '';

      return `<tr>
      <td style="font-weight:500">${s.name}</td>
      <td>${s.email}</td>
      <td style="text-transform:capitalize">${s.role}</td>
      <td>${s.privileges ? s.privileges.join(', ') : 'None'}</td>
      <td>${statusBadge}</td>
      <td>
        ${logoutBtn}
        <button class="action-btn" style="color:var(--primary)" onclick="generateOTP(${s.id}, '${s.name}')" title="Generate OTP">${OTP_SVG}</button>
        <button class="action-btn edit" onclick="openStaffModal(${s.id})">${EDIT_SVG}</button>
        <button class="action-btn del" onclick="deleteStaff(${s.id})">${DEL_SVG}</button>
      </td>
    </tr>`;
    }).join('') :
    '<tr><td colspan="6" class="empty-cell">No staff found</td></tr>';
}

async function forceLogoutStaff(id) {
  if (typeof Swal !== 'undefined') {
    const result = await Swal.fire({
      title: 'Are you sure?',
      text: 'Do you really want to force logout this staff member?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, force logout'
    });
    if (!result.isConfirmed) return;
  } else {
    if (!confirm('Are you sure you want to force logout this staff member?')) return;
  }

  try {
    const res = await api(`/api/staff/${id}/force-logout`, 'POST');
    toast(res.message || 'Staff logged out');
    syncData();
  } catch (e) {
    toast(e.message, 'danger');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const ss = document.getElementById('staffSearch');
  if (ss) ss.addEventListener('input', renderStaff);
});

window.activeOTPs = window.activeOTPs || {};

function generateOTP(staffId, staffName) {
  const otp = Math.floor(1000 + Math.random() * 9000);
  
  // Call backend to store OTP
  api('/api/staff/' + staffId + '/otp', 'POST', { otp: otp }).catch(e => console.error("Failed to save OTP", e));
  
  // Remove last one for this staff if it exists
  if (window.activeOTPs[staffId]) {
    clearTimeout(window.activeOTPs[staffId].expirationTimer);
    delete window.activeOTPs[staffId];
  }
  
  // Create new OTP state
  window.activeOTPs[staffId] = {
    otp: otp,
    expiresAt: Date.now() + 300000,
    expirationTimer: setTimeout(() => {
      delete window.activeOTPs[staffId];
      // Nullify OTP in backend
      api('/api/staff/' + staffId + '/otp', 'POST', { otp: null }).catch(e => {});
      if (Swal.isVisible() && Swal.getTitle()?.textContent === 'Generated OTP') {
        Swal.close();
        toast('OTP has expired', 'warning');
      }
    }, 300000)
  };
  
  if (typeof Swal !== 'undefined') {
    let timerInterval;

    Swal.fire({
      title: 'Generated OTP',
      html: `
        <div style="font-size: 1.1rem; margin-bottom: 15px;">OTP for <strong>${staffName}</strong></div>
        <div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-bottom: 15px;">
          <div style="font-size: 2.5rem; font-weight: bold; letter-spacing: 8px; background: var(--surface); padding: 15px; border-radius: 8px;">
            ${otp}
          </div>
          <button class="btn btn-primary" style="height: 40px; width: 40px; padding: 0; display: flex; align-items: center; justify-content: center;" onclick="navigator.clipboard.writeText('${otp}').then(() => toast('OTP copied!', 'success'))" title="Copy OTP">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
          </button>
        </div>
        <div style="font-size: 0.9rem; color: var(--text-muted);">
          Expires in <strong id="otpTimer" style="color: var(--danger);">05:00</strong>
        </div>
      `,
      icon: 'success',
      confirmButtonText: 'Done',
      didOpen: () => {
        const timerDisplay = document.getElementById('otpTimer');
        timerInterval = setInterval(() => {
          if (!window.activeOTPs[staffId]) {
             clearInterval(timerInterval);
             return;
          }
          const timeLeftMs = window.activeOTPs[staffId].expiresAt - Date.now();
          const timeLeft = Math.max(0, Math.ceil(timeLeftMs / 1000));
          
          if (timeLeft <= 0) {
            clearInterval(timerInterval);
            // The setTimeout above handles closing and toasting.
          } else {
            const m = Math.floor(timeLeft / 60).toString().padStart(2, '0');
            const s = (timeLeft % 60).toString().padStart(2, '0');
            if (timerDisplay) timerDisplay.textContent = `${m}:${s}`;
          }
        }, 1000);
      },
      willClose: () => {
        clearInterval(timerInterval);
      }
    });
  } else {
    alert(`Generated OTP for ${staffName}:\n\n${otp}`);
  }
}

function openStaffModal(id = null) {
  const form = document.getElementById('staffForm');
  form.reset();
  document.getElementById('staffId').value = '';
  document.getElementById('staffModalTitle').textContent = 'Add Staff';
  
  // Uncheck all privileges
  document.querySelectorAll('.staff-privilege-cb').forEach(cb => cb.checked = false);
  
  if (id) {
    const s = store.get('staff').find(x => x.id == id);
    if (s) {
      document.getElementById('staffModalTitle').textContent = 'Edit Staff';
      document.getElementById('staffId').value = s.id;
      document.getElementById('staffName').value = s.name;
      document.getElementById('staffEmail').value = s.email;
      document.getElementById('staffRole').value = s.role;
      
      // Check privileges
      if (s.privileges && Array.isArray(s.privileges)) {
          document.querySelectorAll('.staff-privilege-cb').forEach(cb => {
              if (s.privileges.includes(cb.value)) {
                  cb.checked = true;
              }
          });
      }
    }
  }
  document.getElementById('staffModal').classList.remove('hidden');
}

function closeStaffModal() {
  document.getElementById('staffModal').classList.add('hidden');
}

async function saveStaff() {
  const id = document.getElementById('staffId').value;
  
  const privileges = [];
  document.querySelectorAll('.staff-privilege-cb:checked').forEach(cb => {
      privileges.push(cb.value);
  });
  
  const data = {
    name: document.getElementById('staffName').value,
    email: document.getElementById('staffEmail').value,
    role: document.getElementById('staffRole').value,
    privileges: privileges
  };

  try {
    if (id) {
      await api('/api/staff/' + id, 'PUT', data);
      toast('Staff updated successfully', 'success');
    } else {
      await api('/api/staff', 'POST', data);
      toast('Staff added successfully', 'success');
    }
    closeStaffModal();
    syncData();
  } catch (e) {
    toast(e.message, 'danger');
  }
}

async function deleteStaff(id) {
  if (!confirm('Are you sure you want to delete this staff member?')) return;
  try {
    await api('/api/staff/' + id, 'DELETE');
    toast('Staff deleted', 'success');
    syncData();
  } catch(e) {
    toast(e.message, 'danger');
  }
}

// ============================================================
// QUICK ADD CUSTOMER
// ============================================================
function openQuickCustomerModal() {
  const nameInput = document.getElementById('quickCustomerName');
  const phoneInput = document.getElementById('quickCustomerPhone');
  if (nameInput) nameInput.value = '';
  if (phoneInput) phoneInput.value = '';
  document.getElementById('quickCustomerModal').classList.remove('hidden');
  
  // Use requestAnimationFrame followed by a slight timeout to ensure it focuses
  requestAnimationFrame(() => {
    setTimeout(() => {
      if (nameInput) nameInput.focus();
    }, 50);
  });
}

function closeQuickCustomerModal() {
  document.getElementById('quickCustomerModal').classList.add('hidden');
  document.getElementById('quickCustomerPhoneWarning').style.display = 'none';
}

function checkQuickCustomerPhone(phone) {
  const existingCustomers = store.get('customers') || [];
  const phoneExists = existingCustomers.some(c => c.phone === phone.trim());
  const warningLabel = document.getElementById('quickCustomerPhoneWarning');
  if (warningLabel) {
    warningLabel.style.display = phoneExists ? 'block' : 'none';
  }
}

async function saveQuickCustomer() {
  const name = document.getElementById('quickCustomerName').value.trim();
  const phone = document.getElementById('quickCustomerPhone').value.trim();

  if (!name && !phone) {
    toast('Please enter customer name or phone', 'warning');
    return;
  }
  
  let payload = { name: name, phone: phone, email: null, age: null, gender: null, address: null };

  if (!phone) {
    // If phone is not provided, do not save to database.
    // Just place it in the Invoice Notes.
    const notesInput = document.getElementById('posNotes');
    if (notesInput) {
        notesInput.value = name;
    }
    toast('Name added to invoice notes (not saved to database)', 'info');
    closeQuickCustomerModal();
    return;
  }

  // Phone is provided, check if it already exists
  const existingCustomers = store.get('customers') || [];
  const phoneExists = existingCustomers.some(c => c.phone === phone);
  
  if (phoneExists) {
    toast('This phone number already exists', 'danger');
    return;
  }

  // Phone is provided and unique, proceed to save to database
  payload.name = name ? name : 'Customer ' + phone;

  try {
    const btn = document.querySelector('#quickCustomerModal .btn-primary');
    const oldText = btn.innerHTML;
    btn.innerHTML = 'Saving...';
    btn.disabled = true;

    // Use /api/customers if API route exists for store? No, web.php has Route::resource('customers')
    const res = await api('/customers', 'POST', payload);

    btn.innerHTML = oldText;
    btn.disabled = false;

    toast('Customer added successfully', 'success');
    closeQuickCustomerModal();
    
    // Refresh customers
    await syncData();
    
    // Auto select new customer
    if (res && res.id) {
        const custSel = document.getElementById('posCustomer');
        if (custSel) {
            custSel.value = res.id;
        }
    } else {
       // Find highest ID customer as it was just added
       const custs = store.get('customers');
       if (custs.length > 0) {
           const maxCust = custs.reduce((prev, current) => (prev.id > current.id) ? prev : current);
           document.getElementById('posCustomer').value = maxCust.id;
       }
    }

  } catch (err) {
    toast(err.message, 'danger');
    const btn = document.querySelector('#quickCustomerModal .btn-primary');
    btn.innerHTML = 'Save';
    btn.disabled = false;
  }
}

function showCustomerHistory() {
  const customerId = document.getElementById('posCustomer').value;
  if (!customerId) {
    toast('Please select a customer first', 'warning');
    return;
  }
  
  const customers = store.get('customers') || [];
  const customer = customers.find(c => c.id == customerId);
  if (!customer) return;

  const invoices = store.get('invoices') || [];
  const customerSales = invoices.filter(s => s.custId == customerId).sort((a, b) => new Date(b.date) - new Date(a.date));
  
  document.getElementById('customerHistoryTitle').innerText = `Sales History - ${customer.name}`;
  
  const tbody = document.getElementById('customerHistoryTableBody');
  tbody.innerHTML = '';
  
  if (customerSales.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center">No sales history found</td></tr>';
  } else {
    customerSales.forEach(sale => {
      const dateStr = sale.date ? new Date(sale.date).toLocaleDateString() : '-';
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${dateStr}</td>
        <td>${sale.id}</td>
        <td>${sale.items ? sale.items.length : 0}</td>
        <td>PKR ${parseFloat(sale.grand || 0).toFixed(2)}</td>
        <td>
          <button class="btn btn-sm btn-outline" style="padding: 2px 6px; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;" onclick="cloneInvoiceToPOS('${sale.id}')" title="Clone Invoice">
            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg> Clone
          </button>
        </td>
      `;
      tbody.appendChild(tr);
    });
  }
  
  document.getElementById('customerHistoryModal').classList.remove('hidden');
}

function closeCustomerHistoryModal() {
  document.getElementById('customerHistoryModal').classList.add('hidden');
}

async function cloneInvoiceToPOS(invId) {
  closeCustomerHistoryModal();
  await loadInvoiceToPOS(invId, false);
}

let currentQrMed = null;
function openQrModal(id) {
    const _meds = store.get('medicines') || [];
    const med = _meds.find(m => m.id === id);
    if (!med) return;
    currentQrMed = med;
    
    document.getElementById('qrMedName').textContent = med.name;
    document.getElementById('qrMedCompany').textContent = med.company || 'Generic';
    
    const qrVal = med.barcode ? med.barcode.toString() : med.id.toString();
    
    document.getElementById('qrPrintModal').classList.remove('hidden');

    try {
        if (typeof JsBarcode !== 'undefined') {
            JsBarcode("#barcodeContainer", qrVal, {
                format: "CODE128",
                width: 2,
                height: 50,
                displayValue: true,
                fontSize: 14
            });
        } else {
            console.error("JsBarcode library not loaded");
        }
    } catch(e) {
        console.error("Error generating Barcode:", e);
    }
}

function closeQrModal() {
    document.getElementById('qrPrintModal').classList.add('hidden');
    currentQrMed = null;
}

function printQrCode() {
    if (!currentQrMed) return;
    
    const med = currentQrMed;
    const svgEl = document.querySelector('#barcodeContainer');
    if (!svgEl) return;
    
    const barcodeHtml = svgEl.outerHTML;
    
    const win = window.open('', '_blank', 'width=340,height=700');
    if (!win) {
        alert("Please allow popups to print.");
        return;
    }
    
    win.document.write(`<!DOCTYPE html>
        <html>
        <head>
            <title>Print Barcode - ${med.name}</title>
            <style>
                @page { size: auto; margin: 0; }
                body {
                    margin: 0; padding: 10px;
                    font-family: sans-serif;
                    text-align: center;
                    width: 58mm;
                }
                .label { border: 1px dashed #ccc; padding: 10px; border-radius: 8px; page-break-inside: avoid; }
                .med-name { font-size: 14px; font-weight: bold; margin-bottom: 5px; }
                .med-price { font-size: 16px; font-weight: 800; margin-bottom: 5px; }
                svg { width: 100%; height: auto; margin: 5px auto; }
            </style>
        </head>
        <body>
            <div class="label">
                <div class="med-name">${med.name}</div>
                <div class="med-price">PKR ${med.sale}</div>
                ${barcodeHtml}
            </div>
        </body>
        </html>`);
    win.document.close();
    setTimeout(() => {
        win.print();
        // Optional: win.close();
    }, 800);
}
// --- POS Expense Logic ---
function openPosExpenseModal() {
    document.getElementById('posExpenseName').value = '';
    document.getElementById('posExpenseAmount').value = '';
    document.getElementById('posExpenseDesc').value = '';
    document.getElementById('posExpenseStatus').value = 'pending';
    document.getElementById('posExpenseModal').classList.remove('hidden');
}

function closePosExpenseModal() {
    document.getElementById('posExpenseModal').classList.add('hidden');
}

function savePosExpense() {
    const name = document.getElementById('posExpenseName').value.trim();
    const amount = document.getElementById('posExpenseAmount').value;
    const desc = document.getElementById('posExpenseDesc').value.trim();
    const status = document.getElementById('posExpenseStatus').value;
    
    if (!name || !amount) {
        if(typeof toast !== 'undefined') toast('Please fill in Name and Amount', 'danger');
        else alert('Please fill in Name and Amount');
        return;
    }
    
    const btn = document.getElementById('savePosExpenseBtn');
    const originalText = btn.innerText;
    btn.innerText = 'Saving...';
    btn.disabled = true;
    
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    fetch('/pos/expense', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            name: name,
            amount: amount,
            desc: desc,
            status: status
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.innerText = originalText;
        btn.disabled = false;
        
        if(data.success) {
            if(typeof toast !== 'undefined') toast(data.message || 'Expense added successfully', 'success');
            closePosExpenseModal();
        } else {
            if(typeof toast !== 'undefined') toast(data.message || 'Failed to add expense', 'danger');
        }
    })
    .catch(err => {
        btn.innerText = originalText;
        btn.disabled = false;
        console.error('Expense Error:', err);
        if(typeof toast !== 'undefined') toast('An error occurred', 'danger');
    });
}

// SUPPLIER LEDGER
let currentSupplierLedgerId = null;
let currentSupplierLedgerData = [];

async function openSupplierLedgerModal(id) {
    currentSupplierLedgerId = id;
    const s = store.get('suppliers').find(x => x.id == id);
    if (!s) return;
    
    document.getElementById('supplierLedgerName').textContent = s.name + (s.company ? ' (' + s.company + ')' : '');
    const tbody = document.getElementById('supplierLedgerTbody');
    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Loading...</td></tr>';
    document.getElementById('supplierLedgerModal').classList.remove('hidden');
    
    try {
        const response = await fetch(`/api/suppliers/${id}/ledger`);
        const ledger = await response.json();
        
        let finalBal = 0;
        if (ledger.length > 0) {
            finalBal = parseFloat(ledger[0].balance);
        }
        
        // Update store and UI with real-time balance
        if (s) s.balance = finalBal;
        const balEl = document.getElementById('supplierLedgerBalance');
        const labelEl = document.getElementById('supplierLedgerBalanceLabel');
        if (finalBal > 0) {
            labelEl.textContent = 'Store Payable to Supplier: ';
            balEl.textContent = 'PKR ' + finalBal.toFixed(2);
            balEl.style.color = '#ef4444';
        } else if (finalBal < 0) {
            labelEl.textContent = 'Supplier Payable to Store: ';
            balEl.textContent = 'PKR ' + Math.abs(finalBal).toFixed(2);
            balEl.style.color = '#10b981';
        } else {
            labelEl.textContent = 'Current Balance: ';
            balEl.textContent = 'PKR 0.00';
            balEl.style.color = 'var(--text)';
        }
        
        if (ledger.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-gray-500">No ledger entries found.</td></tr>';
            return;
        }
        
        currentSupplierLedgerData = ledger;
        tbody.innerHTML = ledger.map(l => {
            const dateStr = l.date ? new Date(l.date).toLocaleDateString() : '-';
            const rowBal = parseFloat(l.balance);
            const balColor = rowBal < 0 ? '#10b981' : (rowBal > 0 ? '#ef4444' : 'inherit');
            return `
            <tr>
                <td>${dateStr}</td>
                <td>${l.reference_id || '-'}</td>
                <td>
                    <span class="badge ${l.type === 'payment' ? 'badge-primary' : 'badge-danger'}" style="padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; color: white; background-color: ${l.type === 'payment' ? '#3b82f6' : '#ef4444'};">${l.type}</span>
                    <div style="font-size:0.8rem; color:var(--text-light); margin-top:4px;">${l.notes || ''}</div>
                </td>
                <td style="text-align:right; color:#10b981;">${l.debit > 0 ? parseFloat(l.debit).toFixed(2) : '-'}</td>
                <td style="text-align:right; color:#ef4444;">${l.credit > 0 ? parseFloat(l.credit).toFixed(2) : '-'}</td>
                <td style="text-align:right; font-weight:600; color: ${balColor};">${rowBal.toFixed(2)}</td>
                <td style="text-align:center; white-space:nowrap;">
                  <button class="action-btn edit" onclick="editSupplierLedgerEntry(${l.id})" title="Edit">${EDIT_SVG}</button>
                  <button class="action-btn del" onclick="deleteSupplierLedgerEntry(${l.id})" title="Delete">${DEL_SVG}</button>
                </td>
            </tr>`;
        }).join('');
    } catch (err) {
        console.error(err);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-red-500">Failed to load ledger.</td></tr>';
    }
}

function closeEditSupplierLedgerModal() {
    document.getElementById('editSupplierLedgerModal').classList.add('hidden');
}

function editSupplierLedgerEntry(id) {
    const entry = currentSupplierLedgerData.find(e => e.id == id);
    if (!entry) return;

    document.getElementById('eslSupplierId').value = currentSupplierLedgerId;
    document.getElementById('eslLedgerId').value = id;
    document.getElementById('eslDate').value = entry.date;
    document.getElementById('eslNotes').value = entry.notes || '';
    
    let amount = 0;
    if (parseFloat(entry.debit) > 0) {
        amount = parseFloat(entry.debit);
    } else if (parseFloat(entry.credit) > 0) {
        amount = parseFloat(entry.credit);
    }
    document.getElementById('eslAmount').value = amount;

    document.getElementById('editSupplierLedgerModal').classList.remove('hidden');
}

async function submitEditSupplierLedger(e) {
    e.preventDefault();
    const supplierId = document.getElementById('eslSupplierId').value;
    const ledgerId = document.getElementById('eslLedgerId').value;
    const data = {
        amount: document.getElementById('eslAmount').value,
        date: document.getElementById('eslDate').value,
        notes: document.getElementById('eslNotes').value
    };

    const btn = document.getElementById('eslSubmitBtn');
    const ogText = btn.textContent;
    btn.textContent = 'Saving...';
    btn.disabled = true;

    try {
        const res = await api('/api/suppliers/' + supplierId + '/ledger/' + ledgerId, 'PUT', data);
        toast(res.message || 'Ledger entry updated');
        closeEditSupplierLedgerModal();
        openSupplierLedgerModal(supplierId); 
    } catch (err) {
        toast(err.message, 'danger');
    } finally {
        btn.textContent = ogText;
        btn.disabled = false;
    }
}

function deleteSupplierLedgerEntry(id) {
    confirmDelete('Are you sure you want to delete this transaction?', async () => {
        try {
            const res = await api('/api/suppliers/' + currentSupplierLedgerId + '/ledger/' + id, 'DELETE');
            toast(res.message || 'Ledger entry deleted');
            openSupplierLedgerModal(currentSupplierLedgerId);
        } catch (err) {
            toast(err.message, 'danger');
        }
    });
}

async function openSupplierPaymentModal() {
    if (!currentSupplierLedgerId) return;
    const s = store.get('suppliers').find(x => x.id == currentSupplierLedgerId);
    
    if (typeof Swal !== 'undefined') {
        const { value: formValues } = await Swal.fire({
            title: 'Pay Supplier',
            html:
                `<input id="swal-pay-amount" class="swal2-input" type="number" step="0.01" min="1" placeholder="Amount (PKR)">
                 <input id="swal-pay-date" class="swal2-input" type="date" value="${new Date().toISOString().split('T')[0]}">
                 <textarea id="swal-pay-notes" class="swal2-textarea" placeholder="Notes (Optional)"></textarea>`,
            focusConfirm: false,
            showCancelButton: true,
            confirmButtonText: 'Save Payment',
            preConfirm: () => {
                const amt = document.getElementById('swal-pay-amount').value;
                if (!amt || amt <= 0) {
                    Swal.showValidationMessage('Please enter a valid amount');
                    return false;
                }
                return {
                    amount: amt,
                    date: document.getElementById('swal-pay-date').value,
                    notes: document.getElementById('swal-pay-notes').value
                };
            }
        });
        
        if (formValues) {
            submitSupplierPayment(currentSupplierLedgerId, formValues);
        }
    } else {
        const amt = prompt('Enter payment amount (PKR):');
        if (!amt || isNaN(amt) || amt <= 0) return;
        submitSupplierPayment(currentSupplierLedgerId, {
            amount: amt,
            date: new Date().toISOString().split('T')[0],
            notes: 'Manual payment'
        });
    }
}

async function submitSupplierPayment(id, data) {
    try {
        const response = await fetch(`/api/suppliers/${id}/payment`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(data)
        });
        
        const res = await response.json();
        if (response.ok && res.success) {
            toast('Payment saved successfully!', 'success');
            await syncData(); // re-fetch to update balance
            openSupplierLedgerModal(id);
        } else {
            toast(res.message || 'Error saving payment', 'error');
        }
    } catch (err) {
        console.error(err);
        toast('Failed to save payment', 'error');
    }
}

async function openSupplierReceiveModal() {
    if (!currentSupplierLedgerId) return;
    const s = store.get('suppliers').find(x => x.id == currentSupplierLedgerId);
    
    if (typeof Swal !== 'undefined') {
        const { value: formValues } = await Swal.fire({
            title: 'Receive from Supplier',
            html:
                `<input id="swal-rec-amount" class="swal2-input" type="number" step="0.01" min="1" placeholder="Amount (PKR)">
                 <input id="swal-rec-date" class="swal2-input" type="date" value="${new Date().toISOString().split('T')[0]}">
                 <textarea id="swal-rec-notes" class="swal2-textarea" placeholder="Notes (Optional)"></textarea>`,
            focusConfirm: false,
            showCancelButton: true,
            confirmButtonText: 'Save Receipt',
            preConfirm: () => {
                const amt = document.getElementById('swal-rec-amount').value;
                if (!amt || amt <= 0) {
                    Swal.showValidationMessage('Please enter a valid amount');
                    return false;
                }
                return {
                    amount: amt,
                    date: document.getElementById('swal-rec-date').value,
                    notes: document.getElementById('swal-rec-notes').value
                };
            }
        });
        
        if (formValues) {
            submitSupplierReceive(currentSupplierLedgerId, formValues);
        }
    } else {
        const amt = prompt('Enter received amount (PKR):');
        if (!amt || isNaN(amt) || amt <= 0) return;
        submitSupplierReceive(currentSupplierLedgerId, {
            amount: amt,
            date: new Date().toISOString().split('T')[0],
            notes: 'Manual receipt'
        });
    }
}

async function submitSupplierReceive(id, data) {
    try {
        const response = await fetch(`/api/suppliers/${id}/receive`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(data)
        });
        
        const res = await response.json();
        if (response.ok && res.success) {
            toast('Payment received successfully!', 'success');
            await syncData(); // re-fetch to update balance
            openSupplierLedgerModal(id);
        } else {
            toast(res.message || 'Failed to receive payment', 'error');
        }
    } catch (e) {
        console.error(e);
        toast('An error occurred', 'error');
    }
}

// Wallet Transfer Modal Logic
async function openWalletTransferModal() {
    try {
        const res = await fetch('/api/wallets');
        if (!res.ok) throw new Error('Failed to load wallets');
        const data = await res.json();
        const select = document.getElementById('walletTransferWalletId');
        select.innerHTML = '<option value="">-- Choose Wallet --</option>';
        data.wallets.forEach(w => {
            select.innerHTML += `<option value="${w.id}">${w.name} (Balance: PKR ${parseFloat(w.balance).toFixed(2)})</option>`;
        });
        
        document.getElementById('walletTransferAmount').value = '';
        document.getElementById('walletTransferNotes').value = '';
        document.getElementById('walletTransferType').value = 'in'; // default Cash Out
        
        document.getElementById('walletTransferModal').classList.remove('hidden');
    } catch (e) {
        toast(e.message, 'error');
    }
}

function closeWalletTransferModal() {
    document.getElementById('walletTransferModal').classList.add('hidden');
}

async function submitWalletTransfer() {
    const btn = document.getElementById('walletTransferBtn');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    const payload = {
        type: document.getElementById('walletTransferType').value,
        wallet_id: document.getElementById('walletTransferWalletId').value,
        amount: document.getElementById('walletTransferAmount').value,
        description: document.getElementById('walletTransferNotes').value
    };

    try {
        const res = await fetch('/api/wallets/transfer', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Transfer failed');

        toast(data.message, 'success');
        closeWalletTransferModal();
    } catch (e) {
        toast(e.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Transfer Cash';
    }
}