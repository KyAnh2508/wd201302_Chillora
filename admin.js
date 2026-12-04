// [GD1-ADMIN,T10] Phụ trách: Kỳ Anh | View quản trị; shell dùng template từ app/Views/admin, dữ liệu lấy qua API có phân quyền.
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
let user = null,
  data = {
    products: [],
    categories: [],
    orders: [],
    customers: [],
    coupons: [],
  },
  tab = "dashboard",
  timer,
  tabRequest = 0,
  orderDialogRequest = 0;
const tabs = JSON.parse($("#admin-shell-template").dataset.tabs);
const statuses = ["Chờ xác nhận", "Đã xác nhận", "Hoàn tất", "Đã hủy"];
function status(s) {
  return `<span class="status ${s === "Đã hủy" ? "cancel" : s === "Chờ xác nhận" ? "pending" : ""}">${esc(s)}</span>`;
}
function toast(msg) {
  $("#toast").textContent = msg;
  $("#toast").classList.add("show");
  clearTimeout(timer);
  timer = setTimeout(() => $("#toast").classList.remove("show"), 2800);
}
function modal(title, body) {
  $("#dialogBody").innerHTML =
    `<div class="dialog-head"><h2>${esc(title)}</h2><button class="icon-btn" data-act="close" aria-label="Đóng">×</button></div>${body}`;
  if (!$("#dialog").open) $("#dialog").showModal();
}
function close() {
  orderDialogRequest++;
  if ($("#dialog").open) $("#dialog").close();
}
// [T18] Phụ trách theo phân công: Tuấn Kiệt | Đăng nhập Admin dùng cùng API /login và kiểm tra role.
function login() {
  tabRequest++;
  document.title = "Đăng nhập quản trị — Chillora";
  close();
  $("#root").innerHTML =
    `<div class="admin-login"><div class="panel"><a href="index.html" class="brand"><img class="brand-image" src="assets/chillora-logo-original.png" alt="Chillora" width="204" height="52"></a><div class="eyebrow" style="margin-top:20px">Store management</div><h1>Đăng nhập quản trị</h1><p>Quản lý cửa hàng, sản phẩm và đơn hàng.</p><form id="loginForm"><div class="field"><label>Email</label><input name="email" type="email" required autocomplete="username"></div><div class="field"><label>Mật khẩu</label><input name="password" type="password" required autocomplete="current-password"></div><div class="error" id="formError"></div><button class="btn full">Đăng nhập</button></form><p style="margin-top:20px"><a href="index.html">← Về cửa hàng</a></p></div></div>`;
  $("#loginForm").onsubmit = async (e) => {
    e.preventDefault();
    try {
      user = (
        await api("/login", "POST", Object.fromEntries(new FormData(e.target)))
      ).user;
      if (user.role !== "admin") {
        await api("/logout", "POST", {});
        user = null;
        throw Error("Tài khoản không có quyền quản trị");
      }
      await refresh();
      shell();
    } catch (err) {
      $("#formError").textContent = err.message;
    }
  };
}
async function refresh() {
  data = await api("/admin/data");
}
// [GD1-ADMIN] Phụ trách: Kỳ Anh | Clone template sidebar/topbar PHP rồi đưa nội dung tab vào #content.
function shell(loading = false) {
  $("#root").innerHTML = $("#admin-shell-template").innerHTML;
  document.querySelectorAll(".sidebar [data-key]").forEach((b) => {
    b.classList.toggle("active", b.dataset.key === tab);
    if (b.dataset.key === tab) b.setAttribute("aria-current", "page");
    else b.removeAttribute("aria-current");
  });
  document.title = `${tabs.find((t) => t[0] === tab)[2]} — Quản trị Chillora`;
  $("#admin-current-section").textContent =
    "Không gian quản trị / " + tabs.find((t) => t[0] === tab)[2];
  $("#admin-current-user").textContent = user.name + " · Admin";
  $("#content").setAttribute("aria-busy", String(loading));
  if (loading)
    $("#content").innerHTML =
      '<div class="view-state" role="status">Đang tải dữ liệu…</div>';
  else render();
}
// [GD2-34] Phụ trách: Kỳ Anh | Chỉ phản hồi của tab mới nhất được dựng View; lỗi có nút tải lại đúng tab.
async function openTab(key) {
  if (!tabs.some((t) => t[0] === key)) return;
  const request = ++tabRequest;
  tab = key;
  shell(true);
  try {
    const result = await api("/admin/data");
    if (request !== tabRequest) return;
    data = result;
    shell();
  } catch (error) {
    if (request !== tabRequest) return;
    $("#content").setAttribute("aria-busy", "false");
    $("#content").innerHTML =
      `<div class="view-state" role="alert"><h1>Chưa tải được dữ liệu</h1><p>${esc(error.message)}</p><button class="btn" data-act="tab" data-key="${esc(key)}">Thử lại</button></div>`;
  }
}

function head(title, desc, button = "") {
  return `<div class="section-head"><div><div class="eyebrow">Chillora Studio</div><h1>${title}</h1><p>${desc}</p></div>${button}</div>`;
}
function table(cols, rows) {
  return `<div class="admin-tables"><table class="admin-table"><thead><tr>${cols.map((c) => `<th>${c}</th>`).join("")}</tr></thead><tbody>${rows.length ? rows.join("") : `<tr><td colspan="${cols.length}">Chưa có dữ liệu.</td></tr>`}</tbody></table></div>`;
}
function tr(...cells) {
  return `<tr>${cells.map((c) => `<td>${c}</td>`).join("")}</tr>`;
}
function orderTable(o) {
  return table(
    ["Mã đơn", "Khách hàng", "Ngày tạo", "Tổng tiền", "Trạng thái", "Chi tiết"],
    o.map((x) =>
      tr(
        esc(x.code),
        esc(x.name),
        esc(x.created.replace("T", " ")),
        money(x.total),
        status(x.status),
        `<button class="btn small secondary" data-act="order" data-id="${x.id}">Xem</button>`,
      ),
    ),
  );
}

function dashboard() {
  const completed = data.orders
      .filter((o) => o.status === "Hoàn tất")
      .reduce((a, o) => a + o.total, 0),
    pending = data.orders.filter((o) => o.status === "Chờ xác nhận").length,
    active = data.products.filter((p) => p.active).length;
  return (
    head("Tổng quan", "Theo dõi hoạt động trên website Chillora.") +
    `<div class="stats">${[
      ["Giá trị đơn hoàn tất", money(completed), "Chỉ tính đơn hoàn tất"],
      ["Đơn hàng", data.orders.length, pending + " chờ xác nhận"],
      [
        "Sản phẩm hiển thị",
        active,
        data.products.length + " sản phẩm trong hệ thống",
      ],
      ["Khách hàng", data.customers.length, "Tài khoản đã đăng ký"],
    ]
      .map(
        ([l, v, t]) =>
          `<div class="stat"><span>${l}</span><strong>${v}</strong><span>${t}</span></div>`,
      )
      .join(
        "",
      )}</div><div class="two-col"><section class="admin-section"><h2>Trạng thái đơn hàng</h2>${statuses
      .map((s) => {
        const n = data.orders.filter((o) => o.status === s).length;
        return `<div class="bar-row"><span>${s}</span><div class="bar"><i style="width:${data.orders.length ? (100 * n) / data.orders.length : 0}%"></i></div><b>${n}</b></div>`;
      })
      .join(
        "",
      )}</section><section class="admin-section"><h2>Mã giảm giá</h2>${data.coupons.length ? data.coupons.map((c) => `<div class="order-row"><span><strong>${esc(c.code)}</strong><br><small>${c.type === "percent" ? c.value + "%" : money(c.value)} · ${c.used} lượt đã dùng · Ban đầu ${c.initial} lượt/tài khoản</small></span><span class="status ${c.active ? "" : "cancel"}">${c.active ? "Đang bật" : "Đã tắt"}</span></div>`).join("") : "<p>Chưa có mã giảm giá.</p>"}</section></div><section class="admin-section"><div class="section-head"><h2>Đơn hàng gần đây</h2><button class="text-btn" data-act="tab" data-key="orders">Xem tất cả</button></div>${orderTable(data.orders.slice(0, 6))}</section>`
  );
}

// [T10] Phụ trách: Kỳ Anh | Danh sách sản phẩm từ /admin/data; form gửi thay đổi tới /admin/products.
function products() {
  return (
    head(
      "Sản phẩm",
      "Quản lý thông tin, hình ảnh, giá và trạng thái hiển thị sản phẩm.",
      '<button class="btn" data-act="new-product">+ Thêm sản phẩm</button>',
    ) +
    `<section class="admin-section"><div class="toolbar"><input id="productSearch" aria-label="Tìm sản phẩm" placeholder="Tìm tên sản phẩm..." style="max-width:330px"><span class="product-meta" id="productResults" role="status">${data.products.length} sản phẩm</span></div><div id="productTable">${productTable(data.products)}</div></section>`
  );
}
function productTable(list) {
  return table(
    ["Sản phẩm", "Danh mục", "Giá", "Trạng thái", "Thao tác"],
    list.map((p) =>
      tr(
        `<img src="${safeImg(p.image)}" alt=""><b>${esc(p.name)}</b>`,
        esc(p.category_name),
        money(p.price),
        `<span class="status ${p.active ? "" : "cancel"}">${p.active ? "Đang hiển thị" : "Đã ẩn"}</span>`,
        `<button class="btn small secondary" data-act="edit-product" data-id="${p.id}">Sửa</button>${p.active ? `<button class="text-btn" data-act="hide-product" data-id="${p.id}">Ẩn</button>` : ""}`,
      ),
    ),
  );
}

// [T10] Phụ trách: Kỳ Anh | View danh mục; tác vụ sửa/xóa được xử lý tại ApiController.
function categories() {
  return (
    head(
      "Danh mục",
      "Tổ chức bộ sưu tập board game.",
      '<button class="btn" data-act="new-category">+ Thêm danh mục</button>',
    ) +
    `<section class="admin-section">${table(
      ["Mã", "Tên", "Số sản phẩm", "Thao tác"],
      data.categories.map((c) =>
        tr(
          esc(c.id),
          esc(c.name),
          data.products.filter((p) => p.category === c.id).length,
          `<button class="btn small secondary" data-act="edit-category" data-id="${esc(c.id)}">Sửa</button><button class="text-btn" data-act="delete-category" data-id="${esc(c.id)}">Xóa</button>`,
        ),
      ),
    )}</section>`
  );
}
function orders() {
  return (
    head("Đơn hàng", "Theo dõi, xác nhận và cập nhật trạng thái đơn hàng.") +
    `<section class="admin-section"><div class="toolbar"><input id="orderSearch" aria-label="Tìm đơn hàng trong Admin" placeholder="Tìm mã đơn hoặc khách hàng..." style="max-width:350px"><select id="orderFilter" aria-label="Lọc trạng thái đơn hàng"><option value="">Tất cả trạng thái</option>${statuses.map((s) => `<option>${s}</option>`).join("")}</select></div><p id="orderResults" role="status">${data.orders.length} đơn hàng</p><div id="orderTable">${orderTable(data.orders)}</div></section>`
  );
}
// [T10] Phụ trách: Kỳ Anh | View người dùng; nút khóa gọi API, không chỉ ẩn trên giao diện.
function customers() {
  return (
    head("Khách hàng", "Quản lý trạng thái tài khoản khách hàng.") +
    `<section class="admin-section"><div class="toolbar"><input id="customerSearch" aria-label="Tìm khách hàng" placeholder="Tìm tên hoặc email..." style="max-width:330px"><span class="product-meta" id="customerResults" role="status">${data.customers.length} khách hàng</span></div><div id="customerTable">${customerTable(data.customers)}</div></section>`
  );
}
function customerTable(list) {
  return table(
    ["ID", "Họ tên", "Email", "Số đơn", "Trạng thái", "Thao tác"],
    list.map((c) =>
      tr(
        c.id,
        esc(c.name),
        esc(c.email),
        data.orders.filter((o) => o.user_id === c.id).length,
        c.active ? "Hoạt động" : "Đã khóa",
        `<button class="btn small secondary" data-act="customer-toggle" data-id="${c.id}">${c.active ? "Khóa" : "Mở khóa"}</button>`,
      ),
    ),
  );
}
function coupons() {
  return (
    head(
      "Mã giảm giá",
      "Ví mã theo tài khoản, số lượt ban đầu và điều kiện nhận thêm khi mua hàng.",
      '<button class="btn" data-act="new-coupon">+ Tạo mã giảm giá</button>',
    ) +
    `<section class="admin-section">${table(
      ["Mã", "Mức giảm", "Đơn tối thiểu", "Đã dùng", "Trạng thái", "Thao tác"],
      data.coupons.map((c) =>
        tr(
          `<strong>${esc(c.code)}</strong>`,
          c.type === "percent"
            ? c.value + "%" + (c.max ? " (tối đa " + money(c.max) + ")" : "")
            : money(c.value),
          money(c.min),
          c.used + " lượt đã dùng · Ban đầu " + c.initial + " lượt" + (c.earn_min ? " · Đơn hoàn tất từ " + money(c.earn_min) + " tặng " + c.earn_qty + " lượt" : ""),
          c.active ? "Đang bật" : "Đã tắt",
          `<button class="btn small secondary" data-act="edit-coupon" data-id="${c.id}">Sửa</button><button class="text-btn" data-act="coupon-toggle" data-id="${c.id}">${c.active ? "Tắt" : "Bật"}</button>${c.ever_used ? "" : `<button class="text-btn" data-act="delete-coupon" data-id="${c.id}">Xóa</button>`}`,
        ),
      ),
    )}</section>`
  );
}

function render() {
  $("#content").innerHTML = (
    { dashboard, products, categories, orders, customers, coupons }[tab] ||
    dashboard
  )();
  if (tab === "products")
    $("#productSearch").oninput = (e) => {
      const list = data.products.filter((p) =>
        p.name.toLowerCase().includes(e.target.value.trim().toLowerCase()),
      );
      $("#productTable").innerHTML = productTable(list);
      $("#productResults").textContent = `${list.length} sản phẩm`;
    };
  if (tab === "customers")
    $("#customerSearch").oninput = (e) => {
      const query = e.target.value.trim().toLowerCase();
      const list = data.customers.filter((c) =>
        `${c.name} ${c.email}`.toLowerCase().includes(query),
      );
      $("#customerTable").innerHTML = customerTable(list);
      $("#customerResults").textContent = `${list.length} khách hàng`;
    };
  if (tab === "orders") {
    const update = () => {
      const query = $("#orderSearch").value.trim().toLowerCase();
      const matches = data.orders.filter((order) => (!$("#orderFilter").value || order.status === $("#orderFilter").value) && `${order.code} ${order.name} ${order.email}`.toLowerCase().includes(query));
      $("#orderTable").innerHTML = orderTable(matches);
      $("#orderResults").textContent = `${matches.length} đơn hàng`;
    };
    $("#orderSearch").oninput = update; $("#orderFilter").onchange = update;
  }
}
function input(name, label, val = "", type = "text", extra = "") {
  return `<div class="field"><label for="a-${name}">${label}</label><input id="a-${name}" name="${name}" type="${type}" value="${esc(val)}" ${extra}></div>`;
}
function select(name, label, opts, value) {
  return `<div class="field"><label for="a-${name}">${label}</label><select id="a-${name}" name="${name}">${opts.map(([v, l]) => `<option value="${esc(v)}" ${String(value) === String(v) ? "selected" : ""}>${esc(l)}</option>`).join("")}</select></div>`;
}
function submitForm(fn) {
  $("#editForm").onsubmit = async (e) => {
    e.preventDefault();
    const b = e.target.querySelector('button[type="submit"]');
    b.disabled = true;
    try {
      await fn(Object.fromEntries(new FormData(e.target)));
      await refresh();
      close();
      render();
      toast("Đã lưu thay đổi");
    } catch (err) {
      $("#formError").textContent = err.message;
      b.disabled = false;
    }
  };
}

// [T12,T16] Phụ trách theo phân công: Võ Dũng | Form thêm/sửa hiện dùng đường dẫn ảnh; xử lý upload file là phần còn lại.
function productForm(p) {
  p = p || {
    active: 1,
    price: 0,
    min_players: 2,
    max_players: 4,
    minutes: 30,
    age: 8,
  };
  if (!data.categories.length) {
    toast("Hãy tạo danh mục trước");
    return;
  }
  modal(
    p.id ? "Sửa sản phẩm" : "Thêm sản phẩm",
    `<form class="admin-form" id="editForm">${input("name", "Tên sản phẩm", p.name, "text", 'required maxlength="150"')}${select(
      "category",
      "Danh mục",
      data.categories.map((c) => [c.id, c.name]),
      p.category,
    )}${input("price", "Giá bán (₫)", p.price, "number", 'min="0" max="9999999999" required')}${input("min_players", "Số người tối thiểu", p.min_players, "number", 'min="1" max="100" required')}${input("max_players", "Số người tối đa", p.max_players, "number", 'min="1" max="100" required')}${input("minutes", "Thời gian chơi (phút)", p.minutes, "number", 'min="1" max="10000" required')}${input("age", "Độ tuổi tối thiểu", p.age, "number", 'min="0" max="99" required')}${select(
      "active",
      "Trạng thái",
      [
        [1, "Đang hiển thị"],
        [0, "Đã ẩn"],
      ],
      p.active,
    )}<div class="wide">${input("image", "Đường dẫn ảnh (assets/ hoặc HTTPS)", p.image)}<p class="product-meta">Ví dụ: assets/catan.webp. Bỏ trống để dùng ảnh mặc định.</p><div class="field"><label for="a-description">Mô tả</label><textarea id="a-description" name="description" maxlength="3000" required>${esc(p.description)}</textarea></div><div class="error" id="formError"></div><button class="btn full" type="submit">Lưu sản phẩm</button></div></form>`,
  );
  submitForm((d) =>
    api("/admin/products", p.id ? "PUT" : "POST", {
      ...d,
      ...(p.id ? { id: p.id } : {}),
    }),
  );
}
function categoryForm(c) {
  modal(
    c ? "Sửa danh mục" : "Thêm danh mục",
    `<form id="editForm">${c ? input("id", "Mã danh mục", c.id, "text", "readonly required") : '<p class="product-meta">Mã danh mục được tạo tự động.</p>'}${input("name", "Tên danh mục", c?.name, "text", 'required maxlength="100"')}<div class="error" id="formError"></div><button class="btn full" type="submit">Lưu danh mục</button></form>`,
  );
  submitForm((d) => api("/admin/categories", c ? "PUT" : "POST", d));
}
// [GD3-40] Phụ trách: Kỳ Anh | Xem đơn qua API có phân quyền; giữ giá chốt và bỏ kết quả tải modal đã đóng.
async function orderForm(id) {
  const request = ++orderDialogRequest;
  modal("Chi tiết đơn hàng", '<p role="status">Đang tải đơn hàng…</p>');
  try {
    const {order, items} = await api("/admin/orders/" + id);
    if (request !== orderDialogRequest || !$("#dialog").open) return;
    const allowed = {"Chờ xác nhận":["Đã xác nhận","Đã hủy"],"Đã xác nhận":["Hoàn tất","Đã hủy"],"Hoàn tất":[],"Đã hủy":[]};
    const next = allowed[order.status] || [];
    modal("Đơn " + order.code, `<p>${status(order.status)} · ${esc(order.created.replace("T", " "))}</p><div class="panel"><h3>Người đặt</h3><p><b>${esc(order.name)}</b><br>${esc(order.email)}<br>${esc(order.phone)}</p>
      ${order.note ? `<p class="order-note">Ghi chú: ${esc(order.note)}</p>` : ""}<h3>Sản phẩm</h3>${items.map((item) => `<div class="order-row"><span>${esc(item.name)}<br><small>${money(item.price)} × ${item.qty}</small></span><b>${money(item.price * item.qty)}</b></div>`).join("")}
      <div class="order-row"><span>Tiền hàng</span><strong>${money(items.reduce((total,item) => total + item.price * item.qty,0))}</strong></div>
      ${order.coupon ? `<div class="order-row"><span>Mã ${esc(order.coupon)}</span><strong>−${money(order.discount)}</strong></div>` : ""}<div class="total"><span>Tổng tiền</span><strong>${money(order.total)}</strong></div></div>
      <form id="editForm" style="margin-top:15px">${select("status","Cập nhật trạng thái",[order.status,...next].map((name)=>[name,name]),order.status)}<p class="product-meta">${next.length ? "Chọn trạng thái tiếp theo rồi xác nhận cập nhật." : "Đơn đã kết thúc, chỉ xem thông tin."}</p><div class="error" id="formError" role="alert"></div><button class="btn full" type="submit" ${next.length ? "" : "disabled"}>Cập nhật đơn hàng</button></form>`);
    submitForm((payload) => api("/admin/orders/" + id, "PUT", payload));
  } catch (error) {
    if (request !== orderDialogRequest || !$("#dialog").open) return;
    modal("Chưa tải được đơn hàng", `<div role="alert"><p>${esc(error.message)}</p><button class="btn secondary" data-act="order" data-id="${Number(id)}">Thử lại</button></div>`);
  }
}
function couponForm(c) {
  c = c || {
    code: "",
    type: "percent",
    value: 10,
    min: 0,
    max: 0,
    initial: 1,
    earn_min: 0,
    earn_qty: 1,
    start: new Date().toISOString().slice(0, 16),
    end: "2036-01-01T00:00",
    active: 1,
  };
  modal(
    c.id ? "Sửa mã giảm giá" : "Tạo mã giảm giá",
    `<form class="admin-form" id="editForm">${input("code", "Mã giảm giá", c.code, "text", 'required maxlength="50" pattern="[A-Za-z0-9_-]+" ' + (c.ever_used ? "readonly" : ""))}${select(
      "type",
      "Loại giảm",
      [
        ["percent", "Phần trăm"],
        ["fixed", "Số tiền"],
      ],
      c.type,
    )}${input("value", "Giá trị giảm", c.value, "number", 'min="1" max="9999999999" required')}${input("min", "Giá trị đơn tối thiểu (₫)", c.min, "number", 'min="0" required')}${input("max", "Giảm tối đa (₫, 0 = không giới hạn)", c.max, "number", 'min="0" required')}${input("initial", "Lượt ban đầu cho mỗi tài khoản", c.initial, "number", 'min="0" max="10000" required')}${input("earn_min", "Mức đơn hoàn tất để nhận thêm (₫, 0 = tắt)", c.earn_min, "number", 'min="0" required')}${input("earn_qty", "Số lượt tặng mỗi đơn đủ điều kiện", c.earn_qty, "number", 'min="1" max="1000" required')}${input("start", "Bắt đầu", c.start, "datetime-local", "required")}${input("end", "Kết thúc", c.end, "datetime-local", "required")}${select(
      "active",
      "Trạng thái",
      [
        [1, "Đang bật"],
        [0, "Đã tắt"],
      ],
      c.active,
    )}<div class="wide"><p class="product-meta">Giảm tối đa chỉ áp dụng cho mã phần trăm. Mã đã phát vào ví không được đổi tên hoặc xóa; có thể tắt. Lượt ban đầu chỉ cấp một lần; sửa mức này không đổi ví đã cấp. Đơn đủ mức tính theo tổng thanh toán sau giảm giá, chỉ nhận mã khi hoàn tất.</p><div class="error" id="formError"></div><button class="btn full" type="submit">Lưu mã giảm giá</button></div></form>`,
  );
  submitForm((d) =>
    api("/admin/coupons", c.id ? "PUT" : "POST", {
      ...d,
      ...(c.id ? { id: c.id } : {}),
    }),
  );
}

document.addEventListener("click", async (e) => {
  const b = e.target.closest("[data-act]");
  if (!b) return;
  const a = b.dataset.act,
    id = b.dataset.id;
  try {
    if (a === "close") close();
    if (a === "tab") {
      await openTab(b.dataset.key);
    }
    if (a === "logout") {
      await api("/logout", "POST", {});
      user = null;
      login();
    }
    if (a === "new-product") productForm();
    if (a === "edit-product")
      productForm(data.products.find((p) => p.id === +id));
    if (a === "hide-product" && confirm("Ẩn sản phẩm này khỏi cửa hàng?")) {
      await api("/admin/products/" + id, "DELETE");
      await refresh();
      render();
      toast("Đã ẩn sản phẩm");
    }
    if (a === "new-category") categoryForm();
    if (a === "edit-category")
      categoryForm(data.categories.find((c) => c.id === id));
    if (a === "delete-category" && confirm("Xóa danh mục này?")) {
      await api("/admin/categories/" + encodeURIComponent(id), "DELETE");
      await refresh();
      render();
      toast("Đã xóa danh mục");
    }
    if (a === "order") await orderForm(id);
    if (a === "new-coupon") couponForm();
    if (a === "edit-coupon") couponForm(data.coupons.find((c) => c.id === +id));
    if (a === "coupon-toggle") {
      const c = data.coupons.find((c) => c.id === +id);
      await api("/admin/coupons", "PUT", { ...c, active: c.active ? 0 : 1 });
      await refresh();
      render();
      toast("Đã cập nhật mã giảm giá");
    }
    if (a === "delete-coupon" && confirm("Xóa mã chưa được sử dụng?")) {
      await api("/admin/coupons/" + id, "DELETE");
      await refresh();
      render();
      toast("Đã xóa mã");
    }
    if (a === "customer-toggle") {
      const c = data.customers.find((c) => c.id === +id);
      await api("/admin/customers/" + id, "PUT", { active: c.active ? 0 : 1 });
      await refresh();
      render();
      toast("Đã cập nhật tài khoản");
    }
  } catch (err) {
    toast(err.message);
  }
});
// [GD2-34] Phụ trách: Kỳ Anh | Khởi tạo View có trạng thái chờ/lỗi; phân quyền vẫn do API kiểm tra.
async function initializeAdmin() {
  $("#root").innerHTML =
    '<div class="admin-login view-state" role="status">Đang tải trang quản trị…</div>';
  try {
    user = (await api("/me")).user;
    if (user?.role === "admin") {
      await refresh();
      shell();
    } else login();
  } catch (e) {
    $("#root").innerHTML =
      `<div class="admin-login"><div class="panel view-state" role="alert"><h1>Chưa tải được trang quản trị</h1><p>${esc(e.message)}</p><button class="btn" data-act="admin-retry">Thử lại</button></div></div>`;
  }
}
document.addEventListener("click", (event) => {
  if (event.target.closest('[data-act="admin-retry"]')) initializeAdmin();
});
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
initializeAdmin();
document.addEventListener("visibilitychange", async () => {
  if (document.visibilityState !== "visible" || !user) return;
  try {
    const current = (await api("/me")).user;
    if (current?.role !== "admin") {
      user = null;
      login();
    } else user = current;
  } catch (e) {
    toast(e.message);
  }
});
