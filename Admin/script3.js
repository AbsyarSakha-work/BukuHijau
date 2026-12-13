// Login: kirim ke ../api/auth.php (sesi disimpan di server)
const form = document.getElementById("form");
const APP = /\/mahasiswa\//i.test(location.pathname) ? "anggota" : "admin";

function setError(id, pesan) {
  document.getElementById("err-" + id).textContent = pesan;
  const el = document.getElementById(id);
  if (el) el.classList.toggle("invalid", pesan !== "");
}

form.addEventListener("submit", async function (e) {
  e.preventDefault();
  let valid = true;

  if (form.username.value.trim() === "") { setError("username", "Username wajib diisi"); valid = false; }
  else setError("username", "");

  if (form.password.value === "") { setError("password", "Password wajib diisi"); valid = false; }
  else setError("password", "");

  setError("form", "");
  if (!valid) return;

  const btn = form.querySelector("button[type=submit]");
  btn.disabled = true;
  try {
    const res = await fetch("../api/auth.php", {
      method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ a: "login", app: APP, username: form.username.value.trim(), password: form.password.value })
    });
    const data = await res.json();
    if (data.ok) window.location.href = "index.html";
    else setError("form", data.error || "Gagal masuk.");
  } catch (err) {
    setError("form", "Tidak dapat menghubungi server. Pastikan Apache & MySQL berjalan.");
  }
  btn.disabled = false;
});

// hapus pesan error saat pengguna mulai mengetik lagi
form.querySelectorAll("input").forEach(function (input) {
  input.addEventListener("input", function () { setError(input.id, ""); setError("form", ""); });
});
