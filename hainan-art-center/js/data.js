// ===== 静态模拟数据 =====
const DB = {
  banners: [
    {
      id: "b1",
      title: "传承千年文化",
      subtitle: "汇聚天下珍宝，品鉴艺术之美",
      image: "images/lbt1.jpg",
      link: "pages/exhibition.html"
    },
    {
      id: "b2",
      title: "海南自贸港",
      subtitle: "打造国际一流文物艺术品交易中心",
      image: "images/lbt2.jpg",
      link: "index.html"
    },
    {
      id: "b3",
      title: "专业鉴定",
      subtitle: "权威专家团队，为您藏品保驾护航",
      image: "images/lbt3.jpg",
      link: "pages/appraisal.html"
    }
  ],
  announcements: [
    {
      id: "a1",
      title: "海文交2026年新春寄语",
      type: "notice",
      typeLabel: "通知",
      date: "02-06/2026",
      summary: "律回春晖渐，万象始更新。值此新春佳节，海文交向各级政府部门、全体交易商、合作机构致以诚挚问候与美好祝。",
      cover: "images/ggfm.png",
      detailImage: "images/ggnr.png",
      link: "pages/announcement.html"
    }
  ],
  exhibitions: [
    { id: "e1", title: "2026海南自贸港国际艺术展", cover: "https://images.unsplash.com/photo-1518998053901-5348d3961a04?w=600&auto=format&fit=crop", startDate: "2026-06-01", endDate: "2026-08-31", location: "三亚CBD艺术中心 A馆", status: "ongoing", statusLabel: "正在展览", description: "汇集国内外名家书画、现代雕塑、装置艺术等精品。", estimatedRevenue: "" },
    { id: "e2", title: "中国古代瓷器精品展", cover: "https://images.unsplash.com/photo-1610128115497-6f42890c6049?w=600&auto=format&fit=crop", startDate: "2026-09-15", endDate: "2026-11-30", location: "三亚CBD艺术中心 B馆", status: "upcoming", statusLabel: "火热筹备中", description: "展出宋元明清各时期官窑瓷器，包括汝窑、官窑、哥窑、定窑等。", estimatedRevenue: "预估收益：50万-200万元/件" },
    { id: "e3", title: "海南沉香文化特展", cover: "https://images.unsplash.com/photo-1582793988951-9aed5509eb97?w=600&auto=format&fit=crop", startDate: "2026-05-01", endDate: "2026-06-30", location: "三亚山海砗磲博物馆", status: "ongoing", statusLabel: "正在展览", description: "展示海南沉香文化，从香料到艺术的千年传承。", estimatedRevenue: "" },
    { id: "e4", title: "近现代名家书画回顾展", cover: "https://images.unsplash.com/photo-1541963463532-d68292c34b19?w=600&auto=format&fit=crop", startDate: "2026-04-01", endDate: "2026-05-31", location: "三亚CBD艺术中心 A馆", status: "ended", statusLabel: "已结束", description: "齐白石、徐悲鸿、张大千等近现代名家真迹回顾。", estimatedRevenue: "" },
    { id: "e5", title: "黎苗文化非遗艺术展", cover: "https://images.unsplash.com/photo-1601058268499-e5269a50a92a?w=600&auto=format&fit=crop", startDate: "2026-10-01", endDate: "2026-12-15", location: "三亚CBD艺术中心 C馆", status: "upcoming", statusLabel: "火热筹备中", description: "黎锦、藤编、黎陶等海南非遗艺术精品展示。", estimatedRevenue: "预估收益：30万-150万元/件" },
    { id: "e6", title: "2025迎新春文物艺术品展", cover: "https://images.unsplash.com/photo-1578321272176-b7bbc0679853?w=600&auto=format&fit=crop", startDate: "2025-01-18", endDate: "2025-02-16", location: "三亚太平金融产业港", status: "ended", statusLabel: "已结束", description: "展出名家书画244幅、玉器273件、瓷器70余件。", estimatedRevenue: "" },
    { id: "e7", title: "丝绸之路文物交流展", cover: "https://images.unsplash.com/photo-1544531586-fde5298cdd40?w=600&auto=format&fit=crop", startDate: "2026-11-01", endDate: "2027-01-15", location: "三亚CBD艺术中心 D馆", status: "upcoming", statusLabel: "火热筹备中", description: "汇集丝绸之路沿线国家珍贵文物，见证东西方文明交融。", estimatedRevenue: "预估收益：80万-300万元/件" },
    { id: "e8", title: "明清宫廷御用品特展", cover: "https://images.unsplash.com/photo-1578662996442-48f60103c96f?w=600&auto=format&fit=crop", startDate: "2026-03-01", endDate: "2026-04-30", location: "三亚CBD艺术中心 A馆", status: "ended", statusLabel: "已结束", description: "展出明清宫廷御用瓷器、玉器、金银器等宫廷珍品。", estimatedRevenue: "" }
  ],
  collections: [
    { id: "HN-2026-001", name: "清代青花缠枝莲纹瓶", exhibitionId: "e2", category: "瓷器", image: "https://images.unsplash.com/photo-1610128115497-6f42890c6049?w=400&auto=format&fit=crop", dimensions: "高 42cm · 口径 12cm", entryTime: "2025-11-06", entryHash: "NOQ6aDBeNOf0YVo5imQ8RHXupDXrYxOcgYxfLB1jHwn7gQwIQ0E2qeZFscD7CeaV", estimatedPrice: "¥ 200,000", price: "¥ 166,644", appraisalStatus: "passed", exhibitionStatus: "stored", auctionStatus: "not", description: "清代乾隆年间官窑作品，胎质细腻，釉色莹润。" },
    { id: "HN-2026-002", name: "齐白石《虾趣图》", exhibitionId: "e4", category: "书画", image: "https://images.unsplash.com/photo-1541963463532-d68292c34b19?w=400&auto=format&fit=crop", dimensions: "纵 68cm · 横 136cm", entryTime: "2026-06-10", entryHash: "IZBd7S0bf45rjU6fzEBSja44nENA6rS847h4UpTZGEWojcgnJDvqHv7SptRj02v2",
      estimatedPrice: "¥ 200,000",
      price: "¥ 490,019", appraisalStatus: "passed", exhibitionStatus: "displayed", auctionStatus: "auctioned", description: "齐白石晚年精品，笔墨苍劲，虾趣盎然。" },
    { id: "HN-2026-003", name: "明代和田玉龙纹佩", exhibitionId: "e8", category: "玉器", image: "https://images.unsplash.com/photo-1612817288484-6f916006741a?w=400&auto=format&fit=crop", dimensions: "直径 4.5cm", entryTime: "2025-12-26", entryHash: "i7mbc0biXV59ECQOXU43Xbi4rrbG62oLVlcHD7mebwrbeKac92LE5D2CTpR3ju8x",
      estimatedPrice: "¥ 600,000",
      price: "¥ 196,820", appraisalStatus: "passed", exhibitionStatus: "stored", auctionStatus: "not", description: "明代宫廷玉器，雕工精湛，玉质温润如脂。" },
    { id: "HN-2026-004", name: "海南黄花梨圈椅", exhibitionId: "e6", category: "杂项", image: "https://images.unsplash.com/photo-1503602642458-232111445657?w=400&auto=format&fit=crop", dimensions: "高 95cm · 宽 60cm · 深 45cm", entryTime: "2026-04-18", entryHash: "C2voXvyatuplmsruPfp3feYrT5Gb4BxWZ1xgRLRRAZS4fzYooFoxQMX6RCTuw5m2",
      estimatedPrice: "¥ 250,000",
      price: "¥ 197,824", appraisalStatus: "pending", exhibitionStatus: "stored", auctionStatus: "not", description: "清代海南黄花梨家具，纹理细腻，包浆自然。" },
    { id: "HN-2026-005", name: "宋代汝窑天青釉盘", exhibitionId: "e2", category: "瓷器", image: "https://images.unsplash.com/photo-1578662996442-48f60103c96f?w=400&auto=format&fit=crop", dimensions: "高 35cm · 底径 15cm", entryTime: "2025-11-29", entryHash: "OpqA3URd1RVMcRyVoxvUZmZ2CU1HGPXdWz931jyq98bcD3kx8f8lNBrlBf9WCZ8a",
      estimatedPrice: "¥ 220,000",
      price: "¥ 443,657", appraisalStatus: "passed", exhibitionStatus: "displayed", auctionStatus: "auctioned", description: "传世汝窑精品，雨过天青，釉色绝美。" },
    { id: "HN-2026-006", name: "张大千《泼彩山水》", exhibitionId: "e4", category: "书画", image: "https://images.unsplash.com/photo-1579783902614-a3fb3927b6a5?w=400&auto=format&fit=crop", dimensions: "纵 85cm · 横 40cm", entryTime: "2026-06-04", entryHash: "Im3W3kQgOJ34k9qwQNNen5vpgc5Xkf6vWOqHBHobX2nxaZLGnlKupmn6RQ88YDcW",
      estimatedPrice: "¥ 550,000",
      price: "¥ 761,577", appraisalStatus: "passed", exhibitionStatus: "stored", auctionStatus: "not", description: "张大千晚期泼彩代表作，色彩绚烂，意境深远。" },
    { id: "HN-2026-007", name: "清代翡翠观音像", exhibitionId: "e8", category: "玉器", image: "https://images.unsplash.com/photo-1605000797499-95a51c5269ae?w=400&auto=format&fit=crop", dimensions: "长 8cm · 宽 5cm · 厚 1.2cm", entryTime: "2026-06-12", entryHash: "mxJvBOjMg0btPLF1u99EM1S26gk30Y8IN5Fd6rMElIWwhaphLRj4pPt3pY7Jlh0f",
      estimatedPrice: "¥ 900,000",
      price: "¥ 286,736", appraisalStatus: "none", exhibitionStatus: "stored", auctionStatus: "not", description: "冰种翡翠雕刻，工艺精湛，开脸慈祥。" },
    { id: "HN-2026-008", name: "元代钧窑玫瑰紫斑碗", exhibitionId: "e2", category: "瓷器", image: "https://images.unsplash.com/photo-1610128115497-6f42890c6049?w=400&auto=format&fit=crop", dimensions: "高 35cm · 底径 15cm", entryTime: "2026-06-07", entryHash: "gGHlds5DoEWYy13oPBx3JAQgSk28ZZjPZ0oEuM2X3l62hcjbx36OlXMvL3Bt9bOT",
      estimatedPrice: "¥ 350,000",
      price: "¥ 455,055", appraisalStatus: "passed", exhibitionStatus: "displayed", auctionStatus: "not", description: "钧窑天青釉配玫瑰紫斑，入窑一色出窑万彩。" },
    { id: "HN-2026-009", name: "当代抽象油画《海之韵》", exhibitionId: "e1", category: "油画", image: "https://images.unsplash.com/photo-1549887534-1541e9326642?w=400&auto=format&fit=crop", dimensions: "60cm × 60cm", entryTime: "2026-04-08", entryHash: "iVnnXIbHe966LbiN3PJcw6RZsMt9AFyxJVmsffwK735OIkWluMQtR8kSpV2U2YCX",
      estimatedPrice: "¥ 580,000",
      price: "¥ 184,804", appraisalStatus: "passed", exhibitionStatus: "displayed", auctionStatus: "not", description: "以海南海洋文化为灵感的当代抽象油画，色彩明快。" },
    { id: "HN-2026-010", name: "海南沉香木雕观音", exhibitionId: "e3", category: "沉香", image: "https://images.unsplash.com/photo-1582793988951-9aed5509eb97?w=400&auto=format&fit=crop", dimensions: "高 25cm · 宽 12cm · 厚 8cm", entryTime: "2025-11-09", entryHash: "qMQgemYzbjcLb3ZF9Fegouacwk6h6B8cjQJtENC773PFcQE4VToPbSAw6f7Sth8X",
      estimatedPrice: "¥ 240,000",
      price: "¥ 105,001", appraisalStatus: "passed", exhibitionStatus: "displayed", auctionStatus: "not", description: "海南天然沉香雕刻，香气醇厚，雕工细腻。" },
    { id: "HN-2026-011", name: "黎族龙被织锦", exhibitionId: "e5", category: "织绣", image: "https://images.unsplash.com/photo-1601058268499-e5269a50a92a?w=400&auto=format&fit=crop", dimensions: "长 150cm · 宽 90cm", entryTime: "2026-06-08", entryHash: "0JTuBL8L081bNjK1WkvAVqWKCFhKL0JMn4dcifwjmDhkjZkDxb15gyNHrJ0C3IlY",
      estimatedPrice: "¥ 130,000",
      price: "¥ 58,480", appraisalStatus: "passed", exhibitionStatus: "stored", auctionStatus: "not", description: "黎族传统龙被织锦，图案精美，工艺独特。" },
    { id: "HN-2026-012", name: "波斯萨珊王朝银币", exhibitionId: "e7", category: "钱币", image: "https://images.unsplash.com/photo-1544531586-fde5298cdd40?w=400&auto=format&fit=crop", dimensions: "直径 2.5cm · 厚 0.15cm", entryTime: "2026-01-06", entryHash: "ryG73YYCrt34laRplJsSPCmmZ5nR6ZaTiQ4XkU20V0dXwGSI49ECNWeQJ68LcyeP",
      estimatedPrice: "¥ 70,000",
      price: "¥ 34,258", appraisalStatus: "passed", exhibitionStatus: "stored", auctionStatus: "not", description: "丝绸之路沿线流通的波斯银币，保存完好。" }
  ],
  auctionHouses: [
    { id: "ah1", name: "中国嘉德", logo: "images/jiade.jpg", description: "国内顶级艺术品拍卖平台", specialty: ["书画", "古董", "珠宝"] },
    { id: "ah2", name: "北京保利", logo: "https://images.unsplash.com/photo-1544531586-fde5298cdd40?w=400&auto=format&fit=crop", description: "中国领先的综合性拍卖公司", specialty: ["书画", "瓷器", "玉器"] },
    { id: "ah3", name: "西泠印社", logo: "images/xiling.jpg", description: "江南文化艺术品拍卖龙头", specialty: ["书画", "篆刻", "古籍"] },
    { id: "ah4", name: "北京荣宝", logo: "images/rongbao.jpg", description: "荣宝斋控股的百年品牌拍卖", specialty: ["书画", "文房", "古籍"] },
    { id: "ah5", name: "上海匡时", logo: "images/kuangshi.png", description: "匡时国际旗下专业拍卖行", specialty: ["瓷器", "玉器", "钱币"] },
    { id: "ah6", name: "华艺国际", logo: "images/huayiguoji.png", description: "华南地区拍卖行业龙头", specialty: ["书画", "油画", "古董"] },
    { id: "ah7", name: "北京翰海", logo: "images/hanhai.jpg", description: "国内最早成立的拍卖企业之一", specialty: ["瓷器", "玉器", "杂项"] }
  ],
  partners: [
    { id: "p1", name: "中国文物交流中心", logo: "images/zgwwjlzx.jpg", type: "文化机构" },
    { id: "p2", name: "中国博物馆协会", logo: "images/zgbwgxh.jpg", type: "行业协会" },
    { id: "p3", name: "中国博协非国有博物馆专业委员会", logo: "images/zgbxfgybwgzywyh.jpg", type: "行业协会" },
    { id: "p4", name: "中国收藏家协会", logo: "images/zgscjxh.jpg", type: "行业协会" },
    { id: "p5", name: "中国民营文化产业商会", logo: "images/zgmywhcysh.jpg", type: "行业协会" },
    { id: "p6", name: "大唐西市文化产业集团", logo: "images/dtxswhcyjt.jpg", type: "文化企业" },
    { id: "p7", name: "丝绸之路国际总商会", logo: "images/sczlgjzsh.jpg", type: "国际商会" },
    { id: "p8", name: "中国拍卖行业协会", logo: "images/zgpmhyxh.jpg", type: "行业协会" },
    { id: "p9", name: "圣轩艺术服务", logo: "images/sxysfw.jpg", type: "艺术服务" }
  ]
};

// 数据工具函数
const DataAPI = {
  getBanners: () => DB.banners,
  getAnnouncements: (limit = 5) => DB.announcements.slice(0, limit),
  getExhibitions: (status = null) => {
    if (!status || status === 'all') return DB.exhibitions;
    return DB.exhibitions.filter(e => e.status === status);
  },
  getExhibitionById: (id) => DB.exhibitions.find(e => e.id === id),
  getCollections: (keyword = '') => {
    if (!keyword) return DB.collections;
    const kw = keyword.toLowerCase();
    return DB.collections.filter(c => 
      c.id.toLowerCase().includes(kw) || 
      c.name.toLowerCase().includes(kw) ||
      (c.owner && c.owner.toLowerCase().includes(kw)) ||
      (c.category && c.category.toLowerCase().includes(kw))
    );
  },
  getCollectionById: (id) => DB.collections.find(c => c.id === id),
  getCollectionsByExhibitionId: (exhibitionId) => {
    if (!exhibitionId) return [];
    return DB.collections.filter(c => c.exhibitionId === exhibitionId);
  },
  getAuctionHouses: () => DB.auctionHouses,
  getPartners: () => DB.partners
};

// 本地存储：用户申请记录
const Storage = {
  get: (key) => {
    try { return JSON.parse(localStorage.getItem(key)) || []; } catch { return []; }
  },
  set: (key, value) => localStorage.setItem(key, JSON.stringify(value)),
  addAppraisal: (data) => {
    const list = Storage.get('appraisals');
    list.push({ ...data, id: Date.now(), status: 'pending', createdAt: new Date().toISOString() });
    Storage.set('appraisals', list);
  },
  addExhibition: (data) => {
    const list = Storage.get('exhibitionApplications');
    list.push({ ...data, id: Date.now(), status: 'pending', createdAt: new Date().toISOString() });
    Storage.set('exhibitionApplications', list);
  },
  hasFreeAppraisal: () => {
    const list = Storage.get('appraisals');
    return list.length === 0; // 返回true表示还有一次免费机会
  }
};

// 导出到全局
window.DB = DB;
window.DataAPI = DataAPI;
window.Storage = Storage;
