// ===== 首页逻辑 =====
(function() {
  'use strict';

  // 轮播图
  async function initBanner() {
    const banners = await window.DataAPI.getBanners();
    const track = document.querySelector('.banner-track');
    const dotsContainer = document.querySelector('.banner-dots');
    if (!track || !dotsContainer || banners.length === 0) return;

    track.innerHTML = banners.map((b, i) => `
      <div class="banner-slide" data-index="${i}">
        <img src="${b.image}" alt="${b.title}" loading="${i===0?'eager':'lazy'}">
        <div class="banner-overlay">
          <h2>${b.title}</h2>
          <p>${b.subtitle}</p>
        </div>
      </div>
    `).join('');

    dotsContainer.innerHTML = banners.map((_, i) => `
      <span class="banner-dot ${i===0?'active':''}" data-index="${i}"></span>
    `).join('');

    let current = 0;
    const total = banners.length;

    function goTo(index) {
      current = index;
      track.style.transform = `translateX(-${index * 100}%)`;
      dotsContainer.querySelectorAll('.banner-dot').forEach((d, i) => {
        d.classList.toggle('active', i === index);
      });
    }

    dotsContainer.addEventListener('click', (e) => {
      if (e.target.classList.contains('banner-dot')) {
        goTo(parseInt(e.target.dataset.index));
      }
    });

    // 自动轮播
    let timer = setInterval(() => goTo((current + 1) % total), 4000);
    const banner = document.querySelector('.banner');
    if (banner) {
      banner.addEventListener('touchstart', () => clearInterval(timer), { passive: true });
      banner.addEventListener('touchend', () => {
        timer = setInterval(() => goTo((current + 1) % total), 4000);
      }, { passive: true });
    }

    // 手势滑动
    let startX = 0;
    track.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    track.addEventListener('touchend', (e) => {
      const endX = e.changedTouches[0].clientX;
      const diff = startX - endX;
      if (Math.abs(diff) > 50) {
        if (diff > 0 && current < total - 1) goTo(current + 1);
        if (diff < 0 && current > 0) goTo(current - 1);
      }
    }, { passive: true });
  }

  // 最新公告（大图卡片展示）
  async function initAnnouncements() {
    const list = document.querySelector('.ann-list');
    if (!list) return;
    const anns = await window.DataAPI.getAnnouncements(1);
    if (!anns.length) { list.innerHTML = ''; return; }
    const a = anns[0];
    list.innerHTML = `
      <a href="${a.link}" class="ann-card">
        <div class="ann-cover">
          <img src="${a.cover}" alt="${a.title}">
        </div>
        <div class="ann-body">
          <div class="ann-date">${a.date}</div>
          <h3 class="ann-title">${a.title}</h3>
          <p class="ann-summary">${a.summary}</p>
        </div>
      </a>
    `;
  }

  // 通用横向自动滚动（支持手动滑动介入，松开后恢复）
  function initAutoScroll(container, speed = 1.2) {
    if (!container || container.dataset.autoScroll === 'true') return;
    container.dataset.autoScroll = 'true';

    let rafId = null;
    let isPaused = false;
    let isAutoScrolling = false;

    function step() {
      if (isPaused) return;
      isAutoScrolling = true;
      container.classList.add('auto-scrolling');
      container.scrollLeft += speed;
      const maxScroll = container.scrollWidth - container.clientWidth;
      if (maxScroll > 0 && container.scrollLeft >= maxScroll - 1) {
        container.scrollLeft = 0;
      }
      rafId = requestAnimationFrame(step);
    }

    function pause() {
      if (isPaused) return;
      isPaused = true;
      isAutoScrolling = false;
      container.classList.remove('auto-scrolling');
      if (rafId) cancelAnimationFrame(rafId);
    }

    function resume(delay = 1200) {
      clearTimeout(container._resumeTimer);
      container._resumeTimer = setTimeout(() => {
        isPaused = false;
        step();
      }, delay);
    }

    container.addEventListener('touchstart', pause, { passive: true });
    container.addEventListener('touchend', () => resume(), { passive: true });
    container.addEventListener('touchcancel', () => resume(), { passive: true });

    container.addEventListener('mousedown', pause);
    container.addEventListener('mouseup', () => resume());
    container.addEventListener('mouseleave', () => resume());

    let scrollTimer;
    container.addEventListener('scroll', () => {
      if (isAutoScrolling) return;
      clearTimeout(scrollTimer);
      pause();
      scrollTimer = setTimeout(() => resume(), 1500);
    }, { passive: true });

    step();
  }

  // 展览：1个进行中 + 2个筹备中 + 2个已结束
  async function initExhibitions() {
    const scroll = document.querySelector('.exhibit-scroll');
    if (!scroll) return;
    const all = await window.DataAPI.getExhibitions();
    const ongoing = all.filter(e => e.status === 'ongoing').slice(0, 1);
    const upcoming = all.filter(e => e.status === 'upcoming').slice(0, 2);
    const ended = all.filter(e => e.status === 'ended').slice(0, 2);
    const exs = [...ongoing, ...upcoming, ...ended];
    const statusMap = { ongoing: 'tag-green', upcoming: 'tag-orange', ended: 'tag-gray' };
    scroll.innerHTML = exs.map(e => `
      <div class="exhibit-card">
        <div class="cover">
          <img src="${e.cover}" alt="${e.title}" loading="lazy">
          <span class="tag ${statusMap[e.status] || 'tag-gray'}">${e.statusLabel}</span>
        </div>
        <div class="info">
          <h3>${e.title}</h3>
          <div class="meta">
            <span>📅 ${e.startDate} ~ ${e.endDate}</span>
            <span>📍 ${e.location}</span>
          </div>
        </div>
      </div>
    `).join('');
    initAutoScroll(scroll, 1.2);
  }

  // 馆藏品：首页展示 4 个
  async function initCollections() {
    const grid = document.getElementById('homeCollections');
    if (!grid) return;
    const cols = await window.DataAPI.getCollections();
    const displayCols = cols.slice(0, 4);
    grid.innerHTML = displayCols.map(c => `
      <a href="pages/collection-detail.html?id=${c.id}" class="home-collection-item">
        <div class="home-collection-thumb">
          <img src="${c.image}" alt="${c.name}" loading="lazy">
        </div>
        <div class="home-collection-info">
          <h4>${c.name}</h4>
          <p>${c.category} · ${c.estimatedPrice || '价格面议'}</p>
        </div>
      </a>
    `).join('');
  }

  // 合作拍卖行（使用图片logo）
  async function initAuctionHouses() {
    const scroll = document.querySelector('.ah-scroll');
    if (!scroll) return;
    const ahs = await window.DataAPI.getAuctionHouses();
    scroll.innerHTML = ahs.map(a => `
      <div class="ah-card">
        <div class="ah-logo-wrap">
          <img src="${a.logo}" alt="${a.name}" class="ah-logo" loading="lazy" onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\\'logo-fallback\\'>'+'${a.name.charAt(0)}'+'</div>';">
        </div>
        <h4>${a.name}</h4>
        <p>${a.description}</p>
      </div>
    `).join('');
    initAutoScroll(scroll, 0.9);
  }

  // 合作伙伴（使用图片logo）
  async function initPartners() {
    const grid = document.querySelector('.partner-grid');
    if (!grid) return;
    const ps = await window.DataAPI.getPartners();
    grid.innerHTML = ps.map(p => `
      <div class="partner-card">
        <div class="partner-logo-wrap">
          <img src="${p.logo}" alt="${p.name}" class="partner-logo" loading="lazy" onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\\'logo-fallback\\'>'+'${p.name.charAt(0)}'+'</div>';">
        </div>
        <div class="info">
          <h4>${p.name}</h4>
          <p>${p.type}</p>
        </div>
      </div>
    `).join('');
  }

  // 统计数字动画
  async function animateStats() {
    const stats = document.querySelectorAll('.stats-grid .num');
    if (!stats.length) return;
    let targets = [];
    try {
      const statsData = await window.API.stats();
      if (statsData && statsData.length) {
        targets = statsData.map(s => parseInt(s.value, 10) || 0);
      }
    } catch (e) { /* 回退到静态数值 */ }
    if (!targets.length) {
      targets = [1280, 360, 48, 12];
    }
    stats.forEach((el, i) => {
      const target = targets[i] || 0;
      let current = 0;
      const step = Math.max(1, Math.floor(target / 40));
      const timer = setInterval(() => {
        current += step;
        if (current >= target) { current = target; clearInterval(timer); }
        el.textContent = current.toLocaleString();
      }, 40);
    });
  }

  // 未读客服消息角标轮询
  function initChatBadge() {
    const badge = document.getElementById('chatUnreadBadge');
    if (!badge) return;

    async function checkUnread() {
      try {
        const res = await window.API.chatUnread();
        if (res && res.data && res.data.count > 0) {
          badge.textContent = res.data.count > 99 ? '99+' : res.data.count;
          badge.style.display = '';
        } else {
          badge.style.display = 'none';
        }
      } catch (e) {
        // 未登录或无会话时不显示
        badge.style.display = 'none';
      }
    }

    checkUnread();
    setInterval(checkUnread, 15000); // 每15秒检查一次
  }

  // 初始化
  document.addEventListener('DOMContentLoaded', async () => {
    initChatBadge();
    try {
      await initBanner();
      await initAnnouncements();
      await initExhibitions();
      await initCollections();
      await initAuctionHouses();
      await initPartners();
    } catch (e) {
      console.error('首页数据加载失败', e);
    }
    // 统计在进入视口时动画
    const statsBar = document.querySelector('.stats-bar');
    if (statsBar && 'IntersectionObserver' in window) {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { animateStats(); obs.unobserve(e.target); } });
      }, { threshold: 0.5 });
      obs.observe(statsBar);
    } else {
      animateStats();
    }
  });

})();
