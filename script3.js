const form = document.getElementById("form");

function setError(id, pesan) {
  document.getElementById("err-" + id).textContent = pesan;
  document.getElementById(id).classList.toggle("invalid", pesan !== "");
}

form.addEventListener("submit", async function (e) {
  e.preventDefault();
  let valid = true;

  if (form.username.value.trim() === "") { setError("username", "Username wajib diisi"); valid = false; }
  else setError("username", "");

  if (form.password.value === "") { setError("password", "Password wajib diisi"); valid = false; }
  else setError("password", "");

  if (!valid) return;
  const btn = form.querySelector("button[type=submit]");
  btn.disabled = true;
  try {
    const res = await fetch("api/auth.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({ action: "login", username: form.username.value.trim(), password: form.password.value })
    });
    const data = await res.json().catch(function () { return {}; });
    if (res.ok) { window.location.href = "dashboard.html"; return; }
    setError("password", data.error || "Gagal masuk.");
  } catch (err) {
    setError("password", "Tidak dapat terhubung ke server.");
  }
  btn.disabled = false;
});

// hapus pesan error saat pengguna mulai mengetik lagi
form.querySelectorAll("input").forEach(function (input) {
  input.addEventListener("input", function () { setError(input.id, ""); });
});