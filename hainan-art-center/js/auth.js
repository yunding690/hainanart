/**
 * 前端登录/注册与权限控制
 */
(function () {
  'use strict';

  const AUTH_KEY = 'hnart_token';
  const USER_KEY = 'hnart_user';

  function getUser() {
    try {
      return JSON.parse(localStorage.getItem(USER_KEY)) || null;
    } catch {
      return null;
    }
  }

  function saveUser(user) {
    localStorage.setItem(AUTH_KEY, user.token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
  }

  function clearUser() {
    localStorage.removeItem(AUTH_KEY);
    localStorage.removeItem(USER_KEY);
  }

  function buildModalHtml() {
    return `
      <div id="authModal" class="modal" style="display:none;position:fixed;left:0;right:0;top:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
        <div class="modal-card" style="background:#fff;border-radius:12px;width:92%;max-width:420px;padding:24px;box-shadow:0 10px 30px rgba(0,0,0,0.2);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3 id="authTitle" style="font-size:18px;font-weight:600;">用户登录</h3>
            <button id="closeAuth" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
          </div>
          <div id="authError" class="alert" style="display:none;color:#C9302C;background:#FDEAEA;padding:10px 12px;border-radius:6px;font-size:13px;margin-bottom:12px;"></div>
          <div id="authForm">
            <div class="form-group" id="nameGroup" style="display:none;margin-bottom:14px;">
              <label style="display:block;font-size:13px;margin-bottom:4px;">姓名</label>
              <input type="text" id="authName" placeholder="请输入姓名" style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
              <label style="display:block;font-size:13px;margin-bottom:4px;">手机号</label>
              <input type="tel" id="authMobile" maxlength="11" placeholder="请输入手机号" style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
              <label style="display:block;font-size:13px;margin-bottom:4px;">密码</label>
              <input type="password" id="authPassword" placeholder="请输入密码" style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:8px;">
            </div>
            <button id="authSubmit" class="btn" style="width:100%;padding:12px;background:#8B4513;color:#fff;border:none;border-radius:8px;font-weight:500;">登 录</button>
            <p style="text-align:center;margin-top:14px;font-size:13px;color:#666;">
              <a href="#" id="switchAuth" style="color:#8B4513;">还没有账号？立即注册</a>
            </p>
          </div>
        </div>
      </div>
    `;
  }

  function showModal(mode) {
    let modal = document.getElementById('authModal');
    if (!modal) {
      document.body.insertAdjacentHTML('beforeend', buildModalHtml());
      modal = document.getElementById('authModal');
      bindModalEvents();
    }
    modal.style.display = 'flex';
    const isLogin = mode === 'login';
    document.getElementById('authTitle').textContent = isLogin ? '用户登录' : '用户注册';
    document.getElementById('authSubmit').textContent = isLogin ? '登 录' : '注 册';
    document.getElementById('switchAuth').textContent = isLogin ? '还没有账号？立即注册' : '已有账号？立即登录';
    document.getElementById('nameGroup').style.display = isLogin ? 'none' : 'block';
    document.getElementById('authError').style.display = 'none';
    modal.dataset.mode = isLogin ? 'login' : 'register';
  }

  function hideModal() {
    const modal = document.getElementById('authModal');
    if (modal) modal.style.display = 'none';
  }

  function bindModalEvents() {
    document.getElementById('closeAuth').addEventListener('click', hideModal);
    document.getElementById('authModal').addEventListener('click', (e) => {
      if (e.target.id === 'authModal') hideModal();
    });
    document.getElementById('switchAuth').addEventListener('click', (e) => {
      e.preventDefault();
      const modal = document.getElementById('authModal');
      showModal(modal.dataset.mode === 'login' ? 'register' : 'login');
    });
    document.getElementById('authSubmit').addEventListener('click', onSubmit);
  }

  async function onSubmit() {
    const modal = document.getElementById('authModal');
    const mode = modal.dataset.mode;
    const mobile = document.getElementById('authMobile').value.trim();
    const password = document.getElementById('authPassword').value;
    const name = document.getElementById('authName').value.trim();
    const errEl = document.getElementById('authError');

    if (!/^1[3-9]\d{9}$/.test(mobile)) {
      errEl.textContent = '请输入正确的手机号'; errEl.style.display = 'block'; return;
    }
    if (password.length < 6) {
      errEl.textContent = '密码长度不能少于6位'; errEl.style.display = 'block'; return;
    }
    if (mode === 'register' && !name) {
      errEl.textContent = '请输入姓名'; errEl.style.display = 'block'; return;
    }

    const data = { mobile, password };
    if (mode === 'register') data.name = name;

    try {
      const res = await window.API[mode === 'login' ? 'login' : 'register'](data);
      if (res.code === 200 && res.data) {
        saveUser(res.data);
        hideModal();
        updateUI();
        if (typeof window.onAuthSuccess === 'function') window.onAuthSuccess();
      } else {
        errEl.textContent = res.msg || '操作失败'; errEl.style.display = 'block';
      }
    } catch (e) {
      errEl.textContent = e.message || '网络错误，请稍后重试'; errEl.style.display = 'block';
    }
  }

  function injectHeaderEntry() {
    const header = document.querySelector('.site-header .header-inner');
    if (!header || document.querySelector('.header-user')) return;
    const el = document.createElement('div');
    el.className = 'header-user';
    el.setAttribute('data-guest', 'true');
    el.innerHTML = '<button class="header-user-btn" id="headerLoginBtn">登录</button>';
    header.insertBefore(el, header.querySelector('.menu-btn'));
    document.getElementById('headerLoginBtn').addEventListener('click', () => showModal('login'));
  }

  function updateHeaderUser() {
    const user = getUser();
    let el = document.querySelector('.header-user');
    if (!el) return;
    if (user) {
      el.removeAttribute('data-guest');
      el.setAttribute('data-auth', 'true');
      el.innerHTML = `
        <div class="header-user-info" id="headerUserInfo">
          <img class="header-user-avatar" src="images/mrtx.png" alt="头像" onerror="this.style.display='none'">
          <span class="header-user-name">${escapeHtml(user.name || user.mobile)}</span>
        </div>
        <div class="header-user-menu" id="headerUserMenu" style="display:none;">
          <a class="header-user-menu-item" id="headerProfileBtn" href="${window.location.origin}/pages/profile.html">个人中心</a>
          <button class="header-user-menu-item" id="headerLogoutBtn">退出登录</button>
        </div>
      `;
      const info = document.getElementById('headerUserInfo');
      const menu = document.getElementById('headerUserMenu');
      if (info && menu) {
        info.addEventListener('click', () => {
          menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        });
        document.addEventListener('click', (e) => {
          if (!info.contains(e.target) && !menu.contains(e.target)) menu.style.display = 'none';
        });
      }
      const logoutBtn = document.getElementById('headerLogoutBtn');
      if (logoutBtn) {
        logoutBtn.addEventListener('click', () => {
          clearUser();
          updateUI();
          window.location.reload();
        });
      }
    } else {
      el.setAttribute('data-guest', 'true');
      el.removeAttribute('data-auth');
      el.innerHTML = '<button class="header-user-btn" id="headerLoginBtn">登录</button>';
      document.getElementById('headerLoginBtn').addEventListener('click', () => showModal('login'));
    }
  }

  function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  function updateUI() {
    injectHeaderEntry();
    updateHeaderUser();
  }

  function requireLogin(callback, options) {
    options = options || {};
    if (getUser()) {
      if (callback) callback();
      return true;
    }
    const message = options.message || '请先登录后再继续操作';
    showModal('login');
    setTimeout(() => {
      const errEl = document.getElementById('authError');
      if (errEl) { errEl.textContent = message; errEl.style.display = 'block'; }
      if (typeof showToast === 'function') showToast(message, 'error');
    }, 0);
    window.onAuthSuccess = () => { if (callback) callback(); };
    return false;
  }

  window.Auth = {
    user: getUser,
    isLogin: () => !!getUser(),
    requireLogin,
    showModal,
    hideModal,
    logout: () => { clearUser(); updateUI(); window.location.reload(); }
  };

  document.addEventListener('DOMContentLoaded', updateUI);
})();