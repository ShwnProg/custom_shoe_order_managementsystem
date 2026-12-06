(() => {
    let stripeScript;
    function loadStripe() {
        if (window.Stripe) return Promise.resolve();
        if (!stripeScript) stripeScript = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://js.stripe.com/v3/'; script.async = true;
            const timer = setTimeout(() => reject(new Error('Unable to load secure card fields. Check your connection and reload.')), 15000);
            script.onload = () => { clearTimeout(timer); resolve(); };
            script.onerror = () => { clearTimeout(timer); reject(new Error('Unable to load secure card fields. Check your connection and reload.')); };
            document.head.append(script);
        });
        return stripeScript;
    }
    window.VeltraCardFields = class {
        constructor(form, amount) {
            this.form = form; this.amount = amount; this.error = form.querySelector('[data-card-error]');
            this.loading=document.createElement('p');this.loading.className='ready-payment-note';this.loading.setAttribute('role','status');this.loading.textContent='Loading secure card fields…';this.loading.hidden=true;
            form.querySelector('[data-card-element]')?.insertAdjacentElement('beforebegin',this.loading);
        }
        message(text) { if(this.form.querySelector('input[name="payment_method"]')&&!this.form.querySelector('input[name="payment_method"][value="card"]:checked'))text=''; this.error.textContent = text || ''; this.error.hidden = !text;if(text)this.loading.hidden=true; }
        async mount() {
            if (this.elements) return;
            if (this.mounting) return this.mounting;
            this.mounting = (async () => {
                this.loading.hidden=false;
                if (!this.form.dataset.stripeKey) throw new Error('Card payments are temporarily unavailable.');
                await loadStripe();
                this.stripe = window.Stripe(this.form.dataset.stripeKey);
                this.elements = this.stripe.elements({ mode: 'payment', amount: this.amount, currency: 'php', paymentMethodTypes: ['card'],
                    appearance: { theme: 'stripe', variables: { colorPrimary: '#191919', colorText: '#191919', colorBackground: '#ffffff', borderRadius: '0px', fontFamily: 'Arial, sans-serif', spacingUnit: '4px' } } });
                // VELTRA owns the Card/COD choice; Stripe only collects card details.
                this.element = this.elements.create('payment', { layout: 'tabs', wallets: { applePay: 'never', googlePay: 'never', link: 'never' } });
                this.element.on?.('loaderror', () => this.message('Secure card fields could not be loaded. Check your connection and reload.'));
                this.element.on?.('ready',()=>{this.loading.hidden=true;});
                this.element.mount(this.form.querySelector('[data-card-element]'));
                if(!this.element.on)this.loading.hidden=true;
            })();
            try { await this.mounting; } catch (error) { this.element?.destroy?.(); this.element = null; this.mounting = null; this.elements = null; this.message(error.message); throw error; }
        }
        update(amount) { this.amount = amount; if (this.elements) this.elements.update({ amount }); }
        async pay(data, endpoint) {
            if (this.busy) return;
            this.busy = true; this.message('');
            const button = this.form.querySelector('[type="submit"]'); const label = button.textContent;
            button.disabled = true; button.textContent = 'Processing payment...';
            let locked = false;
            try {
                await this.mount();
                const validation = await this.elements.submit();
                if (validation.error) throw new Error(validation.error.message);
                this.form.querySelectorAll('[name]').forEach(input => { input.inert = true; });
                let response;
                try {
                    response = await fetch(endpoint, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } });
                } catch {
                    throw new Error('Unable to connect. Check your connection, then retry from this order.');
                }
                if (response.status === 401) throw new Error('Your session expired. Sign in again, then open this order to continue.');
                if (response.redirected || !(response.headers.get('content-type') || '').toLowerCase().includes('application/json')) {
                    throw new Error('Payment could not be prepared. Reload this page and retry from this order.');
                }
                let result;
                try { result = await response.json(); } catch {
                    throw new Error('Payment could not be prepared. Reload this page and retry from this order.');
                }
                if (!result || typeof result !== 'object' || Array.isArray(result)) throw new Error('Invalid payment response. Reload this page before retrying.');
                locked = Boolean(result.order_url);
                this.orderUrl = result.order_url;
                if (!response.ok || result.error) throw new Error(result.error || 'Payment could not be prepared. Please retry.');
                if (typeof result.client_secret !== 'string' || !result.client_secret || typeof result.return_url !== 'string' || !result.return_url) {
                    throw new Error('Payment could not be prepared. Reload this page and retry from this order.');
                }
                this.form.querySelectorAll('[name]').forEach(input => { input.inert = true; });
                const confirmation = await this.stripe.confirmPayment({ elements: this.elements, clientSecret: result.client_secret,
                    confirmParams: { return_url: result.return_url }, redirect: 'if_required' });
                if (confirmation.error) throw new Error(confirmation.error.message);
                window.location.assign(result.return_url);
            } catch (error) {
                this.message(error.message || 'Payment could not be completed. Please retry.');
                if (this.orderUrl && new URL(this.orderUrl, location.href).origin === location.origin) {
                    const link = document.createElement('a'); link.href = this.orderUrl; link.textContent = 'Open your order';
                    this.error.append(document.createTextNode(' '), link);
                }
            }
            finally { if (!locked) this.form.querySelectorAll('[name]').forEach(input => { input.inert = false; }); button.disabled = false; button.textContent = label; this.busy = false; }
        }
    };
    document.querySelectorAll('[data-order-card-form]').forEach(form => {
        const fields = new window.VeltraCardFields(form, Number(form.dataset.amount));
        const opener = form.querySelector('[data-open-card]');
        opener.addEventListener('click', async () => {
            form.querySelector('[data-card-fields]').hidden = false; opener.hidden = true;
            form.querySelector('[type="submit"]').hidden = false;
            try { await fields.mount(); } catch { opener.hidden = false; }
        });
        // A named input such as action can shadow HTMLFormElement.action.
        form.addEventListener('submit', event => { event.preventDefault(); fields.pay(new FormData(form), form.getAttribute('action')); });
    });
})();
