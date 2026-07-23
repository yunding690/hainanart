// ===== 全局交互 =====
(function() {
  'use strict';

  // 导航栏滚动效果
  const header = document.querySelector('.site-header');
  if (header) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 50) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
    }, { passive: true });
  }

  // 侧边栏菜单
  const menuBtn = document.querySelector('.menu-btn');
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');

  function toggleMenu() {
    const isOpen = sidebar.classList.contains('active');
    if (isOpen) {
      sidebar.classList.remove('active');
      overlay.classList.remove('active');
      menuBtn.classList.remove('active');
      document.body.style.overflow = '';
    } else {
      sidebar.classList.add('active');
      overlay.classList.add('active');
      menuBtn.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
  }

  if (menuBtn) menuBtn.addEventListener('click', toggleMenu);
  if (overlay) overlay.addEventListener('click', toggleMenu);

  // 返回顶部
  const backToTop = document.querySelector('.back-to-top');
  if (backToTop) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 300) {
        backToTop.classList.add('visible');
      } else {
        backToTop.classList.remove('visible');
      }
    }, { passive: true });
    backToTop.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Toast 提示
  window.showToast = function(message, type = 'success') {
    let toast = document.querySelector('.toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'toast';
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.className = 'toast ' + type;
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => toast.classList.remove('show'), 2000);
  };

  // Loading 遮罩
  window.showLoading = function() {
    let loading = document.querySelector('.loading-overlay');
    if (!loading) {
      loading = document.createElement('div');
      loading.className = 'loading-overlay';
      loading.innerHTML = '<div class="spinner"></div>';
      document.body.appendChild(loading);
    }
    loading.classList.add('active');
  };
  window.hideLoading = function() {
    const loading = document.querySelector('.loading-overlay');
    if (loading) loading.classList.remove('active');
  };

  // 表单验证工具
  window.validateForm = function(form) {
    let valid = true;
    const fields = form.querySelectorAll('[data-required]');
    fields.forEach(field => {
      const value = field.value.trim();
      const errorEl = field.parentElement.querySelector('.form-error');
      if (!value) {
        valid = false;
        field.classList.add('error');
        if (errorEl) errorEl.classList.add('show');
      } else {
        field.classList.remove('error');
        if (errorEl) errorEl.classList.remove('show');
      }
    });
    return valid;
  };

  // 图片上传预览
  window.initImageUpload = function(input, previewContainer) {
    if (!input) return;
    input.addEventListener('change', function(e) {
      const files = Array.from(e.target.files);
      previewContainer.innerHTML = '';
      files.forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
          const img = document.createElement('img');
          img.src = ev.target.result;
          previewContainer.appendChild(img);
        };
        reader.readAsDataURL(file);
      });
    });
  };

  // 高亮当前导航
  const currentPath = window.location.pathname;
  document.querySelectorAll('.sidebar-menu a').forEach(link => {
    const href = link.getAttribute('href');
    if (href && currentPath.includes(href)) {
      link.classList.add('active');
    }
  });

  // 需要登录的链接拦截（data-auth="login"）
  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[data-auth="login"]');
    if (!link) return;
    const href = link.getAttribute('href');
    if (!href || href === '#' || href.startsWith('javascript:')) return;
    if (window.Auth && !window.Auth.isLogin()) {
      e.preventDefault();
      window.Auth.requireLogin(() => {
        window.location.href = href;
      }, { message: link.dataset.authMessage || '请先登录后再访问' });
    }
  });

  // 站点全局设置：标题、名称、副标题、微信、页脚等
  function loadSiteSettings() {
    const siteTitleEls = document.querySelectorAll('.site-title');
    const siteSubtitleEls = document.querySelectorAll('.site-subtitle');
    const ftContact = document.getElementById('ftContact');
    const ftBottom = document.getElementById('ftBottom');
    if (!siteTitleEls.length && !siteSubtitleEls.length && !ftContact && !ftBottom) return;

    function applySettings(settings) {
      const siteTitle = (settings.site_title || '').trim();
      const siteSubtitle = (settings.site_subtitle || '').trim();
      const wechat = (settings.wechat || '').trim();
      const phone = (settings.service_phone || '').trim();
      const address = (settings.service_address || '').trim();
      const copyright = (settings.copyright || '').trim();
      const icp = (settings.icp || '').trim();

      // 标题：首页用 site_title，子页用“页面标题 - site_title”
      if (siteTitle) {
        const currentTitle = document.title;
        if (currentTitle.indexOf(' - ') > -1) {
          const pageTitle = currentTitle.split(' - ')[0];
          document.title = pageTitle + ' - ' + siteTitle;
        } else {
          document.title = siteTitle;
        }
        siteTitleEls.forEach(el => el.textContent = siteTitle);
      }

      // 副标题
      if (siteSubtitle) {
        siteSubtitleEls.forEach(el => el.textContent = siteSubtitle);
      }

      // 页脚联系信息（电话、地址、微信），后台留空则不显示
      if (ftContact) {
        let html = '';
        if (phone) {
          html += '<p><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>' + escapeHtml(phone) + '</p>';
        }
        if (address) {
          html += '<p><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>' + escapeHtml(address) + '</p>';
        }
        if (wechat) {
          html += '<p><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>微信：' + escapeHtml(wechat) + '</p>';
        }
        ftContact.innerHTML = html;
        ftContact.style.display = html ? '' : 'none';
      }

      // ICP + 版权
      if (ftBottom) {
        const parts = [];
        if (copyright) parts.push(escapeHtml(copyright));
        if (icp) parts.push(escapeHtml(icp));
        ftBottom.innerHTML = parts.length ? parts.join('<br>') : '';
        ftBottom.style.display = parts.length ? '' : 'none';
      }
    }

    if (window.API && window.API.settings) {
      window.API.settings().then(applySettings).catch(function() {});
    }
  }

  // 页面加载时初始化站点设置
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadSiteSettings);
  } else {
    loadSiteSettings();
  }

})();

// 安全的 HTML 转义工具
function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

