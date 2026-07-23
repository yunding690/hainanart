(function() {
    'use strict';
    const container = document.querySelector('.chat-layout');
    if (!container) return;

    const sessionId = parseInt(container.dataset.sessionId || '0', 10);
    const messagesWrap = document.getElementById('chatMessages');
    const replyForm = document.getElementById('replyForm');
    const replyInput = document.getElementById('replyInput');
    const replyBtn = document.getElementById('replyBtn');
    const adminImageBtn = document.getElementById('adminImageBtn');
    const adminImageInput = document.getElementById('adminImageInput');
    const contextMenu = document.getElementById('chatContextMenu');
    const forwardModal = document.getElementById('chatForwardModal');

    let lastMessageId = 0;
    let pollTimer = null;
    let isRemarkEditing = false;
    let userScrolledUp = false;        // 用户是否手动上滑查看历史
    let contextTargetMsg = null;       // 右键目标消息 DOM
    let contextTargetData = null;      // 右键目标消息数据
    let forwardMessageId = null;       // 当前要转发的消息 ID
    let forwardSelected = [];          // 转发已选会话 ID 集合
    let forwardExpandedCats = new Set(); // 转发弹窗内展开的分类 id（默认全部收起）
    let lastForwardSessions = [];      // 最近一次加载的全部转发会话（用于全选/分类全选）
    let restoreScrollPending = false;  // 初次加载后是否恢复左侧列表滚动位置
    let lightboxReady = false;         // 图片放大查看是否已绑定
    let collapsedCats = new Set();     // 记录被收起的分组 id，轮询刷新后保持状态
    // 跨页面跳转（点击会话会整页刷新）时保持折叠状态
    try {
        var savedCollapsed = sessionStorage.getItem('chatCollapsedCats');
        if (savedCollapsed) savedCollapsed.split(',').forEach(function(id) {
            if (id !== '') collapsedCats.add(parseInt(id, 10));
        });
    } catch (e) {}
    function persistCollapsedCats() {
        try { sessionStorage.setItem('chatCollapsedCats', Array.from(collapsedCats).join(',')); } catch (e) {}
    }

    /* ==================== 工具函数 ==================== */

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m];
        });
    }

    function isNearBottom(el) {
        return el.scrollHeight - el.scrollTop - el.clientHeight < 60;
    }

    function scrollToBottom(force) {
        if (!messagesWrap) return;
        if (force || !userScrolledUp) {
            messagesWrap.scrollTop = messagesWrap.scrollHeight;
        }
    }

    function updateLastMessageId() {
        if (!messagesWrap) return;
        const items = messagesWrap.querySelectorAll('.chat-message[data-id]');
        if (items.length) {
            lastMessageId = Math.max.apply(null, Array.from(items).map(function(el) { return parseInt(el.dataset.id, 10); }));
        }
    }

    function formatMessageTime(dateStr) {
        const d = new Date(dateStr.replace(' ', 'T'));
        if (isNaN(d)) return '';
        return d.getFullYear() + '-' +
            String(d.getMonth() + 1).padStart(2, '0') + '-' +
            String(d.getDate()).padStart(2, '0') + ' ' +
            String(d.getHours()).padStart(2, '0') + ':' +
            String(d.getMinutes()).padStart(2, '0');
    }

    // 简单 toast 提示
    function showToast(msg) {
        var toast = document.getElementById('_chatToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = '_chatToast';
            toast.style.cssText = 'position:fixed;top:20px;left:50%;transform:translateX(-50%);background:rgba(0,0,0,0.78);color:#fff;padding:8px 20px;border-radius:6px;font-size:14px;z-index:99999;pointer-events:none;opacity:0;transition:opacity .25s;';
            document.body.appendChild(toast);
        }
        toast.textContent = msg;
        toast.style.opacity = '1';
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function() { toast.style.opacity = '0'; }, 1800);
    }

    // 将图片二进制写入剪贴板（可直接粘贴到其他应用）
    function copyImageToClipboard(imgUrl) {
        if (imgUrl.indexOf('/') === 0) imgUrl = window.location.origin + imgUrl;
        fetch(imgUrl)
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.blob();
            })
            .then(function(blob) {
                return navigator.clipboard.write([
                    new ClipboardItem({ [blob.type]: blob })
                ]);
            })
            .then(function() {
                showToast('图片已复制，可直接粘贴');
            })
            .catch(function() {
                // 回退：复制 URL
                navigator.clipboard.writeText(imgUrl).then(function() {
                    showToast('已复制图片链接（浏览器不支持复制图片）');
                }).catch(function() {
                    prompt('复制以下图片地址：', imgUrl);
                });
            });
    }

    // 图片放大查看（点击消息图片弹出全屏查看，支持缩放）
    function openImageLightbox(url) {
        var overlay = document.getElementById('_imgLightbox');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = '_imgLightbox';
            overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.85);z-index:100000;display:none;align-items:center;justify-content:center;flex-direction:column;overflow:hidden;';
            overlay.innerHTML = '<img style="max-width:92%;max-height:80%;border-radius:8px;box-shadow:0 4px 30px rgba(0,0,0,0.5);cursor:zoom-in;transition:transform .15s;transform-origin:center center;">' +
                '<div style="color:#fff;font-size:13px;margin-top:14px;opacity:0.75;user-select:none;">点击图片放大/缩小 · 滚轮缩放 · 点击空白处关闭</div>';
            document.body.appendChild(overlay);
            var lbImg = overlay.querySelector('img');
            function applyScale() {
                var s = overlay._scale || 1;
                lbImg.style.transform = 'scale(' + s + ')';
                lbImg.style.cursor = s > 1 ? 'zoom-out' : 'zoom-in';
            }
            lbImg.addEventListener('click', function(e) {
                e.stopPropagation();
                overlay._scale = (overlay._scale || 1) > 1 ? 1 : 2;
                applyScale();
            });
            overlay.addEventListener('wheel', function(e) {
                e.preventDefault();
                var s = overlay._scale || 1;
                s += (e.deltaY < 0 ? 0.2 : -0.2);
                if (s < 0.5) s = 0.5;
                if (s > 5) s = 5;
                overlay._scale = s;
                applyScale();
            }, { passive: false });
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) overlay.style.display = 'none';
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && overlay.style.display === 'flex') overlay.style.display = 'none';
            });
        }
        overlay._scale = 1;
        var imgEl = overlay.querySelector('img');
        imgEl.style.transform = 'scale(1)';
        overlay.style.display = 'flex';
        imgEl.removeAttribute('src');
        imgEl.src = url;
    }

    function postJSON(url, body) {
        // 从 URL 提取 action 参数，写入请求体 _action 字段
        // 防止部分服务器环境在 POST JSON 请求中丢失 query string
        var qs = url.indexOf('?');
        if (qs > -1) {
            var params = new URLSearchParams(url.substring(qs + 1));
            var action = params.get('action');
            if (action && !body._action) {
                body._action = action;
            }
        }
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        }).then(function(r) { return r.json(); });
    }

    /* ==================== 消息渲染 ==================== */

    function renderMessage(msg) {
        var id = msg.id || 0;
        var type = msg.sender_type || 'user';
        var msgType = msg.msg_type || 'text';
        var isRecalled = !!msg.is_recalled;
        var time = formatMessageTime(msg.created_at);
        var extra = null;
        try {
            if (msg.extra) extra = typeof msg.extra === 'string' ? JSON.parse(msg.extra) : msg.extra;
        } catch(e) {}
        var recalledClass = isRecalled ? ' recalled' : '';
        var bubbleHtml = '';
        if (isRecalled) {
            bubbleHtml = '<div class="bubble bubble-recalled">消息已撤回</div>';
        } else if (msgType === 'image') {
            var imgUrl = extra && extra.url ? extra.url : msg.message;
            bubbleHtml = '<div class="bubble bubble-image"><img src="' + escapeHtml(imgUrl) + '" alt="图片" onerror="this.parentElement.innerHTML=\'<em>图片加载失败</em>\'"></div>';
        } else if (msgType === 'card') {
            var e = extra || {};
            bubbleHtml = '<div class="bubble bubble-card">' +
                '<a href="../pages/collection-detail-all.html?no=' + encodeURIComponent(e.collectionId || '') + '" target="_blank" class="card-link">' +
                '<img src="' + escapeHtml(e.image || '../images/mrtx.png') + '" alt="" onerror="this.style.display=\'none\'">' +
                '<div class="card-body">' +
                '<span class="card-tag">' + escapeHtml(e.category || '藏品') + '</span>' +
                '<span class="card-title">' + escapeHtml(e.name || '') + '</span>' +
                '<span class="card-id">编号：' + escapeHtml(e.collectionId || '-') + '</span>' +
                '</div></a></div>';
        } else {
            bubbleHtml = '<div class="bubble">' + escapeHtml(msg.message).replace(/\n/g, '<br>') + '</div>';
        }
        var dataAttrs = ' data-id="' + id + '" data-type="' + msgType + '"' +
            (isRecalled ? ' data-recalled="1"' : '') +
            ' data-sender="' + type + '"';
        if (msgType === 'image' && extra && extra.url) {
            dataAttrs += ' data-img-url="' + escapeHtml(extra.url) + '"';
        }
        return '<div class="chat-message ' + type + recalledClass + '"' + dataAttrs + '>' +
            bubbleHtml +
            '<div class="time">' + time + '</div>' +
            '</div>';
    }

    function renderMessages(messages) {
        if (!messagesWrap) return;
        var wasNearBottom = isNearBottom(messagesWrap);
        if (!messages.length) {
            messagesWrap.innerHTML = '<div style="text-align:center;color:#999;padding:40px 20px;">暂无消息</div>';
            lastMessageId = 0;
            return;
        }
        // 增量更新：检查是否有新消息
        var existingIds = {};
        messagesWrap.querySelectorAll('.chat-message[data-id]').forEach(function(el) {
            existingIds[el.dataset.id] = true;
        });
        var hasNew = false;
        messages.forEach(function(m) { if (!existingIds[m.id]) hasNew = true; });

        var html = messages.map(renderMessage).join('');
        var wasSame = messagesWrap.innerHTML.trim().length === html.trim().length && !hasNew;

        if (!wasSame) {
            messagesWrap.innerHTML = html;
            updateLastMessageId();
            bindMessageContextMenu();
        }
        if (!userScrolledUp || wasNearBottom || hasNew && wasNearBottom) {
            scrollToBottom(true);
        }
    }

    async function loadMessages() {
        if (!sessionId) return;
        try {
            var res = await fetch('../api/chat.php?action=admin_messages&session_id=' + sessionId);
            var data = await res.json();
            if (data.code === 200) renderMessages(data.data || []);
        } catch (e) { console.error('加载消息失败', e); }
    }

    /* ==================== 会话列表渲染 ==================== */

    function renderSessionItem(s) {
        var name = s.name || s.mobile || '未知用户';
        var remark = s.remark || '';
        var lastType = s.last_msg_type || '';
        var lastMessage = s.last_message || '';
        var last;
        if (lastType === 'image') { last = '[图片]'; }
        else if (lastType === 'card') { last = '[藏品卡片]'; }
        else { last = lastMessage ? lastMessage.substring(0, 20) : (s.collection_id ? '藏品：' + s.collection_id : '在线咨询'); }
        var pinned = parseInt(s.pinned || 0, 10);
        var pinnedClass = pinned ? 'pinned' : '';
        var cls = 'session-item';
        if (pinned) cls += ' pinned';
        if (s.id === sessionId) cls += ' active';
        var unread = parseInt(s.unread || 0, 10);
        var badgeDisplay = unread > 0 ? 'inline-block' : 'none';
        var remarkSuffix = '';
        if (remark) remarkSuffix = '<span class="remark-suffix">（' + escapeHtml(remark) + '）</span>';
        var catId = s.category_id || 0;
        return '<li class="' + cls + '" data-session-id="' + s.id + '" data-category-id="' + catId + '">' +
            '<div class="user-row">' +
            '<span class="user-name">' + escapeHtml(name) + remarkSuffix + '</span>' +
            '<span class="session-pin-btn ' + pinnedClass + '" data-session-id="' + s.id + '" title="置顶/取消置顶">📌</span>' +
            '<span class="remark-edit-btn" data-session-id="' + s.id + '" data-remark="' + escapeHtml(remark) + '" title="编辑备注">✎</span>' +
            '<span class="session-move-btn" data-session-id="' + s.id + '" title="移动到分组">▾</span>' +
            '</div>' +
            '<div class="last">' + escapeHtml(last) + '</div>' +
            '<span class="badge" style="display:' + badgeDisplay + '">' + unread + '</span>' +
            '</li>';
    }

    function renderCategoryGroup(cat, sessions, allCategories) {
        var name = escapeHtml(cat.name || '未分类');
        var count = sessions.length;
        var catId = cat.id || 0;
        // 分类级未读总数（即便收起也显示）
        var unreadTotal = 0;
        sessions.forEach(function(s) { unreadTotal += parseInt(s.unread || 0, 10); });
        var isCollapsed = collapsedCats.has(catId);
        var sessionsHtml = sessions.length
            ? sessions.map(renderSessionItem).join('')
            : '<li class="session-empty">暂无会话</li>';
        var extraBtns = catId === 0 ? '' :
            '<span class="category-edit-btn" data-cat-id="' + catId + '" data-cat-name="' + escapeHtml(cat.name) + '" title="编辑分组">✎</span>' +
            '<span class="category-del-btn" data-cat-id="' + catId + '" title="删除分组">✕</span>';
        var unreadBadge = unreadTotal > 0
            ? '<span class="category-unread">' + unreadTotal + '</span>'
            : '';
        return '<div class="chat-category-group" data-category-id="' + catId + '">' +
            '<div class="category-header">' +
            '<span class="category-toggle">' + (isCollapsed ? '▸' : '▾') + '</span>' +
            '<span class="category-name">' + name + '</span>' +
            '<span class="category-count">' + count + '</span>' +
            unreadBadge +
            extraBtns +
            '</div>' +
            '<ul class="chat-session-list category-sessions" id="catSessions_' + catId + '" style="display:' + (isCollapsed ? 'none' : '') + '">' + sessionsHtml + '</ul>' +
            '</div>';
    }

    function renderAllSessions(sessions, categories) {
        var wrap = document.getElementById('chatSessionWrap');
        if (!wrap) return;

        // 渲染前记录当前滚动位置，渲染后恢复，避免轮询重绘导致跳回顶部
        var prevScroll = wrap.scrollTop;

        var cats = categories.slice();
        cats.push({ id: 0, name: '未分类' });

        var grouped = {};
        cats.forEach(function(c) { grouped[c.id] = []; });
        sessions.forEach(function(s) {
            var cid = s.category_id ? parseInt(s.category_id) : 0;
            if (!grouped[cid]) grouped[cid] = [];
            grouped[cid].push(s);
        });
        // 每个分组内：置顶的排最前，其余按最后消息时间倒序
        Object.keys(grouped).forEach(function(k) {
            grouped[k].sort(function(a, b) {
                var pa = parseInt(a.pinned || 0, 10), pb = parseInt(b.pinned || 0, 10);
                if (pa !== pb) return pb - pa;
                return (b.last_message_at || '').localeCompare(a.last_message_at || '');
            });
        });

        var html = '';
        cats.forEach(function(c) {
            html += renderCategoryGroup(c, grouped[c.id] || [], categories);
        });

        var searchText = (document.getElementById('chatSearchInput') || {}).value || '';
        var found = searchText.length > 0;
        html += '<div class="chat-no-results" style="display:' + (found && sessions.length === 0 ? 'block' : 'none') + ';text-align:center;color:#999;padding:20px;">无匹配结果</div>';

        wrap.innerHTML = html;
        bindCategoryEvents();
        bindSessionClick();
        bindSessionPin();
        bindRemarkEdit();
        bindSessionMove();

        // 同步恢复滚动位置：innerHTML 与 scrollTop 在同一 JS 任务内设置，
        // 浏览器只会绘制一次最终位置，不会出现「先跳顶部再回来」的闪烁。
        if (restoreScrollPending) {
            restoreScrollPending = false;
            var savedTop = parseInt(sessionStorage.getItem('chatSidebarScroll') || '0', 10);
            if (savedTop) wrap.scrollTop = savedTop;
            sessionStorage.removeItem('chatSidebarScroll');
        } else {
            wrap.scrollTop = prevScroll;
        }
    }

    async function loadSessions() {
        try {
            var res = await fetch('../api/chat.php?action=admin_sessions');
            var data = await res.json();
            if (data.code !== 200) return;
            var sessions = data.data.sessions || data.data || [];
            var categories = data.data.categories || [];
            if (!sessions.length && !categories.length) {
                // 向后兼容旧格式
                sessions = data.data || [];
            }
            renderAllSessions(sessions, categories);
            // 轮询刷新后若搜索仍活跃则重新应用过滤
            if (searchActive) applySearchFilter();
        } catch (e) { console.error('加载会话列表失败', e); }
    }

    /* ==================== 分类操作 ==================== */

    function bindCategoryEvents() {
        // 切换折叠
        document.querySelectorAll('.category-toggle').forEach(function(tgl) {
            tgl.addEventListener('click', function(e) {
                e.stopPropagation();
                var group = tgl.closest('.chat-category-group');
                var list = group.querySelector('.category-sessions');
                var catId = parseInt(group.dataset.categoryId || '0', 10);
                if (list.style.display === 'none') {
                    list.style.display = '';
                    tgl.textContent = '▾';
                    collapsedCats.delete(catId);
                } else {
                    list.style.display = 'none';
                    tgl.textContent = '▸';
                    collapsedCats.add(catId);
                }
                persistCollapsedCats();
            });
        });
        // 编辑分类
        document.querySelectorAll('.category-edit-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var catId = parseInt(btn.dataset.catId);
                var oldName = btn.dataset.catName;
                var group = btn.closest('.chat-category-group');
                var nameSpan = group.querySelector('.category-name');
                var input = document.createElement('input');
                input.type = 'text';
                input.className = 'category-edit-input';
                input.value = oldName;
                input.style.cssText = 'flex:1;padding:2px 4px;border:1px solid var(--admin-primary);border-radius:4px;font-size:13px;';
                nameSpan.replaceWith(input);
                input.focus();
                input.select();
                function finish(val) {
                    val = val.trim();
                    if (val && val !== oldName) {
                        postJSON('../api/chat.php?action=category_update', { id: catId, name: val }).then(function(d) {
                            if (d.code === 200) loadSessions();
                        });
                    } else {
                        var span = document.createElement('span');
                        span.className = 'category-name';
                        span.textContent = oldName;
                        input.replaceWith(span);
                    }
                }
                input.addEventListener('keydown', function(ev) {
                    if (ev.key === 'Enter') finish(input.value);
                    if (ev.key === 'Escape') finish(oldName);
                });
                input.addEventListener('blur', function() { finish(input.value); });
            });
        });
        // 删除分类
        document.querySelectorAll('.category-del-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var catId = parseInt(btn.dataset.catId);
                if (!confirm('确定删除该分组？会话将移回"未分类"。')) return;
                postJSON('../api/chat.php?action=category_delete', { id: catId }).then(function(d) {
                    if (d.code === 200) loadSessions();
                });
            });
        });
    }

    // 移动会话到其他分组
    function bindSessionMove() {
        document.querySelectorAll('.session-move-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var sid = parseInt(btn.dataset.sessionId);
                var li = btn.closest('.session-item');
                var currentCatId = parseInt(li.dataset.categoryId) || 0;
                // 创建选择菜单
                var oldMenu = document.querySelector('.session-move-menu');
                if (oldMenu) oldMenu.remove();
                fetch('../api/chat.php?action=category_list').then(function(r) { return r.json(); }).then(function(d) {
                    if (d.code !== 200) return;
                    var cats = d.data || [];
                    var menu = document.createElement('div');
                    menu.className = 'session-move-menu';
                    menu.innerHTML = '<div class="move-menu-item" data-cat-id="">未分类</div><hr>';
                    cats.forEach(function(c) {
                        menu.innerHTML += '<div class="move-menu-item" data-cat-id="' + c.id + '">' + escapeHtml(c.name) + '</div>';
                    });
                    document.body.appendChild(menu);
                    var rect = btn.getBoundingClientRect();
                    menu.style.top = rect.bottom + 'px';
                    menu.style.left = rect.left + 'px';
                    menu.querySelectorAll('.move-menu-item').forEach(function(item) {
                        item.addEventListener('click', function() {
                            var targetCatId = item.dataset.catId === '' ? null : parseInt(item.dataset.catId);
                            postJSON('../api/chat.php?action=category_assign', { session_id: sid, category_id: targetCatId }).then(function(r2) {
                                if (r2.code === 200) loadSessions();
                            });
                            menu.remove();
                        });
                    });
                    function closeMenu(ev) { if (!menu.contains(ev.target)) { menu.remove(); document.removeEventListener('click', closeMenu); } }
                    setTimeout(function() { document.addEventListener('click', closeMenu); }, 10);
                });
            });
        });
    }

    /* ==================== 搜索过滤 ==================== */

    var searchActive = false;

    // 根据当前搜索框内容重新应用过滤（供 poll 后调用）
    function applySearchFilter() {
        var input = document.getElementById('chatSearchInput');
        if (!input) return;
        var query = input.value.trim().toLowerCase();
        if (!query) return;
        var wrap = document.getElementById('chatSessionWrap');
        if (!wrap) return;
        var sessionItems = wrap.querySelectorAll('.session-item');
        var anyVisible = false;
        sessionItems.forEach(function(li) {
            var nameSpan = li.querySelector('.user-name');
            var name = nameSpan ? nameSpan.textContent.toLowerCase() : '';
            if (name.indexOf(query) >= 0) {
                li.style.display = '';
                anyVisible = true;
            } else {
                li.style.display = 'none';
            }
        });
        var noResults = wrap.querySelector('.chat-no-results');
        if (noResults) noResults.style.display = anyVisible ? 'none' : 'block';
        // 展开所有分组以便搜索结果显示
        wrap.querySelectorAll('.category-sessions').forEach(function(ul) { ul.style.display = ''; });
        wrap.querySelectorAll('.category-toggle').forEach(function(t) { t.textContent = '▾'; });
    }

    function doSearch(query) {
        var wrap = document.getElementById('chatSessionWrap');
        if (!wrap) return;
        var sessionItems = wrap.querySelectorAll('.session-item');
        var anyVisible = false;
        sessionItems.forEach(function(li) {
            var nameSpan = li.querySelector('.user-name');
            var name = nameSpan ? nameSpan.textContent.toLowerCase() : '';
            if (name.indexOf(query) >= 0) {
                li.style.display = '';
                anyVisible = true;
            } else {
                li.style.display = 'none';
            }
        });
        // 显示/隐藏空列表提示
        var noResults = wrap.querySelector('.chat-no-results');
        if (noResults) noResults.style.display = anyVisible ? 'none' : 'block';
        // 展开所有分组
        wrap.querySelectorAll('.category-sessions').forEach(function(ul) { ul.style.display = ''; });
        wrap.querySelectorAll('.category-toggle').forEach(function(t) { t.textContent = '▾'; });
    }

    function initSearch() {
        var input = document.getElementById('chatSearchInput');
        if (!input) return;
        input.addEventListener('input', function() {
            var query = input.value.trim().toLowerCase();
            if (!query) {
                searchActive = false;
                loadSessions();
                return;
            }
            searchActive = true;
            doSearch(query);
        });
    }

    /* ==================== 备注编辑 ==================== */

    function bindRemarkEdit() {
        document.querySelectorAll('.remark-edit-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var sid = btn.dataset.sessionId;
                var oldRemark = btn.dataset.remark || '';
                var li = btn.closest('.session-item');
                var existing = li.querySelector('.remark-inline-wrapper');
                if (existing) { existing.querySelector('input').focus(); return; }
                isRemarkEditing = true;
                var wrapper = document.createElement('div');
                wrapper.className = 'remark-inline-wrapper';
                wrapper.innerHTML = '<input class="remark-inline-input" value="' + escapeHtml(oldRemark) + '" placeholder="输入备注..." autocomplete="off">' +
                    '<button class="remark-save-btn" style="display:none;">保存</button>';
                btn.parentNode.parentNode.insertBefore(wrapper, btn.parentNode.nextSibling);
                var input = wrapper.querySelector('.remark-inline-input');
                input.focus(); input.select();
                function save() {
                    var newRemark = input.value.trim();
                    saveRemark(sid, newRemark, li);
                    wrapper.remove();
                    isRemarkEditing = false;
                }
                function cancel() {
                    wrapper.remove();
                    isRemarkEditing = false;
                }
                input.addEventListener('keydown', function(ev) {
                    if (ev.key === 'Enter') { ev.preventDefault(); save(); }
                    if (ev.key === 'Escape') { cancel(); }
                });
                setTimeout(function() {
                    input.addEventListener('blur', function() {
                        setTimeout(function() { if (wrapper.parentNode && isRemarkEditing) save(); }, 300);
                    });
                }, 200);
            });
        });
    }

    async function saveRemark(sid, remark, listItem) {
        try {
            await postJSON('../api/chat.php?action=save_remark', { sessionId: parseInt(sid), remark: remark });
            var nameSpan = listItem.querySelector('.user-name');
            if (nameSpan) {
                var oldSuffix = nameSpan.querySelector('.remark-suffix');
                if (oldSuffix) oldSuffix.remove();
                if (remark) {
                    var suffix = document.createElement('span');
                    suffix.className = 'remark-suffix';
                    suffix.textContent = '（' + remark + '）';
                    nameSpan.appendChild(suffix);
                }
            }
            var btn = listItem.querySelector('.remark-edit-btn');
            if (btn) btn.setAttribute('data-remark', remark);
            var headerName = document.querySelector('.header-user-name');
            if (headerName && parseInt(sid) === sessionId) {
                var headerRemark = headerName.parentElement.querySelector('.header-user-remark');
                if (remark) {
                    if (!headerRemark) { headerRemark = document.createElement('span'); headerRemark.className = 'header-user-remark'; headerName.parentElement.insertBefore(headerRemark, headerName.nextSibling); }
                    headerRemark.textContent = '（' + remark + '）';
                    headerRemark.style.display = '';
                } else if (headerRemark) { headerRemark.style.display = 'none'; }
            }
        } catch (e) { console.error('保存备注失败', e); }
    }

    function bindSessionClick() {
        document.querySelectorAll('.session-item').forEach(function(li) {
            li.addEventListener('click', function(e) {
                if (e.target.closest('.remark-edit-btn') || e.target.closest('.remark-inline-input') || e.target.closest('.session-move-btn') || e.target.closest('.session-pin-btn')) return;
                var sid = li.dataset.sessionId;
                if (sid) {
                    // 记录当前列表滚动位置，跳转到会话后回来不丢失
                    var wrap = document.getElementById('chatSessionWrap');
                    if (wrap) sessionStorage.setItem('chatSidebarScroll', wrap.scrollTop);
                    location.href = 'chat.php?session_id=' + sid;
                }
            });
        });
    }

    // 置顶/取消置顶会话
    function bindSessionPin() {
        document.querySelectorAll('.session-pin-btn').forEach(function(btn) {
            btn.addEventListener('click', async function(e) {
                e.stopPropagation();
                var sid = parseInt(btn.dataset.sessionId);
                if (!sid) return;
                var li = btn.closest('.session-item');
                var nowPinned = li && li.classList.contains('pinned') ? 0 : 1;
                try {
                    var res = await postJSON('../api/chat.php?action=toggle_pin', { sessionId: sid, pinned: nowPinned });
                    if (res.code === 200) {
                        await loadSessions();
                    } else { alert(res.msg || '操作失败'); }
                } catch (err) { console.error('置顶失败', err); }
            });
        });
    }

    /* ==================== 发送消息 ==================== */

    async function sendReply(text, msgType, extra) {
        if (!sessionId) return;
        msgType = msgType || 'text';
        var body = { sessionId: sessionId, message: text || '', msgType: msgType };
        if (extra) body.extra = extra;
        try {
            var res = await postJSON('../api/chat.php?action=admin_reply', body);
            if (res.code === 200) {
                replyInput.value = '';
                replyInput.focus();
                userScrolledUp = false;  // 自己发了消息，重置滚动状态
                await loadMessages();
                await loadSessions();
            } else { alert(res.msg || '发送失败'); }
        } catch (e) { console.error('发送失败', e); alert('发送失败'); }
    }

    if (replyForm) {
        replyForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var text = replyInput.value.trim();
            if (!text) return;
            replyBtn.disabled = true;
            sendReply(text, 'text').finally(function() { replyBtn.disabled = false; });
        });
    }

    // 自动调整 textarea 高度
    if (replyInput) {
        replyInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
        // 回车发送，Shift+Enter 换行
        replyInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                var text = replyInput.value.trim();
                if (!text) return;
                replyBtn.disabled = true;
                sendReply(text, 'text').finally(function() { replyBtn.disabled = false; });
            }
        });
    }

    /* ==================== 图片粘贴/拖入 ==================== */

    function uploadImageFile(file) {
        adminImageBtn.disabled = true;
        var formData = new FormData();
        formData.append('file', file);
        return fetch('../api/chat.php?action=admin_upload', { method: 'POST', body: formData })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.code === 200 && data.data && data.data.url) {
                    return sendReply('[图片]', 'image', { url: data.data.url });
                } else { alert(data.msg || '上传失败'); }
            })
            .catch(function() { alert('图片上传失败'); })
            .finally(function() { adminImageBtn.disabled = false; adminImageInput.value = ''; });
    }

    // 粘贴图片
    if (replyInput) {
        replyInput.addEventListener('paste', function(e) {
            var items = e.clipboardData && e.clipboardData.items;
            if (!items) return;
            for (var i = 0; i < items.length; i++) {
                if (items[i].type.indexOf('image') >= 0) {
                    e.preventDefault();
                    var file = items[i].getAsFile();
                    if (file) uploadImageFile(file);
                    return;
                }
            }
        });
    }

    // 拖入图片
    var chatInputArea = document.getElementById('chatInputArea');
    if (chatInputArea) {
        chatInputArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            chatInputArea.classList.add('drag-over');
        });
        chatInputArea.addEventListener('dragleave', function(e) {
            chatInputArea.classList.remove('drag-over');
        });
        chatInputArea.addEventListener('drop', function(e) {
            e.preventDefault();
            chatInputArea.classList.remove('drag-over');
            var files = e.dataTransfer && e.dataTransfer.files;
            if (files && files.length) {
                for (var i = 0; i < files.length; i++) {
                    if (files[i].type.indexOf('image') >= 0) {
                        uploadImageFile(files[i]);
                    }
                }
            }
        });
    }

    // 文件选择按钮
    if (adminImageBtn && adminImageInput) {
        adminImageBtn.addEventListener('click', function() { adminImageInput.click(); });
        adminImageInput.addEventListener('change', function() {
            var file = adminImageInput.files[0];
            if (!file) return;
            uploadImageFile(file);
        });
    }

    /* ==================== 右键菜单 ==================== */

    function bindMessageContextMenu() {
        if (!messagesWrap) return;
        messagesWrap.querySelectorAll('.chat-message').forEach(function(msgEl) {
            msgEl.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                contextTargetMsg = msgEl;
                var isRecalled = msgEl.dataset.recalled === '1';
                var sender = msgEl.dataset.sender;
                // 撤回只对管理员自己发的、未撤回的、2分钟内的消息开放
                var recallItem = contextMenu.querySelector('[data-action="recall"]');
                if (recallItem) {
                    recallItem.style.display = (sender === 'admin' && !isRecalled) ? '' : 'none';
                }
                var copyItem = contextMenu.querySelector('[data-action="copy"]');
                if (copyItem) {
                    copyItem.style.display = isRecalled ? 'none' : '';
                }
                contextMenu.style.display = 'block';
                contextMenu.style.top = e.clientY + 'px';
                contextMenu.style.left = e.clientX + 'px';
            });
        });
    }

    function hideContextMenu() {
        if (contextMenu) contextMenu.style.display = 'none';
    }

    document.addEventListener('click', function(e) {
        if (!contextMenu || !contextMenu.contains(e.target)) hideContextMenu();
    });

    if (contextMenu) {
        contextMenu.querySelectorAll('.context-item').forEach(function(item) {
            item.addEventListener('click', function() {
                var action = item.dataset.action;
                hideContextMenu();
                if (!contextTargetMsg) return;
                var msgId = parseInt(contextTargetMsg.dataset.id);
                if (!msgId) return;
                if (action === 'forward') {
                    forwardMessageId = msgId;
                    openForwardDialog();
                } else if (action === 'copy') {
                    var bubble = contextTargetMsg.querySelector('.bubble');
                    var text = bubble ? bubble.textContent : '';
                    var imgUrl = contextTargetMsg.dataset.imgUrl;
                    if (imgUrl) {
                        // 复制图片二进制到剪贴板，而非 URL 文本
                        copyImageToClipboard(imgUrl);
                    } else {
                        navigator.clipboard.writeText(text).then(function() { /* ok */ }).catch(function() { prompt('复制以下内容：', text); });
                    }
                } else if (action === 'recall') {
                    if (!confirm('确定撤回这条消息？')) return;
                    postJSON('../api/chat.php?action=recall_message', { message_id: msgId }).then(function(d) {
                        if (d.code === 200) loadMessages();
                        else alert(d.msg || '撤回失败');
                    });
                }
            });
        });
    }

    /* ==================== 转发对话框 ==================== */

    function openForwardDialog() {
        if (!forwardModal) return;
        forwardSelected = [];
        forwardExpandedCats = new Set();  // 每次打开默认全部收起
        updateForwardBtn();
        document.getElementById('forwardSearchInput').value = '';
        loadForwardList();
        forwardModal.style.display = 'block';
    }

    function closeForwardDialog() {
        if (forwardModal) forwardModal.style.display = 'none';
        forwardSelected = [];
        forwardExpandedCats = new Set();
    }

    function updateForwardBtn() {
        var btn = document.getElementById('forwardConfirmBtn');
        var countSpan = document.getElementById('forwardSelectedCount');
        if (btn) btn.disabled = forwardSelected.length === 0;
        if (countSpan) {
            if (forwardSelected.length > 0) {
                countSpan.style.display = '';
                countSpan.querySelector('b').textContent = forwardSelected.length;
            } else {
                countSpan.style.display = 'none';
            }
        }
    }

    async function loadForwardList() {
        var list = document.getElementById('forwardList');
        if (!list) return;
        var searchText = (document.getElementById('forwardSearchInput') || {}).value || '';
        searchText = searchText.toLowerCase();
        var prevScroll = list.scrollTop;
        try {
            var res = await fetch('../api/chat.php?action=admin_sessions');
            var data = await res.json();
            if (data.code !== 200) return;
            var sessions = data.data.sessions || data.data || [];
            lastForwardSessions = sessions;  // 缓存完整列表供「全选/分类全选」使用
            var categories = data.data.categories || [];
            var cats = categories.slice();
            cats.push({ id: 0, name: '未分类' });
            var grouped = {};
            cats.forEach(function(c) { grouped[c.id] = []; });
            sessions.forEach(function(s) {
                var cid = s.category_id ? parseInt(s.category_id) : 0;
                if (!grouped[cid]) grouped[cid] = [];
                // 搜索过滤
                var name = (s.name || s.mobile || '').toLowerCase();
                var remark = (s.remark || '').toLowerCase();
                if (searchText && name.indexOf(searchText) < 0 && remark.indexOf(searchText) < 0) return;
                grouped[cid].push(s);
            });

            var html = '';
            cats.forEach(function(c) {
                var gs = grouped[c.id] || [];
                if (gs.length === 0) return;
                var catIds = gs.map(function(s) { return s.id; });
                var allSelected = catIds.length > 0 && catIds.every(function(id) { return forwardSelected.indexOf(id) >= 0; });
                var isExpanded = forwardExpandedCats.has(c.id);
                html += '<div class="fwd-group" data-category-id="' + c.id + '">';
                html += '<div class="fwd-group-hd">';
                html += '<span class="fwd-toggle">' + (isExpanded ? '▾' : '▸') + '</span>';
                html += '<span class="fwd-cat-check' + (allSelected ? ' checked' : '') + '" data-cat-id="' + c.id + '" title="全选/取消本分类"></span>';
                html += '<span class="fwd-group-name">' + escapeHtml(c.name) + '</span>';
                html += '<span class="fwd-group-count">' + gs.length + '</span>';
                html += '</div>';
                html += '<div class="fwd-group-body" style="display:' + (isExpanded ? '' : 'none') + '">';
                gs.forEach(function(s) {
                    var name = s.name || s.mobile || '未知';
                    var remark = s.remark ? '（' + s.remark + '）' : '';
                    var isCurrent = s.id === sessionId;
                    var isChecked = forwardSelected.indexOf(s.id) >= 0;
                    html += '<div class="fwd-item' + (isCurrent ? ' current' : '') + (isChecked ? ' selected' : '') + '" data-session-id="' + s.id + '">' +
                        '<span class="fwd-checkbox' + (isChecked ? ' checked' : '') + '"></span>' +
                        '<span class="fwd-name">' + escapeHtml(name + remark) + '</span>' +
                        (isCurrent ? '<span class="fwd-tag">当前</span>' : '') +
                        '</div>';
                });
                html += '</div>';
                html += '</div>';
            });
            list.innerHTML = html || '<div style="text-align:center;color:#999;padding:20px;">无匹配会话</div>';
            list.scrollTop = prevScroll;  // 重渲染后保持滚动位置
            bindForwardItemClick();
            bindForwardGroupToggle();
            bindForwardCatCheck();
            updateForwardBtn();
        } catch (e) { console.error('加载转发列表失败', e); }
    }

    function bindForwardItemClick() {
        var list = document.getElementById('forwardList');
        if (!list) return;
        list.querySelectorAll('.fwd-item').forEach(function(item) {
            item.addEventListener('click', function() {
                var sid = parseInt(item.dataset.sessionId);
                var idx = forwardSelected.indexOf(sid);
                if (idx >= 0) forwardSelected.splice(idx, 1);
                else forwardSelected.push(sid);
                // 仅切换选择状态，需点「发送」才真正转发
                item.classList.toggle('selected');
                var cb = item.querySelector('.fwd-checkbox');
                if (cb) cb.classList.toggle('checked');
                updateForwardBtn();
                updateCatCheckState();
            });
        });
    }

    // 点击单个会话后，同步该分类「全选圈」的勾选状态（不整列重渲染）
    function updateCatCheckState() {
        document.querySelectorAll('.fwd-group').forEach(function(group) {
            var items = group.querySelectorAll('.fwd-item');
            var ids = Array.from(items).map(function(it) { return parseInt(it.dataset.sessionId); });
            var allSelected = ids.length > 0 && ids.every(function(id) { return forwardSelected.indexOf(id) >= 0; });
            var catCb = group.querySelector('.fwd-cat-check');
            if (catCb) catCb.classList.toggle('checked', allSelected);
        });
    }

    // 分类标题点击展开/收起
    function bindForwardGroupToggle() {
        document.querySelectorAll('.fwd-group-hd').forEach(function(hd) {
            hd.addEventListener('click', function(e) {
                if (e.target.closest('.fwd-cat-check')) return;  // 圆圈单独处理
                var group = hd.closest('.fwd-group');
                var body = group.querySelector('.fwd-group-body');
                var tgl = hd.querySelector('.fwd-toggle');
                var catId = parseInt(group.dataset.categoryId);
                if (body.style.display === 'none') {
                    body.style.display = '';
                    tgl.textContent = '▾';
                    forwardExpandedCats.add(catId);
                } else {
                    body.style.display = 'none';
                    tgl.textContent = '▸';
                    forwardExpandedCats.delete(catId);
                }
            });
        });
    }

    // 分类圆圈：一键全选/取消该分类下所有会话
    function bindForwardCatCheck() {
        document.querySelectorAll('.fwd-cat-check').forEach(function(cb) {
            cb.addEventListener('click', function(e) {
                e.stopPropagation();
                var catId = parseInt(cb.dataset.catId);
                var searchText = ((document.getElementById('forwardSearchInput') || {}).value || '').toLowerCase();
                var ids = lastForwardSessions.filter(function(s) {
                    var cid = s.category_id ? parseInt(s.category_id) : 0;
                    if (cid !== catId) return false;
                    if (searchText) {
                        var name = (s.name || s.mobile || '').toLowerCase();
                        var remark = (s.remark || '').toLowerCase();
                        return name.indexOf(searchText) >= 0 || remark.indexOf(searchText) >= 0;
                    }
                    return true;
                }).map(function(s) { return s.id; });
                var allSelected = ids.length > 0 && ids.every(function(id) { return forwardSelected.indexOf(id) >= 0; });
                if (allSelected) {
                    ids.forEach(function(id) {
                        var idx = forwardSelected.indexOf(id);
                        if (idx >= 0) forwardSelected.splice(idx, 1);
                    });
                } else {
                    ids.forEach(function(id) {
                        if (forwardSelected.indexOf(id) < 0) forwardSelected.push(id);
                    });
                }
                loadForwardList();
            });
        });
    }

    async function doForward() {
        if (!forwardMessageId || forwardSelected.length === 0) return;
        try {
            var res = await postJSON('../api/chat.php?action=forward_message', {
                message_id: forwardMessageId,
                session_ids: forwardSelected
            });
            if (res.code === 200) {
                closeForwardDialog();
                alert('已转发至 ' + res.data.count + ' 个会话');
                await loadSessions();
            } else { alert(res.msg || '转发失败'); }
        } catch (e) { console.error('转发失败', e); }
    }

    document.getElementById('forwardConfirmBtn') && document.getElementById('forwardConfirmBtn').addEventListener('click', doForward);
    document.getElementById('forwardCancelBtn') && document.getElementById('forwardCancelBtn').addEventListener('click', closeForwardDialog);
    document.getElementById('forwardCloseBtn') && document.getElementById('forwardCloseBtn').addEventListener('click', closeForwardDialog);
    document.querySelector('.forward-backdrop') && document.querySelector('.forward-backdrop').addEventListener('click', closeForwardDialog);

    // 全选/取消全选：勾选全部会话后仍需点「发送」才转发
    document.getElementById('forwardSelectAllBtn') && document.getElementById('forwardSelectAllBtn').addEventListener('click', function() {
        var allSelected = lastForwardSessions.length > 0 && lastForwardSessions.every(function(s) { return forwardSelected.indexOf(s.id) >= 0; });
        forwardSelected = allSelected ? [] : lastForwardSessions.map(function(s) { return s.id; });
        updateForwardBtn();
        loadForwardList();
    });

    document.getElementById('forwardSearchInput') && document.getElementById('forwardSearchInput').addEventListener('input', function() {
        loadForwardList();
    });

    /* ==================== 新增分类按钮 ==================== */

    document.getElementById('addCategoryBtn') && document.getElementById('addCategoryBtn').addEventListener('click', function() {
        var name = prompt('请输入新分组名称：');
        if (!name || !name.trim()) return;
        postJSON('../api/chat.php?action=category_create', { name: name.trim() }).then(function(d) {
            if (d.code === 200) loadSessions();
            else alert(d.msg || '创建失败');
        });
    });

    /* ==================== 列表滚动事件 ==================== */

    if (messagesWrap) {
        messagesWrap.addEventListener('scroll', function() {
            userScrolledUp = !isNearBottom(messagesWrap);
        });
        // 点击图片放大查看（事件委托，轮询刷新后仍有效）
        if (!lightboxReady) {
            lightboxReady = true;
            messagesWrap.addEventListener('click', function(e) {
                var img = e.target.closest && e.target.closest('.bubble-image img');
                if (img) openImageLightbox(img.getAttribute('src'));
            });
        }
    }

    /* ==================== 初始化 ==================== */

    bindCategoryEvents();
    bindSessionClick();
    bindRemarkEdit();
    bindSessionMove();
    bindMessageContextMenu();
    initSearch();
    updateLastMessageId();
    // 标记初次加载，renderAllSessions 完成后恢复左侧列表滚动位置
    var savedScroll = sessionStorage.getItem('chatSidebarScroll');
    if (savedScroll !== null && savedScroll !== undefined) restoreScrollPending = true;
    if (sessionId) {
        scrollToBottom(true);
        loadMessages();
        loadSessions(); // 立即加载左侧列表，避免空白与恢复滚动延迟
        pollTimer = setInterval(function() {
            loadMessages();
            if (!isRemarkEditing) loadSessions();
        }, 2500);
    } else {
        loadSessions();
    }

    // 清空删除会话
    var clearSessionBtn = document.getElementById('clearSessionBtn');
    if (clearSessionBtn && sessionId) {
        clearSessionBtn.addEventListener('click', function() {
            if (!confirm('确定要清空并删除该会话吗？\n聊天记录将被删除，用户下次咨询会新建会话。')) return;
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = 'chat.php?session_id=' + sessionId;
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'action';
            input.value = 'clear_session';
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        });
    }

    window.addEventListener('beforeunload', function() {
        if (pollTimer) clearInterval(pollTimer);
    });
})();
