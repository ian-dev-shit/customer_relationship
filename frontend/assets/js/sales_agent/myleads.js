// const FASTAPI_BASE_URL = "http://127.0.0.1:8000";

// Lead na kasalukuyang nakabukas sa drawer (para sa shipment handoff)
let currentLeadData = null;

document.addEventListener('DOMContentLoaded', () => {
  const statusSelect = document.getElementById('modalStatusSelect');
  if (statusSelect) {
    statusSelect.addEventListener('change', function () {
      togglePickupFields(this.value);
      syncStepper();
    });
  }

  // Live update sa Value Chip 
  const priceInput = document.getElementById('modalPriceInput');
  if (priceInput) {
    priceInput.addEventListener('input', function () {
      const val = parseFloat(this.value) || 0;
      updateValueChip(val);
    });
  }

  // Toggle SLA Reason field base sa Contract Type, at buksan ang SLA modal.
  const contractTypeSelect = document.getElementById('modalContractTypeSelect');
  if (contractTypeSelect) {
    contractTypeSelect.addEventListener('change', function () {
      toggleSlaReason(this.value);

      if (this.value === 'sla' && typeof window.openSlaModal === 'function') {
        window.openSlaModal(currentLeadData);
      }
    });
  }
});

const STAGE_ORDER = ['new_inquiry', 'qualifying', 'quote_sent', 'negotiation', 'closed_won', 'closed_lost'];

function normalizeStatus(st) {
  if (!st) return 'new_inquiry';
  let clean = String(st).toLowerCase().trim().replace(/[\s-]+/g, '_');
  if (clean === 'quote') clean = 'quote_sent';
  if (clean === 'qualify') clean = 'qualifying';
  if (clean === 'negotiate') clean = 'negotiation';
  if (clean === 'won') clean = 'closed_won';
  if (clean === 'lost') clean = 'closed_lost';
  return clean;
}

function stageOrder(stage) {
  const clean = normalizeStatus(stage);
  const idx = STAGE_ORDER.indexOf(clean);
  return idx !== -1 ? idx : 0;
}

function updateValueChip(amount) {
  const chip = document.getElementById('modalValueChip');
  if (chip) {
    const val = parseFloat(amount) || 0;
    chip.innerText = '₱' + val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
}

// ---- Drawer header badges -------------------------------------------------
const STATUS_META = {
  new_inquiry: { label: 'New inquiry', tone: 'fs-badge--info' },
  qualifying:  { label: 'Qualifying',  tone: 'fs-badge--neutral' },
  quote_sent:  { label: 'Quote sent',  tone: 'fs-badge--info' },
  negotiation: { label: 'Negotiation', tone: 'fs-badge--neutral' },
  closed_won:  { label: 'Closed won',  tone: 'fs-badge--success' },
  closed_lost: { label: 'Closed lost', tone: 'fs-badge--neutral' }
};

function syncStatusBadge(status) {
  const badge = document.getElementById('modalStatusBadge');
  if (!badge) return;
  const meta = STATUS_META[normalizeStatus(status)] || { label: 'Unknown', tone: 'fs-badge--neutral' };
  badge.className = 'fs-badge ' + meta.tone;
  badge.innerText = meta.label;
}

function syncSlaBadge(createdAt) {
  const badge = document.getElementById('modalSlaBadge');
  if (!badge) return;

  if (!createdAt) {
    badge.className = 'fs-badge fs-badge--neutral';
    badge.innerText = 'No date';
    return;
  }

  const days = Math.floor((Date.now() - new Date(createdAt).getTime()) / 86400000);
  if (!Number.isFinite(days) || days < 0) {
    badge.className = 'fs-badge fs-badge--neutral';
    badge.innerText = 'No date';
  } else if (days <= 1) {
    badge.className = 'fs-badge fs-badge--success';
    badge.innerText = 'Fresh';
  } else if (days <= 3) {
    badge.className = 'fs-badge fs-badge--warning';
    badge.innerText = days + 'd';
  } else {
    badge.className = 'fs-badge fs-badge--critical';
    badge.innerText = days + 'd overdue';
  }
}

function syncStepper() {
  const select = document.getElementById('modalStatusSelect');
  if (!select) return;

  const current = normalizeStatus(select.value);
  const activeIdx = stageOrder(current);
  const steps = document.querySelectorAll('#viewModal .lm-step');

  steps.forEach(el => {
    const stageAttr = normalizeStatus(el.getAttribute('data-stage'));
    const idx = stageOrder(stageAttr);

    el.classList.remove('is-active', 'is-done');
    if (idx === activeIdx) {
      el.classList.add('is-active');
    } else if (idx < activeIdx) {
      el.classList.add('is-done');
    }
  });

  syncStatusBadge(current);
}

function togglePickupFields(status) {
  const pickupSection = document.getElementById('pickupFieldsSection');
  if (!pickupSection) return;

  if (normalizeStatus(status) === 'closed_won') {
    pickupSection.classList.remove('hidden');
  } else {
    pickupSection.classList.add('hidden');
  }
}

function toggleSlaReason(contractType) {
  const reasonField = document.getElementById('slaReasonField');
  if (!reasonField) return;

  const isSla = String(contractType || '').toLowerCase().trim() === 'sla';
  reasonField.classList.toggle('hidden', !isSla);
}

function generateInitials(name) {
  if (!name || name === 'N/A') return '--';
  const cleanName = name.trim();
  const words = cleanName.split(/\s+/);
  if (words.length >= 2) {
    return (words[0][0] + words[1][0]).toUpperCase();
  }
  return cleanName.substring(0, 2).toUpperCase();
}

function restrictStatusDropdown(currentStatus) {
  const select = document.getElementById('modalStatusSelect');
  if (!select) return;

  const currentIdx = stageOrder(currentStatus);

  Array.from(select.options).forEach(option => {
    const optionIdx = stageOrder(option.value);

    // Idi-disable ang mga nakalipas na status 
    if (optionIdx < currentIdx && normalizeStatus(option.value) !== 'closed_lost') {
      option.disabled = true;
      if (!option.innerText.includes('(Locked)')) {
        option.innerText = option.innerText + ' (Locked)';
      }
    } else {
      option.disabled = false;
      option.innerText = option.innerText.replace(' (Locked)', '');
    }
  });
}

// Value formatter: empty/placeholder -> "None"
function displayValue(value) {
  const s = (value === null || value === undefined) ? '' : String(value).trim();
  return ['', 'string', 'null', 'undefined', 'n/a', 'none'].includes(s.toLowerCase()) ? 'None' : s;
}

function openViewModal(lead) {
  console.log("OPENING MODAL WITH DATA:", lead);

  currentLeadData = lead;

  // 1. Lead ID at Header Info
  document.getElementById('modalLeadId').value = lead.id || lead.lead_id || '';
  const company = lead.company_name || lead.company || 'N/A';
  document.getElementById('modalCompany').innerText = company;
  document.getElementById('modalCode').innerText = lead.inquiry_code || lead.code || ('INQ-' + String(lead.id || '').substring(0, 8));

  // 2. Compute Dynamic Avatar Initials 
  const avatarElem = document.getElementById('modalAvatar');
  if (avatarElem) {
    avatarElem.innerText = generateInitials(company);
  }

  // 3. Contact Info
  const contact = displayValue(lead.contact_person || lead.contact);
  const email = displayValue(lead.email);
  const phone = displayValue(lead.phone_number || lead.phone);

  document.getElementById('modalContact').innerText = contact;
  document.getElementById('modalEmail').innerText = email;
  document.getElementById('modalPhone').innerText = phone;
  document.getElementById('modalPlatform').innerText = (lead.platform_used === 'Google Forms') ? 'Gmail' : displayValue(lead.platform_used);
  document.getElementById('modalService').innerText = displayValue(lead.service_type || lead.service);
  document.getElementById('modalRoute').innerText = displayValue(lead.origin) + ' ➔ ' + displayValue(lead.destination);
  document.getElementById('modalHandling').innerText = displayValue(lead.handling);
  document.getElementById('modalServices').innerText = displayValue(lead.service);

  // Contract details (editable sa form sa ibaba)
  const contractType = String(lead.contract_type || 'standard_tc').toLowerCase().trim();
  const contractTypeSelect = document.getElementById('modalContractTypeSelect');
  if (contractTypeSelect) {
    contractTypeSelect.value = contractType === 'sla' ? 'sla' : 'standard_tc';
  }

  const slaReasonInput = document.getElementById('modalSlaReasonInput');
  if (slaReasonInput) {
    slaReasonInput.value = lead.sla_reason || '';
  }

  toggleSlaReason(contractType);

  // 4. Action Button (Email only; walang Call Client)
  const emailBtn = document.getElementById('drawerEmailBtn');
  if (emailBtn) {
    const hasEmail = email !== 'None';
    emailBtn.href = hasEmail ? `mailto:${lead.email}` : '#';
    emailBtn.classList.toggle('opacity-50', !hasEmail);
    emailBtn.classList.toggle('pointer-events-none', !hasEmail);
  }

  // 5. Cargo Details
  const cargoElem = document.getElementById('modalCargo');
  if (cargoElem) {
    cargoElem.value = lead.cargo_details || lead.initial_inquiry_text || '';
  }

  // 6. Price Auto-Fill 
  const rawPrice = parseFloat(lead.estimated_amount ?? lead.estimated_price ?? lead.agreed_price ?? 0);
  const priceInput = document.getElementById('modalPriceInput');
  if (priceInput) {
    priceInput.value = rawPrice > 0 ? rawPrice : '';
  }
  updateValueChip(rawPrice);

  // 7. Status & Stepper Alignment
  const currentStatus = normalizeStatus(lead.status);
  const statusSelect = document.getElementById('modalStatusSelect');
  if (statusSelect) {
    statusSelect.value = currentStatus;
  }

  restrictStatusDropdown(currentStatus);
  togglePickupFields(currentStatus);
  syncStepper();
  syncSlaBadge(lead.created_at);

  // 8. Display Modal
  const modal = document.getElementById('viewModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeViewModal() {
  const modal = document.getElementById('viewModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

async function handleStatusUpdate(e) {
  e.preventDefault();
  const leadId = document.getElementById('modalLeadId').value;
  const newStatus = document.getElementById('modalStatusSelect').value;
  const priceVal = document.getElementById('modalPriceInput').value;

  const cargoDetails = document.getElementById('modalCargo')?.value.trim();
  const pickupAddress = document.getElementById('modalPickupAddress')?.value.trim();
  const pickupDateTime = document.getElementById('modalPickupDateTime')?.value;
  const contractType = document.getElementById('modalContractTypeSelect')?.value || 'standard_tc';
  const slaReason = (document.getElementById('modalSlaReasonInput')?.value || '').trim();

  if (newStatus === 'closed_won') {
    if (!pickupAddress || !pickupDateTime) {
      if (typeof SwiftAlert !== 'undefined') {
        SwiftAlert.fire({
          icon: 'warning',
          title: 'Missing Pickup Details',
          text: 'Please provide both Pickup Address and Pickup Date & Time before closing as WON.'
        });
      } else {
        alert('Please provide both Pickup Address and Pickup Date & Time before closing as WON.');
      }
      return;
    }
  }

  const payload = {
    status: newStatus,
    estimated_amount: priceVal ? parseFloat(priceVal) : 0,
    estimated_price: priceVal ? parseFloat(priceVal) : 0,
    cargo_details: cargoDetails || null,
    pickup_address: pickupAddress || null,
    pickup_datetime: pickupDateTime ? new Date(pickupDateTime).toISOString() : null,
    contract_type: contractType,
    // '' (hindi null) para ma-clear talaga ang lumang reason; nilalagpasan kasi ng backend ang None.
    sla_reason: contractType === 'sla' ? slaReason : ''
  };

  try {
    const response = await fetch(`${window.APP_CONFIG.API_BASE_URL}/api/sales/leads/${encodeURIComponent(leadId)}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': 'Bearer ' + (window.APP_CONFIG.ACCESS_TOKEN || '')
      },
      body: JSON.stringify(payload)
    });

    if (response.ok) {
      closeViewModal();

      // Kapag naging closed_won, i-redirect sa shipment modal. Ang
      // ?shipment_for=<id> ang nagpapa-fetch ng fresh inquiry record sa
      // shipment_controller.php (kasama ang existing consignment note).
      if (newStatus === 'closed_won') {
        window.location.href = `my_leads.php?shipment_for=${encodeURIComponent(leadId)}`;
      } else {
        location.reload();
      }
    } else {
      const errData = await response.json();
      alert(`Update Failed: ${errData.detail || 'Could not update lead record.'}`);
    }
  } catch (err) {
    console.error(err);
    alert('Cannot connect to FastAPI server. Make sure Uvicorn is running!');
  }
}