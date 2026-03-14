/* ============================================================
   app.js  —  PitchDeck Startup Platform
   Animations | AJAX | Scroll-reveal | Aurora | Previews
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ── 1. Flash Alert Auto-Dismiss (5 seconds) ─────────────────
  const flashContainer = document.getElementById('pd-flash-alerts');
  if (flashContainer) {
    setTimeout(() => {
      flashContainer.querySelectorAll('.alert').forEach(alert => {
        alert.classList.remove('show');
        setTimeout(() => alert.remove(), 300);
      });
    }, 5000);
  }

  // ── 2. Like Button AJAX Toggle ───────────────────────────────
  const likeBtn = document.getElementById('like-btn');
  if (likeBtn) {
    likeBtn.addEventListener('click', async () => {
      const startupId = likeBtn.dataset.startupId;
      if (!startupId) return;
      likeBtn.disabled = true;
      try {
        const res = await fetch(`?id=${startupId}&like_ajax=1`, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `startup_id=${startupId}&csrf_token=${encodeURIComponent(
            document.querySelector('input[name="csrf_token"]')?.value || ''
          )}`,
        });
        if (!res.ok) throw new Error('Network error');
        const data = await res.json();
        if (data.success) {
          const countEl = document.getElementById('like-count');
          if (countEl) countEl.textContent = data.count;
          if (data.liked) {
            likeBtn.classList.add('liked');
            likeBtn.querySelector('.like-label').textContent = 'Liked';
            likeBtn.querySelector('.heart-icon').style.color = 'var(--pd-danger)';
          } else {
            likeBtn.classList.remove('liked');
            likeBtn.querySelector('.like-label').textContent = 'Like';
            likeBtn.querySelector('.heart-icon').style.color = '';
          }
          if (!reducedMotion) {
            likeBtn.style.transform = 'scale(1.14)';
            setTimeout(() => { likeBtn.style.transform = ''; }, 220);
          }
        } else if (data.redirect) {
          window.location.href = data.redirect;
        }
      } catch (err) {
        console.error('Like error:', err);
      } finally {
        likeBtn.disabled = false;
      }
    });
  }

  // ── 3. Logo Image Preview ────────────────────────────────────
  const logoInput = document.getElementById('logo-input');
  const logoPreview = document.getElementById('logo-preview');
  if (logoInput && logoPreview) {
    logoInput.addEventListener('change', () => previewImage(logoInput, logoPreview));
  }

  // ── 4. Profile Photo Preview ─────────────────────────────────
  const avatarInput = document.getElementById('avatar-input');
  const avatarPreview = document.getElementById('avatar-preview');
  if (avatarInput && avatarPreview) {
    avatarInput.addEventListener('change', () => previewImage(avatarInput, avatarPreview));
  }

  // ── 5. Company Logo Preview ──────────────────────────────────
  const companyLogoInput = document.getElementById('company-logo-input');
  const companyLogoPreview = document.getElementById('company-logo-preview');
  if (companyLogoInput && companyLogoPreview) {
    companyLogoInput.addEventListener('change', () => previewImage(companyLogoInput, companyLogoPreview));
  }

  // ── 6. Multiple Screenshot Previews ─────────────────────────
  const screenshotsInput = document.getElementById('screenshots-input');
  const screenshotsPreview = document.getElementById('screenshots-preview');
  if (screenshotsInput && screenshotsPreview) {
    screenshotsInput.addEventListener('change', () => {
      screenshotsPreview.innerHTML = '';
      Array.from(screenshotsInput.files).slice(0, 6).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
          const wrap = document.createElement('div');
          wrap.className = 'pd-img-preview-wrap';
          wrap.style.cssText = 'width:100px;height:75px;display:inline-block;margin:4px;';
          wrap.innerHTML = `<img src="${e.target.result}" alt="preview" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">`;
          screenshotsPreview.appendChild(wrap);
        };
        reader.readAsDataURL(file);
      });
    });
  }

  // ── 7. Category Filter — auto-submit on change ───────────────
  const categoryFilter = document.getElementById('category-filter');
  if (categoryFilter) {
    categoryFilter.addEventListener('change', () => categoryFilter.closest('form').submit());
  }

  // ── 8. Carousel Thumbnails ───────────────────────────────────
  const thumbs = document.querySelectorAll('.pd-thumb');
  thumbs.forEach((thumb, idx) => {
    thumb.addEventListener('click', () => {
      thumbs.forEach(t => t.classList.remove('active-thumb'));
      thumb.classList.add('active-thumb');
      const carouselEl = document.getElementById('startupCarousel');
      if (carouselEl) {
        const carousel = mdb.Carousel.getInstance(carouselEl) || new mdb.Carousel(carouselEl);
        carousel.to(idx);
      }
    });
  });

  // ── 9. Scroll-Reveal for .pd-card-animate ───────────────────
  if (!reducedMotion && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
          const delay = parseInt(entry.target.dataset.delay || '0', 10);
          setTimeout(() => entry.target.classList.add('in-view'), delay);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });

    document.querySelectorAll('.pd-card-animate').forEach((el, i) => {
      if (!el.dataset.delay) el.dataset.delay = String(i * 60);
      observer.observe(el);
    });
  } else {
    // Immediately show all if reduced motion or no observer support
    document.querySelectorAll('.pd-card-animate').forEach(el => el.classList.add('in-view'));
  }

  // ── 10. Hero Particle Animation ──────────────────────────────
  if (!reducedMotion) {
    const particleContainer = document.querySelector('.pd-particles');
    if (particleContainer) {
      for (let i = 0; i < 18; i++) {
        setTimeout(() => spawnParticle(particleContainer), i * 400);
        setInterval(() => spawnParticle(particleContainer), 8000);
      }
    }
  }

  // ── 11. Table Row Confirm Delete ─────────────────────────────
  document.querySelectorAll('.confirm-delete').forEach(btn => {
    btn.addEventListener('click', e => {
      if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
        e.preventDefault();
      }
    });
  });

  // ── 12. Animate stat numbers ─────────────────────────────────
  if (!reducedMotion) {
    document.querySelectorAll('.pd-stat-num[data-count]').forEach(el => {
      animateCount(el, parseInt(el.dataset.count, 10));
    });
  }

  // ── 13. Smooth scroll for anchor links ──────────────────────
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const target = document.querySelector(a.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

});

// ── Helpers ───────────────────────────────────────────────────

function previewImage(input, previewEl) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    previewEl.src = e.target.result;
    previewEl.style.display = 'block';
  };
  reader.readAsDataURL(input.files[0]);
}

function spawnParticle(container) {
  const p = document.createElement('span');
  const colors = ['#6C63FF', '#00D4FF', '#FF6B9D', '#a855f7'];
  p.className = 'pd-particle';
  p.style.left = Math.random() * 100 + '%';
  p.style.animationDuration = (7 + Math.random() * 8) + 's';
  p.style.animationDelay = (Math.random() * 2) + 's';
  p.style.width = p.style.height = (2 + Math.random() * 4) + 'px';
  p.style.opacity = (0.2 + Math.random() * 0.45).toString();
  p.style.background = colors[Math.floor(Math.random() * colors.length)];
  container.appendChild(p);
  setTimeout(() => p.remove(), 17000);
}

function animateCount(el, target) {
  const duration = 1300;
  const start = performance.now();
  const update = (now) => {
    const elapsed = now - start;
    const progress = Math.min(elapsed / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.round(eased * target).toLocaleString();
    if (progress < 1) requestAnimationFrame(update);
  };
  requestAnimationFrame(update);
}
