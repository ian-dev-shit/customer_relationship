
    document.addEventListener("DOMContentLoaded", () => {
        loadDashboardData();
    });

    async function loadDashboardData() {
        try {
            const response = await fetch(`${window.APP_CONFIG.API_BASE_URL}/api/v1/super_admin/dashboard/stats`);
            const data = await response.json();

            if (!response.ok) throw new Error(data.detail || "Failed to load dashboard data.");

            // 1. Update Stat Cards
            document.getElementById("statRestrictedCount").innerText = data.restricted_count;
            document.getElementById("statLoginCount").innerText = data.today_logins;
            document.getElementById("statAuditCount").innerText = data.audit_count;

            // 2. Render Recent Restricted Accounts Table
            const restrictedBody = document.getElementById("dashRestrictedBody");
            if (data.recent_restricted.length === 0) {
                restrictedBody.innerHTML = `<tr><td colspan="3" class="fs-td py-6 text-center text-[var(--color-text-muted)]">No restricted accounts found.</td></tr>`;
            } else {
                restrictedBody.innerHTML = data.recent_restricted.map(user => `
                    <tr>
                        <td class="fs-td font-semibold text-[var(--color-text)]">${escapeHtml(user.email)}</td>
                        <td class="fs-td text-center font-semibold text-[var(--status-critical-fg)]">${user.failed_attempts} / 5</td>
                        <td class="fs-td text-center">
                            <a href="restriction.php" class="font-semibold text-[var(--color-accent-500)] hover:underline">Manage</a>
                        </td>
                    </tr>
                `).join('');
            }

            // 3. Render Recent Audit Activity List
            const auditList = document.getElementById("dashAuditList");
            if (data.recent_audits.length === 0) {
                auditList.innerHTML = `<p class="py-4 text-center text-xs text-[var(--color-text-muted)]">No recent activity logs.</p>`;
            } else {
                auditList.innerHTML = data.recent_audits.map(log => `
                    <div class="flex items-start gap-3 border-b border-[var(--color-border)] pb-2.5 text-xs last:border-0">
                        <div class="mt-1.5 h-2 w-2 flex-shrink-0 rounded-full bg-[var(--color-accent-500)]"></div>
                        <div class="flex-1 min-w-0">
                            <p class="truncate font-semibold text-[var(--color-text)]">${escapeHtml(log.user_email)}</p>
                            <p class="truncate text-[11px] text-[var(--color-text-secondary)]">${escapeHtml(log.action)} - <span class="text-[var(--color-text-muted)]">${escapeHtml(log.module)}</span></p>
                        </div>
                    </div>
                `).join('');
            }

        } catch (err) {
            console.error("Dashboard Error:", err);
        }
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));
    }