/*!
 * Arzware POS — interface helpers
 * 1. Command palette (Ctrl/Cmd + K): jump to any page the user may open.
 *    It indexes the navigation the server has already rendered, so it can only
 *    offer links the user's role permits — no permission logic is duplicated
 *    here, and the server still authorises every request.
 * 2. Chart.js defaults that follow the design tokens.
 * No dependencies. Safe to load on every authenticated page.
 */
(function () {
  "use strict";

  var doc = document;
  var root = doc.documentElement;

  function cssVar(name, fallback) {
    var v = getComputedStyle(root).getPropertyValue(name);
    return (v && v.trim()) || fallback;
  }

  /* ---------------------------------------------------------------
   * Chart.js defaults
   * ------------------------------------------------------------- */
  function applyChartDefaults() {
    if (!window.Chart || !window.Chart.defaults) return;
    var d = window.Chart.defaults;
    var family = cssVar("--arz-font-sans", "DM Sans, sans-serif");
    try {
      if (d.font) { d.font.family = family; d.font.size = 12; }
      d.color = cssVar("--arz-text-muted", "#5a6e70");
      d.borderColor = cssVar("--arz-border", "#e1e6e5");
      if (d.plugins && d.plugins.tooltip) {
        d.plugins.tooltip.backgroundColor = "#0f2427";
        d.plugins.tooltip.titleFont = { family: family, weight: "600" };
        d.plugins.tooltip.bodyFont = { family: family };
        d.plugins.tooltip.cornerRadius = 6;
        d.plugins.tooltip.padding = 10;
      }
      if (d.plugins && d.plugins.legend && d.plugins.legend.labels) {
        d.plugins.legend.labels.usePointStyle = true;
        d.plugins.legend.labels.boxWidth = 8;
      }
    } catch (e) { /* older Chart.js: leave defaults */ }
  }
  applyChartDefaults();

  /* ---------------------------------------------------------------
   * Command palette
   * ------------------------------------------------------------- */
  var cfgEl = doc.getElementById("arz-palette-i18n");
  var t = { placeholder: "Search pages and actions…", empty: "No matching page", navigate: "navigate", open: "open", close: "close", actions: "Quick actions", pages: "Pages", label: "Command palette" };
  if (cfgEl) {
    try { var parsed = JSON.parse(cfgEl.textContent); for (var k in parsed) { if (parsed[k]) t[k] = parsed[k]; } } catch (e) { /* keep defaults */ }
  }

  function textOf(el) { return el ? (el.textContent || "").replace(/\s+/g, " ").trim() : ""; }

  function collect() {
    var items = [];
    var seen = {};

    function push(item) {
      if (!item.href || !item.label) return;
      var key = item.href + "|" + item.label;
      if (seen[key]) return;
      seen[key] = true;
      items.push(item);
    }

    // Quick actions from the toolbar (rendered only when permitted).
    var actions = doc.querySelectorAll("[data-arz-action]");
    for (var a = 0; a < actions.length; a++) {
      var act = actions[a];
      push({ href: act.getAttribute("href"), label: act.getAttribute("data-arz-action") || textOf(act), group: t.actions, icon: "bx bx-bolt-circle" });
    }

    // Sidebar navigation.
    var links = doc.querySelectorAll("#menu a[href]");
    for (var i = 0; i < links.length; i++) {
      var link = links[i];
      var href = link.getAttribute("href");
      if (!href || href === "#" || href.indexOf("javascript:") === 0 || link.hasAttribute("onclick")) continue;
      var title = link.querySelector(".menu-title");
      var label = textOf(title) || textOf(link);
      var group = t.pages;
      var icon = "bx bx-right-arrow-alt";
      var ownIcon = link.querySelector(".parent-icon i");
      if (ownIcon) icon = ownIcon.className;

      // Walk up the menu: the top-level entry names the group; any
      // intermediate entries (e.g. Reports › Sale › Item Sale) prefix the label.
      var trail = [];
      var ul = link.closest("ul");
      while (ul && ul.id !== "menu") {
        var li = ul.parentElement;
        var parentLink = li ? li.querySelector(":scope > a.has-arrow") : null;
        if (parentLink) {
          trail.unshift(parentLink);
        }
        ul = li ? li.closest("ul") : null;
      }
      if (trail.length) {
        var top = trail[0];
        group = textOf(top.querySelector(".menu-title")) || textOf(top) || group;
        var topIcon = top.querySelector(".parent-icon i");
        if (topIcon) icon = topIcon.className;
        var middle = trail.slice(1).map(function (a) { return textOf(a.querySelector(".menu-title")) || textOf(a); });
        if (middle.length) label = middle.join(" › ") + " › " + label;
      }
      push({ href: href, label: label, group: group, icon: icon });
    }

    // POS terminal navigation (no sidebar there).
    if (!links.length) {
      var navLinks = doc.querySelectorAll(".navbar-nav a.nav-link[href]");
      for (var n = 0; n < navLinks.length; n++) {
        var nl = navLinks[n];
        var nh = nl.getAttribute("href");
        if (!nh || nh === "#" || nh.indexOf("javascript:") === 0) continue;
        var ni = nl.querySelector("i");
        push({ href: nh, label: textOf(nl), group: t.pages, icon: ni ? ni.className : "bx bx-right-arrow-alt" });
      }
    }
    return items;
  }

  function score(item, q) {
    if (!q) return 1;
    var hay = (item.label + " " + item.group).toLowerCase();
    var label = item.label.toLowerCase();
    if (label.indexOf(q) === 0) return 100 - label.length / 100;
    var wordStart = label.split(/[\s\-\/]+/).some(function (w) { return w.indexOf(q) === 0; });
    if (wordStart) return 80 - label.length / 100;
    var idx = hay.indexOf(q);
    if (idx >= 0) return 60 - idx / 10;
    // subsequence match
    var hi = 0, gaps = 0;
    for (var qi = 0; qi < q.length; qi++) {
      var found = hay.indexOf(q.charAt(qi), hi);
      if (found < 0) return 0;
      gaps += found - hi;
      hi = found + 1;
    }
    return Math.max(1, 40 - gaps);
  }

  var items = null;
  var overlay, input, list, active = 0, results = [], lastFocus = null;

  function build() {
    overlay = doc.createElement("div");
    overlay.className = "arz-palette";
    overlay.hidden = true;
    overlay.innerHTML =
      '<div class="arz-palette__dialog" role="dialog" aria-modal="true">' +
        '<div class="arz-palette__search">' +
          '<i class="bx bx-search" aria-hidden="true"></i>' +
          '<input class="arz-palette__input" type="text" role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="arz-palette-list" autocomplete="off" spellcheck="false">' +
          '<kbd class="arz-kbd">Esc</kbd>' +
        "</div>" +
        '<ul class="arz-palette__list" id="arz-palette-list" role="listbox"></ul>' +
        '<div class="arz-palette__foot"><span><kbd class="arz-kbd">↑</kbd> <kbd class="arz-kbd">↓</kbd> ' + escapeHtml(t.navigate) + '</span><span><kbd class="arz-kbd">Enter</kbd> ' + escapeHtml(t.open) + '</span><span><kbd class="arz-kbd">Esc</kbd> ' + escapeHtml(t.close) + "</span></div>" +
      "</div>";
    doc.body.appendChild(overlay);
    overlay.querySelector('[role="dialog"]').setAttribute("aria-label", t.label);
    input = overlay.querySelector("input");
    input.setAttribute("placeholder", t.placeholder);
    input.setAttribute("aria-label", t.placeholder);
    list = overlay.querySelector("ul");

    overlay.addEventListener("mousedown", function (e) { if (e.target === overlay) close(); });
    input.addEventListener("input", render);
    input.addEventListener("keydown", onKey);
    list.addEventListener("click", function (e) {
      var li = e.target.closest("[data-index]");
      if (li) go(parseInt(li.getAttribute("data-index"), 10));
    });
    list.addEventListener("mousemove", function (e) {
      var li = e.target.closest("[data-index]");
      if (li) select(parseInt(li.getAttribute("data-index"), 10), false);
    });
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; });
  }

  function render() {
    var q = input.value.trim().toLowerCase();
    if (!q) {
      // keep navigation order when browsing without a query
      results = items.slice(0, 60);
    } else {
      var scored = items
        .map(function (it, i) { return { it: it, s: score(it, q), i: i }; })
        .filter(function (r) { return r.s > 0; });
      // One header per group: groups ranked by their best match,
      // items ranked by score inside each group.
      var best = {};
      scored.forEach(function (r) { best[r.it.group] = Math.max(best[r.it.group] || 0, r.s); });
      scored.sort(function (x, y) {
        if (x.it.group !== y.it.group) return (best[y.it.group] - best[x.it.group]) || (x.it.group < y.it.group ? -1 : 1);
        return (y.s - x.s) || (x.i - y.i);
      });
      results = scored.slice(0, 60).map(function (r) { return r.it; });
    }

    if (!results.length) {
      list.innerHTML = '<li class="arz-palette__empty" role="option" aria-disabled="true">' + escapeHtml(t.empty) + "</li>";
      input.removeAttribute("aria-activedescendant");
      return;
    }

    var html = "", lastGroup = null;
    for (var i = 0; i < results.length; i++) {
      var r = results[i];
      if (r.group !== lastGroup) {
        html += '<li class="arz-palette__group" role="presentation">' + escapeHtml(r.group) + "</li>";
        lastGroup = r.group;
      }
      html += '<li class="arz-palette__item" role="option" id="arz-opt-' + i + '" data-index="' + i + '" aria-selected="false">' +
        '<i class="' + escapeHtml(r.icon) + '" aria-hidden="true"></i><span>' + escapeHtml(r.label) + "</span></li>";
    }
    list.innerHTML = html;
    select(0, true);
  }

  function select(i, scroll) {
    if (!results.length) return;
    active = (i + results.length) % results.length;
    var opts = list.querySelectorAll(".arz-palette__item");
    for (var k = 0; k < opts.length; k++) opts[k].setAttribute("aria-selected", k === active ? "true" : "false");
    var cur = doc.getElementById("arz-opt-" + active);
    if (cur) {
      input.setAttribute("aria-activedescendant", cur.id);
      if (scroll) cur.scrollIntoView({ block: "nearest" });
    }
  }

  function go(i) {
    var r = results[i];
    if (!r) return;
    window.location.href = r.href;
  }

  function onKey(e) {
    if (e.key === "ArrowDown") { e.preventDefault(); select(active + 1, true); }
    else if (e.key === "ArrowUp") { e.preventDefault(); select(active - 1, true); }
    else if (e.key === "Enter") { e.preventDefault(); go(active); }
    else if (e.key === "Escape") { e.preventDefault(); close(); }
    else if (e.key === "Tab") { e.preventDefault(); } // focus stays in the dialog
  }

  function open() {
    if (!items) items = collect();
    if (!items.length) return;
    if (!overlay) build();
    lastFocus = doc.activeElement;
    overlay.hidden = false;
    input.value = "";
    render();
    input.focus();
  }

  function close() {
    if (!overlay || overlay.hidden) return;
    overlay.hidden = true;
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  doc.addEventListener("keydown", function (e) {
    var isK = (e.key === "k" || e.key === "K") && (e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey;
    if (isK) {
      e.preventDefault();
      if (overlay && !overlay.hidden) close(); else open();
    }
  });

  doc.addEventListener("click", function (e) {
    var trigger = e.target.closest("[data-arz-palette]");
    if (trigger) { e.preventDefault(); open(); }
  });

  // Show the right shortcut on Apple keyboards.
  if (/Mac|iPhone|iPad/.test(navigator.platform || "")) {
    var kbds = doc.querySelectorAll("[data-arz-shortcut]");
    for (var s = 0; s < kbds.length; s++) kbds[s].textContent = "⌘ K";
  }
})();
