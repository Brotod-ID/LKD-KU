/* ==========================================================================
   Interaksi antarmuka dashboard yang dimuat oleh dashboard.php.
   Membaca atribut data pada pages/beranda.php dan pages/pemetaan.php untuk
   menggambar grafik/peta serta mengelola kontrol kalender, notifikasi, dan sidebar.
   Grafik SVG dirender langsung tanpa dependensi pustaka grafik tambahan.
   ========================================================================== */

const COLORS = {
  rt: "#2563eb",
  rw: "#22c55e",
  pkk: "#14b8a6",
  posyandu: "#ec4899",
  lpm: "#f59e0b",
  karangtaruna: "#8b5cf6",
};

/* ---------- Tanggal dan kontrol kalender pada header dashboard ---------- */
function renderCurrentDate() {
  const dateText = document.querySelector(".d-text");
  if (!dateText) return;

  dateText.textContent = new Intl.DateTimeFormat("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(new Date());
}

function initDatePicker() {
  const picker = document.querySelector(".date-picker");
  const button = document.getElementById("datePickerButton");
  const popover = document.getElementById("calendarPopover");
  const monthLabel = document.getElementById("calendarMonth");
  const daysContainer = document.getElementById("calendarDays");
  const previousButton = document.getElementById("previousMonth");
  const nextButton = document.getElementById("nextMonth");
  if (!picker || !button || !popover || !monthLabel || !daysContainer) return;

  const today = new Date();
  let displayedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
  const monthFormatter = new Intl.DateTimeFormat("id-ID", { month: "long", year: "numeric" });
  const weekdayFormatter = new Intl.DateTimeFormat("id-ID", { weekday: "short" });
  const weekdayDates = [1, 2, 3, 4, 5, 6, 7].map((day) => new Date(2024, 0, day));

  document.querySelector(".calendar-weekdays").innerHTML = weekdayDates
    .map((date) => `<span>${weekdayFormatter.format(date).replace(".", "")}</span>`)
    .join("");

  function renderCalendar() {
    const year = displayedMonth.getFullYear();
    const month = displayedMonth.getMonth();
    const firstDay = new Date(year, month, 1);
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const leadingDays = (firstDay.getDay() + 6) % 7;

    monthLabel.textContent = monthFormatter.format(displayedMonth);
    daysContainer.innerHTML = "";

    for (let index = 0; index < leadingDays; index += 1) {
      daysContainer.insertAdjacentHTML("beforeend", '<span class="calendar-day is-empty" aria-hidden="true"></span>');
    }

    for (let day = 1; day <= daysInMonth; day += 1) {
      const isToday = day === today.getDate() && month === today.getMonth() && year === today.getFullYear();
      daysContainer.insertAdjacentHTML(
        "beforeend",
        `<span class="calendar-day${isToday ? " is-today" : ""}"${isToday ? ' aria-current="date"' : ""}>${day}</span>`,
      );
    }
  }

  function setCalendarVisibility(isVisible) {
    popover.hidden = !isVisible;
    button.setAttribute("aria-expanded", String(isVisible));
  }

  button.addEventListener("click", () => setCalendarVisibility(popover.hidden));
  previousButton?.addEventListener("click", () => {
    displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() - 1, 1);
    renderCalendar();
  });
  nextButton?.addEventListener("click", () => {
    displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 1);
    renderCalendar();
  });
  document.addEventListener("click", (event) => {
    if (!picker.contains(event.target)) setCalendarVisibility(false);
  });

  renderCalendar();
}

/* Notifikasi header memakai markup yang disiapkan dashboard.php. */
function initNotificationPopover() {
  const picker = document.querySelector(".notification-picker");
  const button = document.getElementById("notificationButton");
  const popover = document.getElementById("notificationPopover");
  if (!picker || !button || !popover) return;

  function setVisibility(isVisible) {
    popover.hidden = !isVisible;
    button.setAttribute("aria-expanded", String(isVisible));
  }

  button.addEventListener("click", () => setVisibility(popover.hidden));
  document.addEventListener("click", (event) => {
    if (!picker.contains(event.target)) setVisibility(false);
  });
}

/* ---------- Sidebar toggle (mobile) ---------- */
document.addEventListener("DOMContentLoaded", () => {
  renderCurrentDate();
  initDatePicker();
  initNotificationPopover();

  const sidebar = document.getElementById("sidebar");
  const backdrop = document.getElementById("backdrop");
  const menuBtn = document.getElementById("menuBtn");

  function openSidebar() {
    sidebar?.classList.add("open");
    backdrop?.classList.add("show");
  }

  function closeSidebar() {
    sidebar?.classList.remove("open");
    backdrop?.classList.remove("show");
  }

  menuBtn?.addEventListener("click", openSidebar);
  backdrop?.addEventListener("click", closeSidebar);
});

/* ---------- Donut chart (Jenis LKD) dari data atribut pages/beranda.php ---------- */
function renderDonut() {
  const el = document.getElementById("donut");
  if (!el) return;

  const colorKey = (label) => label.toLowerCase().replace(/\s+/g, "");
  const values = JSON.parse(el.dataset.values || "{}");
  const data = Object.entries(values).map(([label, value]) => ({
    key: colorKey(label),
    value: Number(value),
  }));

  const size = 200;
  const cx = size / 2;
  const cy = size / 2;
  const r = 78;
  const stroke = 34;
  const circumference = 2 * Math.PI * r;
  const total = data.reduce((s, d) => s + d.value, 0) || 1;

  let offset = 0;
  const segments = data
    .map((d) => {
      const frac = d.value / total;
      const dash = frac * circumference;
      const gap = circumference - dash;
      const seg = `<circle cx="${cx}" cy="${cy}" r="${r}" fill="none"
        stroke="${COLORS[d.key]}" stroke-width="${stroke}"
        stroke-dasharray="${dash} ${gap}" stroke-dashoffset="${-offset}"
        transform="rotate(-90 ${cx} ${cy})" />`;
      offset += dash;
      return seg;
    })
    .join("");

  el.innerHTML = `
    <svg viewBox="0 0 ${size} ${size}" width="200" height="200" role="img" aria-label="Distribusi jenis LKD">
      ${segments}
      <text x="${cx}" y="${cy - 4}" text-anchor="middle" font-size="30" font-weight="800" fill="#1f2a44">${Number(el.dataset.total || 0).toLocaleString("id-ID")}</text>
      <text x="${cx}" y="${cy + 18}" text-anchor="middle" font-size="12" fill="#6b7280">Total LKD</text>
    </svg>`;
}

/* ---------- Grafik tren bulanan dari data kegiatan di halaman dashboard ---------- */
function renderLineChart() {
  const el = document.getElementById("lineChart");
  if (!el) return;

  const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
  const series = JSON.parse(el.dataset.series || "{}");
  const colorKey = (label) => label.toLowerCase().replace(/\s+/g, "");
  const numericSeries = Object.fromEntries(
    Object.entries(series).map(([key, values]) => [colorKey(key), values.map(Number)]),
  );

  const W = 380;
  const H = 240;
  const pad = { l: 40, r: 12, t: 14, b: 28 };
  const maxValue = Math.max(0, ...Object.values(numericSeries).flat());
  const maxY = Math.max(100, Math.ceil(maxValue / 250) * 250);
  const innerW = W - pad.l - pad.r;
  const innerH = H - pad.t - pad.b;

  const x = (i) => pad.l + (i / (months.length - 1)) * innerW;
  const y = (v) => pad.t + innerH - (v / maxY) * innerH;

  // gridlines + y labels
  let grid = "";
  for (let g = 0; g <= 4; g++) {
    const val = (maxY / 4) * g;
    const gy = y(val);
    grid += `<line x1="${pad.l}" y1="${gy}" x2="${W - pad.r}" y2="${gy}" stroke="#eef1f6" stroke-width="1"/>`;
    grid += `<text x="${pad.l - 8}" y="${gy + 4}" text-anchor="end" font-size="10" fill="#9aa2b1">${val}</text>`;
  }

  // x labels
  let xLabels = "";
  months.forEach((m, i) => {
    xLabels += `<text x="${x(i)}" y="${H - 8}" text-anchor="middle" font-size="10" fill="#9aa2b1">${m}</text>`;
  });

  // lines + points
  let paths = "";
  Object.entries(numericSeries).forEach(([key, vals]) => {
    const d = vals.map((v, i) => `${i === 0 ? "M" : "L"} ${x(i)} ${y(v)}`).join(" ");
    paths += `<path d="${d}" fill="none" stroke="${COLORS[key]}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>`;
    vals.forEach((v, i) => {
      paths += `<circle cx="${x(i)}" cy="${y(v)}" r="3" fill="#fff" stroke="${COLORS[key]}" stroke-width="2"/>`;
    });
  });

  el.innerHTML = `
    <svg viewBox="0 0 ${W} ${H}" width="100%" role="img" aria-label="Tren kegiatan LKD ${el.dataset.year || ""}">
      ${grid}${xLabels}${paths}
    </svg>`;
}

/* ---------- Peta kecamatan; nama, total, dan rentang warna disediakan oleh halaman PHP ---------- */
function renderMap() {
  const el = document.getElementById("mapSvg");
  if (!el) return;

  const names = JSON.parse(el.dataset.names || "[]");
  const values = JSON.parse(el.dataset.values || "[]").map(Number);
  const ranges = JSON.parse(el.dataset.ranges || "[]");
  const normalize = (name) => name.toLocaleLowerCase("id-ID").replace(/[^a-z0-9]/g, "");
  const aliases = { chibingbin: "cibingbin" };
  const canonicalKey = (name) => {
    const key = normalize(name).replace(/\d+$/, "");
    return aliases[key] || key;
  };
  const totals = new Map(names.map((name, index) => [canonicalKey(name), values[index] || 0]));
  const districtNames = new Map(names.map((name) => [canonicalKey(name), name]));
  const selector = document.getElementById("districtSelect");
  const selectionLabel = document.getElementById("mapSelection");
  let selectedPath = null;

  function getDistrictTotal(name) {
    return totals.get(canonicalKey(name)) || 0;
  }

  function selectDistrict(path, selectedName = "") {
    if (selectedPath) {
      selectedPath.style.stroke = "#ffffff";
      selectedPath.style.strokeWidth = "2";
    }
    selectedPath = path;
    if (selectedPath) {
      selectedPath.style.stroke = "#1d4ed8";
      selectedPath.style.strokeWidth = "4";
    }

    const rawName = path?.id || selectedName || "";
    const name = districtNames.get(canonicalKey(rawName)) || rawName.replace(/\d+$/, "");
    const total = getDistrictTotal(name);
    if (selector) {
      const option = [...selector.options].find((item) => canonicalKey(item.value) === canonicalKey(name));
      selector.value = option?.value || "";
    }
    if (selectionLabel) {
      selectionLabel.textContent = name ? `${name}: ${total.toLocaleString("id-ID")} LKD terdaftar` : "Pilih kecamatan pada peta atau daftar untuk melihat jumlah LKD.";
    }
  }

  function colorDistricts() {
    const mapSvg = el.querySelector("svg");
    if (!mapSvg) return;

    mapSvg.querySelectorAll("path[id]").forEach((districtPath) => {
      const matchingKey = canonicalKey(districtPath.id);
      const total = totals.get(matchingKey) || 0;
      const range = ranges.find((item) => total >= item.min && total <= item.max);
      const fallbackRange = total < (ranges[0]?.min ?? 0) ? ranges[0] : ranges[ranges.length - 1];
      districtPath.style.fill = (range || fallbackRange)?.color || "#dcefe6";
      districtPath.style.stroke = "#ffffff";
      districtPath.style.strokeWidth = "2";
      districtPath.style.cursor = "pointer";
      districtPath.setAttribute("tabindex", "0");
      districtPath.setAttribute("role", "button");
      districtPath.setAttribute("aria-label", `${districtPath.id}: ${total} LKD`);

      let title = districtPath.querySelector("title");
      if (!title) {
        title = document.createElementNS("http://www.w3.org/2000/svg", "title");
        districtPath.appendChild(title);
      }
      title.textContent = `${districtPath.id}: ${total} LKD`;

      districtPath.addEventListener("click", () => selectDistrict(districtPath));
      districtPath.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          selectDistrict(districtPath);
        }
      });
    });

    selector?.addEventListener("change", () => {
      const selectedName = selector.value;
      const selectedKey = normalize(selectedName);
      const matchingPath = [...mapSvg.querySelectorAll("path[id]")].find((path) => {
        return canonicalKey(path.id) === canonicalKey(selectedKey);
      });
      selectDistrict(matchingPath, selectedName);
    });
  }

  colorDistricts();
}

function initReportFilters() {
  const form = document.querySelector("[data-report-filter]");
  const district = form?.querySelector("[data-report-district]");
  const village = form?.querySelector('[name="desa_id"]');
  if (!form || !district || !village) return;

  district.addEventListener("change", () => {
    village.value = "";
    form.requestSubmit();
  });
}

function initComplaintForm() {
  const form = document.querySelector("#complaintForm");
  const category = document.getElementById("complaintCategory");
  const dataFields = document.getElementById("complaintDataFields");
  const village = document.getElementById("complaintVillage");
  const lkd = document.getElementById("complaintLkd");
  if (!form || !category || !dataFields || !village || !lkd) return;

  const lkdOptions = [...lkd.options].filter((option) => option.value !== "");
  const submitButton = form.querySelector("[data-complaint-submit]");
  const updateSubmitButton = () => {
    if (submitButton) {
      submitButton.disabled = category.value === "Data LKD"
        && !lkdOptions.some((option) => !option.disabled);
    }
  };
  const updateFields = () => {
    const isDataComplaint = category.value === "Data LKD";
    dataFields.hidden = !isDataComplaint;
    village.required = isDataComplaint;
    lkd.required = isDataComplaint;
    if (!isDataComplaint) {
      village.value = "";
      lkd.value = "";
    }
    updateSubmitButton();
  };
  const updateLkdOptions = () => {
    const selectedVillage = village.value;
    lkdOptions.forEach((option) => {
      option.hidden = option.dataset.villageId !== selectedVillage;
      option.disabled = option.hidden;
    });
    if (lkd.value && !lkdOptions.some((option) => option.value === lkd.value && !option.disabled)) {
      lkd.value = "";
    }
    updateSubmitButton();
  };

  category.addEventListener("change", updateFields);
  village.addEventListener("change", updateLkdOptions);
  updateFields();
  updateLkdOptions();
}

function initComplaintMasterUpdates() {
  document.querySelectorAll("[data-master-update-toggle]").forEach((toggle) => {
    const form = toggle.closest("form");
    const fields = form?.querySelector("[data-master-update-fields]");
    if (!fields) return;
    const updateDisabledState = () => {
      fields.querySelectorAll("input, select, textarea").forEach((field) => {
        field.disabled = !toggle.checked;
      });
    };
    toggle.addEventListener("change", updateDisabledState);
    updateDisabledState();
  });
}

renderDonut();
renderLineChart();
renderMap();
initReportFilters();
initComplaintForm();
initComplaintMasterUpdates();
