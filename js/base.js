/*
 * Shared JavaScript that w2p_Theme_Base::loadHeaderJS() loads on every page.
 *
 * Written for web2project 5.1 from what the pages that call these functions
 * need. It holds only what core still uses.
 */

/*
 * navigator.family
 *
 * Older scripts (Project Designer's index.js) test this value to choose
 * between the standard DOM and old Internet Explorer workarounds. Every
 * browser web2project supports follows the standards, so it is always
 * 'gecko', the value those scripts check for.
 */
if (typeof navigator.family === 'undefined') {
    navigator.family = 'gecko';
}

/*
 * getInnerHeight(win)
 *
 * Height in pixels of a window's viewport, without a horizontal scrollbar.
 * The selector pop-up (m=public&a=selector) uses it to size its list when
 * the window loads or is resized. Defaults to the current window.
 */
function getInnerHeight(win) {
    win = win || window;
    var root = win.document ? win.document.documentElement : null;

    return (root && root.clientHeight) || win.innerHeight || 0;
}

/*
 * HTMLex
 *
 * Builds the form controls that the task editor's copyForm()
 * (modules/tasks/addedit.js) appends to the main form when a task is saved,
 * so the fields on its other tabs are submitted too. Each control gets the
 * field's name as both its name and its id, so a copied field can be found
 * again by name.
 */
function HTMLex() {
}

/* A hidden input carrying name=value. Any further arguments are ignored. */
HTMLex.prototype.addHidden = function (name, value) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.id = name;
    input.name = name;
    input.value = (value === undefined || value === null) ? '' : String(value);

    return input;
};

/* An empty select, optionally with a CSS class and multiple selection. */
HTMLex.prototype.addSelect = function (name, className, multiple) {
    var select = document.createElement('select');
    select.id = name;
    select.name = name;
    if (className) {
        select.className = className;
    }
    select.multiple = Boolean(multiple);

    return select;
};

/* An option for a select made by addSelect(), selected if asked. */
HTMLex.prototype.addOption = function (value, text, selected) {
    var isSelected = Boolean(selected);

    return new Option(text || '', value, isSelected, isSelected);
};

/*
 * expand_collapse(prefix, tableId, option)
 *
 * Shows or hides every table row whose id starts with `prefix`, and swaps
 * the two toggle images `<prefix>_expand` (visible while the rows are
 * hidden) and `<prefix>_collapse` (visible while they are shown). The link
 * or button around the images gets a matching aria-expanded.
 *
 * Used for the child projects in the project list (prefix
 * "multiproject_tr_<project id>_") and for the description row of a new
 * task in Project Designer ("component<n>_desc").
 *
 * option: 'expand' shows the rows, 'collapse' hides them, and anything else
 * toggles them: they are shown if the first one is hidden, otherwise hidden.
 * tableId limits the search to that table when it is on the page.
 * Older calls also pass a tree level and a root mode; they are accepted and
 * ignored, because nothing in core passes them any more.
 */
function expand_collapse(prefix, tableId, option) {
    if (!prefix) {
        return;
    }

    var scope = (tableId && document.getElementById(tableId)) || document;
    var candidates = scope.getElementsByTagName('tr');
    var rows = [];
    for (var i = 0; i < candidates.length; i++) {
        if (candidates[i].id && candidates[i].id.indexOf(prefix) === 0) {
            rows.push(candidates[i]);
        }
    }

    var expandImage = document.getElementById(prefix + '_expand');
    var collapseImage = document.getElementById(prefix + '_collapse');

    var show;
    if (option === 'expand') {
        show = true;
    } else if (option === 'collapse') {
        show = false;
    } else if (rows.length > 0) {
        show = rows[0].hidden || rows[0].style.display === 'none';
    } else {
        show = Boolean(expandImage) && expandImage.style.display !== 'none';
    }

    for (var j = 0; j < rows.length; j++) {
        rows[j].hidden = false;
        rows[j].style.display = show ? '' : 'none';
    }

    if (expandImage) {
        expandImage.style.display = show ? 'none' : '';
    }
    if (collapseImage) {
        collapseImage.style.display = show ? '' : 'none';
    }

    var toggle = expandImage || collapseImage;
    var control = (toggle && toggle.closest) ? toggle.closest('a, button') : null;
    if (control) {
        control.setAttribute('aria-expanded', show ? 'true' : 'false');
    }
}
