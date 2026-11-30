/**
 * Super Admin — Customer Ticket modal logic
 * Nagpo-post papuntang POST /api/super-admin/customer-accounts/create
 * Payload: { ticket_id, password }  (tumutugma sa CreateCustomerAccountSchema)
 */

function openCreateModal(data) {
  const setVal = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.value = value || '';
  };

  setVal('modal_ticket_id', data.ticket_id);
  setVal('modal_email', data.email);
  setVal('modal_company_name', data.company_name);

  generatePassword(); // Auto fill initial password

  const modal = document.getElementById('accountModal');
  if (modal) modal.classList.remove('hidden');
}

function closeCreateModal() {
  const modal = document.getElementById('accountModal');
  if (modal) modal.classList.add('hidden');
}

function generatePassword() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%';
  let password = '';
  for (let i = 0; i < 10; i++) {
    password += chars.charAt(Math.floor(Math.random() * chars.length));
  }

  const field = document.getElementById('modal_password');
  if (field) field.value = password;
}

async function submitCreateAccount(e) {
  e.preventDefault();

  const submitBtn = document.getElementById('submitBtn');
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Creating...`;
  }

  const payload = {
    ticket_id: document.getElementById('modal_ticket_id').value,
    password: document.getElementById('modal_password').value
  };

  try {
    const response = await fetch(`${window.APP_CONFIG.API_BASE_URL}/api/super-admin/customer-accounts/create`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${window.APP_CONFIG.ACCESS_TOKEN}`
      },
      body: JSON.stringify(payload)
    });

    const result = await response.json();

    if (response.ok) {
      alert('Account successfully created! Notification email queued.');
      window.location.reload(); // Refresh table & sidebar count
    } else {
      const detail = result.detail;
      const message = Array.isArray(detail)
        ? (detail[0] && detail[0].msg) || 'Failed to create account'
        : (detail || 'Failed to create account');
      alert('Error: ' + message);
    }
  } catch (err) {
    alert('Server connection failed: ' + err.message);
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = `<span>Create Account</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>`;
    }
  }
}
