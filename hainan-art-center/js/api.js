/**
 * 前端 API 调用封装
 * 所有动态数据均通过此处请求 PHP 后端接口
 */
(function () {
  'use strict';

  const API_BASE = window.location.origin + '/api';

  function request(url, options = {}) {
    const token = localStorage.getItem('hnart_token');
    const headers = {
      'Accept': 'application/json',
      ...options.headers
    };
    if (token) headers['X-Token'] = token;

    return fetch(API_BASE + url, {
      ...options,
      headers
    }).then(async res => {
      const data = await res.json().catch(() => ({}));
      if (!res.ok || (data && data.code !== 200 && data.code !== undefined)) {
        const err = new Error(data.msg || '请求失败');
        err.response = data;
        err.status = res.status;
        throw err;
      }
      return data;
    });
  }

  const getParams = (params) => {
    const arr = [];
    for (const k in params) {
      if (params[k] !== undefined && params[k] !== null && params[k] !== '') {
        arr.push(encodeURIComponent(k) + '=' + encodeURIComponent(params[k]));
      }
    }
    return arr.length ? '?' + arr.join('&') : '';
  };

  // 后端下划线字段转换为前端驼峰字段
  function toCamelCase(obj) {
    if (obj === null || obj === undefined) return obj;
    if (Array.isArray(obj)) return obj.map(toCamelCase);
    if (typeof obj !== 'object') return obj;
    const result = {};
    for (const key in obj) {
      if (!Object.prototype.hasOwnProperty.call(obj, key)) continue;
      const newKey = key.replace(/_([a-z])/g, (_, letter) => letter.toUpperCase());
      result[newKey] = toCamelCase(obj[key]);
    }
    return result;
  }

  // 转换 auctions_houses 的 specialty 字符串为数组
  function transformAuctionHouse(item) {
    if (!item) return item;
    if (typeof item.specialty === 'string' && item.specialty.length) {
      item.specialty = item.specialty.split(/[,，]/).map(s => s.trim()).filter(Boolean);
    }
    return item;
  }

  // 安全的本地静态数据回退
  function staticData() {
    return window.DB || {};
  }

  function fallbackBanners() {
    return staticData().banners || [];
  }
  function fallbackAnnouncements(limit = 10) {
    const arr = staticData().announcements || [];
    return limit ? arr.slice(0, limit) : arr;
  }
  function fallbackExhibitions(status = null) {
    const arr = staticData().exhibitions || [];
    if (!status || status === 'all') return arr;
    return arr.filter(e => e.status === status);
  }
  function fallbackCollections(params = {}) {
    const arr = staticData().collections || [];
    let data = arr;
    if (params.keyword) {
      const kw = params.keyword.toLowerCase();
      data = data.filter(c =>
        c.id.toLowerCase().includes(kw) ||
        c.name.toLowerCase().includes(kw) ||
        (c.owner && c.owner.toLowerCase().includes(kw))
      );
    }
    if (params.category) data = data.filter(c => c.category === params.category);
    if (params.exhibitionId) data = data.filter(c => c.exhibitionId === params.exhibitionId);
    return data;
  }
  function fallbackCollectionById(id) {
    return (staticData().collections || []).find(c => c.id === id) || (staticData().allCollections || []).find(c => c.id === id);
  }
  function fallbackAuctionHouses() {
    return (staticData().auctionHouses || []).map(transformAuctionHouse);
  }
  function fallbackPartners() {
    return staticData().partners || [];
  }

  window.API = {
    get: (url, params) => request(url + getParams(params || {})),
    post: (url, data) => request(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    }),

    // 公共数据
    banners: () => window.API.get('/data.php', { type: 'banners' }).then(res => toCamelCase(res.data || [])).catch(() => fallbackBanners()),
    announcements: () => window.API.get('/data.php', { type: 'announcements' }).then(res => toCamelCase(res.data || [])).catch(() => fallbackAnnouncements(10)),
    stats: () => window.API.get('/data.php', { type: 'stats' }).then(res => toCamelCase(res.data || [])).catch(() => []),
    exhibitions: (status) => window.API.get('/data.php', { type: 'exhibitions', status }).then(res => toCamelCase(res.data || [])).catch(() => fallbackExhibitions(status)),
    exhibition: (id) => window.API.get('/data.php', { type: 'exhibition', id }).then(res => toCamelCase(res.data)).catch(() => fallbackExhibitions('all').find(e => e.id === id)),
    collections: (params) => window.API.get('/data.php', { type: 'collections', ...params }).then(res => toCamelCase(res.data || [])).catch(() => fallbackCollections(params)),
    collection: (id) => window.API.get('/data.php', { type: 'collection', id }).then(res => toCamelCase(res.data)).catch(() => fallbackCollectionById(id)),
    collectionSearch: (keyword) => window.API.get('/data.php', { type: 'collection_search', keyword }).then(res => toCamelCase(res.data || [])).catch(() => {
      const kw = keyword.toLowerCase();
      const arr = (staticData().collections || []).concat(staticData().allCollections || []);
      return arr.filter(c => c.id.toLowerCase().includes(kw) || c.name.toLowerCase().includes(kw));
    }),
    allCollection: (no) => window.API.get('/data.php', { type: 'collection', source: 'all', no }).then(res => toCamelCase(res.data)).catch(() => null),
    auctionHouses: () => window.API.get('/data.php', { type: 'auction_houses' }).then(res => (toCamelCase(res.data || [])).map(transformAuctionHouse)).catch(() => fallbackAuctionHouses()),
    partners: () => window.API.get('/data.php', { type: 'partners' }).then(res => toCamelCase(res.data || [])).catch(() => fallbackPartners()),
    settings: () => window.API.get('/data.php', { type: 'settings' }).then(res => res.data || {}).catch(() => ({})),

    // 用户
    login: (data) => window.API.post('/login.php', data),
    register: (data) => window.API.post('/register.php', data),

    // 提交申请
    submit: (type, data) => window.API.post('/submit.php', { type, ...data }),

    // 留言
    contact: (data) => window.API.post('/contact.php', data),

    // 客服聊天
    chatMessages: () => window.API.get('/chat.php', { action: 'messages' }),
    chatSend: (data) => window.API.post('/chat.php?action=send', data),
    chatUnread: () => window.API.get('/chat.php', { action: 'unread' }),
    chatMarkRead: () => window.API.post('/chat.php?action=mark_read'),

    // 文件上传
    upload: (file) => {
      const token = localStorage.getItem('hnart_token');
      const form = new FormData();
      form.append('file', file);
      return fetch(API_BASE + '/upload.php', {
        method: 'POST',
        headers: token ? { 'X-Token': token } : {},
        body: form
      }).then(async res => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok || (data && data.code !== 200 && data.code !== undefined)) {
          const err = new Error(data.msg || '上传失败');
          err.response = data;
          err.status = res.status;
          throw err;
        }
        return data;
      });
    },

    // 个人中心
    profile: () => window.API.get('/user.php'),
    updateProfile: (data) => window.API.post('/user.php', { action: 'update', ...data }),
    changePassword: (data) => window.API.post('/user.php', { action: 'change_password', ...data }),
    myApplications: () => window.API.get('/user_applications.php'),
    myCollections: () => window.API.get('/user_collections.php').then(res => {
      res.data = toCamelCase(res.data || []);
      return res;
    }).catch(() => ({ data: [] })),
    wallet: () => window.API.get('/wallet.php'),
    withdraw: (data) => window.API.post('/wallet.php', { action: 'withdraw', ...data })
  };

  // 暴露与 data.js 兼容的 DataAPI，所有方法返回 Promise
  window.DataAPI = {
    getBanners: () => window.API.banners(),
    getAnnouncements: (limit = 5) => window.API.announcements().then(arr => arr.slice(0, limit)),
    getExhibitions: (status = null) => window.API.exhibitions(status || 'all'),
    getExhibitionById: (id) => window.API.exhibition(id),
    getCollections: (keyword = '') => window.API.collections({ keyword }),
    getCollectionById: (id) => window.API.collection(id),
    getAllCollectionByNo: (no) => window.API.allCollection(no),
    searchCollections: (keyword) => window.API.collectionSearch(keyword),
    getCollectionsByExhibitionId: (exhibitionId) => window.API.collections({ exhibition_id: exhibitionId }),
    getAuctionHouses: () => window.API.auctionHouses(),
    getPartners: () => window.API.partners()
  };
})();
