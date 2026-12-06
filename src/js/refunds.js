(() => {
  function update(form) {
    const action = form.querySelector("[data-refund-action]")?.value;
    form.querySelectorAll("[data-refund-for]").forEach((section) => {
      const active = section.dataset.refundFor === action;
      section.hidden = !active;
      section.querySelectorAll("input,select,textarea").forEach((input) => {
        input.disabled = !active;
      });
    });
  }
  document.querySelectorAll("[data-refund-review]").forEach(update);
  if (document.documentElement.dataset.refundEvents) return;
  document.documentElement.dataset.refundEvents = "true";
  document.addEventListener("change", (event) => {
    const form = event.target.closest("[data-refund-review]");
    if (form && event.target.matches("[data-refund-action]")) update(form);
    const input = event.target;
    if (input.matches('.refund-form input[type="file"]')) {
      const files = Array.from(input.files || []);
      input.setCustomValidity(
        files.length > 3
          ? "Choose up to three photos."
          : files.some((file) => file.size > 2 * 1024 * 1024)
            ? "Each photo must be 2 MB or smaller."
            : "",
      );
    }
  });
  document.addEventListener("submit", (event) => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches(".refund-form")) return;
    if (form.getAttribute("aria-busy") === "true") {
      event.preventDefault();
      return;
    }
    const button = event.submitter;
    if (button?.name) {
      const input = document.createElement("input");
      input.type = "hidden";
      input.name = button.name;
      input.value = button.getAttribute("value") ?? button.value;
      input.dataset.refundSubmitter = "true";
      form.append(input);
    }
    form.setAttribute("aria-busy", "true");
    form.querySelectorAll("button").forEach((control) => {
      control.disabled = true;
    });
    if (button) {
      button.dataset.refundLabel = button.textContent;
      button.textContent = "Saving…";
    }
  });
  window.addEventListener("pageshow", () => {
    document
      .querySelectorAll('.refund-form[aria-busy="true"]')
      .forEach((form) => {
        form.removeAttribute("aria-busy");
        form
          .querySelectorAll("[data-refund-submitter]")
          .forEach((input) => input.remove());
        form.querySelectorAll("button").forEach((button) => {
          button.disabled = false;
          if (button.dataset.refundLabel)
            button.textContent = button.dataset.refundLabel;
        });
      });
  });
})();
