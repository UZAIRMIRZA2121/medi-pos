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
          if (loadData.paymentMethod) document.getElementById('posPayment').value = loadData.paymentMethod.toLowerCase();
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

    // Alt + [Key] combinations
    if (e.altKey) {
      const key = e.key.toLowerCase();
      
      // Alt + P: Generate Invoice
      if (key === 'p') {
        e.preventDefault();
        checkout();
        return;
      }
      
      // Alt + A: Focus Paid Amount
      if (key === 'a') {
        e.preventDefault();
        const el = document.getElementById('posPaid');
        if (el) {
          el.focus();
          el.select();
          if (el.value === '0') el.value = '';
        }
        return;
      }
      
      // Alt + D: Focus Discount
      if (key === 'd') {
        e.preventDefault();
        const el = document.getElementById('posDiscount');
        if (el) {
          el.focus();
          el.select();
          if (el.value === '0') el.value = '';
        }
        return;
      }

      // Alt + T: Focus Tax
      if (key === 't') {
        e.preventDefault();
        const el = document.getElementById('posTax');
        if (el) {
          el.focus();
          el.select();
          if (el.value === '0') el.value = '';
        }
        return;
      }

      // Alt + C: Focus Customer
      if (key === 'c') {
        e.preventDefault();
        const el = document.getElementById('posCustomer');
        if (el) {
          el.focus();
        }
        return;
      }

      // Alt + M: Focus Payment Method
      if (key === 'm') {
        e.preventDefault();
        const el = document.getElementById('posPayment'); // Assumed ID based on previous code
        if (el) {
          el.focus();
        }
        return;
      }

      // Alt + N: Focus Invoice Notes
      if (key === 'n') {
        e.preventDefault();
        const el = document.getElementById('posNotes');
        if (el) {
          el.focus();
        }
        return;
      }

      // Alt + H: Hold Bill
      if (key === 'h') {
        e.preventDefault();
        const el = document.getElementById('holdBillBtn');
        if (el) el.click();
        return;
      }

      // Alt + B: View Held Bills
      if (key === 'b') {
        e.preventDefault();
        const el = document.getElementById('heldBillsBtn1') || document.getElementById('heldBillsBtn2');
        if (el) el.click();
        return;
      }

      // Alt + X: Clear Cart
      if (key === 'x') {
        e.preventDefault();
        clearCart();
        return;
      }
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

// ---- Price by batch: old stock sells at its own price, then the next batch's price ----
// [{qty, price}] for `qty` units; null if the medicine is not loaded.
function lotLines(medId, qty) {
  const med = store.get('medicines').find(m => m.id == medId);
  if (!med) return null;
  const lines = [];
  const add = (n, price) => {
    const last = lines[lines.length - 1];
    if (last && Math.abs(last.price - price) < 0.005) last.qty += n;
    else lines.push({ qty: n, price: price, auto: true });
  };
  let lastPrice = parseFloat(med.sale);
  for (const lot of (med.lots || [])) {
    if (qty <= 0) break;
    lastPrice = parseFloat(lot.sale);
    const n = Math.min(qty, lot.qty);
    if (n > 0) { add(n, lastPrice); qty -= n; }
  }
  if (qty > 0) add(qty, lastPrice);
  return lines;
}

// How a cart row is billed. auto = batch prices, base = lines of an invoice being edited, else typed price.
function cartLines(item) {
  if (item.auto) {
    const lines = lotLines(item.medId, item.qty);
    if (lines) return lines;
  } else if (item.base) {
    const lines = [];
    let left = item.qty;
    for (const b of item.base) {
      const n = Math.min(left, b.qty);
      if (n > 0) { lines.push({ qty: n, price: b.price }); left -= n; }
    }
    const extra = left > 0 ? lotLines(item.medId, left) : [];
    if (extra) return lines.concat(extra);
  }
  return [{ qty: item.qty, price: item.price }];
}

function repriceItem(item) {
  if (item.auto || item.base) {
    item.sub = cartLines(item).reduce((s, l) => s + l.qty * l.price, 0);
    item.price = item.qty > 0 ? item.sub / item.qty : item.price;
  } else {
    item.sub = item.qty * item.price;
  }
}

function cartSplitNote(item) {
  const lines = cartLines(item);
  if (lines.length < 2) return '';
  return `<div style="font-size:11px;color:var(--warning);font-weight:600">${lines.map(l => `${l.qty} × ${Number(l.price).toFixed(2)}`).join(' + ')}</div>`;
}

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
    repriceItem(existing);
  } else {
    cart.push({ medId: med.id, name: med.name, price: parseFloat(med.sale), qty: 1, sub: parseFloat(med.sale), auto: true, maxStock: parseFloat(med.stock) });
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
  repriceItem(item);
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
  repriceItem(item);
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
  if (Math.abs(newPrice - item.price) < 0.005 || newPrice.toFixed(2) === Number(item.price).toFixed(2)) { renderCart(); return; }
  // Typed by the cashier: the whole quantity sells at this price.
  item.auto = false;
  delete item.base;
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
  cart.forEach(repriceItem);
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
        ${cartSplitNote(item)}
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

let isCheckoutProcessing = false;
async function checkout() {
  if (isCheckoutProcessing) return;
  if (!cart.length) { toast('Cart is empty!', 'warning'); return; }
  
  isCheckoutProcessing = true;

  const discount = parseFloat(document.getElementById('posDiscount').value || 0);
  const tax = parseFloat(document.getElementById('posTax').value || 0);
  const paid = parseFloat(document.getElementById('posPaid').value || 0);
  const custId = document.getElementById('posCustomer').value || null;
  const payment = document.getElementById('posPayment').value;
  const notes = document.getElementById('posNotes').value;

  const adjustLedgerCb = document.getElementById('adjustLedgerCb');
  const adjust_ledger = (adjustLedgerCb && adjustLedgerCb.checked) ? 1 : 0;
  
  // Calculate grand to check due
  const subtotal = cart.reduce((s, c) => s + c.sub, 0);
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
      customer_name: document.getElementById('posCustomerName') ? document.getElementById('posCustomerName').value : '',
      discount_percent: discount,
      tax_percent: tax,
      paid_amount: paid,
      payment_method: payment,
      notes: notes,
      adjust_ledger: adjust_ledger,
      items: cart.flatMap(c => cartLines(c).map(l => ({
          medicine_id: c.medId,
          name: c.name,
          quantity: l.qty,
          unit_price: l.price,
          auto_price: !!l.auto,
          dosage: c.dosage || null
      })))
  };

  try {
      const btn = document.getElementById('checkoutBtn');
      const origText = btn.innerHTML;
      btn.innerHTML = 'Processing...';
      btn.disabled = true;

      const invoice = await api('/pos/checkout', 'POST', payload);
      
      sessionStorage.removeItem('editInvoiceId');
      clearCart();
      if(document.getElementById('posCustomerName')) document.getElementById('posCustomerName').value = '';
      await syncData();
      
      toast(`Invoice generated successfully!`, 'success');

      if (document.getElementById('autoPrint')?.checked) {
          currentPreviewInvoice = invoice;
          document.getElementById('invoicePreview').innerHTML = buildInvoiceHTML(invoice);
          setTimeout(printInvoice, 100);
      }

      btn.innerHTML = origText;
      btn.disabled = false;
      isCheckoutProcessing = false;

  } catch(e) {
      toast(e.message, 'danger');
      await syncData(); // stock or batch price may have changed on another PC
      const btn = document.getElementById('checkoutBtn');
      btn.innerHTML = 'Generate Invoice';
      btn.disabled = false;
      isCheckoutProcessing = false;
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
