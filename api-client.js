// [API-CHUNG] Phụ trách: Kỳ Anh | Một đầu gọi fetch dùng chung; cookie phiên và CSRF kết nối User/Admin với api.php.
let chilloraCsrf = "";
async function api(path, method = "GET", data) {
  const url = new URL("api.php", document.baseURI);
  url.searchParams.set("path", "/api" + path);
  const response = await fetch(url, {
    method,
    credentials: "same-origin",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      "X-CSRF-Token": chilloraCsrf,
    },
    ...(data !== undefined ? { body: JSON.stringify(data) } : {}),
  });
  let result;
  try {
    result = await response.json();
  } catch {
    throw Error(
      "Chưa tải được dữ liệu. Vui lòng thử lại sau.",
    );
  }
  if (result.csrf) chilloraCsrf = result.csrf;
  if (!response.ok) {
    const error = Error(result.error || "Không thể thực hiện yêu cầu.");
    error.status = response.status;
    throw error;
  }
  return result;
}
