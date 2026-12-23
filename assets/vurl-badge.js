/*
 * Vurl Evidence Badge — universal embed.
 *
 * Bundled with the official WordPress plugin. This is a REAL FILE, not a
 * string built inside a server-side template literal: in that context a single
 * backslash is an escape, so `\/` collapses to `/` and `\n` becomes a real
 * newline, which silently destroys regex and string literals. A whole Vurl
 * page script once shipped dead that way. Keeping this on disk means what you
 * read here is exactly what a browser receives.
 *
 * What this script will not do:
 *   - read cookies, localStorage, form fields, selected text, page content,
 *     browsing history, or anything else about the visitor
 *   - send analytics, referrers, or any page information automatically
 *   - make ANY network request before the visitor clicks the badge
 *   - use document.write, eval, or innerHTML with dynamic data
 *   - claim that Vurl certifies this publisher
 *
 * It defines exactly one global: window.VurlBadge.
 */
(function () {
  "use strict";

  var VERSION = "1.0.3";
  var NS = "VurlBadge";

  /* ------------------------------------------------------------------ *
   * Configuration
   *
   * Everything is validated against an allowlist or a strict pattern.
   * Nothing from configuration ever reaches a class name, a tag name, or a
   * URL path — only textContent and an encoded query parameter.
   * ------------------------------------------------------------------ */

  var POSITIONS = ["bottom-right", "bottom-left", "inline"];
  var THEMES = ["auto", "light", "dark"];
  var MAX_LABEL = 60;
  var MAX_PASSPORTS = 20;
  var PASSPORT_ID = /^[0-9bcdfghjkmnpqrstvwxyz]{4,16}$/;

  var DEFAULT_LABEL = "Check this page's sources";
  var DISCLAIMER =
    "Vurl shows what cited sources say. It does not certify this publisher or " +
    "determine whether every statement is true.";

  function pick(value, allowed, fallback) {
    var v = String(value == null ? "" : value).trim().toLowerCase();
    for (var i = 0; i < allowed.length; i++) if (allowed[i] === v) return v;
    return fallback;
  }

  function cleanLabel(value) {
    if (value == null) return DEFAULT_LABEL;
    // Collapse whitespace and drop control characters. The result is only ever
    // written with textContent, so markup in it is inert either way — this is
    // about the badge staying a badge, not about escaping.
    var text = String(value)
      .split("")
      .map(function (ch) { return ch.charCodeAt(0) < 32 ? " " : ch; })
      .join("")
      .replace(/\s+/g, " ")
      .trim();
    if (!text) return DEFAULT_LABEL;
    return text.length > MAX_LABEL ? text.slice(0, MAX_LABEL - 1) + "…" : text;
  }

  function cleanPassports(value) {
    if (!value) return [];
    var out = [];
    var seen = {};
    var parts = String(value).split(",");
    for (var i = 0; i < parts.length && out.length < MAX_PASSPORTS; i++) {
      var id = parts[i].trim().toLowerCase();
      // Anything that is not a well-formed public id is dropped silently. A
      // typo must never break a publisher's page.
      if (!PASSPORT_ID.test(id)) continue;
      if (seen[id]) continue;
      seen[id] = true;
      out.push(id);
    }
    return out;
  }

  function cleanOffset(value) {
    var n = parseInt(value, 10);
    if (!isFinite(n) || n < 0) return 0;
    return n > 400 ? 400 : n;
  }

  /** The Vurl origin is taken from where this script was loaded, never guessed. */
  function originFrom(src) {
    try {
      var u = new URL(src, location.href);
      if (u.protocol === "http:" || u.protocol === "https:") return u.origin;
    } catch (e) {
      /* fall through */
    }
    return "https://vurl.ai";
  }

  function readConfig(el, overrides) {
    var d = el && el.dataset ? el.dataset : {};
    var o = overrides || {};
    return {
      label: cleanLabel(o.label != null ? o.label : d.vurlLabel),
      position: pick(o.position != null ? o.position : d.vurlPosition, POSITIONS, "bottom-right"),
      theme: pick(o.theme != null ? o.theme : d.vurlTheme, THEMES, "auto"),
      compact: String(o.compact != null ? o.compact : d.vurlCompact) === "true",
      offset: cleanOffset(o.offset != null ? o.offset : d.vurlOffset),
      passports: cleanPassports(o.passports != null ? o.passports : d.vurlPassports),
      origin: o.origin ? originFrom(o.origin) : originFrom(el && el.src ? el.src : ""),
      mount: o.mount || null,
    };
  }

  /* ------------------------------------------------------------------ *
   * Styles
   *
   * Scoped to a shadow root so a publisher's CSS cannot distort the badge and
   * the badge cannot distort their page. Delivered as a constructed
   * stylesheet where supported, because CSSOM is not subject to the host
   * page's style-src; a <style> element is the fallback.
   * ------------------------------------------------------------------ */

  var CSS = `
:host{all:initial}
.vb{--vb-paper:#f8fbff;--vb-ink:#0a1a31;--vb-ink-2:#4e4c46;--vb-ink-3:#50627a;--vb-rule:#cbd7e1;--vb-accent:#006961;--vb-accent-ink:#fff;font:400 14px/1.5 -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:var(--vb-ink);box-sizing:border-box;text-align:left}
.vb *,.vb *::before,.vb *::after{box-sizing:border-box}
.vb.dark{--vb-paper:#0c1b30;--vb-ink:#f4f3ef;--vb-ink-2:#c3c1b9;--vb-ink-3:#afc4dc;--vb-rule:#30455e;--vb-accent:#85f0df;--vb-accent-ink:#0a1a31}
@media (prefers-color-scheme:dark){
.vb.auto{--vb-paper:#0c1b30;--vb-ink:#f4f3ef;--vb-ink-2:#c3c1b9;--vb-ink-3:#afc4dc;--vb-rule:#30455e;--vb-accent:#85f0df;--vb-accent-ink:#0a1a31}
}
.vb.fixed{position:fixed;z-index:2147483000;max-width:calc(100vw - 24px)}
.vb.bottom-right{right:16px;bottom:calc(16px + var(--vb-offset,0px))}
.vb.bottom-left{left:16px;bottom:calc(16px + var(--vb-offset,0px))}
.vb.inline{position:relative;display:inline-block;max-width:100%}
.vb-toggle{display:inline-flex;align-items:center;gap:11px;max-width:100%;margin:0;padding:7px 16px 7px 11px;min-height:44px;border:1px solid transparent;border-radius:24px;background:linear-gradient(130deg,#57e6d618,transparent 45%,#8982ff0c),linear-gradient(var(--vb-paper),var(--vb-paper)) padding-box,linear-gradient(115deg,#37b6ab99,var(--vb-rule) 42%,#8986cb85) border-box;color:var(--vb-ink);font:inherit;font-size:13px;font-weight:500;cursor:pointer;box-shadow:0 2px 5px #051a3012,0 6px 16px #051a3009,inset 0 1px #ffffff24;text-decoration:none}
.vb-toggle:is(:hover,:focus-visible),.vb.open .vb-toggle{border-color:var(--vb-accent);box-shadow:0 3px 12px #038e801f}
.vb-toggle:focus-visible{outline:3px solid var(--vb-accent);outline-offset:3px}
.vb-mark{flex:none;display:flex;position:relative;align-items:center;gap:6px;font-size:17px;font-weight:750;letter-spacing:-.055em}
.vb-mark:before{content:"";width:26px;height:26px;background:conic-gradient(from 90deg at 50% 62%,#6b68ec,#4145aa 25%,#048887 25%,#16c8ac 58%,#7cf3da 58%,#208fcb 75%,#8b80f3);clip-path:polygon(0 12%,32% 12%,50% 50%,68% 12%,100% 12%,59% 94%,41% 94%)}
.vb-mark:after{content:"";position:absolute;left:0;width:26px;height:26px;background:linear-gradient(110deg,transparent 30%,#ffffffbf,transparent 70%) 100% 0/320% 100%;clip-path:polygon(0 12%,50% 62%,100% 12%,59% 94%,41% 94%)}
.vb:not(.compact) .vb-text{border-left:1px solid var(--vb-rule);padding-left:11px}
.vb-text{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.vb.compact .vb-toggle{padding:7px 14px 7px 10px}
.vb.compact .vb-text{display:none}
.vb-panel{display:none;position:absolute;bottom:calc(100% + 10px);width:min(320px,calc(100vw - 32px));padding:16px;border:1px solid var(--vb-rule);border-radius:18px;background:var(--vb-paper);box-shadow:0 16px 42px #03132638;max-height:calc(100dvh - 100px - var(--vb-offset,0px));overflow:auto}
.vb.bottom-left .vb-panel{left:0}
.vb.bottom-right .vb-panel{right:0}
.vb.inline .vb-panel{position:relative;bottom:auto;left:auto;right:auto;margin-top:10px;width:min(320px,100%)}
.vb.open .vb-panel{display:block}
.vb-title{padding-right:32px;margin:0 0 2px;font-size:14px;font-weight:700}
.vb-sub{margin:0 0 12px;font-size:12px;line-height:1.5;color:var(--vb-ink-3)}
.vb.compact-panel .vb-list a{padding:6px 8px}
.vb-list{margin:0;padding:0;list-style:none;display:grid;gap:2px}
.vb-list a{display:block;padding:10px;min-height:44px;color:var(--vb-ink);text-decoration:none;border-radius:10px;font-size:13px;line-height:1.5}
.vb-list a:hover{background:var(--vb-accent);color:var(--vb-accent-ink)}
.vb-list a:focus-visible{outline:3px solid var(--vb-accent);outline-offset:-2px}
.vb-count{margin:12px 0 0;padding-top:10px;border-top:1px solid var(--vb-rule);font-size:12px;line-height:1.6;color:var(--vb-ink-2);overflow-wrap:anywhere}
.vb-count a{color:var(--vb-accent)}
.vb-note{margin:12px 0 0;padding-top:10px;border-top:1px solid var(--vb-rule);font-size:12px;line-height:1.55;color:var(--vb-ink-3)}
.vb-close{position:absolute;top:8px;right:8px;width:40px;height:40px;display:flex;align-items:center;justify-content:center;border:0;border-radius:10px;background:transparent;color:var(--vb-ink-3);font:inherit;font-size:18px;line-height:1;cursor:pointer}
.vb-close:hover{color:var(--vb-ink)}
.vb-close:focus-visible{outline:3px solid var(--vb-accent);outline-offset:-2px}
@media (prefers-reduced-motion:no-preference){
.vb-toggle{transition:border-color .2s,box-shadow .2s}
.vb-toggle:is(:hover,:focus-visible) .vb-mark:after{transition:background-position .65s;background-position:0 0}
.vb.open .vb-panel{animation:vb-in .16s ease-out}
@keyframes vb-in{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}
}
@media (max-width:480px){
.vb.fixed{max-width:calc(100% - 24px)}
.vb.bottom-right,.vb.bottom-left{bottom:calc(12px + var(--vb-offset,0px))}
.vb.bottom-right{right:12px}
.vb.bottom-left{left:12px}
.vb-toggle{max-width:100%}
.vb.fixed .vb-panel{width:min(320px,calc(100vw - 40px))}
}
@media print{.vb{display:none !important}}`;

  /* ------------------------------------------------------------------ *
   * Widget
   * ------------------------------------------------------------------ */

  function el(doc, tag, className, text) {
    var node = doc.createElement(tag);
    if (className) node.className = className;
    if (text != null) node.textContent = text;
    return node;
  }

  function applyStyles(root, doc) {
    // Constructed stylesheets are not governed by the host page's style-src,
    // so this is the CSP-friendliest path where it exists.
    if (root.adoptedStyleSheets && typeof CSSStyleSheet === "function") {
      try {
        var sheet = new CSSStyleSheet();
        sheet.replaceSync(CSS);
        root.adoptedStyleSheets = root.adoptedStyleSheets.concat([sheet]);
        return;
      } catch (e) {
        /* fall through to a style element */
      }
    }
    var style = doc.createElement("style");
    style.textContent = CSS;
    root.appendChild(style);
  }

  function Widget(cfg, doc) {
    this.cfg = cfg;
    this.doc = doc || document;
    this.open = false;
    this.panelBuilt = false;
    this.passportsLoaded = false;
    this.host = null;
    this.root = null;
    this.wrap = null;
    this.toggle = null;
    this.panel = null;
    this.onDocClick = null;
    this.onKeydown = null;
  }

  Widget.prototype.mountInto = function (parent) {
    var doc = this.doc;
    var cfg = this.cfg;

    var host = el(doc, "div");
    host.setAttribute("data-vurl-badge", VERSION);
    this.host = host;

    // Shadow DOM keeps the publisher's CSS out and ours in. Where it does not
    // exist the widget still renders, just without that isolation.
    var root = host;
    if (typeof host.attachShadow === "function") {
      try {
        root = host.attachShadow({ mode: "open" });
      } catch (e) {
        root = host;
      }
    }
    this.root = root;
    applyStyles(root, doc);

    var classes = ["vb", cfg.theme, cfg.position];
    if (cfg.position !== "inline") classes.push("fixed");
    if (cfg.compact) classes.push("compact");
    var wrap = el(doc, "div", classes.join(" "));
    if (cfg.offset) wrap.style.setProperty("--vb-offset", cfg.offset + "px");
    this.wrap = wrap;

    var toggle = el(doc, "button", "vb-toggle");
    toggle.type = "button";
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-controls", "vurl-badge-panel");
    // The visible label can be hidden in compact mode, so the button carries
    // its own accessible name either way.
    toggle.setAttribute("aria-label", cfg.label + " with Vurl");
    toggle.appendChild(el(doc, "span", "vb-mark", "Vurl"));
    toggle.appendChild(el(doc, "span", "vb-text", cfg.label));
    this.toggle = toggle;

    var self = this;
    toggle.addEventListener("click", function () {
      self.setOpen(!self.open);
    });

    wrap.appendChild(toggle);
    root.appendChild(wrap);
    parent.appendChild(host);

    this.onKeydown = function (event) {
      if (event.key === "Escape" && self.open) {
        self.setOpen(false);
        self.toggle.focus();
      }
    };
    this.onDocClick = function (event) {
      if (!self.open) return;
      // composedPath sees through the shadow boundary; without it every click
      // would look like it came from the host element.
      var path = typeof event.composedPath === "function" ? event.composedPath() : [];
      for (var i = 0; i < path.length; i++) if (path[i] === self.host) return;
      if (event.target === self.host) return;
      self.setOpen(false);
    };
    doc.addEventListener("keydown", this.onKeydown, true);
    doc.addEventListener("click", this.onDocClick, true);

    return this;
  };

  /**
   * Build the panel on first open, not on page load.
   *
   * This is what makes "no page information leaves the browser until the
   * visitor asks" literally true: the audit and cite links carry the current
   * URL, and they do not exist until the visitor opens the panel.
   */
  Widget.prototype.buildPanel = function () {
    if (this.panelBuilt) return;
    var doc = this.doc;
    var cfg = this.cfg;
    var here = "";
    try {
      var current = new URL(location.href);
      here = current.origin + current.pathname;
      ["p", "page_id"].some(function (key) {
        var id = current.searchParams.get(key);
        if (!id || !/^[1-9][0-9]*$/.test(id)) return false;
        here += "?" + key + "=" + id;
        return true;
      });
    } catch (e) {
      here = "";
    }
    var encoded = encodeURIComponent(here);

    var panel = el(doc, "div", "vb-panel");
    panel.id = "vurl-badge-panel";
    panel.setAttribute("role", "group");
    panel.setAttribute("aria-labelledby", "vurl-badge-title");

    var title = el(doc, "p", "vb-title", "Evidence tools by Vurl");
    title.id = "vurl-badge-title";
    panel.appendChild(title);
    panel.appendChild(
      el(doc, "p", "vb-sub", "Open a tool to check this page's sources yourself."),
    );

    var close = el(doc, "button", "vb-close", "×");
    close.type = "button";
    close.setAttribute("aria-label", "Close the Vurl evidence panel");
    var self = this;
    close.addEventListener("click", function () {
      self.setOpen(false);
      self.toggle.focus();
    });
    panel.appendChild(close);

    var links = [
      ["Check a claim", cfg.origin + "/#check"],
      ["Audit this page's citations", cfg.origin + "/audit?url=" + encoded],
      ["Create a citation", cfg.origin + "/cite?url=" + encoded],
      ["Learn how Vurl works", cfg.origin + "/#how"],
    ];
    var list = el(doc, "ul", "vb-list");
    for (var i = 0; i < links.length; i++) {
      var li = el(doc, "li");
      var a = el(doc, "a", null, links[i][0]);
      a.href = links[i][1];
      a.target = "_blank";
      // noreferrer keeps the publisher's URL out of the Referer header: the
      // page address travels only in the parameter the visitor chose to send.
      a.rel = "noopener noreferrer";
      li.appendChild(a);
      list.appendChild(li);
    }
    panel.appendChild(list);

    if (cfg.passports.length) {
      this.count = el(doc, "p", "vb-count", "Checking evidence passports…");
      panel.appendChild(this.count);
    }

    panel.appendChild(el(doc, "p", "vb-note", DISCLAIMER));

    this.panel = panel;
    this.wrap.appendChild(panel);
    this.panelBuilt = true;
  };

  /**
   * Look up the publisher's declared passports.
   *
   * Runs on first open, never on load. Sends no referrer and no credentials,
   * and asks only for the public summary endpoint. Any failure is silent: a
   * publisher's page must not break because Vurl is unreachable.
   */
  Widget.prototype.loadPassports = function () {
    if (this.passportsLoaded || !this.cfg.passports.length || !this.count) return;
    this.passportsLoaded = true;
    var self = this;
    var doc = this.doc;
    var url =
      this.cfg.origin + "/api/v1/embed/passports?ids=" + encodeURIComponent(this.cfg.passports.join(","));

    if (typeof fetch !== "function") {
      this.count.textContent = "";
      return;
    }
    fetch(url, {
      method: "GET",
      credentials: "omit",
      referrerPolicy: "no-referrer",
      cache: "default",
    })
      .then(function (res) {
        if (!res.ok) throw new Error("unavailable");
        return res.json();
      })
      .then(function (data) {
        var items = data && Array.isArray(data.passports) ? data.passports : [];
        if (!items.length) {
          self.count.textContent = "";
          return;
        }
        self.count.textContent = "";
        var n = items.length;
        // Deliberate wording: the publisher supplied these. Vurl is not
        // vouching for the publisher by counting them.
        self.count.appendChild(
          doc.createTextNode(
            n + (n === 1 ? " evidence passport" : " evidence passports") + " supplied by this publisher: ",
          ),
        );
        for (var i = 0; i < items.length; i++) {
          var item = items[i];
          if (!item || typeof item.id !== "string" || !PASSPORT_ID.test(item.id)) continue;
          if (i) self.count.appendChild(doc.createTextNode(", "));
          var a = doc.createElement("a");
          a.href = self.cfg.origin + "/v/" + item.id;
          a.target = "_blank";
          a.rel = "noopener noreferrer";
          a.textContent = item.id;
          self.count.appendChild(a);
        }
      })
      .catch(function () {
        // Quiet by design.
        if (self.count) self.count.textContent = "";
      });
  };

  Widget.prototype.setOpen = function (open) {
    if (open) {
      this.buildPanel();
      this.loadPassports();
    }
    this.open = !!open;
    this.wrap.className = this.wrap.className.replace(/\s*\bopen\b/, "");
    if (this.open) this.wrap.className += " open";
    this.toggle.setAttribute("aria-expanded", this.open ? "true" : "false");
    if (this.open && this.panel) {
      var first = this.panel.querySelector("a");
      if (first && typeof first.focus === "function") first.focus();
    }
  };

  Widget.prototype.destroy = function () {
    if (this.onKeydown) this.doc.removeEventListener("keydown", this.onKeydown, true);
    if (this.onDocClick) this.doc.removeEventListener("click", this.onDocClick, true);
    if (this.host && this.host.parentNode) this.host.parentNode.removeChild(this.host);
    this.host = null;
  };

  /* ------------------------------------------------------------------ *
   * Boot
   * ------------------------------------------------------------------ */

  function resolveMount(cfg, script, doc) {
    if (cfg.mount) {
      var target = typeof cfg.mount === "string" ? doc.querySelector(cfg.mount) : cfg.mount;
      if (target && target.appendChild) return target;
    }
    if (cfg.position === "inline" && script && script.parentNode) return script.parentNode;
    return doc.body || doc.documentElement;
  }

  var current = null;

  function mount(options) {
    var doc = (options && options.document) || document;
    var script = (options && options.script) || api.script;
    var cfg = readConfig(script, options || {});
    if (current) current.destroy();
    var widget = new Widget(cfg, doc);
    widget.mountInto(resolveMount(cfg, script, doc));
    current = widget;
    api.mounted = true;
    api.config = cfg;
    return widget;
  }

  function unmount() {
    if (current) current.destroy();
    current = null;
    api.mounted = false;
  }

  // Public API. WordPress adds a short-lived configuration object through
  // wp_add_inline_script(); it is consumed and deleted below.
  var api = {
    version: VERSION,
    mounted: false,
    config: null,
    script: null,
    mount: mount,
    unmount: unmount,
    // Exposed so the badge builder can preview real configurations and so a
    // test can assert on the parsing rules directly.
    _parse: readConfig,
    _limits: { maxLabel: MAX_LABEL, maxPassports: MAX_PASSPORTS, positions: POSITIONS, themes: THEMES },
    _disclaimer: DISCLAIMER,
  };

  if (window[NS] && window[NS].mounted) return;
  window[NS] = api;

  var self =
    document.currentScript ||
    (function () {
      var all = document.querySelectorAll('script[src*="vurl-badge"]');
      return all.length ? all[all.length - 1] : null;
    })();
  api.script = self;
  // Only the settings page enqueues this handle. Never open an admin URL or load records.
  if (self && self.id === "vurl-prism-demo-js") {
    var form = document.getElementById("vurl-setup");
    if (!form) return;
    var slot = form.querySelector(".vurl-slot");
    function field(key) { return form.querySelector('[name$="[' + key + ']"]'); }
    function preview() {
      var enabled = field("enabled").checked;
      form.querySelector(".vurl-off").hidden = enabled;
      slot.hidden = !enabled;
      if (!enabled) return unmount();
      slot.dataset.side = field("position").value;
      slot.style.paddingBottom = slot.dataset.side === "inline" ? "0" :
        Math.min(80, Math.max(0, Number(field("offset").value) || 0) / 5) + "px";
      var demo = mount({mount:slot, position:"inline", theme:field("theme").value,
        compact:field("compact").checked, label:field("label").value, passports:""});
      demo.toggle.disabled = true;
      demo.toggle.style.cursor = "default";
    }
    form.addEventListener("input", preview);
    form.addEventListener("change", preview);
    preview();
    document.getElementById("vurl-preview").hidden = false;
    return;
  }


  var wordpressConfig = window.VurlEvidenceBadgeConfig || {};
  try { delete window.VurlEvidenceBadgeConfig; } catch (e) { window.VurlEvidenceBadgeConfig = undefined; }

  // A publisher who wants to place the badge themselves opts out of the
  // automatic mount and calls VurlBadge.mount() when they are ready.
  var manual = String(wordpressConfig.manual) === "true" ||
    (self && self.dataset && String(self.dataset.vurlManual) === "true");
  if (!manual) {
    if (document.body) {
      wordpressConfig.script = self;
      mount(wordpressConfig);
    } else {
      document.addEventListener("DOMContentLoaded", function () {
        wordpressConfig.script = self;
        mount(wordpressConfig);
      });
    }
  }
})();
