// [GD1-USER] Phụ trách: Kỳ Anh | View tương tác trong #app; dữ liệu lấy qua api-client.js.
const $ = (s) => document.querySelector(s),
  esc = (s) =>
    String(s ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    ),
  money = (n) =>
    new Intl.NumberFormat("vi-VN", {
      style: "currency",
      currency: "VND",
    }).format(n),
  safeImg = (s) => {
    if (typeof s !== "string") return "assets/placeholder.svg";
    s = s.replace(/^\/assets\//, "assets/");
    return (/^assets\/[\w./-]+$/.test(s) && !s.includes("..")) ||
      /^https:\/\//.test(s)
      ? esc(s)
      : "assets/placeholder.svg";
  };
let products = [],
  categories = [],
  user = null,
  cart = read("br_cart", {}),
  wish = read("br_wish", []),
  toastTimer,
  nextRoute = "",
  couponCode = read("chillora_coupon", ""),
  discountAmount = 0,
  cartSyncTimer,
  routeVersion = 0,
  couponRequest = 0,
  couponBusy = false,
  couponOptions = [],
  couponLoading = false,
  couponDraft = "",
  couponPersonalized = false;
const app = $("#app"),
  dialog = $("#dialog");
// [GD2-32,33,35] Phụ trách: Kỳ Anh | Các view dùng chung trạng thái tải/lỗi và tiêu đề, nhận dữ liệu qua api().
function showView(html, title) {
  app.innerHTML = html;
  app.setAttribute("aria-busy", "false");
  document.title = `${title} — Chillora`;
}
function loadingView() {
  app.setAttribute("aria-busy", "true");
  app.innerHTML =
    '<div class="container page view-state" role="status">Đang tải nội dung…</div>';
}
function errorView(message) {
  showView(
    `<div class="container page view-state" role="alert"><h1>Chưa thể hiển thị</h1><p>${esc(message)}</p><div class="actions"><button class="btn" data-act="reload-view">Thử lại</button><a class="btn secondary" href="#shop">Về cửa hàng</a></div></div>`,
    "Chưa thể hiển thị",
  );
}
// Ảnh lỗi được thay ở lớp View; không thay đường dẫn đã lưu trong DB.
document.addEventListener(
  "error",
  (event) => {
    const img = event.target;
    if (
      img instanceof HTMLImageElement &&
      !img.src.endsWith("/assets/placeholder.svg")
    )
      img.src = "assets/placeholder.svg";
  },
  true,
);
function read(k, f) {
  try {
    return JSON.parse(localStorage.getItem(k)) || f;
  } catch {
    return f;
  }
}
function store() {
  clearTimeout(cartSyncTimer);
  if (user)
    cartSyncTimer = setTimeout(
      () => saveServerCart().catch((e) => toast(e.message)),
      250,
    );
  localStorage.setItem("br_cart", JSON.stringify(cart));
  localStorage.setItem("br_wish", JSON.stringify(wish));
  $("#cartCount").textContent = Object.values(cart).reduce((a, b) => a + b, 0);
}
function toast(s) {
  $("#toast").textContent = s;
  $("#toast").classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => $("#toast").classList.remove("show"), 2600);
}
function go(s) {
  location.hash = s;
}
function closeDialog() {
  if (dialog.open) dialog.close();
}
function showDialog(title, body) {
  dialog.classList.remove("voucher-dialog");
  $("#dialogBody").innerHTML =
    `<div class="dialog-head"><h2>${esc(title)}</h2><button class="icon-btn" data-act="close" aria-label="Đóng">×</button></div>${body}`;
  if (!dialog.open) dialog.showModal();
}
// [T08,T09,T11] Phụ trách: Kỳ Anh | Thẻ sản phẩm nhận object từ ProductModel::present(), dùng chung ở trang chủ và danh sách.
const productBy = (id) => products.find((p) => p.id === Number(id));
function productCard(p) {
  return `<article class="product"><button aria-label="Yêu thích ${esc(p.name)}" class="heart ${wish.includes(p.id) ? "on" : ""}" data-act="wish" data-id="${p.id}">${wish.includes(p.id) ? "♥" : "♡"}</button><a class="product-photo" href="#product/${p.id}"><img src="${safeImg(p.image)}" alt="${esc(p.name)}" loading="lazy"></a><div class="product-info"><div class="product-meta">${esc(p.category_name)} · ${p.min_players}–${p.max_players} người</div><a class="product-name" href="#product/${p.id}">${esc(p.name)}</a><div class="product-meta">${p.minutes} phút · ${p.age} tuổi+</div><div class="product-bottom"><span class="price">${money(p.price)}</span><button class="add" data-act="add" data-id="${p.id}" >+ Giỏ hàng</button></div></div></article>`;
}
function grid(list) {
  return list.length
    ? `<div class="product-grid">${list.map(productCard).join("")}</div>`
    : '<div class="empty">Không tìm thấy sản phẩm phù hợp.</div>';
}
function cats() {
  return categories
    .map(
      (c) =>
        `<a class="category" href="#shop?category=${encodeURIComponent(c.id)}"><img src="${safeImg(c.image)}" alt="" onerror="this.src='assets/placeholder.svg';this.onerror=null"><strong>${esc(c.name)}</strong><small>Khám phá ↗</small></a>`,
    )
    .join("");
}
// [T08] Phụ trách: Kỳ Anh | Trang chủ dùng products/categories đã tải bởi loadCatalog().
function home() {
  app.setAttribute("aria-busy", "false");
  document.title = "Chillora — Chơi cùng nhau";
  app.innerHTML = `<section class="hero"><div class="hero-copy"><div class="eyebrow">The art of playing together</div><h1>More than a game.<br><em>It's time together.</em></h1><p>Khám phá những trò chơi dành cho chiến thuật, tiếng cười và những khoảnh khắc quây quần bên nhau.</p><div class="actions"><a href="#shop" class="btn">Khám phá cửa hàng ↗</a><a class="btn secondary" href="#about">Câu chuyện của chúng tôi</a></div></div><div class="hero-image" role="img" aria-label="Board game Catan trên bàn gỗ"></div></section><div class="container"><section class="section compact"><div class="section-head"><div><div class="eyebrow">Find your kind of play</div><h2>Chọn cách bạn chơi.</h2></div><a class="link" href="#shop">Tất cả danh mục ↗</a></div><div class="category-grid">${cats()}</div></section><section class="section compact"><div class="section-head"><div><div class="eyebrow">The Chillora selection</div><h2>Trò chơi nổi bật</h2><p>Những lựa chọn đáng để mang về bàn chơi của bạn.</p></div><a class="link" href="#shop">Xem tất cả ↗</a></div>${grid(products.slice(0, 5))}</section><section class="section"><div class="story"><div class="story-image"></div><div class="story-copy"><div class="eyebrow">New on the table</div><h2>Cuộc vui mới<br>đang chờ bạn.</h2><p>Tìm một trò chơi mới cho buổi gặp gỡ tiếp theo.</p><a href="#shop?new=1" class="btn secondary">Khám phá sản phẩm mới ↗</a></div></div></section><div class="services"><div><span class="service-icon">◇</span><b>Trò chơi chọn lọc</b><span>Đa dạng thể loại</span></div><div><span class="service-icon">▣</span><b>Chọn game hợp gu</b><span>Theo người chơi và thời gian</span></div><div><span class="service-icon">✓</span><b>Ưu đãi đúng lượt</b><span>Áp mã ngay khi đặt hàng</span></div><div><span class="service-icon">♡</span><b>Chơi cùng nhau</b><span>Niềm vui cho mọi bàn chơi</span></div></div><div style="height:36px"></div></div>`;
}
// [GD2-35] Phụ trách: Kỳ Anh | Gửi bộ lọc đến ProductController; grid(list) chỉ dựng HTML cho kết quả máy chủ.
async function shop(params) {
  const q = params.get("q") || "",
    cat = params.get("category") || "",
    players = params.get("players") || "",
    duration = params.get("duration") || "",
    sort = params.get("sort") || (params.has("new") ? "new" : "default"),
    fav = params.has("wish");
  const version = routeVersion;
  loadingView();
  let list;
  try {
    list = (await api("/products?" + params.toString())).products;
    if (version !== routeVersion) return;
    if (fav) list = list.filter((p) => wish.includes(p.id));
  } catch (e) {
    if (version === routeVersion) errorView(e.message);
    return;
  }
  app.setAttribute("aria-busy", "false");
  document.title = `${fav ? "Yêu thích" : params.has("new") ? "Sản phẩm mới" : "Cửa hàng"} — Chillora`;
  app.innerHTML = `<div class="container page"><div class="crumb"><a href="#home">Trang chủ</a> / Cửa hàng</div><div class="eyebrow">The collection</div><h1>${fav ? "Danh sách yêu thích" : params.has("new") ? "Sản phẩm mới" : "Tất cả trò chơi"}</h1><div class="shop-layout"><form class="filters" id="filters"><h3>Bộ lọc</h3><div><label for="filter-q">Tìm kiếm</label><input id="filter-q" name="q" placeholder="Tên trò chơi..." value="${esc(q)}"></div><div><label for="filter-category">Danh mục</label><select id="filter-category" name="category"><option value="">Tất cả</option>${categories.map((c) => `<option value="${esc(c.id)}" ${cat === String(c.id) ? "selected" : ""}>${esc(c.name)}</option>`).join("")}</select></div><div><label for="filter-players">Số người chơi</label><select id="filter-players" name="players"><option value="">Bất kỳ</option>${[2, 3, 4, 5, 6, 8].map((x) => `<option ${players == x ? "selected" : ""}>${x}</option>`).join("")}</select></div><div><label for="filter-duration">Thời gian tối đa</label><select id="filter-duration" name="duration"><option value="">Bất kỳ</option>${[15, 30, 45, 60, 90].map((x) => `<option value="${x}" ${duration == x ? "selected" : ""}>${x} phút</option>`).join("")}</select></div><input type="hidden" name="sort" value="${esc(sort)}">${fav ? '<input type="hidden" name="wish" value="1">' : ""}<button class="btn full" type="submit">Áp dụng</button><a class="text-btn" href="#shop">Xóa bộ lọc</a></form><div><div class="toolbar"><p role="status">${list.length} sản phẩm</p><select id="sort" aria-label="Sắp xếp">${[
    ["default", "Mặc định"],
    ["new", "Mới nhất"],
    ["low", "Giá thấp đến cao"],
    ["high", "Giá cao đến thấp"],
  ]
    .map(
      ([v, n]) =>
        `<option value="${v}" ${sort === v ? "selected" : ""}>${n}</option>`,
    )
    .join("")}</select></div>${grid(list)}</div></div></div>`;
  $("#filters").onsubmit = (e) => {
    e.preventDefault();
    go("shop?" + new URLSearchParams(new FormData(e.target)));
  };
  $("#sort").onchange = (e) => {
    params.set("sort", e.target.value);
    go("shop?" + params);
  };
}

// [GD2-33] Phụ trách: Kỳ Anh | /products/{id} -> ProductController::show -> ProductModel::find -> chi tiết trong #app.
async function detail(id) {
  const version = routeVersion;
  loadingView();
  let p;
  try {
    p = (await api("/products/" + id)).product;
    if (version !== routeVersion) return;
  } catch (e) {
    if (version !== routeVersion) return;
    errorView(e.message);
    return;
  }
  if (!p) {
    errorView("Không tìm thấy sản phẩm.");
    return;
  }
  app.setAttribute("aria-busy", "false");
  document.title = `${p.name} — Chillora`;
  app.innerHTML = `<div class="container page"><div class="crumb"><a href="#shop">Cửa hàng</a> / ${esc(p.name)}</div><div class="detail"><img class="detail-image" src="${safeImg(p.image)}" alt="${esc(p.name)}"><div><div class="eyebrow">${esc(p.category_name)}</div><h1>${esc(p.name)}</h1><div class="price">${money(p.price)}</div><p>${esc(p.description)}</p><div class="specs"><div><span>Số người chơi</span>${p.min_players}–${p.max_players} người</div><div><span>Thời gian</span>${p.minutes} phút</div><div><span>Độ tuổi</span>${p.age}+</div><div><span>Thể loại</span>${esc(p.category_name)}</div></div><div class="actions"><div class="qty"><button data-act="detail-minus" aria-label="Giảm số lượng">−</button><span id="detailQty">1</span><button data-act="detail-plus" data-id="${p.id}" aria-label="Tăng số lượng">+</button></div><button class="btn" data-act="detail-add" data-id="${p.id}">Thêm vào giỏ hàng</button><button class="btn secondary" data-act="wish" data-id="${p.id}" aria-label="Yêu thích">${wish.includes(p.id) ? "♥" : "♡"}</button></div><p class="product-meta" style="margin-top:18px">Thử mã CHILL10: giảm 10%, tối đa 100.000₫ cho đơn từ 300.000₫.</p></div></div><section class="section" id="reviewsPanel" data-product="${p.id}"><h2>Đánh giá từ người đã mua</h2><div id="reviewList">Đang tải đánh giá...</div></section><section class="section"><h2>Có thể bạn sẽ thích</h2>${grid(products.filter((x) => x.id !== p.id).slice(0, 5))}</section></div>`;
  loadReviews(p.id);
}
// [BO-SUNG] Phụ trách: Kỳ Anh | Đọc đánh giá công khai của các đơn hoàn tất, escape nội dung trước khi hiển thị.
async function loadReviews(id) {
  try {
    const r = await api("/reviews/" + id);
    const panel = $("#reviewsPanel");
    if (!panel || +panel.dataset.product !== +id) return;
    $("#reviewList").innerHTML =
      `<p>${r.reviews.length ? `${r.average}/5 · ${r.reviews.length} đánh giá` : "Chưa có đánh giá. Người đã mua có thể chia sẻ sau khi đơn hoàn tất."}</p>${r.reviews.map((v) => `<article class="customer-review"><div class="section-head"><strong>${esc(v.name)} <small class="verified">✓ Đã mua hàng</small></strong><span class="rating-stars" aria-label="${v.score} trên 5 sao">${"★".repeat(v.score)}${"☆".repeat(5 - v.score)}</span></div><p>${esc(v.content || "Người mua đã chấm sao sản phẩm.")}</p><small>${esc(v.created)}</small></article>`).join("")}`;
  } catch (e) {
    if (+$("#reviewsPanel")?.dataset.product === +id)
      $("#reviewList").textContent = e.message;
  }
}

function lines() {
  return Object.entries(cart)
    .map(([id, qty]) => ({ p: productBy(id), qty, id: Number(id) }))
    .filter((x) => x.p);
}
function total() {
  return lines().reduce((a, x) => a + x.p.price * x.qty, 0);
}
function couponPanel() {
  return `<section class="coupon-picker"><button type="button" class="voucher-trigger" data-act="open-coupons"><span><span class="voucher-symbol" aria-hidden="true">%</span> Mã giảm giá</span><span id="couponSummary">Chọn mã giảm giá</span></button><p class="coupon-feedback" id="couponFeedback" role="status">Mỗi đơn dùng tối đa một mã.</p><button class="text-btn" type="button" data-act="remove-coupon" ${couponCode ? "" : "hidden"} id="removeCoupon">Bỏ mã</button></section>`;
}
// [VOUCHER-TK] Kỳ Anh | Chọn nháp trong hộp thoại, chỉ áp mã khi xác nhận; lượt dùng theo tài khoản.
function paintCouponChoices() {
  const target = $("#couponChoices");
  if (!target || couponLoading) return;
  const date = value => new Intl.DateTimeFormat("vi-VN", {day:"2-digit", month:"2-digit", year:"numeric", timeZone:"Asia/Ho_Chi_Minh"}).format(new Date(value));
  const card = c => {
    const offer = c.type === "percent" ? `Giảm ${c.value}%` : `Giảm ${money(c.value)}`;
    const usage = couponPersonalized ? `Ví của bạn: ${c.remaining} lượt` : `Nhận ${c.initial} lượt ban đầu khi đăng nhập`;
    const earning = c.earn_min ? `Đơn hoàn tất từ ${money(c.earn_min)}: nhận thêm ${c.earn_qty} lượt cho lần mua sau` : "";
    return `<label class="voucher-card ${c.eligible ? "" : "is-unavailable"}"><span class="voucher-ticket" aria-hidden="true"><b>${c.type === "percent" ? `${c.value}%` : money(c.value)}</b><small>CHILLORA</small></span><span class="voucher-details"><strong>${esc(offer)}</strong>${c.type === "percent" && c.max !== null ? `<span>Tối đa ${money(c.max)}</span>` : ""}<span>Đơn tối thiểu ${money(c.min)}</span><span class="voucher-code">${esc(c.code)}</span><span class="voucher-balance">${esc(usage)}</span>${earning ? `<span class="voucher-earning">${esc(earning)}</span>` : ""}<small>Hiệu lực ${esc(date(c.start))} – ${esc(date(c.end))}</small>${!c.eligible ? `<span class="voucher-reason">${esc(c.reason)}</span>` : ""}</span><input type="radio" name="voucher" value="${esc(c.code)}" aria-label="Chọn mã ${esc(c.code)}" ${couponDraft === c.code ? "checked" : ""} ${!c.eligible || couponBusy ? "disabled" : ""}></label>`;
  };
  const available = couponOptions.filter(c=>c.eligible), unavailable = couponOptions.filter(c=>!c.eligible);
  target.innerHTML = `<label class="voucher-none"><input type="radio" name="voucher" value="" ${couponDraft ? "" : "checked"}> Không dùng mã giảm giá</label>` + (couponOptions.length ? `${available.length ? `<h3>Mã có thể dùng</h3>${available.map(card).join("")}` : ""}${unavailable.length ? `<h3>Mã chưa đủ điều kiện</h3>${unavailable.map(card).join("")}` : ""}` : '<p class="product-meta">Hiện chưa có mã giảm giá.</p>');
  target.querySelectorAll('input[name="voucher"]').forEach(input => input.onchange = () => {couponDraft = input.value;paintVoucherFooter();});
  paintVoucherFooter();
}
function paintVoucherFooter() {
  const selected = couponOptions.find(c=>c.code === couponDraft);
  if ($("#voucherSavings")) $("#voucherSavings").textContent = selected ? `Tiết kiệm ${money(selected.discount)}` : "Chọn tối đa 1 mã";
  if ($("#confirmCoupon")) $("#confirmCoupon").disabled = couponLoading || couponBusy;
}
function openCoupons() {
  couponDraft = couponCode;
  showDialog("Chọn mã giảm giá", `<div id="voucherPicker"><p class="product-meta">Chọn một ưu đãi cho đơn hàng của bạn.${user ? "" : " Đăng nhập để xem ví mã của bạn."}</p><div id="couponChoices" class="voucher-list" aria-live="polite"></div><p class="error" id="voucherError" role="alert"></p><div class="voucher-footer"><strong id="voucherSavings">Chọn tối đa 1 mã</strong><div class="actions"><button class="btn secondary" type="button" data-act="close">Hủy</button><button class="btn" id="confirmCoupon" type="button" data-act="confirm-coupon" disabled>Áp dụng</button></div></div></div>`);
  dialog.classList.add("voucher-dialog");
  loadCouponOptions();
}
async function loadCouponOptions() {
  const version = routeVersion, target = $("#couponChoices");
  if (!target) return;
  couponLoading = true;
  target.innerHTML = '<p class="product-meta">Đang tải mã giảm giá…</p>';
  paintVoucherFooter();
  try {
    const result = await api("/coupons/available", "POST", {items: lines().map(({id, qty}) => ({id, qty}))});
    if (version !== routeVersion || !target.isConnected) return;
    couponOptions = result.coupons;
    couponPersonalized = result.personalized;
    if (!couponOptions.some(c=>c.code === couponDraft && c.eligible)) couponDraft = "";
    couponLoading = false;
    paintCouponChoices();
  } catch(error) {
    if (version !== routeVersion || !target.isConnected) return;
    couponLoading = false;
    target.innerHTML = `<p class="error" role="alert">${esc(error.message)}</p><button class="text-btn" type="button" data-act="retry-coupons">Tải lại mã giảm giá</button>`;
    // Người dùng vẫn có thể xác nhận không dùng mã khi tải danh sách lỗi.
    couponDraft = "";
    paintVoucherFooter();
  }
}
function totals() {
  return `<div class="total"><span>Tiền hàng</span><strong>${money(total())}</strong></div><div class="order-row" id="discountLine" ${discountAmount ? "" : "hidden"}><span>Giảm giá</span><strong id="discountValue">−${money(discountAmount)}</strong></div><div class="total"><span>Tổng cộng</span><strong id="grandTotal">${money(total() - discountAmount)}</strong></div>`;
}
function bindCoupon() {
  if (!$("#couponSummary")) return;
  paintTotals();
  if (couponCode) updateCoupon();
}
// [GD3-36] Phụ trách: Kỳ Anh | View chỉ nhận tổng/giảm từ API; bỏ phản hồi mã cũ khi người dùng đổi/bỏ mã.
async function updateCoupon() {
  discountAmount = 0;
  const version = routeVersion, code = couponCode, request = ++couponRequest;
  couponBusy = true;
  paintTotals();
  paintCouponChoices();
  try {
    if (!code) { localStorage.setItem("chillora_coupon", JSON.stringify("")); if ($("#couponFeedback")) $("#couponFeedback").textContent = "Không dùng mã giảm giá."; paintTotals(); return true; }
    if ($("#couponFeedback")) $("#couponFeedback").textContent = "Đang kiểm tra mã…";
    const result = await api("/coupons/check", "POST", {code, items: lines().map(({id, qty}) => ({id, qty}))});
    if (version !== routeVersion || request !== couponRequest || code !== couponCode) return false;
    discountAmount = result.discount;
    localStorage.setItem("chillora_coupon", JSON.stringify(code));
    if ($("#couponFeedback")) $("#couponFeedback").textContent = `Đã áp dụng ${code}: giảm ${money(discountAmount)}.`;
    paintTotals();
    return true;
  } catch (error) {
    if (version !== routeVersion || request !== couponRequest || code !== couponCode) return false;
    couponCode = "";
    localStorage.setItem("chillora_coupon", JSON.stringify(""));
    if ($("#couponFeedback")) $("#couponFeedback").textContent = error.message;
    paintTotals();
    return false;
  } finally {
    if (request === couponRequest) {
      couponBusy = false;
      if (version === routeVersion) paintCouponChoices();
    }
  }
}
function paintTotals() {
  if ($("#grandTotal"))
    $("#grandTotal").textContent = money(total() - discountAmount);
  if ($("#discountValue"))
    $("#discountValue").textContent = "−" + money(discountAmount);
  if ($("#discountLine")) $("#discountLine").hidden = !discountAmount;
  if ($("#removeCoupon")) $("#removeCoupon").hidden = !couponCode;
  if ($("#couponSummary")) $("#couponSummary").textContent = couponCode ? `${couponCode} · Đổi mã` : "Chọn mã giảm giá";
}
// [GD3-35] Phụ trách: Kỳ Anh | View giỏ đọc lines(), gọi hành động giỏ hiện có; backend thuộc Võ Dũng.
function cartPage() {
  discountAmount = 0;
  const list = lines();
  showView(`<div class="container page"><div class="eyebrow">Your selection</div><h1>Giỏ hàng</h1>${list.length ? `
    <div class="two-col"><div class="panel" aria-label="Sản phẩm trong giỏ">${list.map(({ p, qty }) => `
      <article class="cart-line"><a href="#product/${p.id}"><img src="${safeImg(p.image)}" alt="${esc(p.name)}"></a>
      <div><h3><a href="#product/${p.id}">${esc(p.name)}</a></h3><span class="product-meta">${money(p.price)} / sản phẩm</span>
      <div class="qty"><button data-act="minus" data-id="${p.id}" aria-label="Giảm số lượng ${esc(p.name)}">−</button>
      <span role="status" aria-label="Số lượng ${esc(p.name)}">${qty}</span>
      <button data-act="add" data-id="${p.id}" aria-label="Tăng số lượng ${esc(p.name)}" ${qty >= 99 ? "disabled" : ""}>+</button></div>
      <small class="product-meta">Tối đa 99 sản phẩm mỗi dòng.</small></div>
      <div><strong>${money(p.price * qty)}</strong><br><button class="text-btn" data-act="remove" data-id="${p.id}" aria-label="Xóa ${esc(p.name)} khỏi giỏ">Xóa</button></div></article>`).join("")}</div>
      <aside class="panel"><h2>Đơn hàng</h2><p class="product-meta" role="status">${list.reduce((n, item) => n + item.qty, 0)} sản phẩm trong giỏ</p>${couponPanel()}${totals()}
      <a class="btn full" href="#checkout">Đặt hàng</a><a class="text-btn" href="#shop">Tiếp tục mua sắm</a></aside></div>` :
      '<div class="empty"><p>Giỏ hàng của bạn đang trống.</p><a class="btn" href="#shop">Khám phá trò chơi</a></div>'}</div>`, "Giỏ hàng");
  bindCoupon();
}
// [T05] Phụ trách theo phân công: Võ Dũng | Gửi ID/số lượng/mã; API chốt giá thật và lưu don_hang + chi_tiet_don_hang.
// [GD3-36] Phụ trách: Kỳ Anh | View đặt hàng, kiểm tra form và chống gửi lặp; API Võ Dũng chốt giá và lưu đơn.
function checkoutSummary() {
  return `<h2>Đơn hàng</h2>${lines().map(({p, qty}) => `<div class="order-row"><span>${esc(p.name)} × ${qty}</span><strong>${money(p.price * qty)}</strong></div>`).join("")}${couponPanel()}${totals()}`;
}
function checkout() {
  if (!lines().length) return go("cart");
  if (!user) {nextRoute = "checkout"; return go("account");}
  discountAmount = 0;
  showView(`<div class="container page"><div class="crumb"><a href="#cart">Giỏ hàng</a> / Đặt hàng</div><h1>Đặt hàng</h1><div class="two-col">
    <form class="panel" id="checkoutForm"><h2>Thông tin liên hệ</h2>${field("name", "Họ và tên", user.name)}${field("email", "Email", user.email, "email")}${field("phone", "Số điện thoại", "", "tel")}
    <div class="field"><label for="orderNote">Ghi chú (không bắt buộc)</label><textarea id="orderNote" name="note" maxlength="3000"></textarea></div>
    <div class="error" id="formError" role="alert"></div><button class="btn full" type="submit">Xác nhận đặt hàng</button><a class="text-btn" href="#cart">Sửa giỏ hàng</a></form>
    <aside class="panel" id="checkoutSummary">${checkoutSummary()}</aside></div></div>`, "Đặt hàng");
  const form = $("#checkoutForm");
  for (const [name, max, autocomplete] of [["name",100,"name"],["email",254,"email"],["phone",20,"tel"]]) {
    form.elements[name].maxLength = max; form.elements[name].autocomplete = autocomplete;
  }
  bindCoupon();
  form.onsubmit = async (event) => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    if (button.disabled) return;
    button.disabled = true;
    const version = routeVersion, buyer = user.id;
    const errorBox = form.querySelector("#formError");
    errorBox.textContent = "";
    try {
      if (couponBusy) throw Error("Mã giảm giá đang được kiểm tra. Vui lòng chờ rồi xác nhận lại.");
      const payload = Object.fromEntries(new FormData(form));
      if (!payload.name.trim() || !/^[+0-9][0-9 ().-]{6,19}$/.test(payload.phone.trim())) throw Error("Vui lòng nhập họ tên và số điện thoại hợp lệ.");
      if (couponCode && !(await updateCoupon())) throw Error("Mã không còn hợp lệ. Kiểm tra tổng tiền rồi xác nhận lại.");
      if (version !== routeVersion || user?.id !== buyer) return;
      await saveServerCart();
      if (version !== routeVersion || user?.id !== buyer) return;
      const result = await api("/orders", "POST", {...payload, items: lines().map(({id, qty}) => ({id, qty})), coupon: couponCode, expected_total: total() - discountAmount});
      if (user?.id !== buyer) return;
      cart = {}; couponCode = ""; discountAmount = 0;
      localStorage.setItem("chillora_coupon", JSON.stringify("")); store();
      if (version !== routeVersion) {toast("Đơn hàng đã được tạo. Xem trong tài khoản của bạn."); return;}
      showView(`<div class="container page"><div class="panel form-narrow"><div class="eyebrow">Thank you for playing</div><h1>Đặt hàng thành công.</h1><p>Mã đơn hàng của bạn:</p><h2>${esc(result.code)}</h2><p>Tổng tiền: ${money(result.total)}${result.discount ? ` · Đã giảm ${money(result.discount)}` : ""}</p><p>Bạn sẽ nhận thêm mã vào ví sau khi đơn hoàn tất nếu đạt điều kiện chương trình.</p><div class="actions"><a class="btn" href="#account">Đơn hàng của tôi</a><a class="btn secondary" href="#shop">Tiếp tục mua sắm</a></div></div></div>`, "Đặt hàng thành công");
    } catch (error) {
      if (!form.isConnected || version !== routeVersion) return;
      errorBox.textContent = error.message;
      if (error.status === 409) {
        try {
          await loadCatalog();
          if (!form.isConnected || version !== routeVersion) return;
          discountAmount = 0; $("#checkoutSummary").innerHTML = checkoutSummary(); bindCoupon();
          errorBox.textContent = "Giá hoặc ưu đãi đã thay đổi. Kiểm tra tổng tiền mới rồi xác nhận lại.";
        } catch {errorBox.textContent = "Chưa tải được giá mới. Vui lòng tải lại trang trước khi đặt.";}
      }
    } finally { if (button.isConnected) button.disabled = false; }
  };
}

function field(n, label, v = "", type = "text") {
  return `<div class="field"><label for="f-${n}">${label}</label><input id="f-${n}" name="${n}" type="${type}" value="${esc(v)}" required></div>`;
}
function status(s) {
  return `<span class="status ${s === "Đã hủy" ? "cancel" : s === "Chờ xác nhận" ? "pending" : ""}">${esc(s)}</span>`;
}

// [GD3-39] Phụ trách: Kỳ Anh | /my-orders chỉ trả đơn của tài khoản hiện tại; View tìm/lọc trên dữ liệu đã được cấp quyền.
function myOrderCard(order) {
  return `<article class="account-order"><div class="order-row"><div><b>${esc(order.code)}</b><p>${esc(order.created.replace("T", " "))}</p></div>${status(order.status)}<strong>${money(order.total)}</strong></div>
    ${order.items.map((item) => `<div class="order-row"><div class="order-item-name"><img src="${safeImg(item.image)}" alt="${esc(item.name)}"><div><strong>${esc(item.name)}</strong><p>${money(item.price)} × ${item.qty} = ${money(item.price * item.qty)}</p></div></div>${order.status === "Hoàn tất" ? `<button class="btn small secondary" data-act="review" data-order="${order.id}" data-id="${item.product_id}">${item.review ? "Sửa đánh giá" : "Đánh giá"}</button>` : ""}</div>`).join("")}
    <details><summary>Thông tin đơn hàng</summary><div class="order-contact"><p><b>Người đặt:</b> ${esc(order.name)}<br><b>Email:</b> ${esc(order.email)}<br><b>Số điện thoại:</b> ${esc(order.phone)}</p>
    ${order.note ? `<p class="order-note">Ghi chú: ${esc(order.note)}</p>` : ""}<p>Tiền hàng: ${money(order.total + order.discount)}${order.coupon ? `<br>Mã ${esc(order.coupon)} · Giảm ${money(order.discount)}` : ""}<br><b>Tổng tiền: ${money(order.total)}</b></p></div></details></article>`;
}
async function account() {
  if (!user) {auth(false); return;}
  const version = routeVersion, owner = user.id;
  showView(`<div class="container page"><h1>Xin chào, ${esc(user.name)}.</h1><div class="panel"><div class="section-head"><h2>Đơn hàng của tôi</h2><button class="btn secondary" data-act="logout">Đăng xuất</button></div>${user.role === "admin" ? '<p><a href="admin.php" class="btn">Trang quản trị</a></p>' : ""}<section class="wallet-section" aria-labelledby="walletHeading"><div class="section-head"><h3 id="walletHeading">Ví mã giảm giá</h3><button class="text-btn" type="button" data-act="reload-wallet">Làm mới ví</button></div><div id="walletCards" aria-live="polite">Đang tải ví mã…</div></section><div id="myOrders" aria-busy="true"><p role="status">Đang tải đơn hàng…</p></div></div></div>`, "Đơn hàng của tôi");
  loadWallet();
  try {
    const result = await api("/my-orders");
    if (version !== routeVersion || user?.id !== owner || !$("#myOrders")) return;
    const box = $("#myOrders");
    box.setAttribute("aria-busy", "false");
    if (!result.orders.length) {box.innerHTML = '<div class="empty"><p>Bạn chưa có đơn hàng nào.</p><a class="btn" href="#shop">Khám phá trò chơi</a></div>'; return;}
    box.innerHTML = `<div class="toolbar"><input id="myOrderSearch" aria-label="Tìm đơn hàng của tôi" placeholder="Tìm mã đơn hoặc tên sản phẩm"><select id="myOrderStatus" aria-label="Trạng thái đơn của tôi"><option value="">Tất cả trạng thái</option>${["Chờ xác nhận","Đã xác nhận","Hoàn tất","Đã hủy"].map((name) => `<option>${name}</option>`).join("")}</select></div><p id="myOrderCount" role="status"></p><div id="myOrderList"></div>`;
    const paint = () => {
      const query = $("#myOrderSearch").value.trim().toLowerCase(), selected = $("#myOrderStatus").value;
      const matches = result.orders.filter((order) => (!selected || order.status === selected) && `${order.code} ${order.items.map((item) => item.name).join(" ")}`.toLowerCase().includes(query));
      $("#myOrderCount").textContent = `${matches.length} đơn hàng`;
      $("#myOrderList").innerHTML = matches.length ? matches.map(myOrderCard).join("") : '<p class="empty">Không có đơn phù hợp.</p>';
    };
    $("#myOrderSearch").oninput = paint; $("#myOrderStatus").onchange = paint; paint();
  } catch (error) {
    if (version !== routeVersion || user?.id !== owner || !$("#myOrders")) return;
    $("#myOrders").setAttribute("aria-busy", "false");
    $("#myOrders").innerHTML = `<div role="alert"><p>${esc(error.message)}</p><button class="btn secondary" data-act="retry-orders">Thử lại</button></div>`;
  }
}
// [VI-MA] Kỳ Anh | Hiển thị số lượng mã và cách nhận thêm ngay trong tài khoản.
async function loadWallet() {
  const target = $("#walletCards"), owner = user?.id, version = routeVersion;
  if (!target || !owner) return;
  target.textContent = "Đang tải ví mã…";
  try {
    const result = await api("/coupons/wallet");
    if (!target.isConnected || user?.id !== owner || routeVersion !== version) return;
    target.innerHTML = result.coupons.length ? result.coupons.map(c=>`<article class="wallet-card"><div><strong>${esc(c.code)}</strong><span class="wallet-quantity">${c.remaining} lượt</span><p>${c.type === "percent" ? `Giảm ${c.value}%${c.max !== null ? `, tối đa ${money(c.max)}` : ""}` : `Giảm ${money(c.value)}`} · Đơn từ ${money(c.min)}</p><p>${c.earn_min ? `Đơn hoàn tất từ ${money(c.earn_min)}: nhận thêm ${c.earn_qty} lượt cho lần mua sau.` : "Chưa có chương trình nhận thêm mã này."}</p></div></article>`).join("") : '<p>Ví chưa có mã giảm giá.</p>';
  } catch(error) {
    if (!target.isConnected || user?.id !== owner || routeVersion !== version) return;
    target.innerHTML = `<p role="alert">${esc(error.message)}</p><button class="text-btn" type="button" data-act="reload-wallet">Tải lại ví mã</button>`;
  }
}
// [T13,T18] Phụ trách theo phân công: Tuấn Kiệt | Form đăng ký/đăng nhập gọi API, nhận user và khôi phục giỏ theo tài khoản.
function auth(register) {
  app.innerHTML = `<div class="container page"><div class="panel form-narrow"><div class="eyebrow">Chillora membership</div><h1>${register ? "Tạo tài khoản" : "Đăng nhập"}</h1><form id="authForm">${register ? field("name", "Họ và tên") : ""}${field("email", "Email", "", "email")}${field("password", "Mật khẩu", "", "password")}<p class="product-meta">Mật khẩu ít nhất 8 ký tự.</p><div class="error" id="formError" role="alert"></div><button class="btn full">${register ? "Đăng ký" : "Đăng nhập"}</button></form><p style="margin-top:14px"><button class="text-btn" data-act="auth-switch" data-id="${register ? 0 : 1}">${register ? "Đã có tài khoản? Đăng nhập" : "Chưa có tài khoản? Đăng ký"}</button></p></div></div>`;
  $("#authForm").onsubmit = async (e) => {
    e.preventDefault();
    const b = e.target.querySelector("button");
    b.disabled = true;
    try {
      user = (
        await api(
          register ? "/register" : "/login",
          "POST",
          Object.fromEntries(new FormData(e.target)),
        )
      ).user;
      await restoreCart();
      if (nextRoute) {
        const target = nextRoute;
        nextRoute = "";
        go(target);
      } else account();
      toast("Đăng nhập thành công");
    } catch (err) {
      $("#formError").textContent = err.message;
      b.disabled = false;
    }
  };
}
async function reviewForm(orderId, productId) {
  const result = await api("/my-orders");
  const o = result.orders.find((o) => o.id === orderId);
  const item = o?.items.find((i) => i.product_id === productId);
  if (!item || o.status !== "Hoàn tất")
    throw Error("Đơn hàng chưa đủ điều kiện đánh giá.");
  const r = item.review;
  showDialog(
    r ? "Sửa đánh giá" : "Đánh giá sản phẩm",
    `<p>${esc(item.name)} · ${esc(o.code)}</p><form id="reviewForm"><div class="field"><label for="reviewScore">Số sao</label><select id="reviewScore" name="score">${[5, 4, 3, 2, 1].map((n) => `<option value="${n}" ${(r?.score || 5) === n ? "selected" : ""}>${"★".repeat(n)} · ${n} sao</option>`).join("")}</select></div><div class="field"><label for="reviewContent">Nội dung đánh giá</label><textarea id="reviewContent" name="content" maxlength="3000">${esc(r?.content || "")}</textarea></div><div class="error" id="reviewError" role="alert"></div><button class="btn full">Lưu đánh giá</button></form>`,
  );
  $("#reviewForm").onsubmit = async (e) => {
    e.preventDefault();
    const v = routeVersion;
    const b = e.target.querySelector("button");
    b.disabled = true;
    try {
      await api("/reviews", r ? "PUT" : "POST", {
        ...Object.fromEntries(new FormData(e.target)),
        order_id: orderId,
        product_id: productId,
      });
      if (v !== routeVersion) return;
      closeDialog();
      await account();
      toast("Đã lưu đánh giá của bạn.");
    } catch (e) {
      if ($("#reviewError")) $("#reviewError").textContent = e.message;
      b.disabled = false;
    }
  };
}

function track() {
  if (!user) {
    nextRoute = "track";
    go("account");
    return;
  }
  app.innerHTML = `<div class="container page"><div class="panel form-narrow"><h1>Tra cứu đơn hàng</h1><p>Xem thông tin đơn thuộc tài khoản của bạn.</p><form id="trackForm">${field("code", "Mã đơn hàng")}<div class="error" id="formError"></div><button class="btn full">Tra cứu</button></form><div id="trackResult"></div></div></div>`;
  $("#trackForm").onsubmit = async (e) => {
    e.preventDefault();
    try {
      const { order, items } = await api(
        "/track",
        "POST",
        Object.fromEntries(new FormData(e.target)),
      );
      $("#formError").textContent = "";
      $("#trackResult").innerHTML =
        `<hr><h3>${esc(order.code)} ${status(order.status)}</h3>${items.map((i) => `<div class="order-row"><span>${esc(i.name)} × ${i.qty}</span><b>${money(i.price * i.qty)}</b></div>`).join("")}${order.discount ? `<p>Giảm giá: ${money(order.discount)}</p>` : ""}<div class="total"><span>Tổng cộng</span><strong>${money(order.total)}</strong></div>`;
    } catch (err) {
      $("#trackResult").innerHTML = "";
      $("#formError").textContent = err.message;
    }
  };
}

function about() {
  app.innerHTML = `<div class="container page"><div class="eyebrow">Our story</div><div class="detail"><div><h1>Good games.<br>Good company.</h1><p>Chillora là một concept cửa hàng board game dành cho những người yêu thích trò chơi trên bàn. Chúng tôi tin rằng một trò chơi hay có thể biến một buổi tối bình thường thành một kỷ niệm đáng nhớ.</p><p>Khám phá các trò chơi chiến thuật, thẻ bài, hợp tác và gia đình — mỗi hộp là một trải nghiệm riêng.</p><a class="btn" href="#shop">Tìm trò chơi của bạn ↗</a></div><div class="story-image" style="min-height:320px"></div></div></div>`;
}

function add(id, n = 1) {
  const p = productBy(id);
  if (!p) return toast("Sản phẩm không còn được hiển thị.");
  const qty = (cart[id] || 0) + n;
  if (qty > 99) return toast("Tối đa 99 sản phẩm mỗi dòng.");
  cart[id] = qty;
  store();
  toast("Đã thêm " + p.name + " vào giỏ");
  if (location.hash === "#cart") cartPage();
}
// [GD1-USER] Phụ trách: Kỳ Anh | Hash URL chọn view; routeVersion ngăn phản hồi cũ ghi đè trang vừa chuyển.
function route() {
  routeVersion++;
  app.setAttribute("aria-busy", "false");
  document.title = "Chillora — Chơi cùng nhau";
  closeDialog();
  const [path, q = ""] = (location.hash.slice(1) || "home").split("?"),
    params = new URLSearchParams(q);
  const menu =
    path === "home"
      ? "#home"
      : path === "about"
        ? "#about"
        : path === "shop" && params.has("new")
          ? "#shop?new=1"
          : path === "shop" || path.startsWith("product/")
            ? "#shop"
            : "";
  document.querySelectorAll(".header nav a").forEach((link) => {
    if (link.getAttribute("href") === menu)
      link.setAttribute("aria-current", "page");
    else link.removeAttribute("aria-current");
  });
  if (path === "home") home();
  else if (path === "shop") shop(params);
  else if (path.startsWith("product/")) detail(path.split("/")[1]);
  else if (path === "cart") cartPage();
  else if (path === "checkout") checkout();
  else if (path === "account") account();
  else if (path === "track") track();
  else if (path === "about") about();
  else home();
  window.scrollTo(0, 0);
}
// [T08] Phụ trách: Kỳ Anh | /catalog -> products/categories -> home(), productCard(), bộ chọn danh mục.
async function loadCatalog() {
  const r = await api("/catalog");
  products = r.products;
  categories = r.categories;
  for (const id of Object.keys(cart)) {
    const qty = Number(cart[id]);
    if (!productBy(id) || !Number.isInteger(qty) || qty < 1) delete cart[id];
    else cart[id] = Math.min(qty, 99);
  }
  store();
}
async function saveServerCart() {
  clearTimeout(cartSyncTimer);
  if (user)
    await api("/cart", "PUT", {
      items: lines().map(({ id, qty }) => ({ id, qty })),
    });
}
async function restoreCart() {
  if (!user) return;
  const owner = read("chillora_cart_owner", 0),
    guest = owner === 0 ? { ...cart } : {},
    r = await api("/cart");
  cart = Object.fromEntries(r.items.map((i) => [i.id, i.qty]));
  for (const [id, qty] of Object.entries(guest))
    if (productBy(id)) cart[id] = Math.min(99, (cart[id] || 0) + qty);
  localStorage.setItem("chillora_cart_owner", JSON.stringify(user.id));
  store();
  await saveServerCart();
}

// [T19,UI] Phụ trách: Tuấn Kiệt (đăng xuất); Kỳ Anh (điều phối UI) | data-act nối nút trong view với hành động.
document.addEventListener("click", async (e) => {
  const b = e.target.closest("[data-act]");
  if (!b) return;
  const a = b.dataset.act,
    id = Number(b.dataset.id);
  const cartAction = ["add", "detail-add", "minus", "remove"].includes(a);
  if (cartAction) b.disabled = true;
  try {
    if (a === "reload-view") location.reload();
    if (a === "retry-orders") await account();
    if (a === "add") await add(id);
    if (a === "detail-add") await add(id, Number($("#detailQty").textContent));
    if (a === "detail-plus")
      $("#detailQty").textContent = Math.min(
        99,
        Number($("#detailQty").textContent) + 1,
      );
    if (a === "detail-minus")
      $("#detailQty").textContent = Math.max(
        1,
        Number($("#detailQty").textContent) - 1,
      );
    if (a === "minus" || a === "remove") {
      if (a === "remove" || cart[id] <= 1) delete cart[id];
      else cart[id]--;
      store();
      cartPage();
    }
    if (a === "wish") {
      wish = wish.includes(id) ? wish.filter((x) => x !== id) : [...wish, id];
      store();
      if (location.hash.includes("wish")) shop(new URLSearchParams("wish=1"));
      else
        document
          .querySelectorAll(`[data-act="wish"][data-id="${id}"]`)
          .forEach((el) => {
            el.textContent = wish.includes(id) ? "♥" : "♡";
            el.classList.toggle("on", wish.includes(id));
          });
    }
    if (a === "close") closeDialog();
    if (a === "auth-switch") auth(Boolean(id));
    if (a === "reload-wallet") loadWallet();
    if (a === "open-coupons") openCoupons();
    if (a === "retry-coupons") loadCouponOptions();
    if (a === "confirm-coupon" && !couponBusy && !couponLoading) {
      const picker = $("#voucherPicker");
      couponCode = couponDraft;
      const applied = await updateCoupon();
      if (!picker?.isConnected) return;
      if (applied) closeDialog();
      else {
        const message = $("#couponFeedback")?.textContent || "Mã không còn hợp lệ. Vui lòng chọn lại.";
        couponDraft = "";
        await loadCouponOptions();
        if ($("#voucherError")) $("#voucherError").textContent = message;
      }
    }
    if (a === "remove-coupon") {
      couponRequest++;
      couponBusy = false;
      couponCode = "";
      discountAmount = 0;
      localStorage.setItem("chillora_coupon", JSON.stringify(""));
      if ($("#couponFeedback"))
        $("#couponFeedback").textContent = "Đã bỏ mã giảm giá.";
      paintTotals();
      paintCouponChoices();
    }
    if (a === "review") await reviewForm(Number(b.dataset.order), id);
    if (a === "logout") {
      await saveServerCart();
      await api("/logout", "POST", {});
      user = null;
      cart = {};
      localStorage.setItem("chillora_cart_owner", "0");
      store();
      account();
    }
  } catch (err) {
    toast(err.message);
  } finally {
    if (cartAction && b.isConnected) b.disabled = false;
  }
});
$("#cartBtn").onclick = () => go("cart");
$("#accountBtn").onclick = () => go("account");
$("#wishBtn").onclick = () => go("shop?wish=1");
$("#searchBtn").onclick = () => {
  showDialog(
    "Tìm trò chơi",
    '<form id="searchForm"><div class="field"><label for="searchInput">Tên trò chơi</label><input id="searchInput" name="q" placeholder="Catan, Dixit..." required autofocus></div><button class="btn full">Tìm kiếm</button></form>',
  );
  $("#searchForm").onsubmit = (e) => {
    e.preventDefault();
    closeDialog();
    go("shop?" + new URLSearchParams(new FormData(e.target)));
  };
};
window.addEventListener("hashchange", () => {closeDialog();route();});
(async () => {
  loadingView();
  try {
    await loadCatalog();
    user = (await api("/me")).user;
    if (user) await restoreCart();
    route();
  } catch (e) {
    errorView("Chưa tải được cửa hàng. Vui lòng thử lại sau.");
  }
})();
// Refresh identity when returning from another tab, without mixing account carts.
document.addEventListener("visibilitychange", async () => {
  if (document.visibilityState !== "visible") return;
  try {
    const current = (await api("/me")).user;
    if ((current?.id || 0) !== (user?.id || 0)) {
      clearTimeout(cartSyncTimer);
      user = current;
      if (user) await restoreCart();
      else {
        cart = {};
        localStorage.setItem("chillora_cart_owner", "0");
        store();
      }
      route();
    }
  } catch (e) {
    toast(e.message);
  }
});
