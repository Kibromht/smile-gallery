/* Laurel Smile Gallery dashboard: photo pickers and step list on the case editor, and the one-click import. */
(function ($) {
  "use strict";

  // ---- Case editor ----
  function number() {
    $(".lsg-steps .lsg-step").each(function (i) { $(this).find(".lsg-num").text(i + 1); });
  }

  $(document).on("click", ".lsg-photo-field .lsg-choose", function () {
    var field = $(this).closest(".lsg-photo-field");
    var frame = wp.media({ title: "Choose a photo", library: { type: "image" }, multiple: false, button: { text: "Use this photo" } });
    frame.on("select", function () {
      var a = frame.state().get("selection").first().toJSON();
      var src = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
      field.find("input[type=hidden]").val(a.id);
      field.find(".lsg-preview").attr("src", src).prop("hidden", false);
    });
    frame.open();
  });

  $(document).on("click", ".lsg-photo-field .lsg-clear", function () {
    var field = $(this).closest(".lsg-photo-field");
    field.find("input[type=hidden]").val(0);
    field.find(".lsg-preview").attr("src", "").prop("hidden", true);
  });

  $(document).on("click", "#lsg-add-steps", function () {
    var frame = wp.media({ title: "Choose step photos (in order)", library: { type: "image" }, multiple: "add", button: { text: "Add these steps" } });
    frame.on("select", function () {
      var tpl = document.getElementById("lsg-step-template");
      frame.state().get("selection").each(function (att) {
        var a = att.toJSON();
        var row = $(tpl.content.cloneNode(true)).children(".lsg-step");
        row.find("input[type=hidden]").val(a.id);
        row.find("img").attr("src", (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url);
        row.find("input[type=text]").val(a.caption || "");
        $(".lsg-steps").append(row);
      });
      number();
    });
    frame.open();
  });

  $(document).on("click", ".lsg-step .lsg-up", function () {
    var row = $(this).closest(".lsg-step");
    row.prev(".lsg-step").before(row);
    number();
  });
  $(document).on("click", ".lsg-step .lsg-down", function () {
    var row = $(this).closest(".lsg-step");
    row.next(".lsg-step").after(row);
    number();
  });
  $(document).on("click", ".lsg-step .lsg-remove", function () {
    $(this).closest(".lsg-step").remove();
    number();
  });
  $(number);

  // ---- One-click import: one case per request, so a slow host never times out ----
  $(document).on("click", "#lsg-import", function () {
    var btn = $(this);
    var ids = btn.data("cases") || [];
    var nonce = btn.data("nonce");
    var out = $("#lsg-progress");
    var added = 0, skipped = 0, failed = [];
    btn.prop("disabled", true);

    function next(i) {
      if (i >= ids.length) {
        btn.prop("disabled", false).text("Import again (adds only what is missing)");
        out.html(
          "<strong>Done.</strong> " + added + " cases added, " + skipped + " already there" +
          (failed.length ? ", " + failed.length + " could not be added (" + failed.join(", ") + "). Press the button again to retry them." : ".") +
          ' <a href="edit.php?post_type=lsg_case">See all cases</a>'
        );
        return;
      }
      out.text("Adding case " + (i + 1) + " of " + ids.length + " and its photos…");
      $.post(ajaxurl, { action: "lsg_import_case", case: ids[i], _ajax_nonce: nonce })
        .done(function (r) {
          if (r && r.success) {
            if (r.data === "added") { added++; } else { skipped++; }
            $("#lsg-done").text((Number($("#lsg-done").data("start")) || 0) + added);
          } else {
            failed.push(ids[i]);
          }
        })
        .fail(function () { failed.push(ids[i]); })
        .always(function () { next(i + 1); });
    }
    next(0);
  });
})(jQuery);
