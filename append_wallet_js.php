<?php
$js = <<<JS

// Wallet Transfer Modal Logic
async function openWalletTransferModal() {
    try {
        const res = await fetch('/api/wallets');
        if (!res.ok) throw new Error('Failed to load wallets');
        const data = await res.json();
        const select = document.getElementById('walletTransferWalletId');
        select.innerHTML = '<option value="">-- Choose Wallet --</option>';
        data.wallets.forEach(w => {
            select.innerHTML += `<option value="\${w.id}">\${w.name} (Balance: PKR \${parseFloat(w.balance).toFixed(2)})</option>`;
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
JS;

file_put_contents('c:\\xampp\\htdocs\\medi-pos\\public\\assets\\js\\script.js', "\n" . $js, FILE_APPEND);
echo "JS Appended";
