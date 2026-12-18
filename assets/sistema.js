/* CRM Dunber · lo interactivo de las pantallas. Sin librerías. */
(function () {
  "use strict";
  var $ = function (sel, el) { return (el || document).querySelector(sel); };
  var $$ = function (sel, el) { return Array.prototype.slice.call((el || document).querySelectorAll(sel)); };
  var money = function (n) { n = Math.round(Number(n) || 0); return (n < 0 ? "-$ " : "$ ") + Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); };
  var esc = function (s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };
  var norm = function (x) { return String(x || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, ""); };
  var digitos = function (x) { return String(x || "").replace(/\D/g, ""); };
  var lower = function (s) { return String(s).toLowerCase(); };
  var minusInicial = function (s) { return s.charAt(0).toLowerCase() + s.slice(1); };
  var DIAS = ["domingo", "lunes", "martes", "miércoles", "jueves", "viernes", "sábado"];
  var MESES = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
  var fechaLarga = function (d) {
    if (!d) return "Fecha a definir";
    var p = d.split("-"), f = new Date(+p[0], +p[1] - 1, +p[2], 12);
    return DIAS[f.getDay()] + " " + f.getDate() + " de " + MESES[f.getMonth()] + " de " + f.getFullYear();
  };
  var capitalizar = function (s) { return s.charAt(0).toUpperCase() + s.slice(1); };
  var leer = function (el, attr) { try { return JSON.parse(el.getAttribute(attr) || "null"); } catch (e) { return null; } };
  var enviarFondo = function (url, datos) {
    datos.append("csrf", window.CSRF || "");
    return fetch(url, { method: "POST", body: datos, credentials: "same-origin", headers: { "X-Requested-With": "fetch" } });
  };

  // ---------- Menú en el celular ----------
  var nav = $("[data-menu]");
  if (nav) {
    var btn = $("[data-menu-btn]", nav), txt = $("[data-menu-txt]", nav);
    var poner = function (abierto) {
      nav.classList.toggle("abierto", abierto);
      btn.setAttribute("aria-expanded", abierto ? "true" : "false");
      if (txt) txt.textContent = abierto ? "Cerrar" : "Menú";
    };
    btn.addEventListener("click", function () { poner(!nav.classList.contains("abierto")); });
    var fondo = $("[data-menu-fondo]");
    if (fondo) fondo.addEventListener("click", function () { poner(false); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") poner(false); });
  }

  // ---------- Ventanas ----------
  document.addEventListener("click", function (e) {
    var a = e.target.closest("[data-abrir]");
    if (a) { var d = document.getElementById(a.getAttribute("data-abrir")); if (d && d.showModal) d.showModal(); return; }
    var c = e.target.closest("[data-cerrar]");
    if (c) { var dl = c.closest("dialog"); if (dl) dl.close(); return; }
    if (e.target.tagName === "DIALOG" && e.target.classList.contains("ventana")) {
      var r = e.target.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
    }
  });

  // ---------- Pestañas ----------
  $$("[data-pestanas]").forEach(function (box) {
    var tabs = $$("[data-tab]", box).filter(function (t) { return t.closest("[data-pestanas]") === box; });
    var elegir = function (id, foco) {
      tabs.forEach(function (t) {
        var on = t.getAttribute("data-tab") === id;
        t.setAttribute("aria-selected", on ? "true" : "false");
        t.tabIndex = on ? 0 : -1;
        var p = document.getElementById("panel-" + t.getAttribute("data-tab"));
        if (p) p.hidden = !on;
        if (on && foco) t.focus();
      });
      var u = new URL(window.location.href);
      u.searchParams.set("tab", id);
      ["pagado", "importados", "actualizados", "ok", "guardado"].forEach(function (k) { u.searchParams.delete(k); });
      history.replaceState(null, "", u.pathname + u.search);
    };
    tabs.forEach(function (t, i) {
      t.addEventListener("click", function () { elegir(t.getAttribute("data-tab")); });
      t.addEventListener("keydown", function (e) {
        var d = e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0;
        if (!d) return;
        e.preventDefault();
        elegir(tabs[(i + d + tabs.length) % tabs.length].getAttribute("data-tab"), true);
      });
    });
    var h = window.location.hash.slice(1);
    if (h && tabs.some(function (t) { return t.getAttribute("data-tab") === h; })) elegir(h);
  });

  // ---------- Listas con "Otro (escribir cuál)" ----------
  var listaOtro = function (s) {
    var otro = s.closest(".field") ? s.closest(".field").nextElementSibling : null;
    if (!otro || !otro.hasAttribute("data-otro")) return;
    var ver = function () { if (otro) { otro.hidden = s.value !== "Otro"; if (!otro.hidden) { var i = $("input", otro); if (i && document.activeElement === s) i.focus(); } } };
    s.addEventListener("change", ver);
    ver();
  };
  $$("[data-lista-otro]").forEach(listaOtro);

  // ---------- Filtros que se aplican solos ----------
  $$("[data-auto-enviar]").forEach(function (s) { s.addEventListener("change", function () { if (s.form) s.form.submit(); }); });

  // ---------- Consulta perdida: pedir el motivo ----------
  $$("[data-estado-consulta]").forEach(function (s) {
    var m = $("[data-motivo]", s.form);
    var ver = function () { if (m) m.hidden = s.value !== "perdida"; };
    s.addEventListener("change", ver);
    ver();
  });

  // ---------- Confirmaciones, imprimir, ir a ----------
  document.addEventListener("submit", function (e) {
    var f = e.target, msg = f.getAttribute("data-confirmar");
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    if (f.hasAttribute("data-silencioso")) { e.preventDefault(); return guardarSilencioso(f); }
    {
      // Evita el doble envío y avisa que se está guardando.
      if (f.dataset.enviado) { e.preventDefault(); return; }
      f.dataset.enviado = "1";
      var b = e.submitter || $("button:not([type=button])", f);
      if (b && b.getAttribute("data-texto-enviando")) b.textContent = b.getAttribute("data-texto-enviando");
      setTimeout(function () { if (b) b.disabled = true; }, 0);
      // Si vuelven con el botón "atrás", que se pueda enviar de nuevo.
      setTimeout(function () { delete f.dataset.enviado; if (b) b.disabled = false; }, 8000);
    }
  });
  window.addEventListener("pageshow", function () { $$("form[data-enviado]").forEach(function (f) { delete f.dataset.enviado; $$("button", f).forEach(function (b) { b.disabled = false; }); }); });
  $$("[data-imprimir]").forEach(function (b) { b.addEventListener("click", function () { window.print(); }); });
  $$("[data-ir-a]").forEach(function (s) { s.addEventListener("change", function () { if (s.value) window.location.href = s.getAttribute("data-ir-a") + encodeURIComponent(s.value); }); });

  // ---------- Buscador de clientes ----------
  var nBusc = 0;
  $$("[data-buscador]").forEach(function (box) {
    var cfg = leer(box, "data-buscador") || {}, clientes = cfg.clientes || [], uid = "bc" + (++nBusc);
    var sel = clientes.filter(function (c) { return c.id === cfg.inicial; })[0] || null, nuevo = null, q = "", activo = 0, abierto = false;
    var parecesTel = function (x) { var d = digitos(x); return d.length >= 4 && d.length >= x.replace(/\s/g, "").length - 3; };
    var avisar = function () { box.dispatchEvent(new CustomEvent("cliente", { bubbles: true, detail: { id: sel ? sel.id : "", nombre: sel ? sel.nombre : (nuevo ? nuevo.nombre : "") } })); };
    var resultados = function () {
      var t = q.trim(); if (!t) return [];
      var n = norm(t), d = digitos(t);
      return clientes.filter(function (c) {
        return [c.nombre, c.contacto, c.mail, c.localidad].some(function (x) { return norm(x).indexOf(n) >= 0; }) ||
          (d.length >= 3 && [c.telefono].some(function (x) { return digitos(x).indexOf(d) >= 0; }));
      }).slice(0, 6);
    };
    var elegir = function (c) { sel = c; nuevo = null; q = ""; abierto = false; render(); avisar(); };
    var crear = function () {
      var t = q.trim();
      nuevo = parecesTel(t) ? { nombre: "", telefono: t } : { nombre: t, telefono: "" };
      sel = null; q = ""; abierto = false; render(true); avisar();
    };
    var campo = function (id, name, label, val, extra) {
      return '<div class="field"><label for="' + uid + id + '">' + label + '</label><input id="' + uid + id + '" name="' + name + '" value="' + esc(val) + '"' + (extra || "") + "></div>";
    };
    function render(enfocar) {
      var h = '<input type="hidden" name="cliente_id" value="' + (sel ? sel.id : "") + '">';
      if (!sel && !nuevo) {
        h += '<div class="field buscador"><label for="' + uid + '-q">Buscá el cliente por negocio, contacto o teléfono</label>' +
          '<div class="row g10" style="flex-wrap: nowrap"><input id="' + uid + '-q" type="search" autocomplete="off" placeholder="Ej.: Kiosco El Sol o 3826 40" role="combobox" aria-expanded="false" aria-controls="' + uid + '-lista" aria-autocomplete="list" required>' +
          '<button type="button" class="btn btn-primary" style="flex: 0 0 auto" data-b-nuevo>+ Nuevo cliente</button></div>' +
          '<ul id="' + uid + '-lista" role="listbox" class="buscador-lista" hidden></ul>' +
          '<span class="muted" style="font-size: 13px" data-b-ayuda>Si no está cargado, tocá “+ Nuevo cliente”.</span></div>';
      } else {
        var c = sel;
        h += '<div class="row between center g12 cliente-elegido"><span class="stack" style="gap: 2px; min-width: 0"><b style="font-size: 16px">' + esc(c ? c.nombre : "Cliente nuevo") + "</b>" +
          '<span class="muted" style="font-size: 13.5px">' + esc(c ? ([c.contacto, c.telefono, c.localidad].filter(Boolean).join(" · ") || "Sin datos de contacto") : "Se guarda al guardar el formulario") + "</span></span>" +
          (cfg.editable ? '<button type="button" class="btn btn-sm" data-b-cambiar>Cambiar cliente</button>' : "") + "</div>";
        var tipos = (cfg.tipos || []).filter(function (t) { return lower(t) !== "otro"; });
        var selTipo = function (val) {
          var esOtro = val && tipos.indexOf(val) < 0, op = esOtro ? "Otro" : (val || "");
          var o = '<option value="">Sin definir</option>' + tipos.map(function (t) { return "<option" + (t === op ? " selected" : "") + ">" + esc(t) + "</option>"; }).join("") +
            '<option value="Otro"' + (op === "Otro" ? " selected" : "") + ">Otro (escribir cuál)</option>";
          return '<div class="field"><label for="' + uid + '-tn">Tipo de negocio</label><select id="' + uid + '-tn" name="tipo_negocio_sel" data-lista-otro>' + o + "</select></div>" +
            '<div class="field" data-otro' + (op === "Otro" ? "" : " hidden") + '><label for="' + uid + '-tno">¿Cuál?</label><input id="' + uid + '-tno" name="tipo_negocio_otro" value="' + esc(esOtro ? val : "") + '"></div>';
        };
        if (c) {
          // Cliente ya cargado: solo se piden los datos que le faltan (lo demás se cambia en su ficha).
          var faltan = "";
          if (!c.contacto) faltan += campo("-c", "contacto", "Persona de contacto", "");
          if (!c.telefono) faltan += campo("-t", "telefono", "Teléfono", "", ' type="tel"');
          if (!c.tipo_negocio) faltan += selTipo("");
          if (cfg.ubicacion && !c.direccion) faltan += campo("-d", "direccion", "Dirección", "", ' placeholder="Calle y número"');
          if (cfg.ubicacion && !c.localidad) faltan += campo("-l", "localidad", "Localidad", "", ' list="localidades-b"');
          if (faltan) h += '<div class="stack g10"><span class="muted" style="font-size: 13.5px">Le faltan estos datos. Si los sabés, completalos:</span><div class="grid-auto">' + faltan + "</div></div>";
          else if (cfg.ubicacion) h += '<span class="muted" style="font-size: 13.5px">' + esc([c.tipo_negocio, [c.direccion, c.localidad].filter(Boolean).join(", ")].filter(Boolean).join(" · ")) + "</span>";
        } else {
          h += '<div class="grid-auto">' + campo("-n", "nombre", "Nombre del negocio", nuevo.nombre, ' required placeholder="Ej.: Kiosco El Sol"') +
            campo("-c", "contacto", "Persona de contacto", "") +
            campo("-t", "telefono", "Teléfono", nuevo.telefono, ' type="tel" placeholder="+54 9 3826 ..."') + selTipo("") +
            (cfg.ubicacion ? campo("-d", "direccion", "Dirección", "", ' placeholder="Calle y número"') + campo("-l", "localidad", "Localidad", "", ' list="localidades-b"') : "") + "</div>";
        }
        h += '<datalist id="localidades-b"><option value="Chepes"><option value="Chamical"><option value="Villa Unión"><option value="Milagro"></datalist>';
      }
      box.innerHTML = h;
      $$("[data-lista-otro]", box).forEach(listaOtro);
      var input = $("#" + uid + "-q", box);
      if (input) {
        input.setCustomValidity("Elegí un cliente de la lista o creá uno nuevo.");
        input.addEventListener("input", function () { q = input.value; abierto = true; activo = 0; lista(); });
        input.addEventListener("focus", function () { abierto = true; lista(); });
        input.addEventListener("blur", function () { setTimeout(function () { abierto = false; lista(); }, 150); });
        input.addEventListener("keydown", function (e) {
          var rs = resultados(), n = q.trim() ? rs.length + 1 : 0;
          if (!n) return;
          if (e.key === "ArrowDown") { e.preventDefault(); abierto = true; activo = (activo + 1) % n; lista(); }
          else if (e.key === "ArrowUp") { e.preventDefault(); activo = (activo - 1 + n) % n; lista(); }
          else if (e.key === "Enter") { e.preventDefault(); if (activo < rs.length) elegir(rs[activo]); else crear(); }
          else if (e.key === "Escape") { abierto = false; lista(); }
        });
        $("[data-b-nuevo]", box).addEventListener("click", crear);
        if (enfocar) input.focus();
      }
      var cam = $("[data-b-cambiar]", box);
      if (cam) cam.addEventListener("click", function () { sel = null; nuevo = null; render(true); avisar(); });
      var nom = $("#" + uid + "-n", box);
      if (nom && !sel) {
        nom.addEventListener("input", function () { nuevo.nombre = nom.value; avisar(); });
        if (enfocar) (nuevo && !nuevo.nombre ? nom : $("#" + uid + "-t", box)).focus();
      }
    }
    function lista() {
      var ul = $("#" + uid + "-lista", box), input = $("#" + uid + "-q", box), ayuda = $("[data-b-ayuda]", box);
      if (!ul) return;
      var rs = resultados(), t = q.trim();
      ul.hidden = !(abierto && t);
      input.setAttribute("aria-expanded", ul.hidden ? "false" : "true");
      ayuda.textContent = t && !rs.length ? "No hay ningún cliente con esos datos. Tocá “+ Nuevo cliente”." : "Si no está cargado, tocá “+ Nuevo cliente”.";
      if (ul.hidden) { input.removeAttribute("aria-activedescendant"); return; }
      var h = rs.map(function (r, i) {
        return '<li id="' + uid + "-op-" + i + '" role="option" aria-selected="' + (activo === i) + '" data-i="' + i + '"><b>' + esc(r.nombre) + '</b><span class="muted">' + esc([r.contacto, r.telefono, r.localidad].filter(Boolean).join(" · ") || "Sin datos de contacto") + "</span></li>";
      }).join("");
      h += '<li id="' + uid + "-op-" + rs.length + '" role="option" aria-selected="' + (activo === rs.length) + '" class="crear" data-i="' + rs.length + '"><b>+ Crear cliente nuevo</b><span>' + esc(parecesTel(t) ? "con el teléfono " + t : "“" + t + "”") + "</span></li>";
      ul.innerHTML = h;
      input.setAttribute("aria-activedescendant", uid + "-op-" + activo);
      $$("li", ul).forEach(function (li) {
        var i = Number(li.getAttribute("data-i"));
        li.addEventListener("mousedown", function (e) { e.preventDefault(); if (i < rs.length) elegir(rs[i]); else crear(); });
        li.addEventListener("mouseenter", function () { activo = i; $$("li", ul).forEach(function (x) { x.setAttribute("aria-selected", x === li ? "true" : "false"); }); });
      });
    }
    render(false);
  });

  // ---------- Tableros (consultas y pedidos) con fichas arrastrables ----------
  // Click en la ficha abre el detalle. Con mouse se arrastra directo; en el celular se mantiene
  // apretada la ficha un instante y después se arrastra. Al soltarla en otra columna se guarda el estado.
  var tablero = $("[data-tablero]");
  if (tablero) {
    var errorBox = $("[data-tablero-error]");
    var evitarClick = false, activo = false;
    var contar = function () {
      $$("[data-columna]", tablero).forEach(function (col) {
        var n = $$("[data-ficha]", col).length;
        $("[data-cant]", col).textContent = n;
        $("[data-vacia]", col).hidden = n > 0;
      });
    };
    var columnaEn = function (x, y) {
      var el = document.elementFromPoint(x, y);
      return el ? el.closest("[data-columna]") : null;
    };
    var marcar = function (col) {
      $$("[data-columna]", tablero).forEach(function (c) { c.classList.toggle("sobre", c === col); });
    };
    window.addEventListener("touchmove", function (e) { if (activo) e.preventDefault(); }, { passive: false });
    tablero.addEventListener("dragstart", function (e) { if (e.target.closest && e.target.closest("[data-ficha]")) e.preventDefault(); });
    tablero.addEventListener("click", function (e) {
      if (evitarClick && e.target.closest("[data-ficha]")) { e.preventDefault(); e.stopPropagation(); }
    }, true);

    var soltar = function (ficha, origen, destino) {
      if (!destino || destino === origen) return;
      var antes = ficha.nextElementSibling;
      $("[data-lista]", destino).insertBefore(ficha, $("[data-ficha]", destino));
      contar();
      if (errorBox) errorBox.hidden = true;
      var d = new FormData();
      d.append("id", ficha.getAttribute("data-ficha"));
      d.append("estado", destino.getAttribute("data-columna"));
      var nombre = $(".ficha-nombre", ficha).textContent;
      enviarFondo(tablero.getAttribute("data-accion"), d)
        .then(function (r) { return r.json(); })
        .then(function (j) { if (!j || !j.ok) throw new Error((j && j.error) || ""); })
        .catch(function (err) {
          $("[data-lista]", origen).insertBefore(ficha, antes && antes.parentNode === $("[data-lista]", origen) ? antes : null);
          contar();
          if (errorBox) { errorBox.textContent = (err && err.message) || ("No se pudo mover " + (tablero.getAttribute("data-que") || "la ficha") + " de " + nombre + ". Probá de nuevo."); errorBox.hidden = false; }
        });
    };

    tablero.addEventListener("pointerdown", function (e) {
      var ficha = e.target.closest("[data-ficha]");
      if (!ficha || e.button !== 0) return;
      var origen = ficha.closest("[data-columna]");
      var r = ficha.getBoundingClientRect();
      var x0 = e.clientX, y0 = e.clientY, ultimo = { x: x0, y: y0 };
      var tactil = e.pointerType !== "mouse";
      var espera, scrollTimer, flotante;

      var activar = function () {
        activo = true; evitarClick = true;
        if (tactil && navigator.vibrate) navigator.vibrate(15);
        tablero.classList.add("arrastrando");
        flotante = document.createElement("div");
        flotante.className = "ficha-flotante";
        flotante.setAttribute("aria-hidden", "true");
        flotante.style.width = r.width + "px"; flotante.style.height = r.height + "px";
        flotante.appendChild(ficha.cloneNode(true));
        document.body.appendChild(flotante);
        ficha.classList.add("fantasma");
        mover_flotante();
        scrollTimer = setInterval(function () {
          var b = tablero.getBoundingClientRect();
          if (ultimo.x < b.left + 60) tablero.scrollLeft -= 14;
          else if (ultimo.x > b.right - 60) tablero.scrollLeft += 14;
          marcar(columnaEn(ultimo.x, ultimo.y));
        }, 16);
      };
      var mover_flotante = function () {
        if (flotante) flotante.style.transform = "translate(" + (ultimo.x - (x0 - r.left)) + "px," + (ultimo.y - (y0 - r.top)) + "px) rotate(2deg)";
      };
      var mover = function (ev) {
        if (ev.pointerId !== e.pointerId) return;
        ultimo = { x: ev.clientX, y: ev.clientY };
        if (!activo) {
          if (Math.hypot(ev.clientX - x0, ev.clientY - y0) <= 8) return;
          if (tactil) return terminar(); // se movió antes de mantener apretado: es un desplazamiento
          activar();
        }
        ev.preventDefault();
        mover_flotante();
        marcar(columnaEn(ev.clientX, ev.clientY));
      };
      var levantar = function (ev) {
        if (ev.pointerId !== e.pointerId) return;
        var era = activo;
        terminar();
        if (era) {
          soltar(ficha, origen, columnaEn(ev.clientX, ev.clientY));
          setTimeout(function () { evitarClick = false; }, 0);
        }
      };
      var cancelar = function (ev) { if (ev.pointerId === e.pointerId) { terminar(); evitarClick = false; } };
      var menu = function (ev) { ev.preventDefault(); };
      var terminar = function () {
        clearTimeout(espera); clearInterval(scrollTimer);
        activo = false;
        tablero.classList.remove("arrastrando");
        if (flotante) { flotante.remove(); flotante = null; }
        ficha.classList.remove("fantasma");
        marcar(null);
        window.removeEventListener("pointermove", mover);
        window.removeEventListener("pointerup", levantar);
        window.removeEventListener("pointercancel", cancelar);
        ficha.removeEventListener("contextmenu", menu);
      };
      window.addEventListener("pointermove", mover, { passive: false });
      window.addEventListener("pointerup", levantar);
      window.addEventListener("pointercancel", cancelar);
      if (tactil) { ficha.addEventListener("contextmenu", menu); espera = setTimeout(activar, 280); }
    });

    // Panel con el detalle: se abre solo y al cerrarlo vuelve al tablero sin recargar.
    var panel = $("[data-panel]");
    if (panel && panel.showModal) {
      panel.showModal();
      panel.addEventListener("click", function (e) { if (e.target === panel) panel.close(); });
      panel.addEventListener("close", function () {
        $$(".ficha.abierta", tablero).forEach(function (f) { f.classList.remove("abierta"); });
        if (history.replaceState) history.replaceState(null, "", panel.getAttribute("data-volver"));
      });
    }
  }
})();
