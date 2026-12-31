</main>

    <footer class="px-4 py-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small" style="border-color: var(--border-color) !important; color: var(--text-muted);">
      <span>© <?= date('Y') ?> لوحة تحكم <strong><?= e($siteName) ?></strong> — جميع الحقوق محفوظة</span>
      <span><i class="fa-solid fa-bolt text-warning me-1"></i> تصميم عصري سريع وآمن</span>
    </footer>
  </div>
</div>

<!-- ========== Visual Icon Picker Modal (اختيار الأيقونة مرئياً بدون كتابة Class) ========== -->
<div class="modal fade" id="iconPickerModal" tabindex="-1" aria-labelledby="iconPickerLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="iconPickerLabel">
          <i class="fa-solid fa-icons" style="color: var(--primary);"></i>
          <span>مكتبة الأيقونات — اختر أيقونتك بنقرة واحدة</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col-md-7">
            <div class="position-relative">
              <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
              <input type="text" id="ipSearchInput" class="form-control" style="padding-right:40px;" placeholder="ابحث عن أيقونة (مثال: شاحنة، نجارة، درع، هاتف، نجمة...)" />
            </div>
          </div>
          <div class="col-md-5 d-flex align-items-center gap-2 flex-wrap" id="ipCategories">
            <button type="button" class="filter-chip active" data-cat="all">الكل</button>
            <button type="button" class="filter-chip" data-cat="moving">نقل</button>
            <button type="button" class="filter-chip" data-cat="tools">صيانة</button>
            <button type="button" class="filter-chip" data-cat="home">أثاث</button>
            <button type="button" class="filter-chip" data-cat="trust">تميز</button>
            <button type="button" class="filter-chip" data-cat="contact">تواصل</button>
          </div>
        </div>

        <div class="ip-grid" id="ipGrid"></div>
        <div id="ipEmpty" class="text-center py-4 d-none" style="color: var(--text-muted);">
          <i class="fa-regular fa-face-frown fa-2x mb-2 d-block"></i>
          لا توجد أيقونة مطابقة لبحثك
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // ====== 1. التحكم في القائمة الجانبية للموبايل ======
  const sidebarEl  = document.getElementById('adminSidebar');
  const backdropEl = document.getElementById('sbBackdrop');
  const menuOpen   = document.getElementById('mobileMenuBtn');
  const menuClose  = document.getElementById('sbCloseBtn');

  function toggleSidebar(open) {
    sidebarEl.classList.toggle('open', open);
    backdropEl.classList.toggle('show', open);
  }
  if (menuOpen)   menuOpen.addEventListener('click', () => toggleSidebar(true));
  if (menuClose)  menuClose.addEventListener('click', () => toggleSidebar(false));
  if (backdropEl) backdropEl.addEventListener('click', () => toggleSidebar(false));

  // ====== 2. تبديل المظهر الليلي / النهاري ======
  const themeBtn  = document.getElementById('themeToggleBtn');
  const themeIcon = document.getElementById('themeIcon');

  function syncThemeIcon() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (themeIcon) {
      themeIcon.className = isDark ? 'fa-solid fa-sun text-warning' : 'fa-solid fa-moon';
    }
  }
  syncThemeIcon();

  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme');
      const next = current === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('waddi_admin_theme', next);
      syncThemeIcon();
      window.dispatchEvent(new CustomEvent('waddi:themechange', { detail: { theme: next } }));
    });
  }

  // ====== 3. Toast & SweetAlert2 Helpers ======
  window.WaddiToast = Swal.mixin({
    toast: true,
    position: 'top-start',
    showConfirmButton: false,
    timer: 3200,
    timerProgressBar: true,
    didOpen: (toast) => {
      toast.addEventListener('mouseenter', Swal.stopTimer);
      toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
  });

  window.confirmAction = function (opts) {
    return Swal.fire({
      title: opts.title || 'هل أنت متأكد؟',
      text: opts.text || 'لن تتمكن من التراجع عن هذا الإجراء!',
      icon: opts.icon || 'warning',
      showCancelButton: true,
      confirmButtonColor: opts.confirmColor || '#ef4444',
      cancelButtonColor: '#64748b',
      confirmButtonText: opts.confirmText || 'نعم، نفّذ الآن',
      cancelButtonText: opts.cancelText || 'إلغاء',
      reverseButtons: true
    });
  };

  // تأكيد حذف تلقائي لأي فورم يحمل الكلاس .js-confirm-delete
  document.addEventListener('submit', function (e) {
    const form = e.target.closest('.js-confirm-delete');
    if (!form || form.dataset.confirmed === '1') return;
    e.preventDefault();
    const title = form.dataset.title || 'تأكيد الحذف';
    const text  = form.dataset.text  || 'هل أنت متأكد من حذف هذا العنصر نهائياً؟';
    window.confirmAction({ title, text }).then((res) => {
      if (res.isConfirmed) {
        form.dataset.confirmed = '1';
        form.submit();
      }
    });
  });

  // تأكيد تسجيل الخروج
  document.querySelectorAll('.js-confirm-logout').forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      window.confirmAction({
        title: 'تسجيل الخروج',
        text: 'هل ترغب في إنهاء جلستك والخروج من لوحة التحكم؟',
        icon: 'question',
        confirmColor: '<?= e($primaryColor) ?>',
        confirmText: 'نعم، خروج'
      }).then((res) => {
        if (res.isConfirmed) {
          window.location.href = link.getAttribute('href');
        }
      });
    });
  });

  // ====== 4. عدادات الأرقام المتحركة (.kpi-counter) ======
  document.querySelectorAll('.kpi-counter[data-target]').forEach(el => {
    const target = parseInt(el.dataset.target, 10) || 0;
    const duration = 900;
    const startTime = performance.now();

    function step(now) {
      const progress = Math.min((now - startTime) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.round(eased * target).toLocaleString('en-US');
      if (progress < 1) {
        requestAnimationFrame(step);
      } else {
        el.textContent = target.toLocaleString('en-US');
      }
    }
    requestAnimationFrame(step);
  });

  // ====== 5. معاينة الصورة الفورية قبل الرفع ======
  document.addEventListener('change', function (e) {
    const input = e.target.closest('[data-preview-img]');
    if (!input || !input.files || !input.files[0]) return;
    const targetImg = document.querySelector(input.dataset.previewImg);
    if (!targetImg) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
      targetImg.src = ev.target.result;
    };
    reader.readAsDataURL(input.files[0]);
  });

  // ====== 6. محرك الفلترة والبحث الفوري ======
  window.bindInstantFilter = function ({ searchSelector, itemSelector, emptySelector, countSelector }) {
    const searchEl = searchSelector ? document.querySelector(searchSelector) : null;
    const items    = Array.from(document.querySelectorAll(itemSelector));
    const emptyEl  = emptySelector ? document.querySelector(emptySelector) : null;
    const countEl  = countSelector ? document.querySelector(countSelector) : null;
    let activeFilters = {};

    function applyFilter() {
      const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
      let visible = 0;

      items.forEach(item => {
        const text = (item.dataset.search || item.textContent || '').toLowerCase();
        let match = !q || text.includes(q);

        if (match) {
          for (const key in activeFilters) {
            const val = activeFilters[key];
            if (val && val !== 'all') {
              const itemVal = (item.dataset[key] || '').toLowerCase();
              if (itemVal !== val.toLowerCase()) {
                match = false;
                break;
              }
            }
          }
        }

        item.classList.toggle('d-none', !match);
        if (match) visible++;
      });

      if (emptyEl) emptyEl.classList.toggle('d-none', visible > 0);
      if (countEl) countEl.textContent = visible;
    }

    if (searchEl) searchEl.addEventListener('input', applyFilter);

    return {
      setFilter(key, val) {
        activeFilters[key] = val;
        applyFilter();
      },
      refresh: applyFilter
    };
  };

  // ====== 7. مكتبة الأيقونات المرئية (Visual Icon Picker) ======
  const WADDI_ICONS = [
    // نقل ولوجستيات
    { cls: 'fa-solid fa-truck-fast', label: 'شاحنة سريعة', cat: 'moving' },
    { cls: 'fa-solid fa-truck', label: 'شاحنة نقل', cat: 'moving' },
    { cls: 'fa-solid fa-truck-moving', label: 'دينا عفش', cat: 'moving' },
    { cls: 'fa-solid fa-truck-ramp-box', label: 'ونش رفع', cat: 'moving' },
    { cls: 'fa-solid fa-truck-pickup', label: 'سيارة نقل', cat: 'moving' },
    { cls: 'fa-solid fa-boxes-packing', label: 'تغليف كراتين', cat: 'moving' },
    { cls: 'fa-solid fa-box-open', label: 'كرتون مفتوح', cat: 'moving' },
    { cls: 'fa-solid fa-box', label: 'صندوق', cat: 'moving' },
    { cls: 'fa-solid fa-dolly', label: 'عربة ترولي', cat: 'moving' },
    { cls: 'fa-solid fa-pallet', label: 'قاعدة تحميل', cat: 'moving' },
    { cls: 'fa-solid fa-warehouse', label: 'مستودع تخزين', cat: 'moving' },
    { cls: 'fa-solid fa-route', label: 'خط نقل', cat: 'moving' },
    { cls: 'fa-solid fa-map-location-dot', label: 'خريطة تغطية', cat: 'moving' },
    { cls: 'fa-solid fa-location-dot', label: 'موقع', cat: 'moving' },
    { cls: 'fa-solid fa-road', label: 'طريق سريع', cat: 'moving' },
    { cls: 'fa-solid fa-tape', label: 'شريط تغليف', cat: 'moving' },
    { cls: 'fa-solid fa-tags', label: 'ترقيم وملصق', cat: 'moving' },
    { cls: 'fa-solid fa-people-carry-box', label: 'عمالة تحميل', cat: 'moving' },
    { cls: 'fa-solid fa-elevator', label: 'أدوار عليا', cat: 'moving' },
    { cls: 'fa-solid fa-suitcase-medical', label: 'حقيبة طوارئ', cat: 'moving' },
    { cls: 'fa-solid fa-suitcase', label: 'حقيبة سفر', cat: 'moving' },
    { cls: 'fa-solid fa-clipboard-check', label: 'فحص وجرد', cat: 'moving' },
    { cls: 'fa-solid fa-clipboard-list', label: 'قائمة ترتيب', cat: 'moving' },
    { cls: 'fa-solid fa-layer-group', label: 'طبقات تغليف', cat: 'moving' },

    // صيانة وفك وتركيب
    { cls: 'fa-solid fa-screwdriver-wrench', label: 'فك وتركيب', cat: 'tools' },
    { cls: 'fa-solid fa-hammer', label: 'نجارة', cat: 'tools' },
    { cls: 'fa-solid fa-wrench', label: 'مفتاح صيانة', cat: 'tools' },
    { cls: 'fa-solid fa-toolbox', label: 'صندوق عدة', cat: 'tools' },
    { cls: 'fa-solid fa-gear', label: 'إعدادات', cat: 'tools' },
    { cls: 'fa-solid fa-gears', label: 'معدات', cat: 'tools' },
    { cls: 'fa-solid fa-ruler-combined', label: 'قياس وموزون', cat: 'tools' },
    { cls: 'fa-solid fa-plug-circle-check', label: 'أجهزة كهربائية', cat: 'tools' },
    { cls: 'fa-solid fa-bolt', label: 'طاقة وكهرباء', cat: 'tools' },
    { cls: 'fa-solid fa-snowflake', label: 'تكييف', cat: 'tools' },
    { cls: 'fa-solid fa-fan', label: 'تهوية ومكيف', cat: 'tools' },
    { cls: 'fa-solid fa-spray-can-sparkles', label: 'تنظيف', cat: 'tools' },
    { cls: 'fa-solid fa-brush', label: 'تشطيب', cat: 'tools' },
    { cls: 'fa-solid fa-puzzle-piece', label: 'تجميع قطع', cat: 'tools' },

    // أثاث ومنزل
    { cls: 'fa-solid fa-house-chimney', label: 'منزل / فيلا', cat: 'home' },
    { cls: 'fa-solid fa-house', label: 'بيت', cat: 'home' },
    { cls: 'fa-solid fa-building', label: 'شركات ومكاتب', cat: 'home' },
    { cls: 'fa-solid fa-city', label: 'مدينة', cat: 'home' },
    { cls: 'fa-solid fa-couch', label: 'كنب ومجالس', cat: 'home' },
    { cls: 'fa-solid fa-bed', label: 'غرف نوم', cat: 'home' },
    { cls: 'fa-solid fa-chair', label: 'كراسي', cat: 'home' },
    { cls: 'fa-solid fa-kitchen-set', label: 'أدوات مطبخ', cat: 'home' },
    { cls: 'fa-solid fa-tv', label: 'شاشات', cat: 'home' },
    { cls: 'fa-solid fa-laptop', label: 'أجهزة مكتب', cat: 'home' },
    { cls: 'fa-solid fa-door-open', label: 'باب لباب', cat: 'home' },
    { cls: 'fa-solid fa-key', label: 'تسليم مفتاح', cat: 'home' },
    { cls: 'fa-solid fa-wine-glass', label: 'زجاج حساس', cat: 'home' },
    { cls: 'fa-solid fa-image', label: 'لوحات ومرايا', cat: 'home' },
    { cls: 'fa-solid fa-child', label: 'غرف أطفال', cat: 'home' },
    { cls: 'fa-solid fa-book', label: 'كتب ومكاتب', cat: 'home' },
    { cls: 'fa-solid fa-temperature-half', label: 'حماية رطوبة', cat: 'home' },

    // ضمان وتميز وثقة
    { cls: 'fa-solid fa-shield-halved', label: 'حماية وأمان', cat: 'trust' },
    { cls: 'fa-solid fa-shield', label: 'درع ضمان', cat: 'trust' },
    { cls: 'fa-solid fa-lock', label: 'مؤمّن بالكامل', cat: 'trust' },
    { cls: 'fa-solid fa-circle-check', label: 'تم بنجاح', cat: 'trust' },
    { cls: 'fa-solid fa-check-double', label: 'دقة متناهية', cat: 'trust' },
    { cls: 'fa-solid fa-award', label: 'جودة معتمدة', cat: 'trust' },
    { cls: 'fa-solid fa-medal', label: 'المركز الأول', cat: 'trust' },
    { cls: 'fa-solid fa-trophy', label: 'تفوق', cat: 'trust' },
    { cls: 'fa-solid fa-star', label: 'تقييم ممتاز', cat: 'trust' },
    { cls: 'fa-solid fa-thumbs-up', label: 'رضا العملاء', cat: 'trust' },
    { cls: 'fa-solid fa-handshake', label: 'ثقة وشراكة', cat: 'trust' },
    { cls: 'fa-solid fa-heart', label: 'عناية فائقة', cat: 'trust' },
    { cls: 'fa-solid fa-clock', label: 'التزام بالوقت', cat: 'trust' },
    { cls: 'fa-solid fa-stopwatch', label: 'سرعة إنجاز', cat: 'trust' },
    { cls: 'fa-solid fa-calendar-check', label: 'حجز مؤكد', cat: 'trust' },
    { cls: 'fa-solid fa-user-tie', label: 'مشرف مختص', cat: 'trust' },
    { cls: 'fa-solid fa-users', label: 'فريق محترف', cat: 'trust' },
    { cls: 'fa-solid fa-lightbulb', label: 'فكرة ذكية', cat: 'trust' },
    { cls: 'fa-solid fa-sparkles', label: 'احترافية', cat: 'trust' },
    { cls: 'fa-solid fa-gem', label: 'فخامة', cat: 'trust' },
    { cls: 'fa-solid fa-money-bill-wave', label: 'أسعار مناسبة', cat: 'trust' },
    { cls: 'fa-solid fa-file-shield', label: 'ضمان مكتوب', cat: 'trust' },

    // تواصل ودعم
    { cls: 'fa-solid fa-phone-volume', label: 'اتصال مباشر', cat: 'contact' },
    { cls: 'fa-solid fa-phone', label: 'هاتف', cat: 'contact' },
    { cls: 'fa-brands fa-whatsapp', label: 'واتساب', cat: 'contact' },
    { cls: 'fa-solid fa-headset', label: 'خدمة عملاء', cat: 'contact' },
    { cls: 'fa-solid fa-comments', label: 'محادثة', cat: 'contact' },
    { cls: 'fa-solid fa-comment-dots', label: 'استفسار', cat: 'contact' },
    { cls: 'fa-solid fa-envelope', label: 'بريد', cat: 'contact' },
    { cls: 'fa-solid fa-paper-plane', label: 'إرسال فوري', cat: 'contact' },
    { cls: 'fa-solid fa-bell', label: 'تنبيهات', cat: 'contact' },
    { cls: 'fa-solid fa-globe', label: 'المملكة كلها', cat: 'contact' },
    { cls: 'fa-solid fa-share-nodes', label: 'مشاركة', cat: 'contact' },
    { cls: 'fa-solid fa-circle-info', label: 'معلومات', cat: 'contact' },
    { cls: 'fa-solid fa-circle-question', label: 'أسئلة', cat: 'contact' },
    { cls: 'fa-solid fa-24-hours', label: '24 ساعة', cat: 'contact' },
    { cls: 'fa-solid fa-clock-rotate-left', label: 'استجابة فورية', cat: 'contact' }
  ];

  // إصلاح فئة أيقونة بديلة إن لزم الأمر
  const ipSanitized = WADDI_ICONS.map(ic => ic.cls === 'fa-solid fa-24-hours'
    ? { cls: 'fa-solid fa-headset', label: 'دعم 24 ساعة', cat: 'contact' }
    : ic
  );
  // إزالة المكررات إن وجدت
  const uniqueIcons = [];
  const seenCls = new Set();
  ipSanitized.forEach(ic => {
    if (!seenCls.has(ic.cls)) {
      seenCls.add(ic.cls);
      uniqueIcons.push(ic);
    }
  });

  (function initIconPicker() {
    const modalEl   = document.getElementById('iconPickerModal');
    if (!modalEl) return;
    const bsModal   = bootstrap.Modal.getOrCreateInstance(modalEl);
    const gridEl    = document.getElementById('ipGrid');
    const searchEl  = document.getElementById('ipSearchInput');
    const emptyEl   = document.getElementById('ipEmpty');
    const catBtns   = Array.from(document.querySelectorAll('#ipCategories .filter-chip'));

    let currentTargetInput = null;
    let currentPreviewEl   = null;
    let currentLabelEl     = null;
    let activeCat          = 'all';

    function renderGrid() {
      const q = searchEl.value.trim().toLowerCase();
      const selectedVal = currentTargetInput ? currentTargetInput.value.trim() : '';
      gridEl.innerHTML = '';

      const filtered = uniqueIcons.filter(item => {
        const catOk = activeCat === 'all' || item.cat === activeCat;
        const txtOk = !q || item.label.toLowerCase().includes(q) || item.cls.toLowerCase().includes(q);
        return catOk && txtOk;
      });

      emptyEl.classList.toggle('d-none', filtered.length > 0);

      filtered.forEach(item => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ip-item' + (item.cls === selectedVal ? ' selected' : '');
        btn.innerHTML = `<i class="${item.cls}"></i><span>${item.label}</span>`;
        btn.addEventListener('click', () => {
          if (currentTargetInput) {
            currentTargetInput.value = item.cls;
            currentTargetInput.dispatchEvent(new Event('change', { bubbles: true }));
          }
          if (currentPreviewEl) {
            currentPreviewEl.className = item.cls;
          }
          if (currentLabelEl) {
            currentLabelEl.textContent = item.label;
          }
          bsModal.hide();
        });
        gridEl.appendChild(btn);
      });
    }

    searchEl.addEventListener('input', renderGrid);
    catBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        catBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeCat = btn.dataset.cat;
        renderGrid();
      });
    });

    // أي زر يحتوي data-icon-picker يفتح المكتبة ويُحدث الحقل والمعاينة تلقائياً
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-icon-picker]');
      if (!trigger) return;
      e.preventDefault();
      currentTargetInput = trigger.dataset.target ? document.querySelector(trigger.dataset.target) : null;
      currentPreviewEl   = trigger.dataset.preview ? document.querySelector(trigger.dataset.preview) : null;
      currentLabelEl     = trigger.dataset.label ? document.querySelector(trigger.dataset.label) : null;
      searchEl.value = '';
      activeCat = 'all';
      catBtns.forEach(b => b.classList.toggle('active', b.dataset.cat === 'all'));
      renderGrid();
      bsModal.show();
    });

    // دالة مساعدة لعرض الاسم العربي لأي أيقونة مختارة
    window.getIconLabel = function (cls) {
      const found = uniqueIcons.find(i => i.cls === cls);
      return found ? found.label : 'أيقونة مختارة';
    };
  })();

  // ====== 8. تشغيل رسائل Flash Alert القادمة من PHP ======
  <?php if ($flash = getFlash()): ?>
  Swal.fire({
    icon: <?= json_encode($flash['type']) ?>,
    title: <?= json_encode($flash['title'], JSON_UNESCAPED_UNICODE) ?>,
    text: <?= json_encode($flash['text'], JSON_UNESCAPED_UNICODE) ?>,
    confirmButtonText: 'حسناً',
    confirmButtonColor: <?= json_encode($primaryColor) ?>,
    timer: <?= $flash['type'] === 'success' ? 3200 : 'undefined' ?>,
    timerProgressBar: <?= $flash['type'] === 'success' ? 'true' : 'false' ?>
  });
  <?php endif; ?>
</script>
</body>
</html>