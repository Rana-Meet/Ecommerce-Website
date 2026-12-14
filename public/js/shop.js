/* Meet's Shop - storefront behaviour (no external libraries) */
(function () {
    'use strict';
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var money = function (n) { return '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    /* page loader */
    window.addEventListener('load', function () { var l = $('.page-loader'); if (l) { l.classList.add('done'); setTimeout(function () { l.remove(); }, 600); } });

    /* mobile nav */
    var toggle = $('.nav-toggle');
    if (toggle) toggle.addEventListener('click', function () { $('.navbar').classList.toggle('open'); });

    /* alerts close */
    $$('.alert .x').forEach(function (b) { b.addEventListener('click', function () { b.parentNode.remove(); }); });

    /* scroll reveal */
    var items = $$('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) {
            es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); } });
        }, { threshold: 0.08 });
        items.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 80 + 'ms'; io.observe(el); });
    } else { items.forEach(function (el) { el.classList.add('visible'); }); }

    /* image skeleton + fallback */
    $$('.product-image img, .cart-line .thumb img, .thumb-sm img').forEach(function (img) {
        var box = img.parentNode;
        var done = function () { box.classList.remove('skeleton'); };
        if (img.complete) done(); else { img.addEventListener('load', done); }
        img.addEventListener('error', function () {
            img.style.display = 'none'; box.classList.remove('skeleton');
            var fb = box.querySelector('.image-fallback'); if (fb) fb.style.display = 'block';
        });
    });

    /* toast */
    function toast(msg, type) {
        var box = $('#toasts'); if (!box) return;
        var t = document.createElement('div');
        t.className = 'toast ' + (type || 'ok');
        t.textContent = (type === 'err' ? '⚠️ ' : type === 'warn' ? '⚠️ ' : '✅ ') + msg;
        box.appendChild(t);
        setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 400); }, 3200);
    }
    window.shopToast = toast;

    function setCount(n) {
        $$('.cart-count').forEach(function (c) { c.textContent = n; c.classList.remove('bump'); void c.offsetWidth; c.classList.add('bump'); });
    }

    function fly(from) {
        var target = $('.cart-btn'); if (!target || !from) return;
        var a = from.getBoundingClientRect(), b = target.getBoundingClientRect();
        var el = document.createElement('div'); el.className = 'fly'; el.textContent = '🛒';
        el.style.left = a.left + a.width / 2 - 23 + 'px'; el.style.top = a.top + 'px';
        document.body.appendChild(el);
        requestAnimationFrame(function () {
            el.style.transform = 'translate(' + (b.left - a.left) + 'px,' + (b.top - a.top) + 'px) scale(.3)'; el.style.opacity = '.2';
        });
        setTimeout(function () { el.remove(); }, 850);
    }

    function post(url, method, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(Object.assign({ _method: method }, body || {})),
            credentials: 'same-origin'
        }).then(function (r) { return r.json().then(function (j) { return { status: r.status, data: j }; }); });
    }

    /* AJAX add to cart (forms fall back to normal POST without JS) */
    $$('form[data-add-cart]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = $('button[type=submit]', form); if (btn.disabled) return;
            var qtyInput = $('input[name=quantity]', form);
            var old = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
            post(form.action, 'POST', { quantity: qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1 })
                .then(function (res) {
                    var d = res.data;
                    if (res.status === 422 || res.status >= 400) { toast((d.message || 'Could not add to cart.'), 'err'); btn.innerHTML = old; btn.disabled = false; return; }
                    setCount(d.count); fly(btn);
                    toast(d.message, d.ok ? 'ok' : 'warn');
                    btn.classList.add('added'); btn.innerHTML = d.ok ? '✓ Added' : old;
                    setTimeout(function () { btn.classList.remove('added'); btn.innerHTML = old; btn.disabled = false; }, 1400);
                }).catch(function () { form.submit(); });
        });
    });

    /* cart page: quantity +/- and remove without reloading */
    var cartPage = $('[data-cart-page]');
    if (cartPage) {
        var apply = function (d) {
            setCount(d.count);
            d.lines.forEach(function (l) {
                var row = $('[data-line="' + l.id + '"]'); if (!row) return;
                $('[data-qty]', row).value = l.quantity; $('[data-line-total]', row).textContent = money(l.line_total);
            });
            var t = d.totals;
            $('[data-sum-subtotal]').textContent = money(t.subtotal);
            $('[data-sum-discount]').textContent = '− ' + money(t.discount);
            $('[data-sum-shipping]').innerHTML = t.shipping > 0 ? money(t.shipping) : '<span class="save">FREE</span>';
            $('[data-sum-total]').textContent = money(t.total);
            $('[data-sum-items]').textContent = t.items;
            var fs = $('[data-free-ship]'); if (fs) { if (t.free_shipping_left > 0) { fs.textContent = '🚚 Add ' + money(t.free_shipping_left) + ' more for FREE shipping'; fs.classList.remove('hidden'); } else { fs.classList.add('hidden'); } }
            if (!d.lines.length) location.reload();
        };
        var send = function (row, qty) {
            post(row.dataset.updateUrl, 'PATCH', { quantity: qty }).then(function (res) {
                var d = res.data;
                if (res.status >= 400) { toast(d.message || 'Update failed', 'err'); return; }
                if (!d.ok) toast(d.message, 'warn');
                if (d.quantity === 0) row.remove();
                apply(d);
            });
        };
        $$('[data-line]', cartPage).forEach(function (row) {
            var input = $('[data-qty]', row);
            $('[data-dec]', row).addEventListener('click', function () { send(row, (parseInt(input.value, 10) || 1) - 1); });
            $('[data-inc]', row).addEventListener('click', function () { send(row, (parseInt(input.value, 10) || 1) + 1); });
            input.addEventListener('change', function () { send(row, Math.max(0, parseInt(input.value, 10) || 1)); });
            $('[data-remove]', row).addEventListener('click', function (e) {
                e.preventDefault();
                post(row.dataset.removeUrl, 'DELETE').then(function (res) { row.remove(); apply(res.data); toast('Item removed', 'ok'); });
            });
        });
    }

    /* product page: quantity stepper + gallery + zoom */
    $$('.qty').forEach(function (q) {
        var i = $('input', q), max = parseInt(i.getAttribute('max'), 10) || 10;
        $('[data-dec]', q).addEventListener('click', function () { i.value = Math.max(1, (parseInt(i.value, 10) || 1) - 1); });
        $('[data-inc]', q).addEventListener('click', function () { i.value = Math.min(max, (parseInt(i.value, 10) || 1) + 1); });
    });
    var main = $('.gallery .main');
    if (main) {
        var mainImg = $('img', main);
        $$('.thumbs button').forEach(function (b) {
            b.addEventListener('click', function () {
                $$('.thumbs button').forEach(function (x) { x.classList.remove('active'); }); b.classList.add('active');
                if (mainImg) mainImg.src = b.dataset.src;
            });
        });
        main.addEventListener('mousemove', function (e) {
            if (!mainImg) return; var r = main.getBoundingClientRect();
            mainImg.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
        });
        main.addEventListener('click', function () { main.classList.toggle('zoom'); });
        main.addEventListener('mouseleave', function () { main.classList.remove('zoom'); });
    }

    /* hero slider */
    var slider = $('.hero-slider');
    if (slider) {
        var track = $('.slides', slider), slides = $$('.slide', slider), dots = $('.slider-dots', slider), idx = 0, timer;
        var go = function (n) {
            idx = (n + slides.length) % slides.length;
            track.style.transform = 'translateX(-' + idx * 100 + '%)';
            slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
            $$('button', dots).forEach(function (d, i) { d.classList.toggle('active', i === idx); });
        };
        var play = function () { clearInterval(timer); if (slides.length > 1) timer = setInterval(function () { go(idx + 1); }, 5500); };
        slides.forEach(function (s, i) { var d = document.createElement('button'); d.setAttribute('aria-label', 'Slide ' + (i + 1)); d.addEventListener('click', function () { go(i); play(); }); dots.appendChild(d); });
        var pv = $('.slider-arrow.prev', slider), nx = $('.slider-arrow.next', slider);
        if (pv) pv.addEventListener('click', function () { go(idx - 1); play(); });
        if (nx) nx.addEventListener('click', function () { go(idx + 1); play(); });
        slider.addEventListener('mouseenter', function () { clearInterval(timer); }); slider.addEventListener('mouseleave', play);
        var sx = 0; slider.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
        slider.addEventListener('touchend', function (e) { var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) { go(idx + (dx < 0 ? 1 : -1)); play(); } });
        if (slides.length < 2) { if (dots) dots.remove(); if (pv) pv.remove(); if (nx) nx.remove(); }
        go(0); play();
    }

    /* checkout: city suggestions by state; prevent double submit */
    var state = $('#state'), cityList = $('#cityList');
    if (state && cityList && window.SHOP_CITIES) {
        var fill = function () { cityList.innerHTML = ''; (window.SHOP_CITIES[state.value] || []).forEach(function (c) { var o = document.createElement('option'); o.value = c; cityList.appendChild(o); }); };
        state.addEventListener('change', fill); fill();
    }
    $$('form[data-once]').forEach(function (f) {
        f.addEventListener('submit', function () {
            var b = $('button[type=submit]', f); if (b) { setTimeout(function () { b.disabled = true; b.innerHTML = '<span class="spinner"></span> Please wait…'; }, 0); }
        });
    });
})();
