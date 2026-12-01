// [GD2-32,33,34,35] Phụ trách: Kỳ Anh | Kiểm tra View với trình duyệt, chỉ đọc dữ liệu và đăng nhập tài khoản demo.
// Cài playwright-core riêng để kiểm tra; web PHP không cần Node hay Playwright để chạy.
const { chromium } = require("playwright-core");
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const os = require("node:os");
const base = (
  process.env.CHILLORA_TEST_URL || "http://localhost/Du-an-01"
).replace(/\/$/, "");
const output =
  process.env.CHILLORA_SCREENSHOTS ||
  path.join(os.tmpdir(), "chillora-gd2-views");
const apiPath = (url) =>
  (new URL(url).searchParams.get("path") || "").split("?")[0];
const apiPattern = "**/api.php?*";
async function noOverflow(page) {
  assert.equal(
    await page.evaluate(
      () => document.documentElement.scrollWidth > innerWidth,
    ),
    false,
  );
}
async function screenshot(page, name) {
  await page.evaluate(async () => {
    await document.fonts.ready;
    await Promise.all(
      [...document.images].map((image) => {
        image.loading = "eager";
        return image.decode().catch(() => {});
      }),
    );
  });
  await page.screenshot({
    path: path.join(output, name + ".png"),
    fullPage: true,
  });
}
(async () => {
  fs.mkdirSync(output, { recursive: true });
  const browser = await chromium.launch({
    headless: true,
    ...(process.env.CHILLORA_CHROME_PATH
      ? { executablePath: process.env.CHILLORA_CHROME_PATH }
      : {}),
  });
  try {
    const errors = [];
    const context = await browser.newContext({
      viewport: { width: 1440, height: 1000 },
    });
    const page = await context.newPage();
    page.setDefaultTimeout(12000);
    page.on("pageerror", (error) => errors.push(error.message));
    await page.goto(base);
    await page.locator(".product").first().waitFor();
    const productName = await page
      .locator(".product-name")
      .first()
      .textContent();
    const productLink = await page
      .locator(".product-photo")
      .first()
      .getAttribute("href");
    const count = await page.locator(".product").count();
    assert.ok(count > 0);
    assert.equal(
      await page.locator('.header nav [aria-current="page"]').innerText(),
      "Trang chủ",
    );
    await noOverflow(page);
    await screenshot(page, "home-desktop");

    await page.locator(".category").first().click();
    await page.locator("#filters").waitFor();
    assert.notEqual(
      await page.getByLabel("Danh mục", { exact: true }).inputValue(),
      "",
    );
    await page.getByRole("link", { name: "Xóa bộ lọc", exact: true }).click();
    await page.waitForFunction(
      () =>
        document.querySelector("#filter-q")?.value === "" &&
        document.querySelector("#filter-category")?.value === "" &&
        document.querySelector("#app").getAttribute("aria-busy") === "false",
    );
    await page.locator("#filters").waitFor();
    await page
      .locator("#filters")
      .getByLabel("Tìm kiếm", { exact: true })
      .fill(productName);
    await page.locator('#filters button[type="submit"]').click();
    await page.waitForFunction(
      (name) =>
        document.querySelectorAll(".product").length === 1 &&
        document.querySelector(".product-name")?.textContent === name,
      productName,
    );
    await page.getByLabel("Sắp xếp", { exact: true }).selectOption("high");
    await page
      .locator('#sort option[value="high"]:checked')
      .waitFor({ state: "attached" });
    await page
      .locator("#filters")
      .getByLabel("Tìm kiếm", { exact: true })
      .fill("chillora-no-match-987654321");
    await page.locator('#filters button[type="submit"]').click();
    await page
      .getByText("Không tìm thấy sản phẩm phù hợp.", { exact: true })
      .waitFor();
    await page.getByRole("link", { name: "Xóa bộ lọc", exact: true }).click();
    await page.waitForFunction(
      () =>
        document.querySelector("#filter-q")?.value === "" &&
        document.querySelector("#filter-category")?.value === "" &&
        document.querySelector("#app").getAttribute("aria-busy") === "false",
    );
    await page.locator(".product").first().waitFor();
    await screenshot(page, "shop-desktop");
    await page.goto(base + "/" + productLink);
    await page.locator(".detail h1").waitFor();
    assert.equal(await page.title(), productName + " — Chillora");
    await page.locator("#reviewsPanel").waitFor();
    await noOverflow(page);
    await screenshot(page, "detail-desktop");
    await page.locator(".detail-image").evaluate((img) => {
      img.src = "assets/gd2-missing-image.png";
    });
    await page.waitForFunction(
      () =>
        document
          .querySelector(".detail-image")
          ?.src.endsWith("/assets/placeholder.svg") &&
        document.querySelector(".detail-image").naturalWidth > 0,
    );

    await page.goto(base + "/#product/99999999");
    await page.locator('[data-act="reload-view"]').waitFor();
    assert.equal(await page.locator("#app").getAttribute("aria-busy"), "false");
    await page.getByRole("link", { name: "Về cửa hàng", exact: true }).click();
    await page.locator("#filters").waitFor();

    // Giữ phản hồi danh sách để kiểm tra việc chuyển trang khi API còn đang chờ.
    let release, started;
    const hold = new Promise((resolve) => {
      release = resolve;
    });
    const reached = new Promise((resolve) => {
      started = resolve;
    });
    const delayProducts = async (route) => {
      if (apiPath(route.request().url()) !== "/api/products")
        return route.continue();
      const response = await route.fetch();
      started();
      await hold;
      await route.fulfill({ response });
    };
    await page.route(apiPattern, delayProducts);
    await page.goto(base + "/#shop?q=" + encodeURIComponent(productName));
    await reached;
    assert.equal(await page.locator("#app").getAttribute("aria-busy"), "true");
    await page.locator('.header nav a[href="#home"]').click();
    await page.locator(".hero").waitFor();
    release();
    await page.unrouteAll({ behavior: "wait" });
    assert.equal(await page.locator(".hero").count(), 1);
    assert.equal(await page.locator("#app").getAttribute("aria-busy"), "false");

    const failProducts = (route) =>
      apiPath(route.request().url()) === "/api/products"
        ? route.abort()
        : route.continue();
    await page.route(apiPattern, failProducts);
    await page.goto(base + "/#shop");
    await page.locator('[data-act="reload-view"]').waitFor();
    await page.unroute(apiPattern, failProducts);
    await page.getByRole("button", { name: "Thử lại", exact: true }).click();
    await page.locator("#filters").waitFor();
    console.log(
      "PASS: trang chủ, danh sách, tìm/lọc, chi tiết, trạng thái tải/lỗi, thử lại, ảnh dự phòng và chuyển trang.",
    );

    const admin = await context.newPage();
    admin.setDefaultTimeout(12000);
    admin.on("pageerror", (error) => errors.push(error.message));
    await admin.goto(base + "/admin.php");
    await admin
      .locator('#loginForm input[name="email"]')
      .fill(process.env.CHILLORA_ADMIN_EMAIL || "admin@chillora.local");
    await admin
      .locator('#loginForm input[name="password"]')
      .fill(process.env.CHILLORA_ADMIN_PASSWORD || "Chillora@2026");
    await admin.locator("#loginForm button").click();
    await admin.locator(".stats").waitFor();
    await screenshot(admin, "admin-desktop");
    await admin.locator('.sidebar [data-key="products"]').click();
    await admin
      .getByLabel("Tìm sản phẩm", { exact: true })
      .fill("chillora-no-match-987654321");
    assert.equal(
      await admin.locator("#productResults").innerText(),
      "0 sản phẩm",
    );
    assert.match(
      await admin.locator("#productTable").innerText(),
      /Chưa có dữ liệu/,
    );
    await admin.locator('.sidebar [data-key="categories"]').click();
    await admin
      .locator("#content h1")
      .filter({ hasText: "Danh mục" })
      .waitFor();
    await admin.locator('.sidebar [data-key="customers"]').click();
    await admin
      .getByLabel("Tìm khách hàng", { exact: true })
      .fill("chillora-no-match-987654321");
    assert.equal(
      await admin.locator("#customerResults").innerText(),
      "0 khách hàng",
    );
    assert.equal(
      await admin
        .locator('.sidebar [aria-current="page"]')
        .getAttribute("data-key"),
      "customers",
    );

    const failAdmin = (route) =>
      apiPath(route.request().url()) === "/api/admin/data"
        ? route.abort()
        : route.continue();
    await admin.route(apiPattern, failAdmin);
    await admin.locator('.sidebar [data-key="products"]').click();
    await admin.getByRole("button", { name: "Thử lại", exact: true }).waitFor();
    await admin.unroute(apiPattern, failAdmin);
    await admin.getByRole("button", { name: "Thử lại", exact: true }).click();
    await admin.locator("#productSearch").waitFor();
    await noOverflow(admin);

    // Chuyển nhanh nhiều tab: phản hồi cũ không được ghi đè tab mới.
    let releaseAdmin, adminStarted;
    const adminHold = new Promise((resolve) => {
      releaseAdmin = resolve;
    });
    const adminReached = new Promise((resolve) => {
      adminStarted = resolve;
    });
    let delayed = false;
    await admin.route(apiPattern, async (route) => {
      if (apiPath(route.request().url()) !== "/api/admin/data" || delayed)
        return route.continue();
      delayed = true;
      const response = await route.fetch();
      adminStarted();
      await adminHold;
      await route.fulfill({ response });
    });
    await admin.locator('.sidebar [data-key="products"]').click();
    await adminReached;
    assert.equal(
      await admin.locator("#content").getAttribute("aria-busy"),
      "true",
    );
    await admin.locator('.sidebar [data-key="categories"]').click();
    await admin
      .locator("#content h1")
      .filter({ hasText: "Danh mục" })
      .waitFor();
    releaseAdmin();
    await admin.unrouteAll({ behavior: "wait" });
    assert.equal(await admin.title(), "Danh mục — Quản trị Chillora");
    assert.equal(
      await admin.locator("#content").getAttribute("aria-busy"),
      "false",
    );
    console.log(
      "PASS: View Admin, tìm sản phẩm/khách, danh mục, tải lỗi/thử lại và chuyển tab khi phản hồi chậm.",
    );

    await page.setViewportSize({ width: 390, height: 844 });
    for (const [hash, ready, name] of [
      ["#home", ".hero", "home-mobile"],
      ["#shop", "#filters", "shop-mobile"],
      [productLink, ".detail h1", "detail-mobile"],
    ]) {
      await page.goto(base + "/" + hash);
      await page.locator(ready).waitFor();
      await noOverflow(page);
      await screenshot(page, name);
    }
    await admin.setViewportSize({ width: 390, height: 844 });
    await noOverflow(admin);
    await screenshot(admin, "admin-mobile");
    assert.deepEqual(errors, []);
    console.log(
      "PASS: bốn View ở 1440px/390px, không tràn ngang toàn trang, không lỗi JavaScript.",
    );
    console.log("Ảnh kiểm tra: " + output);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
