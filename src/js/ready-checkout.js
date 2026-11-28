const checkout = document.querySelector('[data-ready-checkout]');
if (checkout) {
    const method = checkout.querySelector('#ready-fulfillment');
    const address = checkout.querySelector('[data-delivery-address]');
    const cod = checkout.querySelector('input[name="payment_method"][value="cod"]');
    const card = checkout.querySelector('input[name="payment_method"][value="card"]');
    const cardBox = checkout.querySelector('[data-card-fields]');
    const button = checkout.querySelector('[data-checkout-submit]');
    const subtotal = Number(checkout.dataset.subtotal);
    const fee = Number(checkout.dataset.deliveryFee);
    const currency = new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" });

    const fields = new window.VeltraCardFields(checkout, subtotal);
    const sync = async () => {
        const delivery = method?.value === "delivery";
        if (address) {
            address.hidden = !delivery;
            address.querySelector("textarea").required = delivery;
        }
        if (cod) { cod.disabled = !delivery; if (!delivery) cod.checked = false; }
        const charge = delivery ? fee : 0;
        checkout.querySelector("[data-ready-delivery]").textContent = currency.format(charge / 100);
        checkout.querySelector("[data-ready-total]").textContent = currency.format((subtotal + charge) / 100);
        checkout.querySelector('[data-ready-payment-note]').textContent = cod?.checked ? 'Pay in cash when your order is delivered.' : (checkout.hasAttribute('data-studio-checkout') && !card ? 'Place your 3D order, then continue payment from My Orders.' : 'Enter your card details to complete payment securely.');
        cardBox.hidden = !card?.checked;
        button.textContent = card?.checked ? 'Pay now' : (checkout.hasAttribute('data-studio-checkout') ? 'Place 3D order' : 'Place order');
        fields.update(subtotal + charge);
        if (card?.checked) { try { await fields.mount(); } catch {} }
        else fields.message('');
    };

    checkout.addEventListener("change", event => {
        if (event.target === method || event.target.name === "payment_method") sync();
    });
    checkout.addEventListener('submit', event => {
        if (!card?.checked) return;
        event.preventDefault();
        if (!checkout.reportValidity()) return;
        const data = new FormData(checkout); data.set('card_action', 'prepare'); data.set('payment_method', 'card');
        fields.pay(data, window.location.href);
    });
    sync();
}

