document.addEventListener('DOMContentLoaded', () => {

    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const localISO = (d = new Date()) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    /* ===== 1. SHARED: NAVBAR, REVEAL, FOOTER ===== */
    const navbar = $('navbar');
    const menuBtn = $('mobile-menu');
    const navMenu = $('nav-menu');

    const onScroll = () => navbar && navbar.classList.toggle('scrolled', window.scrollY > 50);
    window.addEventListener('scroll', onScroll);
    onScroll();

    if (menuBtn && navMenu) {
        const setMenu = (open) => {
            navMenu.classList.toggle('active', open);
            menuBtn.setAttribute('aria-expanded', open);
            menuBtn.querySelector('i').className = open ? 'fas fa-times' : 'fas fa-bars';
        };
        menuBtn.addEventListener('click', () => setMenu(!navMenu.classList.contains('active')));
        navMenu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setMenu(false)));
    }

    const revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries, o) => {
            entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('active'); o.unobserve(e.target); } });
        }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });
        revealEls.forEach(el => obs.observe(el));
    } else {
        revealEls.forEach(el => el.classList.add('active'));
    }

    const yearEl = $('currentYear');
    if (yearEl) yearEl.textContent = new Date().getFullYear();

    /* ===== 2. PEMESANAN (COD/QRIS + PICKUP/DELIVERY) ===== */
    const orderForm = $('orderForm');
    if (orderForm) {
        const basePrice = parseInt($('product-price').dataset.price, 10);
        const qtyInput = $('orderQty');
        const dateInput = $('orderDate');
        const feedback = $('orderFeedback');
        const resultActions = $('orderResultActions');
        const waInput = $('orderWA');
        const addressGroup = $('addressGroup');
        const addressInput = $('orderAddress');
        const qrisBox = $('qrisBox');
        const proofInput = $('paymentProof');
        const fmt = (n) => `Rp${n.toLocaleString('id-ID')}`;

        waInput.addEventListener('input', () => {
            waInput.value = waInput.value.replace(/\D/g, '');
        });

        dateInput.min = localISO();

        const getDelivery = () => document.querySelector('input[name="delivery_method"]:checked')?.value || 'pickup';
        const getPayment = () => document.querySelector('input[name="payment_method"]:checked')?.value || 'cod';

        const setErr = (id, msg) => {
            const el = orderForm.querySelector(`.error-msg[data-for="${id}"]`);
            const input = $(id);
            if (el) {
                el.textContent = msg;
                el.classList.toggle('show', !!msg);
            }
            if (input) input.classList.toggle('invalid', !!msg);
        };

        const syncRadioVisuals = () => {
            document.querySelectorAll('.radio-card').forEach(card => {
                const radio = card.querySelector('input[type="radio"]');
                card.classList.toggle('selected', radio && radio.checked);
            });
            const isDelivery = getDelivery() === 'delivery';
            addressGroup.style.display = isDelivery ? 'block' : 'none';
            if (!isDelivery) setErr('orderAddress', '');

            const isQris = getPayment() === 'qris';
            qrisBox.classList.toggle('active', isQris);
            if (!isQris) setErr('paymentProof', '');
        };

        const refresh = () => {
            const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
            const totalFormatted = fmt(basePrice * qty);
            $('totalPrice').textContent = totalFormatted;
            if ($('qrisTotal')) $('qrisTotal').textContent = totalFormatted;
            $('sumQty').textContent = qty;
            $('sumDelivery').textContent = getDelivery() === 'delivery' ? 'Diantar Kurir' : 'Ambil di Tempat';
            $('sumPayment').textContent = getPayment() === 'qris' ? 'QRIS Digital' : 'Tunai / COD (PO)';
            $('sumDate').textContent = dateInput.value
                ? new Date(dateInput.value + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
                : '-';
        };

        document.querySelectorAll('input[name="delivery_method"], input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', () => {
                syncRadioVisuals();
                refresh();
            });
        });

        $('btn-minus').addEventListener('click', () => {
            if (parseInt(qtyInput.value, 10) > 1) { qtyInput.value = parseInt(qtyInput.value, 10) - 1; refresh(); }
        });
        $('btn-plus').addEventListener('click', () => { qtyInput.value = parseInt(qtyInput.value, 10) + 1; refresh(); });
        dateInput.addEventListener('change', refresh);

        orderForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const name = $('orderName').value.trim();
            const wa = waInput.value.replace(/[\s-]/g, '');
            const qty = parseInt(qtyInput.value, 10);
            const delivery = getDelivery();
            const payment = getPayment();
            let ok = true;

            setErr('orderName', '');
            setErr('orderWA', '');
            setErr('orderDate', '');
            setErr('orderAddress', '');
            setErr('paymentProof', '');

            if (name.length < 2) { setErr('orderName', 'Masukkan nama lengkap.'); ok = false; }
            if (!/^(\+62|62|0)8\d{7,12}$/.test(wa)) { setErr('orderWA', 'Nomor WhatsApp tidak valid. Contoh: 081234567890.'); ok = false; }
            if (delivery === 'delivery' && addressInput.value.trim().length < 5) {
                setErr('orderAddress', 'Masukkan alamat lengkap pengantaran.');
                ok = false;
            }
            if (!dateInput.value) { setErr('orderDate', 'Pilih tanggal pengambilan/pengantaran.'); ok = false; }
            else if (dateInput.value < localISO()) { setErr('orderDate', 'Tanggal tidak boleh sebelum hari ini.'); ok = false; }
            if (payment === 'qris' && (!proofInput.files || proofInput.files.length === 0)) {
                setErr('paymentProof', 'Wajib unggah bukti pembayaran QRIS.');
                ok = false;
            }
            if (!(qty >= 1)) ok = false;
            if (!ok) return;

            const formData = new FormData();
            formData.append('name', name);
            formData.append('wa', wa);
            formData.append('qty', qty);
            formData.append('delivery_method', delivery);
            formData.append('delivery_address', addressInput.value.trim());
            formData.append('date', dateInput.value);
            formData.append('payment_method', payment);
            formData.append('notes', $('orderNotes').value.trim());
            if (payment === 'qris' && proofInput.files[0]) {
                formData.append('payment_proof', proofInput.files[0]);
            }

            const submitBtn = orderForm.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            feedback.textContent = 'Memproses pesanan & menyimpan data...';
            feedback.className = 'feedback-msg';
            resultActions.innerHTML = '';

            fetch('proses_pemesanan.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                if (data.status === 'success') {
                    feedback.textContent = data.message;
                    feedback.className = 'feedback-msg feedback-success';
                    $('orderStatus').innerHTML = `Pesanan berhasil tercatat dengan kode <strong style="color:var(--color-orange);">${esc(data.order_code)}</strong>. Simpan struk Anda untuk melacak progres pesanan.`;

                    resultActions.innerHTML = `
                        <a href="${esc(data.receipt_url)}" target="_blank" class="btn btn-receipt btn-full">
                            <i class="fas fa-receipt"></i> LIHAT & CETAK STRUK PEMBAYARAN
                        </a>
                        <a href="${esc(data.track_url)}" class="btn btn-secondary btn-full" style="border-color:#191919; color:#191919;">
                            <i class="fas fa-shipping-fast"></i> LACAK STATUS PESANAN
                        </a>
                        <a href="${esc(data.wa_link)}" target="_blank" class="btn btn-primary btn-full">
                            <i class="fab fa-whatsapp"></i> KONFIRMASI VIA WHATSAPP
                        </a>
                    `;

                    orderForm.reset();
                    qtyInput.value = 1;
                    syncRadioVisuals();
                    refresh();
                } else {
                    feedback.textContent = data.message;
                    feedback.className = 'feedback-msg feedback-error';
                }
            })
            .catch(err => {
                submitBtn.disabled = false;
                feedback.textContent = 'Gagal menghubungi server. Pastikan server berjalan.';
                feedback.className = 'feedback-msg feedback-error';
                console.error(err);
            });
        });

        syncRadioVisuals();
        refresh();
    }

    /* ===== 3. TESTIMONI ===== */
    const reviewForm = $('reviewForm');
    if (reviewForm) {
        let reviewsData = [];
        const stars = (n) => Array.from({ length: 5 }, (_, i) => `<i class="${i < n ? 'fas' : 'far'} fa-star"></i>`).join('');
        const starInput = $('starInput').querySelectorAll('i');
        const ratingInput = $('reviewRating');
        const ratingError = $('ratingError');

        const loadTestimonials = () => {
            fetch('get_testimoni.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    reviewsData = data.data;
                    renderSummary();
                    renderList();
                }
            }).catch(e => console.error("Gagal memuat ulasan:", e));
        };

        starInput.forEach(star => star.addEventListener('click', () => {
            const val = parseInt(star.dataset.value, 10);
            ratingInput.value = val;
            ratingError.style.display = 'none';
            starInput.forEach(s => s.classList.toggle('active', parseInt(s.dataset.value, 10) <= val));
        }));

        const renderSummary = () => {
            const total = reviewsData.length;
            $('totalReviewsCount').textContent = total;
            const counts = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
            let sum = 0;
            reviewsData.forEach(r => {
                sum += parseInt(r.rating, 10);
                counts[r.rating]++;
            });
            const avg = total ? sum / total : 0;
            $('avgRatingNum').textContent = avg.toFixed(1);
            $('avgStarsDisplay').innerHTML = stars(Math.round(avg));
            $('ratingDistribution').innerHTML = [5, 4, 3, 2, 1].map(i => {
                const pct = total ? (counts[i] / total) * 100 : 0;
                return `<div class="dist-row"><span>${i} <i class="fas fa-star" style="color:#ccc;font-size:.8rem"></i></span>
                    <div class="dist-bar"><div class="dist-fill" style="width:${pct}%"></div></div><span>${counts[i]}</span></div>`;
            }).join('');
        };

        const renderList = () => {
            const reviewItems = $('reviewItems');
            if (reviewsData.length === 0) {
                reviewItems.innerHTML = "<p style='text-align:center; color:#888;'>Belum ada ulasan yang disetujui. Jadilah yang pertama!</p>";
                return;
            }
            reviewItems.innerHTML = reviewsData.map(r => `
                <div class="review-card">
                    <div class="review-card-header"><span class="review-author">${esc(r.customer_name)}</span><span class="review-date">${esc(r.date)}</span></div>
                    <div class="review-stars">${stars(r.rating)}</div>
                    <p class="review-comment">${esc(r.message)}</p>
                </div>`).join('');
        };

        reviewForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const name = $('reviewerName').value.trim();
            const comment = $('reviewComment').value.trim();
            const hideNameCheckbox = $('hideName');
            const isAnonymous = (hideNameCheckbox && hideNameCheckbox.checked) ? 1 : 0;

            if (!ratingInput.value) { ratingError.style.display = 'block'; return; }
            if (!name || !comment) { reviewForm.reportValidity(); return; }

            const submitBtn = reviewForm.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'MENGIRIM...';

            const fd = new FormData();
            fd.append('name', name);
            fd.append('rating', ratingInput.value);
            fd.append('comment', comment);
            fd.append('is_anonymous', isAnonymous);

            fetch('proses_testimoni.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.textContent = 'KIRIM ULASAN';
                alert(data.message);
                if (data.status === 'success') {
                    reviewForm.reset();
                    ratingInput.value = '';
                    starInput.forEach(s => s.classList.remove('active'));
                    if (hideNameCheckbox) hideNameCheckbox.checked = false;
                    loadTestimonials();
                }
            })
            .catch(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = 'KIRIM ULASAN';
                alert("Gagal menghubungi server.");
            });
        });

        loadTestimonials();
    }

    /* ===== 4. ULASAN BINTANG 5 DI BERANDA ===== */
    const homeReviewContainer = $('homeReviewItems');
    if (homeReviewContainer) {
        const stars = (n) => Array.from({ length: 5 }, (_, i) => `<i class="${i < n ? 'fas' : 'far'} fa-star" style="color: var(--color-orange);"></i>`).join('');

        fetch('get_testimoni.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.data.length > 0) {
                    const topReviews = data.data.filter(r => parseInt(r.rating, 10) === 5).slice(0, 3);
                    if (topReviews.length > 0) {
                        homeReviewContainer.innerHTML = topReviews.map(r => `
                            <div style="background: var(--color-white); padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); flex: 1; min-width: 280px; max-width: 350px; text-align: left; border-top: 4px solid var(--color-orange);">
                                <div style="margin-bottom: 1rem; font-size: 1.2rem;">${stars(r.rating)}</div>
                                <p style="font-size: 1rem; color: var(--color-dark-gray); margin-bottom: 1.5rem; font-style: italic; line-height: 1.6;">"${esc(r.message)}"</p>
                                <h4 style="font-family: var(--font-heading); letter-spacing: 1px; margin: 0; color: var(--color-black);">- ${esc(r.customer_name)}</h4>
                            </div>
                        `).join('');
                    } else {
                        homeReviewContainer.innerHTML = "<p style='color: #888;'>Belum ada ulasan bintang 5 untuk ditampilkan.</p>";
                    }
                } else {
                    homeReviewContainer.innerHTML = "<p style='color: #888;'>Belum ada ulasan.</p>";
                }
            })
            .catch(() => {
                homeReviewContainer.innerHTML = "<p style='color: #888;'>Gagal memuat data ulasan.</p>";
            });
    }
});