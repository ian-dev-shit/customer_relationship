 

    document.addEventListener("DOMContentLoaded", () => {
        fetchAuditLogs();
    });

    async function fetchAuditLogs() {
        const tableBody = document.getElementById("auditTableBody");
        const roleFilter = document.getElementById("roleFilter").value;

        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="fs-td py-10 text-center text-[var(--color-text-muted)]">
                    <i class="fa-solid fa-circle-notch fa-spin text-xl mb-2"></i>
                    <p>Loading audit logs...</p>
                </td>
            </tr>`;

        try {
            let url = `${window.APP_CONFIG.API_BASE_URL}/api/v1/super_admin/audit/logs`;
            if (roleFilter) url += `?role_filter=${roleFilter}`;

            const response = await fetch(url);
            const logs = await response.json();

            if (!response.ok) throw new Error(logs.detail || "Failed to fetch audit logs.");

            if (logs.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="6" class="fs-td py-10 text-center text-[var(--color-text-muted)]">
                            No logs found for the selected criteria.
                        </td>
                    </tr>`;
                return;
            }

            tableBody.innerHTML = logs.map(log => {
                const badgeColor = {
                    'super_admin': 'fs-badge--neutral',
                    'admin': 'fs-badge--info',
                    'sales_agent': 'fs-badge--neutral',
                    'customer': 'fs-badge--neutral'
                }[log.user_role] || 'bg-slate-50 text-slate-700 border-slate-200';

                return `
                    <tr>
                        <td class="fs-td font-mono text-[11px]">${formatDate(log.created_at)}</td>
                        <td class="fs-td font-semibold text-[var(--color-text)]">${escapeHtml(log.user_email)}</td>
                        <td class="fs-td">
                            <span class="fs-badge capitalize ${badgeColor}">
                                ${log.user_role}
                            </span>
                        </td>
                        <td class="fs-td font-semibold text-[var(--color-text)]">${escapeHtml(log.action)}</td>
                        <td class="fs-td">${escapeHtml(log.module)}</td>
                        <td class="fs-td max-w-xs truncate">${escapeHtml(log.details || '-')}</td>
                    </tr>
                `;
            }).join('');

        } catch (err) {
            tableBody.innerHTML = `<tr><td colspan="6" class="fs-td py-8 text-center text-[var(--status-critical-fg)]">${err.message}</td></tr>`;
        }
    }

    function formatDate(isoString) {
        if (!isoString) return '-';
        return new Date(isoString).toLocaleString('en-US', {
            month: 'short', day: 'numeric', year: 'numeric',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
        });
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));
    }
