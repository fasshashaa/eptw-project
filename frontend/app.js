/* ===== Konfigurasi ===== */
const API_BASE = "http://127.0.0.1:8000/api";
const TOKEN_KEY = "eptw_token";
const COMPANY = {
  name: "PT NAMA PERUSAHAAN ANDA",
  unit: "Departemen Health, Safety & Environment (HSE)",
  address: "Jl. Contoh No. 1, Yogyakarta · Telp (0274) 000000 · hse@perusahaan.co.id",
};

/* ===== Matriks hak akses per role ===== */
const PERM = {
  worker:         { createPermit: 1, reviewPermit: 0, createHazard: 1, updateHazard: 0, manageUsers: 0 },
  safety_officer: { createPermit: 0, reviewPermit: 1, createHazard: 1, updateHazard: 1, manageUsers: 0 },
  admin:          { createPermit: 0, reviewPermit: 0, createHazard: 0, updateHazard: 0, manageUsers: 1 },
};
const PERMIT_TYPES = {
  general: { label: "Umum", items: ["LOTO terpasang", "APD lengkap sesuai risiko", "Area kerja dibatasi dan diberi rambu", "Toolbox meeting telah dilakukan"] },
  hot_work: { label: "Kerja Panas (Hot Work)", items: ["Area bebas material mudah terbakar (radius 10 m)", "APAR siap di lokasi", "Fire watch ditugaskan", "Uji gas dilakukan", "APD las / tahan api lengkap"] },
  confined_space: { label: "Ruang Terbatas", items: ["Uji atmosfer (O2, LEL, H2S) lolos", "Ventilasi terpasang", "Standby man di luar", "Prosedur penyelamatan siap", "Isolasi energi / LOTO terpasang"] },
  height: { label: "Kerja di Ketinggian", items: ["Full body harness terpasang", "Titik jangkar diperiksa", "Scaffold / platform bersertifikat", "Area bawah dibatasi", "Kondisi cuaca aman"] },
  electrical: { label: "Pekerjaan Listrik", items: ["LOTO terpasang dan diverifikasi", "Tegangan nol terukur", "APD listrik lengkap", "Alat kerja terisolasi", "Petugas listrik kompeten"] },
  excavation: { label: "Penggalian", items: ["Utilitas bawah tanah diidentifikasi", "Penahan dinding galian terpasang", "Barikade dan rambu dipasang", "Akses keluar / tangga tersedia", "APD lengkap"] },
};
const ACT = { created: "Diajukan", approved: "Disetujui", rejected: "Ditolak", started: "Pekerjaan dimulai", closed: "Izin ditutup", extension_requested: "Perpanjangan diminta", extension_approved: "Perpanjangan disetujui", extension_rejected: "Perpanjangan ditolak", revoked: "Izin dicabut", expired: "Kedaluwarsa", status_changed: "Status diubah", followup_updated: "Tindak lanjut diperbarui", printed: "Dokumen dicetak" };
const ROLE_LABEL = { worker: "Worker", safety_officer: "Safety Officer", admin: "Admin" };
const can = (a) => !!PERM[currentUser?.role]?.[a];

let currentUser = null, isLoggingIn = false;
let permits = [], hazards = [];
const $ = (id) => document.getElementById(id);
const show = (el, v) => el?.classList.toggle("hid", !v);
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const effStatus = (p) => (["pending", "approved", "active"].includes(p.status) && p.valid_until && new Date(p.valid_until) < new Date() ? "expired" : p.status);
const typeLabel = (t) => PERMIT_TYPES[t]?.label || "Umum";
const openModal = (t, html) => { $("modalTitle").textContent = t; $("modalBody").innerHTML = html; show($("modal"), true); };
const closeModal = () => show($("modal"), false);
$("modalClose").addEventListener("click", closeModal);
$("modal").addEventListener("click", (e) => { if (e.target.id === "modal") closeModal(); });
const fmt = (d) => (d ? new Date(d).toLocaleString("id-ID") : "-");

/* ===== Token & API ===== */
const getToken = () => localStorage.getItem(TOKEN_KEY);
const setToken = (t) => (t ? localStorage.setItem(TOKEN_KEY, t) : localStorage.removeItem(TOKEN_KEY));
const authHeaders = (x = {}) => ({ Accept: "application/json", ...(getToken() ? { Authorization: `Bearer ${getToken()}` } : {}), ...x });

async function api(path, { method = "GET", json, form } = {}) {
  const res = await fetch(API_BASE + path, {
    method,
    headers: authHeaders(json ? { "Content-Type": "application/json" } : {}),
    body: json ? JSON.stringify(json) : form,
  });
  if (res.status === 401 && path !== "/login") { showLogin(); throw new Error("Sesi berakhir."); }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.message || `Error ${res.status}`);
  return data;
}

function flash(el, text, err = false) {
  el.textContent = text;
  el.className = "text-xs p-2 rounded " + (err ? "bg-rose-50 text-rose-700" : "bg-emerald-50 text-emerald-700");
}
const badge = (s) => `<span class="bd s-${esc(s)}">${esc((s || "").replace("_", " "))}</span>`;

/* ===== Layout & role ===== */
function applyRoleLayout() {
  show($("loginSection"), false); show($("appSection"), true);
  $("userBar").classList.remove("hid"); $("userBar").classList.add("flex");
  $("userName").textContent = currentUser.name;
  $("userRoleBadge").textContent = ROLE_LABEL[currentUser.role] || currentUser.role;
  $("userRoleBadge").className = "bd " + (currentUser.role === "admin" ? "s-pending" : currentUser.role === "safety_officer" ? "s-in_progress" : "s-approved");

  show($("createPermitCard"), can("createPermit"));
  $("permitListCard").classList.toggle("lg:col-span-2", can("createPermit"));
  $("permitListCard").classList.toggle("lg:col-span-3", !can("createPermit"));
  show($("hazardForm"), can("createHazard"));
  $("hazardCard").classList.toggle("lg:col-span-2", can("createHazard"));
  $("hazardCard").classList.toggle("lg:col-span-3", !can("createHazard"));
  show($("tabUsers"), can("manageUsers"));
  switchTab("permits");
}

function switchTab(name) {
  document.querySelectorAll(".tab").forEach((t) => t.classList.toggle("on", t.dataset.tab === name));
  ["permits", "hazards", "users"].forEach((n) => {
    const el = $("tab-" + n); if (!el) return;
    el.classList.toggle("hid", n !== name);
  });
}
document.querySelectorAll(".tab").forEach((t) => t.addEventListener("click", () => switchTab(t.dataset.tab)));

function showLogin() {
  currentUser = null; setToken(null); permits = []; hazards = [];
  $("userBar").classList.add("hid"); $("userBar").classList.remove("flex");
  show($("appSection"), false); show($("loginSection"), true);
}

function renderStats() {
  const c = (arr, k, v) => arr.filter((x) => x[k] === v).length;
  const box = (l, v, w) => `<div class="pn p-4"><p class="text-xs text-[var(--mu)]">${l}</p><p class="hd text-3xl ${w ? "text-[var(--ac)]" : ""}">${v}</p></div>`;
  $("stats").innerHTML =
    box("Izin Aktif", permits.filter((p) => effStatus(p) === "active").length) + box("Menunggu Review", c(permits, "status", "pending"), 1) +
    box("Laporan Bahaya", hazards.length) + box("Bahaya Open", c(hazards, "status", "open"), 1);
}

/* ===== Session & login ===== */
async function loadAll() { await Promise.all([fetchPermits(), fetchHazards()]); }

async function checkSession() {
  if (!getToken()) return showLogin();
  try { currentUser = (await api("/me")).user; applyRoleLayout(); await loadAll(); }
  catch { showLogin(); }
}

$("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (isLoggingIn) return; isLoggingIn = true;
  show($("loginError"), false);
  const btn = e.target.querySelector("button"); btn.disabled = true;
  try {
    const j = await api("/login", { method: "POST", json: { email: $("loginEmail").value.trim(), password: $("loginPassword").value } });
    setToken(j.token); currentUser = j.user; applyRoleLayout(); await loadAll();
  } catch (err) {
    $("loginError").textContent = err.message === "Failed to fetch" ? "Tidak dapat terhubung ke server API." : err.message;
    show($("loginError"), true);
  } finally { isLoggingIn = false; btn.disabled = false; }
});

$("logoutBtn").addEventListener("click", async () => { try { await api("/logout", { method: "POST" }); } catch {} showLogin(); });

/* ===== Izin kerja ===== */
async function fetchPermits() {
  $("permitList").innerHTML = `<p class="text-[var(--mu)]">Memuat data...</p>`;
  try { permits = (await api("/permits")).data || []; renderPermits(); renderStats(); }
  catch (err) { $("permitList").innerHTML = `<p class="text-rose-600">${esc(err.message)}</p>`; }
}

function renderPermits() {
  const q = $("permitSearch").value.toLowerCase(), f = $("permitFilter").value;
  const items = permits.filter((p) => (!f || effStatus(p) === f) && `${p.title} ${p.location} ${p.id}`.toLowerCase().includes(q));
  $("permitList").innerHTML = items.length ? items.map((p) => {
    const s = effStatus(p), ext = p.extension_request, extP = ext?.status === "pending", live = ["approved", "active"].includes(s);
    const btn = (a, l, c = "") => `<button class="btn ${c}" data-act="${a}" data-id="${p.id}">${l}</button>`;
    let acts = "";
    if (can("createPermit")) {
      if (s === "approved") acts += btn("start", "Mulai Kerja", "btn-g");
      if (live && !extP) acts += btn("extend", "Perpanjang");
      if (s === "active") acts += btn("close", "Tutup Izin");
    }
    if (can("reviewPermit")) {
      if (s === "pending") acts += btn("approve", "Approve", "btn-g") + btn("reject", "Reject", "btn-r");
      if (extP) acts += btn("ext-approve", "Setujui Perpanjangan", "btn-g") + btn("ext-reject", "Tolak Perpanjangan", "btn-r");
      if (live) acts += btn("revoke", "Cabut Izin", "btn-r");
    }
    acts += btn("log-permit", "Riwayat") + btn("print-permit", "Cetak");
    return `<div class="card flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="flex gap-3">
        ${p.evidence_photo_url ? `<a href="${esc(p.evidence_photo_url)}" target="_blank"><img src="${esc(p.evidence_photo_url)}" class="w-24 h-20 object-cover rounded-lg border border-[var(--ln)]"/></a>` : ""}
        <div>
          <div class="flex flex-wrap items-center gap-2"><span class="text-[11px] font-semibold text-[var(--ac)] mono">${docNo("PTW", p)}</span><h3 class="font-semibold">${esc(p.title)}</h3>${badge(s)}<span class="bd bg-slate-100 text-slate-600">${esc(typeLabel(p.permit_type))}</span></div>
          <p class="text-xs text-[var(--mu)] mt-1">${esc(p.location)} · Risiko <b class="text-[var(--tx)]">${esc(p.risk_level)}</b> · Pemohon: ${esc(applicant(p))}</p>
          <p class="text-xs text-[var(--mu)] mono">Berlaku s/d ${fmt(p.valid_until)}</p>
          ${p.status === "rejected" && p.rejection_reason ? `<p class="text-xs text-rose-600 mt-1">Ditolak: ${esc(p.rejection_reason)}</p>` : ""}
          ${p.status === "revoked" ? `<p class="text-xs text-rose-600 mt-1">Dicabut: ${esc(p.revoke_reason || "-")}</p>` : ""}
          ${p.status === "closed" && p.closing_note ? `<p class="text-xs text-[var(--mu)] mt-1">Catatan penutupan: ${esc(p.closing_note)}</p>` : ""}
          ${extP ? `<p class="text-xs text-amber-700 bg-amber-50 rounded px-2 py-1 mt-1.5 inline-block">Perpanjangan diminta s/d ${fmt(ext.valid_until)} · ${esc(ext.reason)}</p>` : ""}
        </div></div>
      <div class="flex flex-wrap gap-2 lg:justify-end lg:max-w-xs">${acts}</div></div>`;
  }).join("") : `<p class="text-[var(--mu)]">Tidak ada izin kerja.</p>`;
}
["permitSearch", "permitFilter"].forEach((id) => $(id).addEventListener("input", renderPermits));
$("refreshBtn").addEventListener("click", fetchPermits);

function renderChecklist() {
  const items = PERMIT_TYPES[$("permit_type").value].items;
  $("chkBox").innerHTML = items.map((i) => `<label class="flex gap-2 items-start"><input type="checkbox" class="chk mt-1" data-item="${esc(i)}"/> <span>${esc(i)}</span></label>`).join("");
}
$("permit_type").innerHTML = Object.entries(PERMIT_TYPES).map(([k, v]) => `<option value="${k}">${v.label}</option>`).join("");
$("permit_type").addEventListener("change", renderChecklist);
renderChecklist();

$("permitForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!can("createPermit")) return;
  const msg = (t) => { show($("formMessage"), true); flash($("formMessage"), t, true); };
  const file = $("evidence_photo").files[0];
  const boxes = [...document.querySelectorAll("#chkBox .chk")];
  if (!file) return msg("Foto bukti wajib dipilih.");
  if (file.size > 3 * 1024 * 1024) return msg("Ukuran foto maks. 3 MB.");
  if (!boxes.every((b) => b.checked)) return msg(`Seluruh checklist ${typeLabel($("permit_type").value)} wajib dicentang.`);
  if (new Date($("valid_until").value) <= new Date()) return msg("Masa berlaku harus di masa depan.");
  const fd = new FormData();
  fd.append("title", $("title").value.trim()); fd.append("location", $("location").value.trim());
  fd.append("permit_type", $("permit_type").value); fd.append("risk_level", $("risk_level").value);
  fd.append("valid_until", $("valid_until").value);
  fd.append("safety_checklist", JSON.stringify(boxes.map((b) => ({ item: b.dataset.item, checked: b.checked }))));
  fd.append("evidence_photo", file);
  show($("formMessage"), true);
  try { const j = await api("/permits", { method: "POST", form: fd }); flash($("formMessage"), j.message || "Izin berhasil diajukan."); e.target.reset(); renderChecklist(); await fetchPermits(); }
  catch (err) { flash($("formMessage"), err.message, true); }
});

async function permitAction(id, act) {
  const ask = (t) => { const r = prompt(t); if (r === null) return null; if (r.trim().length < 3) { alert("Minimal 3 karakter."); return null; } return r.trim(); };
  try {
    if (act === "start") { if (!confirm("Mulai pekerjaan sekarang? Pastikan kondisi lokasi sesuai izin.")) return; await api(`/permits/${id}/start`, { method: "PATCH" }); }
    else if (act === "close") { const n = ask("Catatan penutupan (kondisi area, peralatan dikembalikan):"); if (!n) return; await api(`/permits/${id}/close`, { method: "PATCH", json: { closing_note: n } }); }
    else if (act === "revoke") { const r = ask("Alasan pencabutan izin:"); if (!r) return; await api(`/permits/${id}/revoke`, { method: "PATCH", json: { reason: r } }); }
    else if (act === "ext-approve") await api(`/permits/${id}/extension/approve`, { method: "PATCH" });
    else if (act === "ext-reject") { const r = ask("Alasan penolakan perpanjangan:"); if (!r) return; await api(`/permits/${id}/extension/reject`, { method: "PATCH", json: { reason: r } }); }
    await fetchPermits();
  } catch (err) { alert(err.message); }
}

function openExtend(id) {
  const p = permits.find((x) => x.id == id);
  openModal("Ajukan Perpanjangan Izin", `<form id="extForm" data-id="${id}" class="space-y-3">
    <p class="text-xs text-[var(--mu)]">Berlaku saat ini: ${fmt(p?.valid_until)}. Perpanjangan perlu disetujui ulang oleh Safety Officer.</p>
    <div><label class="l">Berlaku sampai (baru)</label><input name="valid_until" type="datetime-local" required class="in"/></div>
    <div><label class="l">Alasan perpanjangan</label><textarea name="reason" rows="3" required minlength="3" class="in"></textarea></div>
    <div class="msg hid"></div><button class="btn btn-y w-full">Kirim Permintaan</button></form>`);
}

async function reviewPermit(id, action) {
  if (!can("reviewPermit")) return;
  try {
    if (action === "approve") await api(`/permits/${id}/approve`, { method: "PATCH" });
    else {
      const r = prompt("Masukkan alasan penolakan izin kerja:");
      if (r === null) return;
      if (r.trim().length < 3) return alert("Alasan minimal 3 karakter.");
      await api(`/permits/${id}/reject`, { method: "PATCH", json: { rejection_reason: r.trim() } });
    }
    await fetchPermits();
  } catch (err) { alert(err.message); }
}

/* ===== Potensi bahaya ===== */
async function fetchHazards() {
  $("hazardList").innerHTML = `<p class="text-[var(--mu)]">Memuat laporan...</p>`;
  try { hazards = (await api("/hazards")).data || []; renderHazards(); renderStats(); }
  catch (err) { $("hazardList").innerHTML = `<p class="text-rose-600">${esc(err.message)}</p>`; }
}

function renderHazards() {
  const today = new Date(); today.setHours(0, 0, 0, 0);
  $("hazardList").innerHTML = hazards.length ? hazards.map((h) => {
    const late = h.due_date && h.status !== "resolved" && new Date(h.due_date) < today;
    return `<div class="card flex flex-col lg:flex-row lg:items-start justify-between gap-3">
      <div class="flex gap-3">
        ${h.photo_url ? `<a href="${esc(h.photo_url)}" target="_blank"><img src="${esc(h.photo_url)}" class="w-24 h-20 object-cover rounded-lg border border-[var(--ln)]"/></a>` : ""}
        <div>
          <div class="flex flex-wrap items-center gap-2"><span class="text-[11px] font-semibold text-[var(--ac)] mono">${docNo("HZD", h)}</span><h3 class="font-semibold">${esc(h.title)}</h3>${badge(h.status)}
            <span class="bd bg-slate-100 text-slate-600">${esc(h.category)}</span><span class="bd s-rejected">${esc(h.severity)}</span>${late ? `<span class="bd s-expired">Terlambat</span>` : ""}</div>
          <p class="text-xs text-[var(--mu)] mt-1">${esc(h.location)} · Pelapor: ${esc(h.reporter?.name || "-")}</p>
          <p class="text-xs mt-1">${esc(h.description)}</p>
          ${h.pic || h.due_date || h.corrective_action ? `<div class="mt-2 text-xs bg-slate-50 border border-[var(--ln)] rounded-lg p-2.5 space-y-0.5">
            <p><b>PIC:</b> ${esc(h.pic || "-")} · <b>Tenggat:</b> ${h.due_date ? new Date(h.due_date).toLocaleDateString("id-ID") : "-"}</p>
            <p><b>Tindakan korektif:</b> ${esc(h.corrective_action || "-")}</p>
            ${h.after_photo_url ? `<a href="${esc(h.after_photo_url)}" target="_blank"><img src="${esc(h.after_photo_url)}" class="w-24 h-16 object-cover rounded border border-[var(--ln)] mt-1"/></a><p class="text-[10px] text-[var(--mu)]">Foto sesudah perbaikan</p>` : ""}</div>` : ""}
        </div></div>
      <div class="flex flex-wrap gap-2 lg:justify-end">
        ${can("updateHazard") ? `<button class="btn btn-g" data-act="hz-followup" data-id="${h.id}">Tindak Lanjut</button>
        <select class="in !w-auto text-xs" data-act="hz-status" data-id="${h.id}">${["open", "in_progress", "resolved"].map((s) => `<option value="${s}" ${h.status === s ? "selected" : ""}>${s.replace("_", " ")}</option>`).join("")}</select>` : ""}
        <button class="btn" data-act="log-hazard" data-id="${h.id}">Riwayat</button><button class="btn" data-act="print-hazard" data-id="${h.id}">Cetak</button>
      </div></div>`;
  }).join("") : `<p class="text-[var(--mu)]">Belum ada laporan.</p>`;
}
$("refreshHazardsBtn").addEventListener("click", fetchHazards);

$("hazardForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!can("createHazard")) return;
  const fd = new FormData();
  [["title", "haz_title"], ["location", "haz_location"], ["category", "haz_category"], ["severity", "haz_severity"], ["description", "haz_description"]]
    .forEach(([k, id]) => fd.append(k, $(id).value.trim()));
  const ph = $("haz_photo").files[0]; if (ph) fd.append("photo", ph);
  show($("hazardMsg"), true);
  try { const j = await api("/hazards", { method: "POST", form: fd }); flash($("hazardMsg"), j.message || "Laporan terkirim."); e.target.reset(); await fetchHazards(); }
  catch (err) { flash($("hazardMsg"), err.message, true); }
});

async function setHazardStatus(id, status) {
  if (!can("updateHazard")) return;
  const h = hazards.find((x) => x.id == id);
  if (status === "resolved" && !(h?.corrective_action && h?.after_photo_url)) {
    alert("Status Resolved memerlukan tindakan korektif dan foto sesudah perbaikan.");
    renderHazards(); return openFollowup(id, "resolved");
  }
  try { await api(`/hazards/${id}/status`, { method: "PATCH", json: { status } }); await fetchHazards(); }
  catch (err) { alert(err.message); fetchHazards(); }
}

function openFollowup(id, status) {
  const h = hazards.find((x) => x.id == id); if (!h) return;
  const st = status || h.status;
  openModal(`Tindak Lanjut ${docNo("HZD", h)}`, `<form id="fuForm" data-id="${id}" class="space-y-3">
    <div class="grid grid-cols-2 gap-3">
      <div><label class="l">Penanggung jawab (PIC)</label><input name="pic" required class="in" value="${esc(h.pic || "")}"/></div>
      <div><label class="l">Tenggat perbaikan</label><input name="due_date" type="date" required class="in" value="${esc((h.due_date || "").slice(0, 10))}"/></div></div>
    <div><label class="l">Tindakan korektif</label><textarea name="corrective_action" rows="3" class="in">${esc(h.corrective_action || "")}</textarea></div>
    <div><label class="l">Foto sesudah perbaikan ${h.after_photo_url ? "(sudah ada, unggah untuk mengganti)" : ""}</label><input name="after_photo" type="file" accept="image/png,image/jpeg,image/webp" class="in text-xs"/></div>
    <div><label class="l">Status</label><select name="status" class="in">${["open", "in_progress", "resolved"].map((s) => `<option value="${s}" ${st === s ? "selected" : ""}>${s.replace("_", " ")}</option>`).join("")}</select></div>
    <div class="msg hid"></div><button class="btn btn-y w-full">Simpan Tindak Lanjut</button></form>`);
}

async function openLogs(kind, id) {
  openModal("Riwayat Aktivitas", `<p class="text-sm text-[var(--mu)]">Memuat...</p>`);
  try {
    const logs = (await api(`/${kind}s/${id}/logs`)).data || [];
    $("modalBody").innerHTML = logs.length ? `<ol class="border-l border-[var(--ln)] ml-2 space-y-4">${logs.map((l) => `<li class="pl-4 relative">
      <span class="absolute -left-[5px] top-1.5 w-2 h-2 rounded-full bg-[var(--ac)]"></span>
      <p class="text-sm font-medium">${esc(ACT[l.action] || l.action)}</p>
      <p class="text-xs text-[var(--mu)]">${esc(l.user?.name || "Sistem")} · ${fmt(l.created_at)}</p>
      ${l.note ? `<p class="text-xs mt-0.5">${esc(l.note)}</p>` : ""}</li>`).join("")}</ol>` : `<p class="text-sm text-[var(--mu)]">Belum ada riwayat.</p>`;
  } catch (err) { $("modalBody").innerHTML = `<p class="text-sm text-rose-600">${esc(err.message)}</p>`; }
}

document.addEventListener("submit", async (e) => {
  const f = e.target; if (!["extForm", "fuForm"].includes(f.id)) return;
  e.preventDefault();
  const msg = f.querySelector(".msg"), id = f.dataset.id;
  try {
    if (f.id === "extForm") {
      if (new Date(f.valid_until.value) <= new Date()) throw new Error("Waktu perpanjangan harus di masa depan.");
      await api(`/permits/${id}/extend`, { method: "POST", json: { valid_until: f.valid_until.value, reason: f.reason.value.trim() } });
      closeModal(); await fetchPermits();
    } else {
      const h = hazards.find((x) => x.id == id), fd = new FormData(f), newPhoto = f.after_photo.files[0];
      if (fd.get("status") === "resolved" && (!fd.get("corrective_action").trim() || !(newPhoto || h?.after_photo_url)))
        throw new Error("Resolved wajib berisi tindakan korektif dan foto sesudah perbaikan.");
      if (!newPhoto) fd.delete("after_photo");
      await api(`/hazards/${id}/followup`, { method: "POST", form: fd });
      closeModal(); await fetchHazards();
    }
  } catch (err) { msg.className = "msg text-xs p-2 rounded bg-rose-50 text-rose-700"; msg.textContent = err.message; }
});

/* ===== Manajemen akun ===== */
$("createUserForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!can("manageUsers")) return;
  show($("userFormMsg"), true);
  try {
    const j = await api("/users", { method: "POST", json: { name: $("newUserName").value.trim(), email: $("newUserEmail").value.trim(), role: $("newUserRole").value, password: $("newUserPassword").value } });
    flash($("userFormMsg"), `Akun ${j.data.email} (${j.data.role}) berhasil dibuat.`);
    e.target.reset(); $("newUserPassword").value = "password123";
  } catch (err) { flash($("userFormMsg"), err.message, true); }
});

/* ===== Dokumen cetak berkop ===== */
const applicant = (p) => p.user?.name || p.worker?.name || p.requester?.name || p.creator?.name || "-";
const docNo = (pfx, o) => `${pfx}/${new Date(o.created_at || Date.now()).getFullYear()}/${String(o.id).padStart(4, "0")}`;
const roman = (n) => ["I","II","III","IV","V","VI","VII","VIII","IX","X","XI","XII"][n];

function kop(title, no) {
  const d = new Date();
  return `<div class="kop"><div class="lg">HSE</div>
    <div style="flex:1;text-align:center"><div style="font:700 16pt Arial">${esc(COMPANY.name)}</div>
    <div style="font:600 11pt Arial">${esc(COMPANY.unit)}</div><div style="font-size:9pt">${esc(COMPANY.address)}</div></div></div>
    <div style="text-align:center;margin-bottom:10px"><div style="font:700 14pt Arial;text-decoration:underline">${title}</div>
    <div>Nomor: ${no}</div></div>`;
}
const row = (k, v) => `<tr><th>${k}</th><td>${v}</td></tr>`;
const sign = (a, b, c) => `<div class="sig"><span>${a[0]}<div></div>(${esc(a[1])})</span><span>${b[0]}<div></div>(${esc(b[1])})</span><span>${c[0]}<div></div>(${esc(c[1])})</span></div>`;
const printedNote = () => `<p style="font-size:8.5pt;margin-top:18px;border-top:1px solid #000;padding-top:4px">Dicetak oleh ${esc(currentUser.name)} (${esc(ROLE_LABEL[currentUser.role])}) pada ${fmt(new Date())} melalui sistem e-PTW. Dokumen sah bila berstatus APPROVED dan ditandatangani.</p>`;

function parseChecklist(p) {
  let c = p.safety_checklist;
  if (typeof c === "string") { try { c = JSON.parse(c); } catch { c = []; } }
  return Array.isArray(c) ? c : [];
}
function doPrint(html) { $("printArea").innerHTML = html; window.print(); }

function printPermit(id) {
  const p = permits.find((x) => x.id == id); if (!p) return;
  api(`/permits/${id}/logs`, { method: "POST", json: { action: "printed" } }).catch(() => {});
  const chk = parseChecklist(p).map((c) => `<tr><td>${esc(c.item)}</td><td style="width:90px;text-align:center">${c.checked ? "☑ Ya" : "☐ Tidak"}</td></tr>`).join("") || `<tr><td colspan="2">-</td></tr>`;
  const stamp = { approved: "DISETUJUI", active: "AKTIF / SEDANG DIKERJAKAN", closed: "DITUTUP", revoked: "DICABUT", expired: "KEDALUWARSA", rejected: "DITOLAK", pending: "MENUNGGU PERSETUJUAN" }[effStatus(p)] || p.status;
  doPrint(`${kop("SURAT IZIN KERJA (PERMIT TO WORK)", docNo("PTW", p))}
    <table class="d">${row("Jenis Izin", esc(typeLabel(p.permit_type)))}${row("Jenis Pekerjaan", esc(p.title))}${row("Lokasi Area", esc(p.location))}${row("Pemohon", esc(applicant(p)))}
    ${row("Tingkat Risiko", `<b>${esc(p.risk_level)}</b>`)}${row("Berlaku Sampai", fmt(p.valid_until))}${row("Tanggal Pengajuan", fmt(p.created_at))}
    ${row("Status", `<b>${stamp}</b>`)}${p.status === "rejected" ? row("Alasan Penolakan", esc(p.rejection_reason)) : ""}${p.status === "revoked" ? row("Alasan Pencabutan", esc(p.revoke_reason)) : ""}${p.closing_note ? row("Catatan Penutupan", esc(p.closing_note)) : ""}</table>
    <b>Checklist Keselamatan</b><table class="d">${chk}</table>
    ${p.evidence_photo_url ? `<b>Foto Bukti APD / LOTO</b><br><img src="${esc(p.evidence_photo_url)}" style="max-width:260px;max-height:190px;border:1px solid #000;margin:6px 0"/>` : ""}
    <p style="font-size:10pt">Pemegang izin wajib mematuhi seluruh prosedur K3, menggunakan APD, dan menghentikan pekerjaan bila terjadi kondisi tidak aman.</p>
    ${sign(["Pemohon", applicant(p)], ["Safety Officer", p.approver?.name || p.reviewer?.name || "........................"], ["Mengetahui, Manajer HSE", "........................"])}${printedNote()}`);
}

function printHazard(id) {
  const h = hazards.find((x) => x.id == id); if (!h) return;
  api(`/hazards/${id}/logs`, { method: "POST", json: { action: "printed" } }).catch(() => {});
  doPrint(`${kop("LAPORAN POTENSI BAHAYA / NEAR-MISS", docNo("HZD", h))}
    <table class="d">${row("Judul Temuan", esc(h.title))}${row("Lokasi", esc(h.location))}${row("Kategori", esc(h.category))}
    ${row("Tingkat Keparahan", `<b>${esc(h.severity)}</b>`)}${row("Pelapor", esc(h.reporter?.name || "-"))}${row("Tanggal Laporan", fmt(h.created_at))}
    ${row("Status Penanganan", `<b>${esc((h.status || "").replace("_", " ").toUpperCase())}</b>`)}${row("Deskripsi / Kronologi", esc(h.description))}${row("PIC / Tenggat", `${esc(h.pic || "-")} / ${h.due_date ? new Date(h.due_date).toLocaleDateString("id-ID") : "-"}`)}${row("Tindakan Korektif", esc(h.corrective_action || "-"))}</table>
    ${h.photo_url ? `<b>Foto Temuan</b><br><img src="${esc(h.photo_url)}" style="max-width:260px;max-height:190px;border:1px solid #000;margin:6px 0"/>` : ""}
    ${sign(["Pelapor", h.reporter?.name || "........"], ["Safety Officer", "........................"], ["Mengetahui, Manajer HSE", "........................"])}${printedNote()}`);
}

function printSummary() {
  const prow = permits.map((p) => `<tr><td>${docNo("PTW", p)}</td><td>${esc(p.title)}</td><td>${esc(p.location)}</td><td>${esc(p.risk_level)}</td><td>${fmt(p.valid_until)}</td><td>${esc(effStatus(p))}</td></tr>`).join("") || `<tr><td colspan="6">Tidak ada data.</td></tr>`;
  const hrow = hazards.map((h) => `<tr><td>${docNo("HZD", h)}</td><td>${esc(h.title)}</td><td>${esc(h.location)}</td><td>${esc(h.category)}</td><td>${esc(h.severity)}</td><td>${esc(h.status)}</td></tr>`).join("") || `<tr><td colspan="6">Tidak ada data.</td></tr>`;
  const head = (a) => `<tr>${a.map((x) => `<th style="width:auto">${x}</th>`).join("")}</tr>`;
  const n = new Date();
  doPrint(`${kop("REKAPITULASI IZIN KERJA & POTENSI BAHAYA K3", `REK/${n.getFullYear()}/${roman(n.getMonth())}/${n.getDate()}`)}
    <b>1. Daftar Izin Kerja</b><table class="d" style="font-size:9pt">${head(["No. Dokumen", "Pekerjaan", "Lokasi", "Risiko", "Berlaku s/d", "Status"])}${prow}</table>
    <b>2. Laporan Potensi Bahaya</b><table class="d" style="font-size:9pt">${head(["No. Dokumen", "Temuan", "Lokasi", "Kategori", "Keparahan", "Status"])}${hrow}</table>
    ${sign(["Dibuat oleh", currentUser.name], ["Diperiksa", "........................"], ["Disetujui, Manajer HSE", "........................"])}${printedNote()}`);
}
$("printReportBtn").addEventListener("click", printSummary);

/* ===== Event delegation ===== */
document.addEventListener("click", (e) => {
  const b = e.target.closest("[data-act]"); if (!b || b.tagName === "SELECT") return;
  const { act, id } = b.dataset;
  if (act === "approve" || act === "reject") reviewPermit(id, act);
  else if (act === "extend") openExtend(id);
  else if (["start", "close", "revoke", "ext-approve", "ext-reject"].includes(act)) permitAction(id, act);
  else if (act === "print-permit") printPermit(id);
  else if (act === "print-hazard") printHazard(id);
  else if (act === "log-permit") openLogs("permit", id);
  else if (act === "log-hazard") openLogs("hazard", id);
  else if (act === "hz-followup") openFollowup(id);
});
document.addEventListener("change", (e) => { if (e.target.dataset?.act === "hz-status") setHazardStatus(e.target.dataset.id, e.target.value); });

setInterval(() => ($("clock").textContent = new Date().toLocaleString("id-ID")), 1000);
checkSession();