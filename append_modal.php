<?php
$html = <<<HTML

<!-- Wallet Transfer Modal -->
<div class="modal-overlay hidden" id="walletTransferModal" style="z-index: 1250;">
  <div class="modal" style="width: 400px; max-width: 95vw;">
    <div class="modal-header" style="border-bottom: 1px solid var(--primary);">
      <h3>Cash Transfer (Wallets)</h3>
      <button class="modal-close" onclick="closeWalletTransferModal()">&times;</button>
    </div>
    <div class="modal-body" style="padding: 15px;">
      <form id="walletTransferForm" onsubmit="event.preventDefault(); submitWalletTransfer();">
        <div class="form-group" style="margin-bottom: 10px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Action</label>
          <select id="walletTransferType" class="input w-full" style="padding: 8px;">
            <option value="in">Send Cash to Wallet (Withdrawal)</option>
            <option value="out">Receive Cash from Wallet (Deposit)</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Select Wallet</label>
          <select id="walletTransferWalletId" class="input w-full" style="padding: 8px;" required>
            <option value="">-- Choose Wallet --</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Amount (PKR)</label>
          <input type="number" id="walletTransferAmount" class="input w-full" placeholder="e.g. 5000" min="0.01" step="0.01" style="padding: 8px;" required>
        </div>
        <div class="form-group" style="margin-bottom: 15px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Notes (Optional)</label>
          <input type="text" id="walletTransferNotes" class="input w-full" placeholder="Reason for transfer" style="padding: 8px;">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 10px;">
          <button type="button" class="btn btn-ghost" onclick="closeWalletTransferModal()">Cancel</button>
          <button type="submit" class="btn btn-primary" id="walletTransferBtn">Transfer Cash</button>
        </div>
      </form>
    </div>
  </div>
</div>
HTML;

file_put_contents('c:\\xampp\\htdocs\\medi-pos\\resources\\views\\partials\\modals.blade.php', $html, FILE_APPEND);
echo "Appended";
