/**
 * FMS global command palette.
 *
 * Replaces the old collapsed "Search..." input with a real lookup surface:
 *   - Cmd/Ctrl+K opens it from anywhere.
 *   - Enter runs a scoped search (leads for agents, accounts for admins).
 *   - Quick links jump to the role's main workspaces.
 *
 * Markup is injected once, so pages only need the trigger button rendered by
 * src/components/top_header.php with data-search-url / data-quick-links.
 */
(function () {
    'use strict';

    var trigger = null;
    var overlay = null;
    var input = null;
    var list = null;
    var items = [];
    var activeIndex = 0;
    var searchUrl = 'my_leads.php?search=';
    var quickLinks = [];
    var scopeLabel = 'clients, quotes and shipments';

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function build() {
        overlay = document.createElement('div');
        overlay.id = 'fsCommandPalette';
        overlay.className = 'fixed inset-0 z-[100] hidden';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Global search');
        overlay.innerHTML =
            '<div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" data-fs-palette-close></div>' +
            '<div class="relative mx-auto mt-[10vh] w-[min(92vw,44rem)] overflow-hidden rounded-[var(--radius-lg)] ' +
                'border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-modal)]">' +
                '<div class="flex items-center gap-3 border-b border-[var(--color-border)] px-4">' +
                    '<i class="fa-solid fa-magnifying-glass text-sm text-[var(--color-text-muted)]" aria-hidden="true"></i>' +
                    '<input id="fsPaletteInput" type="text" autocomplete="off" spellcheck="false" ' +
                        'class="h-14 flex-1 bg-transparent text-sm text-[var(--color-text)] outline-none ' +
                        'placeholder:text-[var(--color-text-muted)]" ' +
                        'placeholder="Search ' + scopeLabel + '..." aria-label="Search" />' +
                    '<kbd class="rounded border border-[var(--color-border)] bg-[var(--color-surface-sunken)] px-1.5 py-0.5 font-mono text-[10px] text-[var(--color-text-muted)]">ESC</kbd>' +
                '</div>' +
                '<div id="fsPaletteList" class="max-h-[min(60vh,28rem)] overflow-y-auto p-2" role="listbox" aria-label="Results"></div>' +
                '<div class="flex items-center justify-between border-t border-[var(--color-border)] px-4 py-2 text-[11px] text-[var(--color-text-muted)]">' +
                    '<span>↑ ↓ to navigate · ↵ to open</span>' +
                    '<span>FMS lookup</span>' +
                '</div>' +
            '</div>';

        document.body.appendChild(overlay);

        input = overlay.querySelector('#fsPaletteInput');
        list = overlay.querySelector('#fsPaletteList');

        overlay.addEventListener('mousedown', function (event) {
            if (event.target.hasAttribute('data-fs-palette-close')) close();
        });
        input.addEventListener('input', render);
        input.addEventListener('keydown', onKeyDown);
        list.addEventListener('mousemove', function (event) {
            var row = event.target.closest('[data-fs-index]');
            if (!row) return;
            activeIndex = Number(row.getAttribute('data-fs-index'));
            paintActive();
        });
    }

    function render() {
        var q = input.value.trim();
        var rows = [];

        if (q !== '') {
            rows.push({
                href: searchUrl + encodeURIComponent(q),
                icon: 'fa-magnifying-glass',
                title: 'Search for “' + q + '”',
                subtitle: 'Look up ' + scopeLabel
            });
        }

        quickLinks.forEach(function (link) {
            if (q === '' || link.label.toLowerCase().indexOf(q.toLowerCase()) !== -1) {
                rows.push({
                    href: link.href,
                    icon: link.icon || 'fa-arrow-right',
                    title: link.label,
                    subtitle: link.hint || 'Go to workspace'
                });
            }
        });

        items = rows;
        activeIndex = 0;

        if (!items.length) {
            list.innerHTML = '<div class="px-3 py-6 text-center text-xs text-[var(--color-text-muted)]">No matches. Press Enter to search anyway.</div>';
        } else {
            list.innerHTML = items.map(function (item, index) {
                return '<a href="' + escapeHtml(item.href) + '" data-fs-index="' + index + '" ' +
                    'class="flex items-center gap-3 rounded-[var(--radius-md)] px-3 py-2.5 no-underline ' +
                    'text-[var(--color-text)] hover:bg-[var(--color-surface-sunken)]" role="option">' +
                    '<span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-[var(--radius-sm)] ' +
                        'bg-[var(--color-surface-sunken)] text-[var(--color-text-secondary)]">' +
                        '<i class="fa-solid ' + escapeHtml(item.icon) + ' text-xs" aria-hidden="true"></i></span>' +
                    '<span class="min-w-0">' +
                        '<span class="block truncate text-sm font-semibold">' + escapeHtml(item.title) + '</span>' +
                        '<span class="block truncate text-xs text-[var(--color-text-muted)]">' + escapeHtml(item.subtitle) + '</span>' +
                    '</span></a>';
            }).join('');
        }
        paintActive();
    }

    function paintActive() {
        var rows = list.querySelectorAll('[data-fs-index]');
        rows.forEach(function (row, index) {
            row.classList.toggle('bg-[var(--color-surface-sunken)]', index === activeIndex);
        });
    }

    function onKeyDown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (items.length) {
                activeIndex = (activeIndex + 1) % items.length;
                paintActive();
            }
            return;
        }
        if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (items.length) {
                activeIndex = (activeIndex - 1 + items.length) % items.length;
                paintActive();
            }
            return;
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            var selected = items[activeIndex];
            if (selected) {
                window.location.href = selected.href;
            } else if (input.value.trim() !== '') {
                window.location.href = searchUrl + encodeURIComponent(input.value.trim());
            }
        }
    }

    function open() {
        if (!overlay) build();
        overlay.classList.remove('hidden');
        document.documentElement.style.overflow = 'hidden';
        input.value = '';
        render();
        window.setTimeout(function () { input.focus(); }, 0);
    }

    function close() {
        if (!overlay) return;
        overlay.classList.add('hidden');
        document.documentElement.style.overflow = '';
        if (trigger) trigger.focus();
    }

    function init() {
        trigger = document.querySelector('[data-fs-search-trigger]');
        if (!trigger) return;

        searchUrl = trigger.getAttribute('data-search-url') || searchUrl;
        scopeLabel = trigger.getAttribute('data-search-scope') || scopeLabel;

        try {
            quickLinks = JSON.parse(trigger.getAttribute('data-quick-links') || '[]');
        } catch (e) {
            quickLinks = [];
        }

        trigger.addEventListener('click', open);

        document.addEventListener('keydown', function (event) {
            if ((event.metaKey || event.ctrlKey) && String(event.key).toLowerCase() === 'k') {
                event.preventDefault();
                if (overlay && !overlay.classList.contains('hidden')) close();
                else open();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.FMSCommandPalette = { open: open, close: close };
})();