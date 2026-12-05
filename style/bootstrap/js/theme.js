/*
 * web2Project Bootstrap theme: sidebar toggle and header tooltips.
 *
 * On wide screens the toggle collapses the sidebar to its icons and the
 * choice is remembered in localStorage; on narrow screens the sidebar is
 * hidden and the toggle slides it in over the page.
 */
(function () {
    'use strict';

    var body = document.body;
    var wide = window.matchMedia('(min-width: 1200px)');
    var toggleButton = document.querySelector('button[data-w2p-sidebar-toggle]');

    // aria-expanded follows what the toggle shows: the full sidebar on wide
    // screens (collapsed to icons or not), the slide-in sidebar on narrow ones.
    function syncExpanded() {
        if (!toggleButton) {
            return;
        }
        var expanded = wide.matches
            ? !body.classList.contains('w2p-sidebar-collapsed')
            : body.classList.contains('w2p-sidebar-open');
        toggleButton.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }

    function remember(collapsed) {
        try {
            localStorage.setItem('w2p.sidebar', collapsed ? 'collapsed' : 'open');
        } catch (e) {
            // storage can be unavailable (private windows, blocked site data)
        }
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-w2p-sidebar-toggle]');
        if (!toggle) {
            return;
        }
        event.preventDefault();
        if (wide.matches && !toggle.classList.contains('w2p-sidebar-backdrop')) {
            remember(body.classList.toggle('w2p-sidebar-collapsed'));
        } else {
            body.classList.toggle('w2p-sidebar-open');
        }
        syncExpanded();
    });

    document.addEventListener('keydown', function (event) {
        if ('Escape' === event.key && body.classList.contains('w2p-sidebar-open')) {
            body.classList.remove('w2p-sidebar-open');
            syncExpanded();
        }
    });

    wide.addEventListener('change', function () {
        body.classList.remove('w2p-sidebar-open');
        syncExpanded();
    });
    syncExpanded();

    // Selects marked data-w2p-autosubmit apply as soon as they change, but
    // only for a pointer choice. With the keyboard, the arrow keys change the
    // value of a closed select (Windows, Linux), so submitting on change
    // reloaded the page at the first key press (WCAG 3.2.2). A keyboard
    // change is applied with Enter, or when focus leaves the select.
    function autosubmitSelect(target) {
        return target && target.matches && target.matches('select[data-w2p-autosubmit]') ? target : null;
    }

    function submitFilter(select) {
        select.w2pPending = false;
        if (select.form) {
            select.form.submit();
        }
    }

    document.addEventListener('pointerdown', function (event) {
        var select = event.target.closest && event.target.closest('select[data-w2p-autosubmit]');
        if (select) {
            select.w2pKeyboard = false;
        }
    }, true);

    document.addEventListener('keydown', function (event) {
        var select = autosubmitSelect(event.target);
        if (!select) {
            return;
        }
        if ('Enter' === event.key && select.w2pPending) {
            event.preventDefault();
            submitFilter(select);
        } else if ('Tab' !== event.key && 'Shift' !== event.key) {
            select.w2pKeyboard = true;
        }
    }, true);

    document.addEventListener('change', function (event) {
        var select = autosubmitSelect(event.target);
        if (!select) {
            return;
        }
        if (select.w2pKeyboard) {
            select.w2pPending = true;
        } else {
            submitFilter(select);
        }
    });

    document.addEventListener('focusout', function (event) {
        var select = autosubmitSelect(event.target);
        if (select && select.w2pPending) {
            submitFilter(select);
        }
    });

    if (window.bootstrap && window.bootstrap.Tooltip) {
        document.querySelectorAll('.w2p-header [data-bs-toggle="tooltip"]').forEach(function (element) {
            new window.bootstrap.Tooltip(element);
        });
    }
})();
