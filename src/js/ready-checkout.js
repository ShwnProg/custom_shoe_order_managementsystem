const checkout = document.querySelector("[data-ready-checkout]");
if (checkout) {
    const method = checkout.querySelector("#ready-fulfillment");
    const address = checkout.querySelector("[data-delivery-address]");
    const cod = checkout.querySelector('input[name="payment_method"][value="cod"]');
    const subtotal = Number(checkout.dataset.subtotal);
    const fee = Number(checkout.dataset.deliveryFee);
    const currency = new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" });

    const sync = () => {
        const delivery = method?.value === "delivery";
        if (address) {
            address.hidden = !delivery;
            address.querySelector("textarea").required = delivery;
        }
        cod.disabled = !delivery;
        if (!delivery) cod.checked = false;
        const charge = delivery ? fee : 0;
        checkout.querySelector("[data-ready-delivery]").textContent = currency.format(charge / 100);
        checkout.querySelector("[data-ready-total]").textContent = currency.format((subtotal + charge) / 100);
        checkout.querySelector("[data-ready-payment-note]").textContent = cod.checked
            ? "Pay in cash when your order is delivered."
            : "GCash and card orders are saved as awaiting payment until online payments are enabled.";
    };

    checkout.addEventListener("change", event => {
        if (event.target === method || event.target.name === "payment_method") sync();
    });
    sync();
}

