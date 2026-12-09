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

    // A label marked required (FormHelper::setRequired()) passes it on to
    // its control, for the controls the helper didn't write itself.
    document.querySelectorAll('label[for] .w2p-required').forEach(function (marker) {
        var field = document.getElementById(marker.parentNode.htmlFor);
        if (field && !field.hasAttribute('aria-required')) {
            field.setAttribute('aria-required', 'true');
        }
    });

    if (window.bootstrap && window.bootstrap.Tooltip) {
        document.querySelectorAll('.w2p-header [data-bs-toggle="tooltip"]').forEach(function (element) {
            new window.bootstrap.Tooltip(element);
        });
    }

    // Tooltips of span[title] (w2PtoolTip()) as Bootstrap tooltips that
    // work for everyone (WCAG 1.4.13, 2.1.1):
    // - they open on hover and when the keyboard focus moves into the span;
    // - they stay open while the pointer is over the tooltip itself;
    // - Escape closes them;
    // - the text is also the accessible description of the span's first
    //   link, button or field, so screen readers announce it.
    // The text is set as text, never as markup. Pages that add rows later
    // call w2pTooltips() (or the old name, w2pTipTip()) for the new spans.
    var openTips = new Set();
    var tipCount = 0;

    function initTooltip(span) {
        var text = span.getAttribute('title');
        span.removeAttribute('title');
        if (!text || span.w2pTooltip) {
            return;
        }

        var description = document.createElement('span');
        description.id = 'w2p-tip-' + (++tipCount);
        description.hidden = true;
        description.textContent = text;
        span.appendChild(description);
        // The control the tooltip describes: the link or button around the
        // span (the usual case), else one inside it. A span with neither,
        // such as a calendar item's details, becomes focusable itself, or
        // keyboard users couldn't reach its text at all.
        var target = span.closest('a[href], button') ||
            span.querySelector('a[href], button, input, select, textarea, [tabindex]');
        if (!target) {
            target = span;
            span.tabIndex = 0;
        }
        var describedBy = target.getAttribute('aria-describedby');
        target.setAttribute('aria-describedby', (describedBy ? describedBy + ' ' : '') + description.id);

        var tooltip = new window.bootstrap.Tooltip(span, {
            title: text,
            trigger: 'manual',
            customClass: 'w2p-tip',
            placement: 'top'
        });
        span.w2pTooltip = tooltip;

        var timer = null;
        function tipElement() {
            return tooltip.tip || null;
        }
        function showAfter(delay) {
            clearTimeout(timer);
            timer = setTimeout(function () {
                tooltip.show();
            }, delay);
        }
        function hideSoon() {
            clearTimeout(timer);
            timer = setTimeout(function () {
                var tip = tipElement();
                if (span.matches(':hover') || (tip && tip.matches(':hover')) || target.contains(document.activeElement)) {
                    return;
                }
                tooltip.hide();
            }, 150);
        }

        span.addEventListener('mouseenter', function () {
            showAfter(200);
        });
        span.addEventListener('mouseleave', hideSoon);
        target.addEventListener('focusin', function () {
            showAfter(0);
        });
        target.addEventListener('focusout', hideSoon);
        span.addEventListener('shown.bs.tooltip', function () {
            openTips.add(tooltip);
            var tip = tipElement();
            if (tip && !tip.w2pBound) {
                tip.w2pBound = true;
                tip.addEventListener('mouseenter', function () {
                    clearTimeout(timer);
                });
                tip.addEventListener('mouseleave', hideSoon);
            }
        });
        span.addEventListener('hidden.bs.tooltip', function () {
            openTips.delete(tooltip);
        });
    }

    // Collapsed sidebar: the links show only their icons, so each shows its
    // module name in a tooltip on hover and on keyboard focus (#597). The
    // name is already the link's text, so the tooltip isn't added to its
    // description as well.
    function sidebarCollapsed() {
        return wide.matches && body.classList.contains('w2p-sidebar-collapsed');
    }

    function initSidebarTip(link) {
        var label = link.querySelector('.nav-text');
        if (!label || link.w2pTooltip) {
            return;
        }
        link.removeAttribute('title');
        var tooltip = new window.bootstrap.Tooltip(link, {
            title: label.textContent,
            trigger: 'manual',
            placement: 'right',
            customClass: 'w2p-tip'
        });
        link.w2pTooltip = tooltip;

        var timer = null;
        function hideSoon() {
            clearTimeout(timer);
            timer = setTimeout(function () {
                var tip = tooltip.tip || null;
                if (link.matches(':hover') || (tip && tip.matches(':hover')) || link === document.activeElement) {
                    return;
                }
                tooltip.hide();
            }, 150);
        }
        function showNow() {
            clearTimeout(timer);
            if (sidebarCollapsed()) {
                tooltip.show();
            }
        }

        link.addEventListener('mouseenter', showNow);
        link.addEventListener('focus', showNow);
        link.addEventListener('mouseleave', hideSoon);
        link.addEventListener('blur', hideSoon);
        link.addEventListener('shown.bs.tooltip', function () {
            link.removeAttribute('aria-describedby');
            openTips.add(tooltip);
            var tip = tooltip.tip;
            if (tip && !tip.w2pBound) {
                tip.w2pBound = true;
                tip.addEventListener('mouseenter', function () {
                    clearTimeout(timer);
                });
                tip.addEventListener('mouseleave', hideSoon);
            }
        });
        link.addEventListener('hidden.bs.tooltip', function () {
            openTips.delete(tooltip);
        });
    }

    if (window.bootstrap && window.bootstrap.Tooltip) {
        document.querySelectorAll('.w2p-sidebar-nav .nav-link').forEach(initSidebarTip);
        // Expanding the sidebar, or narrowing the window, closes them.
        function hideSidebarTips() {
            if (!sidebarCollapsed()) {
                document.querySelectorAll('.w2p-sidebar-nav .nav-link').forEach(function (link) {
                    if (link.w2pTooltip) {
                        link.w2pTooltip.hide();
                    }
                });
            }
        }
        document.addEventListener('click', function (event) {
            if (event.target.closest('[data-w2p-sidebar-toggle]')) {
                hideSidebarTips();
            }
        });
        wide.addEventListener('change', hideSidebarTips);
    }

    // The [test] link next to a web address field (FormHelper) opens the
    // address typed in the field before it, in a new window. An address
    // without a scheme gets http://; only http, https and ftp are opened.
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('[data-w2p-test-url]');
        if (!link) {
            return;
        }
        event.preventDefault();
        var field = link.previousElementSibling;
        var address = field && 'value' in field ? field.value.trim() : '';
        if ('' === address) {
            return;
        }
        var scheme = /^([a-z][a-z0-9+.-]*):/i.exec(address);
        if (!scheme) {
            address = 'http://' + address.replace(/^\/+/, '');
        } else if (['http', 'https', 'ftp'].indexOf(scheme[1].toLowerCase()) < 0) {
            return;
        }
        window.open(address, '_blank', 'noopener');
    });

    window.w2pTooltips = function (selector) {
        if (!window.bootstrap || !window.bootstrap.Tooltip) {
            return;
        }
        document.querySelectorAll(selector || 'span[title]').forEach(function (span) {
            if (span.hasAttribute('title')) {
                initTooltip(span);
            }
        });
    };

    document.addEventListener('keydown', function (event) {
        if ('Escape' === event.key && openTips.size) {
            openTips.forEach(function (tooltip) {
                tooltip.hide();
            });
        }
    });

    window.w2pTooltips('span[title]');
})();
