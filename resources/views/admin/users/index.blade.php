@extends('layouts.app')

@section('content')
<main class="page-content">

    <!-- USERS -->
    <div class="page" id="page-admin-users">
        @if(session('success'))
            <div style="background-color: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border-radius: 5px;">
                {{ session('success') }}
            </div>
        @endif

        @php
            $stores = $users->where('type', 'store');
            $sellers = $users->where('type', 'seller');
            $others = $users->whereNotIn('type', ['store', 'seller', 'admin']);
        @endphp

        <!-- STORE ACCOUNTS -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h3>Store Accounts</h3>
                <div class="header-actions">
                    <input type="text" class="input input-sm userSearch" placeholder="Search stores..."/>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Package</th>
                            <th>Sub Status</th>
                            <th>Expires On</th>
                            <th>Sync Access</th>
                            <th>WhatsApp Config</th>
                            <th>Parent (Seller)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="userTbody">
                        @foreach($stores as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->package ? $user->package->name : ($user->package_id ?? '-') }}</td>
                            @php
                                $sub = $user->subscriptions->last();
                            @endphp
                            <td>
                                @if($sub)
                                    <label class="switch" style="vertical-align: middle;">
                                        <input type="checkbox" onchange="toggleSubscription({{ $user->id }}, this)" {{ $sub->status === 'active' ? 'checked' : '' }}>
                                        <span class="slider round"></span>
                                    </label>
                                @else
                                    <span style="font-size: 0.8rem; color: #888;">No Sub</span>
                                @endif
                            </td>
                            <td>
                                @if($sub && $sub->end_date)
                                    <span style="font-size: 0.85rem; font-weight: 500;">{{ \Carbon\Carbon::parse($sub->end_date)->format('M d, Y') }}</span>
                                @elseif($sub && is_null($sub->end_date))
                                    <span style="font-size: 0.85rem; font-weight: 600; color: #10b981;">Lifetime</span>
                                @else
                                    <span style="font-size: 0.85rem; color: #64748b;">{{ $user->created_at ? $user->created_at->format('M d, Y') : 'N/A' }}</span>
                                @endif
                            </td>
                            <td>
                                <label class="switch" style="vertical-align: middle;">
                                    <input type="checkbox" onchange="toggleSyncAccess({{ $user->id }}, this)" {{ $user->sync_access ? 'checked' : '' }}>
                                    <span class="slider round"></span>
                                </label>
                            </td>
                            <td>
                                <label class="switch" style="vertical-align: middle;">
                                    <input type="checkbox" onchange="toggleWhatsAppAccess({{ $user->id }}, this)" {{ $user->businessSetting && $user->businessSetting->whatsapp_enabled ? 'checked' : '' }}>
                                    <span class="slider round"></span>
                                </label>
                            </td>
                            <td>{{ $user->parent ? $user->parent->name : ($user->parent_id ?? '-') }}</td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <form action="{{ route('admin.users.login-as', $user->id) }}" method="POST" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-ghost btn-sm" title="Login As Store" onclick="return confirm('Are you sure you want to login as {{ addslashes($user->name) }}?')">
                                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                                                <polyline points="10 17 15 12 10 7"></polyline>
                                                <line x1="15" y1="12" x2="3" y2="12"></line>
                                            </svg>
                                        </button>
                                    </form>
                                    <button class="btn btn-ghost btn-sm" onclick="openEditUserModal({{ json_encode($user) }})" title="Edit Store">
                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <button class="btn btn-ghost btn-sm" onclick="openWhatsAppModal({{ json_encode($user) }})" title="WhatsApp Config">
                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        @if($stores->isEmpty())
                        <tr><td colspan="6" style="text-align: center; padding: 15px; color: #64748b;">No store accounts found.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>



        <!-- OTHER STAFF ACCOUNTS -->
        <div class="card">
            <div class="card-header">
                <h3>Store Staff (Pharmacists, Cashiers, etc)</h3>
                <div class="header-actions">
                    <input type="text" class="input input-sm userSearch" placeholder="Search staff..."/>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Store (Parent)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="userTbody">
                        @foreach($others as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <span style="padding: 2px 8px; border-radius: 12px; font-size: 0.85em; background: #e3f2fd; color: #1565c0;">
                                    {{ ucfirst($user->type) }}
                                </span>
                            </td>
                            <td>{{ $user->parent ? $user->parent->name : ($user->parent_id ?? '-') }}</td>
                            <td>
                                <button class="btn btn-ghost btn-sm" onclick="openEditUserModal({{ json_encode($user) }})">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                        @if($others->isEmpty())
                        <tr><td colspan="5" style="text-align: center; padding: 15px; color: #64748b;">No staff accounts found.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>

<!-- Edit User Modal -->
<div class="modal-overlay hidden" id="editUserModalOverlay">
  <div class="modal" style="max-width: 500px;">
    <div class="modal-header">
      <h3 id="editUserModalTitle">Edit User</h3>
      <button class="modal-close" onclick="closeEditUserModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="editUserForm" method="POST" action="">
        @csrf
        @method('PUT')
        
        <div class="form-grid">
          <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" id="editUserName" class="input" required/>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" id="editUserEmail" class="input" required/>
          </div>
          <div class="form-group">
            <label>Role</label>
            <select name="type" id="editUserType" class="input" required>
              <option value="admin">Admin</option>
              <option value="store">Store</option>
              <option value="pharmacist">Pharmacist</option>
              <option value="cashier">Cashier</option>
            </select>
          </div>
          <div class="form-group">
            <label>Package</label>
            <select name="package_id" id="editUserPackageId" class="input">
              <option value="">None</option>
              @foreach($packages as $package)
                  <option value="{{ $package->id }}">{{ $package->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label>Parent ID</label>
            <input type="number" name="parent_id" id="editUserParentId" class="input"/>
          </div>
          <div class="form-group form-full">
            <label>New Password (leave blank to keep current)</label>
            <input type="password" name="password" minlength="8" class="input"/>
          </div>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeEditUserModal()">Cancel</button>
      <button class="btn btn-primary" onclick="document.getElementById('editUserForm').submit()">Save Changes</button>
    </div>
    </div>
  </div>
</div>

<!-- WhatsApp Config Modal -->
<div class="modal-overlay hidden" id="whatsappModalOverlay">
  <div class="modal" style="max-width: 600px;">
    <div class="modal-header">
      <h3 id="whatsappModalTitle">WhatsApp Configuration</h3>
      <button class="modal-close" onclick="closeWhatsAppModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="font-size: 13px; color: #64748b; margin-bottom: 20px;">Configure Unofficial WhatsApp API (Evolution API, Ultramsg, Baileys) for automated invoices.</p>
      
      <div style="background-color: #f1f5f9; padding: 15px; border-radius: 6px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
          <div style="display: flex; gap: 30px;">
              <div>
                  <span style="font-size: 12px; color: #64748b; text-transform: uppercase; font-weight: 600;">Messages Sent</span>
                  <div id="waMessageCount" style="font-size: 18px; font-weight: 700; color: #0f172a;">0</div>
              </div>
              <div>
                  <span style="font-size: 12px; color: #64748b; text-transform: uppercase; font-weight: 600;">Total Cost (PKR)</span>
                  <div id="waTotalCost" style="font-size: 18px; font-weight: 700; color: #0f172a;">0.00</div>
              </div>
          </div>
          <button type="button" class="btn btn-ghost btn-sm" id="btnResetWaCount" style="color: #ef4444; border: 1px solid #fee2e2; background: white;">
              Reset
          </button>
      </div>

      <form id="whatsappForm" method="POST" action="">
        @csrf
        
        <div class="form-group" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer; text-transform: uppercase; font-size: 12px; color: #64748b;">
                <div class="custom-toggle">
                    <input type="checkbox" name="whatsapp_enabled" id="editWaEnabled" value="1">
                    <span class="toggle-slider"></span>
                </div>
                Enable WhatsApp Integration
            </label>
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">WhatsApp API URL</label>
            <input type="url" name="whatsapp_api_url" id="editWaApiUrl" class="input w-full" placeholder="e.g. https://your-server.com/api/send">
            <small style="color: #64748b; font-size: 11px; display: block; margin-top: 4px;">The endpoint where the message request will be sent.</small>
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Cost Per Message (PKR)</label>
            <input type="number" step="0.01" name="whatsapp_message_cost" id="editWaMessageCost" class="input w-full" placeholder="e.g. 1.50">
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Instance ID</label>
            <input type="text" name="whatsapp_instance_id" id="editWaInstanceId" class="input w-full" placeholder="Your Instance ID">
            <small style="color: #64748b; font-size: 11px; display: block; margin-top: 4px;">Leave blank if not required by your API.</small>
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Access Token / API Key</label>
            <input type="password" name="whatsapp_access_token" id="editWaToken" class="input w-full" placeholder="Your Access Token or API Key">
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeWhatsAppModal()">Cancel</button>
      <button class="btn btn-primary" onclick="document.getElementById('whatsappForm').submit()">Save Configuration</button>
    </div>
  </div>
</div>

<script>
    function openEditUserModal(user) {
        document.getElementById('editUserForm').action = '/admin/users/' + user.id;
        document.getElementById('editUserName').value = user.name;
        document.getElementById('editUserEmail').value = user.email;
        document.getElementById('editUserType').value = user.type;
        document.getElementById('editUserPackageId').value = user.package_id || '';
        document.getElementById('editUserParentId').value = user.parent_id || '';
        
        document.getElementById('editUserModalOverlay').classList.remove('hidden');
    }

    function closeEditUserModal() {
        document.getElementById('editUserModalOverlay').classList.add('hidden');
    }

    let currentWaUserId = null;

    function openWhatsAppModal(user) {
        currentWaUserId = user.id;
        document.getElementById('whatsappForm').action = '/admin/users/' + user.id + '/whatsapp';
        
        // Parse business settings if they exist
        let settings = user.business_setting || {};
        
        document.getElementById('editWaEnabled').checked = settings.whatsapp_enabled ? true : false;
        document.getElementById('editWaApiUrl').value = settings.whatsapp_api_url || '';
        document.getElementById('editWaInstanceId').value = settings.whatsapp_instance_id || '';
        document.getElementById('editWaToken').value = settings.whatsapp_access_token || '';
        
        // Update count and cost
        let cost = parseFloat(settings.whatsapp_message_cost) || 0;
        document.getElementById('editWaMessageCost').value = cost > 0 ? cost : '';
        
        let count = parseInt(settings.whatsapp_message_count) || 0;
        document.getElementById('waMessageCount').innerText = count;
        document.getElementById('waTotalCost').innerText = (count * cost).toFixed(2);
        
        // Bind reset button
        document.getElementById('btnResetWaCount').onclick = function() {
            if (confirm('Are you sure you want to reset the message count to 0?')) {
                resetWhatsAppCount(user.id);
            }
        };

        document.getElementById('whatsappModalTitle').innerText = "WhatsApp Configuration: " + user.name;
        document.getElementById('whatsappModalOverlay').classList.remove('hidden');
    }

    function resetWhatsAppCount(userId) {
        fetch(`/admin/users/${userId}/reset-whatsapp-count`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('waMessageCount').innerText = '0';
                document.getElementById('waTotalCost').innerText = '0.00';
                if (typeof toast !== 'undefined') toast(data.message, 'success');
            } else {
                if (typeof toast !== 'undefined') toast(data.message || 'Error resetting count', 'danger');
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof toast !== 'undefined') toast('An error occurred.', 'danger');
        });
    }

    function closeWhatsAppModal() {
        document.getElementById('whatsappModalOverlay').classList.add('hidden');
    }

    document.getElementById('editWaMessageCost').addEventListener('input', function() {
        let count = parseInt(document.getElementById('waMessageCount').innerText) || 0;
        let cost = parseFloat(this.value) || 0;
        document.getElementById('waTotalCost').innerText = (count * cost).toFixed(2);
    });

    // Independent search filtering for each table
    document.querySelectorAll('.userSearch').forEach(function(searchInput) {
        searchInput.addEventListener('input', function(e) {
            let term = e.target.value.toLowerCase();
            // Find the closest card, then the tbody inside it
            let tbody = e.target.closest('.card').querySelector('.userTbody');
            if (tbody) {
                let rows = tbody.querySelectorAll('tr');
                rows.forEach(row => {
                    let text = row.innerText.toLowerCase();
                    row.style.display = text.includes(term) ? '' : 'none';
                });
            }
        });
    });

    function toggleSubscription(userId, checkbox) {
        fetch(`/admin/users/${userId}/toggle-subscription`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (typeof toast !== 'undefined') toast(data.message, 'success');
            } else {
                if (typeof toast !== 'undefined') toast(data.message || 'Error updating subscription', 'danger');
                checkbox.checked = !checkbox.checked; // Revert
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof toast !== 'undefined') toast('An error occurred.', 'danger');
            checkbox.checked = !checkbox.checked; // Revert
        });
    }

    function toggleSyncAccess(userId, checkbox) {
        fetch(`/admin/users/${userId}/toggle-sync`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let toastType = data.status ? 'success' : 'danger';
                if (typeof toast !== 'undefined') toast(data.message, toastType);
            } else {
                if (typeof toast !== 'undefined') toast(data.message || 'Error updating sync access', 'danger');
                checkbox.checked = !checkbox.checked; // Revert
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof toast !== 'undefined') toast('An error occurred.', 'danger');
            checkbox.checked = !checkbox.checked; // Revert
        });
    }
    function toggleWhatsAppAccess(userId, checkbox) {
        fetch(`/admin/users/${userId}/toggle-whatsapp`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let toastType = data.status ? 'success' : 'danger';
                if (typeof toast !== 'undefined') toast(data.message, toastType);
                
                // Update the user's business setting object in DOM so modal shows correct state
                // This is optional but good for consistency
            } else {
                if (typeof toast !== 'undefined') toast(data.message || 'Error updating WhatsApp access', 'danger');
                checkbox.checked = !checkbox.checked; // Revert
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof toast !== 'undefined') toast('An error occurred.', 'danger');
            checkbox.checked = !checkbox.checked; // Revert
        });
    }
</script>

<style>
/* Simple Toggle Switch CSS */
.switch {
  position: relative;
  display: inline-block;
  width: 40px;
  height: 22px;
}
.switch input { 
  opacity: 0;
  width: 0;
  height: 0;
}
.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ccc;
  transition: .4s;
}
.slider:before {
  position: absolute;
  content: "";
  height: 16px;
  width: 16px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: .4s;
}
input:checked + .slider {
  background-color: #4f46e5;
}
input:checked + .slider:before {
  transform: translateX(18px);
}
.slider.round {
  border-radius: 22px;
}
.slider.round:before {
  border-radius: 50%;
}
</style>
@endsection
