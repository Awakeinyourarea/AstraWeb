(() => {
  const DICT = {
    // Navbar & Common
    'Wiki': 'คู่มือ',
    'Downloads': 'ดาวน์โหลด',
    'Donations': 'โดเนท',
    'Database': 'ฐานข้อมูล',
    'Rankings': 'อันดับ',
    'Register': 'สมัครสมาชิก',
    'Login →': 'เข้าสู่ระบบ →',
    'Login': 'เข้าสู่ระบบ',
    'Account Panel': 'จัดการบัญชี',
    'Sign Out': 'ออกจากระบบ',
    '☾ Toggle Theme': '☾ สลับธีม',
    'Items': 'ไอเทม',
    'Monsters': 'มอนสเตอร์',
    'Maps': 'แผนที่',
    'MVP Cards': 'การ์ดบอส MVP',
    'Merchants': 'ตลาดผู้เล่น',
    'Build Calc': 'คำนวณสเตตัส',
    'Name Checker': 'เช็คชื่อตัวละคร',
    'MVP Ranking': 'อันดับล่า MVP',
    'Guild Rankings': 'อันดับกิลด์',
    'PvP Rankings': 'อันดับ PvP',
    'Level Rankings': 'อันดับเลเวล',
    'Currency': 'อันดับเงิน Zeny',

    // Home
    'Online': 'ออนไลน์',
    'Autotrade': 'ตั้งร้านค้า',
    'Download ↓': 'ดาวน์โหลด ↓',
    'Register Now': 'สมัครสมาชิกเลย',
    'Server Information': 'ข้อมูลเซิร์ฟเวอร์',
    'Rates & Progression': 'อัตราคูณและระบบเซิร์ฟเวอร์',
    'Active Season': 'ซีซันปัจจุบัน',
    'Battle Pass': 'แบทเทิลพาส',
    'Server Features': 'จุดเด่นเซิร์ฟเวอร์',
    'Hall of Champions': 'ทำเนียบแชมเปี้ยน',
    'Ready to begin?': 'พร้อมออกผจญภัยหรือยัง?',
    'Read More →': 'อ่านเพิ่มเติม →',
    'View All Rankings →': 'ดูอันดับทั้งหมด →',
    'Join Discord': 'เข้าร่วม Discord',

    // Database & Controls
    'Database · Aggregated Inventory': 'ฐานข้อมูล · คลังไอเทมรวมเซิร์ฟเวอร์',
    'Item': 'คลัง',
    'Item DB': 'ฐานข้อมูลไอเทม',
    'Aggregated': 'จำนวนไอเทมใน',
    'inventory': 'เซิร์ฟเวอร์',
    'Search': 'ค้นหา',
    'Type': 'ประเภท',
    'Sort by': 'เรียงตาม',
    'Sort By': 'เรียงตาม',
    'Size': 'จำนวน',
    'Per Page': 'ต่อหน้า',
    'Per page': 'ต่อหน้า',
    'Refresh': 'รีเฟรช',
    '↻ Refresh': '↻ รีเฟรช',
    'Updating': 'กำลังอัปเดต',
    'All': 'ทั้งหมด',
    'Healing': 'ฟื้นฟู',
    'Usable': 'ใช้งาน',
    'Etc': 'ทั่วไป',
    'Weapon': 'อาวุธ',
    'Armor': 'ชุดเกราะ',
    'Card': 'การ์ด',
    'Ammo': 'กระสุน/ลูกธนู',
    'ShadowGear': 'ชาโดว์เกียร์',
    'Existing': 'มีในเซิร์ฟเวอร์',
    'Class': 'คลาส',
    'Buy': 'ซื้อ',
    'Sell': 'ขาย',
    'Weight': 'น้ำหนัก',
    'Description': 'รายละเอียด',
    'Dropped by': 'ดรอปจาก',
    'Dropped By': 'ดรอปจาก',
    'No Result': 'ไม่มีข้อมูล',
    'No items found': 'ไม่พบไอเทมที่ค้นหา',
    'No maps found': 'ไม่พบแผนที่',
    'Try a different name or category.': 'ลองค้นหาด้วยชื่อหรือหมวดหมู่อื่น',
    'Load 12 more': 'โหลดเพิ่ม 12 รายการ',
    'Load 24 more': 'โหลดเพิ่ม 24 รายการ',
    'Load 48 more': 'โหลดเพิ่ม 48 รายการ',
    'Load 96 more': 'โหลดเพิ่ม 96 รายการ',
    'Showing': 'แสดง',
    'of': 'จาก',
    'results': 'รายการ',
    'items': 'ไอเทม',

    // Item & Mob Detail
    'Back to list': 'กลับหน้ารายการ',
    'All mobs': 'มอนสเตอร์ทั้งหมด',
    'Item Details': 'รายละเอียดไอเทม',
    'Stats, classes, NPC prices and requirements': 'ค่าสถานะ อาชีพ ราคา NPC และเงื่อนไข',
    'Where this item drops and at what rate': 'มอนสเตอร์ที่ดรอปและอัตราการดรอป',
    'Commerce': 'ตลาดผู้เล่น',
    'Market and shop information for this item': 'ข้อมูลร้านค้าและราคาตลาดปัจจุบัน',
    'Price History': 'ประวัติราคา',
    'Recent price behavior and server trends': 'แนวโน้มราคาตลาดล่าสุด',
    'In-Game Description': 'คำอธิบายในเกม',
    'Allowed Classes': 'อาชีพที่สวมใส่ได้',
    'Attributes': 'คุณสมบัติ',
    'Attack': 'พลังโจมตี',
    'Magic Attack': 'พลังโจมตีเวท',
    'Defense': 'พลังป้องกัน',
    'Slots': 'ช่องใส่การ์ด',
    'NPC Prices': 'ราคาซื้อ-ขาย NPC',
    'Information': 'ข้อมูลทั่วไป',
    'On Server': 'จำนวนในเซิร์ฟเวอร์',
    'Requirements': 'เงื่อนไขการสวมใส่',
    'Min Level': 'เลเวลขั้นต่ำ',
    'Best rate': 'อัตราดรอปสูงสุด',
    'Cheapest now': 'ราคาถูกสุดตอนนี้',
    'Average price': 'ราคาเฉลี่ย',
    'Total in stock': 'จำนวนที่วางขาย',
    'Active shops': 'ร้านค้าที่ขายอยู่',
    'Seller / Shop': 'ผู้ขาย / ชื่อร้าน',
    'Amount': 'จำนวน',
    'Unit Price': 'ราคาต่อชิ้น',
    'Location': 'พิกัด',
    'Visit →': 'ไปที่ร้าน →',
    'Average': 'เฉลี่ย',
    'Low': 'ต่ำสุด',
    'High': 'สูงสุด',
    'Active listings': 'รายการที่วางขาย',

    // Mobs / Maps / Calculator / WhoSell
    'Monster Bestiary': 'สารานุกรมมอนสเตอร์',
    'World atlas': 'แผนที่โลก',
    'Build Calculator': 'คำนวณสเตตัส',
    'Derived Combat Stats': 'ค่าสถานะการต่อสู้ที่ได้',
    'Reset Stats': 'รีเซ็ตสเตตัส',
    'Remaining Stat Points': 'พอยต์คงเหลือ',
    'Check Name': 'ตรวจสอบชื่อ',
    'Who Sell': 'ตลาดผู้เล่น WhoSell',
    'Listings': 'รายการขาย',
    'Shops': 'ร้านค้า',

    // Downloads / Donate / Wiki / Auth / Account
    'Official client': 'ตัวเกมอย่างเป็นทางการ',
    'Download Full Client': 'ดาวน์โหลดตัวเต็ม',
    'Lite Patch': 'แพทช์เสริม (Lite)',
    'Quick Start': 'เริ่มต้นใช้งานด่วน',
    'Common Issues': 'วิธีแก้ปัญหาเบื้องต้น',
    'Support HoneyRO': 'สนับสนุนเซิร์ฟเวอร์',
    'Summary': 'สรุปรายการ',
    'Payment Method': 'ช่องทางชำระเงิน',
    '+ Add to Cart': '+ เพิ่มลงตะกร้า',
    'Server Wiki & Guide': 'คู่มือและข้อมูลเซิร์ฟเวอร์',
    'Sections': 'หมวดหมู่',
    'Log in': 'เข้าสู่ระบบ',
    'Log In': 'เข้าสู่ระบบ',
    'Create Account': 'สร้างบัญชีใหม่',
    'Register Account': 'สมัครสมาชิก',
    'Username': 'ชื่อผู้ใช้',
    'Password': 'รหัสผ่าน',
    'Confirm Password': 'ยืนยันรหัสผ่าน',
    'Email Address': 'อีเมล',
    'Gender': 'เพศ',
    'Birthdate': 'วันเกิด',
    'Join Discord Community': 'เข้าร่วมชุมชน Discord',
    'Register here': 'สมัครสมาชิกที่นี่',
    'Control Panel': 'ศูนย์จัดการบัญชี',
    'Your Adventurers': 'ตัวละครของคุณ',
    'Change Password': 'เปลี่ยนรหัสผ่าน',
    'Update Password': 'อัปเดตรหัสผ่าน',
    'Reset Pos': 'รีเซ็ตตำแหน่ง',
    'Reset Look': 'รีเซ็ตหน้าตา',
    'Offline': 'ออฟไลน์'
  };

  const PLACEHOLDERS = {
    'ID or name...': 'ค้นหา ID หรือชื่อ...',
    'Search player...': 'ค้นหาชื่อตัวละคร...',
    'e.g. prontera, amatsu, anubis…': 'เช่น prontera, amatsu, anubis…',
    'Enter character name to check...': 'พิมพ์ชื่อตัวละครที่ต้องการตรวจสอบ...',
    'Search items, cards, equipment...': 'ค้นหาไอเทม การ์ด หรืออุปกรณ์...'
  };

  const CI_DICT = {};
  Object.keys(DICT).forEach((k) => { CI_DICT[k.toLowerCase()] = DICT[k]; });

  const originalTextMap = new WeakMap();
  const originalPlaceholderMap = new WeakMap();

  function translateNode(node, lang) {
    if (!node) return;
    const parent = node.parentElement;
    if (parent && (parent.tagName === 'SCRIPT' || parent.tagName === 'STYLE' || parent.tagName === 'CODE' || parent.closest('.ro-desc'))) {
      return;
    }
    if (!originalTextMap.has(node)) {
      originalTextMap.set(node, node.nodeValue);
    }
    const orig = originalTextMap.get(node);
    if (lang === 'en') {
      if (node.nodeValue !== orig) node.nodeValue = orig;
      return;
    }
    const trimmed = orig.trim();
    if (!trimmed) return;
    const hit = DICT[trimmed] || CI_DICT[trimmed.toLowerCase()];
    if (hit) {
      const lead = orig.match(/^\s*/)[0];
      const trail = orig.match(/\s*$/)[0];
      node.nodeValue = lead + hit + trail;
    }
  }

  window.astraApplyLang = function (lang) {
    const code = lang === 'en' ? 'en' : 'th';
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null);
    let n;
    while ((n = walker.nextNode())) {
      translateNode(n, code);
    }
    document.querySelectorAll('input[placeholder], textarea[placeholder]').forEach((el) => {
      if (!originalPlaceholderMap.has(el)) {
        originalPlaceholderMap.set(el, el.getAttribute('placeholder') || '');
      }
      const origPh = originalPlaceholderMap.get(el);
      if (code === 'en') {
        el.setAttribute('placeholder', origPh);
      } else if (PLACEHOLDERS[origPh]) {
        el.setAttribute('placeholder', PLACEHOLDERS[origPh]);
      }
    });
  };
})();
