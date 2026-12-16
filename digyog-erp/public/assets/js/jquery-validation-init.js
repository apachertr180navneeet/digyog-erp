/* ==========================================================================
   DIGYOG ERP — Global jQuery Validation (Replaces native HTML5 tooltips)
   Bootstrap 5.3 Enterprise Blue Error Styling
   ========================================================================== */

(function ($) {
  if (!$ || !$.fn.validate) return;

  function labelFor($el) {
    const id = $el.attr("id");
    let text = "";
    if (id) {
      text = $('label[for="' + id + '"]').first().text();
    }
    if (!text) {
      text = $el.closest("div[class*='col-'], .mb-3, .modal-body").find("label").first().text();
    }
    if (!text) {
      text = $el.attr("placeholder") || $el.attr("name") || "this field";
    }
    return text.replace(/\*/g, "").replace(/\s+/g, " ").trim().toLowerCase();
  }

  // Override default messages nicely
  $.extend($.validator.messages, {
    required: function (param, el) {
      return "Please enter " + labelFor($(el)) + ".";
    },
    email: "Please enter a valid email address.",
    number: "Please enter a valid number.",
    minlength: $.validator.format("Please enter at least {0} characters."),
    maxlength: $.validator.format("Please enter no more than {0} characters."),
    equalTo: "Passwords do not match.",
    min: $.validator.format("Value must be at least {0}."),
    max: $.validator.format("Value must not exceed {0}."),
  });

  function attachValidation() {
    $("form").each(function () {
      const $form = $(this);
      const method = ($form.attr("method") || "GET").toUpperCase();

      // Skip GET search/filter forms, logout, delete, and quick toggle buttons
      if (method === "GET") return;
      if ($form.attr("data-confirm") || ($form.attr("onsubmit") && $form.attr("onsubmit").includes("confirm("))) return;
      if ($form.find("input, select, textarea").not("[type=hidden]").length === 0) return;

      // Skip forms already initialized or opted out
      if ($form.data("validator") || $form.hasClass("no-jq-validate")) return;

      // Disable native browser tooltip bubble
      $form.attr("novalidate", "novalidate");

      const rules = {};
      if ($form.find("#password_confirmation").length && $form.find("#password").length) {
        rules.password_confirmation = { equalTo: "#password" };
      }

      $form.validate({
        ignore: ":hidden:not(.validate-hidden)",
        errorElement: "div",
        errorClass: "is-invalid",
        validClass: "is-valid",
        rules: rules,
        errorPlacement: function (error, element) {
          error.addClass("invalid-feedback d-block fs-12 mt-1 fw-500");
          const $group = element.closest(".input-group, .pw-field-wrap, .input-wrap");
          if ($group.length) {
            error.insertAfter($group);
          } else {
            error.insertAfter(element);
          }
        },
        highlight: function (element) {
          $(element).addClass("is-invalid").removeClass("is-valid");
        },
        unhighlight: function (element) {
          $(element).removeClass("is-invalid");
        },
        invalidHandler: function (event, validator) {
          if (validator.errorList.length) {
            const firstEl = validator.errorList[0].element;
            firstEl.scrollIntoView({ behavior: "smooth", block: "center" });
            window.showToast?.("Please check the highlighted required fields.", "warning");
          }
        }
      });
    });
  }

  $(document).ready(attachValidation);
  // Re-attach inside Bootstrap modals whenever opened
  $(document).on("shown.bs.modal", attachValidation);
})(window.jQuery);
