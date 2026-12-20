/* Laurel Smile Gallery: the treatment menu, the step-by-step pop-up and the photo viewer. No libraries. */
(function () {
  "use strict";

  var cases = {};
  document.querySelectorAll(".lsg-data").forEach(function (el) {
    try {
      var d = JSON.parse(el.textContent);
      Object.keys(d).forEach(function (k) { cases[k] = d[k]; });
    } catch (e) { /* leave the gallery without pop-ups rather than break the page */ }
  });

  var esc = function (s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  };
  var X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
  var PREV = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
  var NEXT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';

  // Treatment menu: each option's value is the address of that view
  document.querySelectorAll(".lsg-select").forEach(function (sel) {
    sel.addEventListener("change", function () { if (sel.value) window.location.href = sel.value; });
  });

  // Pop-up and viewer are made once and added to the page the first time they are needed
  var dlg, inner, lb, openCase = null;
  var lbList = [], lbTitle = "", lbIndex = 0;

  function makeDialogs() {
    if (dlg) return;
    dlg = document.createElement("dialog");
    dlg.className = "lsg-dialog lsg-case";
    dlg.setAttribute("aria-labelledby", "lsg-case-title");
    dlg.innerHTML = '<div class="lsg-case-inner"></div>';
    inner = dlg.firstChild;
    document.body.appendChild(dlg);
    dlg.addEventListener("click", function (e) {
      if (e.target === dlg || e.target.closest("[data-lsg-close]")) { dlg.close(); return; }
      var o = e.target.closest("[data-lsg-open]");
      if (o && openCase) openViewer(openCase.steps.map(stepPhoto), openCase.title, Number(o.getAttribute("data-lsg-open")));
    });

    lb = document.createElement("dialog");
    lb.className = "lsg-dialog lsg-lightbox";
    lb.setAttribute("aria-label", "Photo viewer");
    lb.innerHTML =
      '<div class="lsg-lb"><div class="lsg-lb-top"><span class="lsg-count"></span>' +
      '<button type="button" class="lsg-close" data-lsg-lb-close aria-label="Close">' + X + "</button></div>" +
      '<div class="lsg-lb-stage"><button type="button" class="lsg-arrow" data-lsg-prev aria-label="Previous photo">' + PREV + "</button>" +
      '<img alt=""><button type="button" class="lsg-arrow" data-lsg-next aria-label="Next photo">' + NEXT + "</button></div>" +
      '<div class="lsg-lb-caption"></div></div>';
    document.body.appendChild(lb);
    lb.addEventListener("click", function (e) {
      if (e.target.closest("[data-lsg-prev]")) return showPhoto(lbIndex - 1);
      if (e.target.closest("[data-lsg-next]")) return showPhoto(lbIndex + 1);
      if (e.target.closest("[data-lsg-lb-close]") || e.target === lb || e.target.classList.contains("lsg-lb-stage")) lb.close();
    });
    lb.addEventListener("keydown", function (e) {
      if (e.key === "ArrowLeft") showPhoto(lbIndex - 1);
      if (e.key === "ArrowRight") showPhoto(lbIndex + 1);
    });
  }

  function stepPhoto(st) { return { img: st.full || st.thumb, caption: st.caption }; }

  function teethHtml(c) {
    return c.teeth.map(function (t) {
      var m = /^(#?\d+)\s+(.*)$/.exec(t);
      return m ? "<span><b>" + esc(m[1]) + "</b>" + esc(m[2]) + "</span>" : "<span>" + esc(t) + "</span>";
    }).join("");
  }

  function openCaseView(c) {
    makeDialogs();
    openCase = c;
    var s = c.story || {};
    var beats = [["Before", s.before, ""], ["What it's often like", s.feeling, " lsg-feel"], ["What we did", s.treatment, ""], ["After", s.after, ""]]
      .filter(function (b) { return b[1]; });
    var idx = function (id) {
      for (var i = 0; i < c.steps.length; i++) if (c.steps[i].id === id) return i;
      return -1;
    };
    var side = function (photo, id, word) {
      if (!photo.large) return "";
      var i = idx(id);
      return '<div class="lsg-side"><button type="button" class="lsg-photo"' + (i >= 0 ? ' data-lsg-open="' + i + '"' : "") +
        ' aria-label="Enlarge the ' + word.toLowerCase() + ' photo"><img src="' + esc(photo.large) + '" alt="' + word + ' photo"></button>' +
        '<span class="lsg-label">' + word + "</span></div>";
    };
    var pair = side(c.before, c.beforeId, "Before") + side(c.after, c.afterId, "After");
    inner.innerHTML =
      '<div class="lsg-case-head"><div class="lsg-grow"><div class="lsg-kind">' + esc(c.treatment) + "</div>" +
      '<h2 id="lsg-case-title">' + esc(c.title) + "</h2></div>" +
      '<button type="button" class="lsg-close" data-lsg-close aria-label="Close">' + X + "</button></div>" +
      '<div class="lsg-case-body">' +
      (c.teeth.length ? '<div class="lsg-teeth">' + teethHtml(c) + "</div>" : "") +
      (pair ? '<div class="lsg-compare' + (c.before.large && c.after.large ? "" : " lsg-single") + '">' + pair + "</div>" : "") +
      (beats.length ? '<div class="lsg-story">' + beats.map(function (b) {
        return '<div class="lsg-beat' + b[2] + '"><h3>' + b[0] + "</h3><p>" + esc(b[1]) + "</p></div>";
      }).join("") + "</div>" : "") +
      '<div class="lsg-journey"><h3>The journey, step by step</h3><div class="lsg-steps">' +
      c.steps.map(function (st, i) {
        return '<button type="button" class="lsg-step" data-lsg-open="' + i + '" aria-label="Photo ' + (i + 1) + ": " + esc(st.caption) + '">' +
          '<span class="lsg-photo"><span class="lsg-num">' + (i + 1) + '</span><img src="' + esc(st.thumb) + '" alt="" loading="lazy"></span>' +
          "<p>" + esc(st.caption) + "</p></button>";
      }).join("") +
      "</div></div></div>";
    dlg.showModal();
    dlg.scrollTop = 0;
  }

  function showPhoto(i) {
    lbIndex = Math.max(0, Math.min(lbList.length - 1, i));
    var st = lbList[lbIndex];
    var img = lb.querySelector(".lsg-lb-stage img");
    img.src = st.img;
    img.alt = st.caption;
    lb.querySelector(".lsg-lb-caption").textContent = st.caption;
    lb.querySelector(".lsg-count").textContent = lbTitle + " · " + (lbIndex + 1) + " of " + lbList.length;
    lb.querySelector("[data-lsg-prev]").disabled = lbIndex === 0;
    lb.querySelector("[data-lsg-next]").disabled = lbIndex === lbList.length - 1;
  }

  function openViewer(list, title, i) {
    makeDialogs();
    if (!list.length) return;
    lbList = list;
    lbTitle = title;
    showPhoto(i);
    lb.showModal();
  }

  // A case with steps opens the pop-up; a before-and-after-only case opens the photo viewer
  document.addEventListener("click", function (e) {
    var b = e.target.closest(".lsg [data-lsg-case]");
    if (!b) return;
    var c = cases[b.getAttribute("data-lsg-case")];
    if (!c) return;
    if (c.steps && c.steps.length) return openCaseView(c);
    var list = [];
    if (c.before.full) list.push({ img: c.before.full, caption: "Before" });
    if (c.after.full) list.push({ img: c.after.full, caption: "After" });
    openViewer(list, c.title, b.getAttribute("data-lsg-side") === "after" && list.length > 1 ? 1 : 0);
  });
})();
