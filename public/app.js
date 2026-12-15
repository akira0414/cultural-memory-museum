"use strict";
const messages = JSON.parse(document.getElementById("messages")?.textContent || "{}");
function translate(key, values = {}) {
  return (messages[key] ?? key).replace(/:(\w+)/g, (token, name) => values[name] ?? token);
}

let hasUnsavedInput = false;
document.addEventListener("input", (event) => {
  if (event.target.closest("#upload-form, .auth-form, .review-form")) hasUnsavedInput = true;
});

document.getElementById("language")?.addEventListener("change", (event) => {
  const url = new URL(location.href);
  const language = event.target.value;
  if (hasUnsavedInput && !confirm(translate("切換語言會清除尚未儲存的內容，確定要切換嗎？"))) {
    event.target.value = event.target.querySelector("[selected]").value;
    return;
  }
  if (document.body.hasAttribute("data-static")) {
    const file = url.pathname.split("/").pop() || "index.html";
    const prefix = language === "zh_TW" ? "" : language + "-";
    url.pathname = url.pathname.slice(0, url.pathname.lastIndexOf("/") + 1) +
      prefix + file.replace(/^(en|ja)-/, "");
  } else {
    url.searchParams.set("lang", language);
  }
  location.assign(url);
});
document.documentElement.classList.add("js");
const $ = (query, root = document) => root.querySelector(query);
const esc = (value) =>
  String(value ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
const minTextScale = 0.9,
  maxTextScale = 2;
let textScale = 1,
  previewURL = null,
  uploadedFile = null,
  toastTimer,
  uploadDirty = false,
  autoTitle = null;
try {
  const saved = Number(sessionStorage.getItem("museum-font-scale"));
  if (saved >= minTextScale && saved <= maxTextScale) textScale = saved;
} catch {}
function applyFontScale() {
  if ($("#font-scale-range")) {
    $("#font-scale-range").value = String(Math.round(textScale * 100));
    $("#font-scale-range").setAttribute(
      "aria-valuetext",
      `${Math.round(textScale * 100)}%`,
    );
  }
  document.documentElement.style.setProperty("--zoom", textScale.toFixed(2));
  document.documentElement.classList.toggle("large-text", textScale > 1.25);
  if ($("#font-current"))
    $("#font-current").textContent = `${Math.round(textScale * 100)}%`;
  if ($("#font-up")) $("#font-up").disabled = textScale >= maxTextScale;
  if ($("#font-down")) $("#font-down").disabled = textScale <= minTextScale;
}
applyFontScale();
const uiIcon = (name) =>
  document.getElementById(`icon-${name}`)?.innerHTML || "";
function closeMenu() {
  const nav = $(".header nav");
  nav.classList.remove("open");
  $("#menu-toggle").setAttribute("aria-expanded", "false");
  $("#menu-toggle").setAttribute("aria-label", translate("展開導覽"));
  $("#menu-toggle").innerHTML =
    uiIcon("menu") + '<span class="sr-only">' + translate(translate("選單")) + '</span>';
}
function toast(message) {
  $("#toast").textContent = message;
  $("#toast").classList.add("visible");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => $("#toast").classList.remove("visible"), 3500);
}
function clearPreview() {
  if (previewURL) URL.revokeObjectURL(previewURL);
  previewURL = null;
  uploadedFile = null;
}
function refreshResolvedErrors() {
  const form = $("#upload-form"),
    errors = $("#form-errors");
  if (!form) return;
  form.querySelectorAll("[aria-invalid]").forEach((input) => {
    if (input.checkValidity()) input.removeAttribute("aria-invalid");
  });
  if (!errors || errors.hidden) return;
  errors.querySelectorAll("[data-error-target]").forEach((button) => {
    const input = document.getElementById(button.dataset.errorTarget);
    if (input?.checkValidity()) button.closest("li").remove();
  });
  if (!errors.querySelector("li")) errors.hidden = true;
}
function removeFile() {
  clearPreview();
  const input = $("#file-input");
  input.value = "";
  input.setCustomValidity("");
  input.removeAttribute("aria-invalid");
  $("#file-preview").replaceChildren();
  $("#file-preview").classList.remove("error");
  const form = $("#upload-form");
  if (form.elements.title.value === autoTitle) form.elements.title.value = "";
  autoTitle = null;
  form.elements.type.value = "";
  uploadDirty = true;
  input.focus();
}
function validationErrors(form, draft = false) {
  const errors = $("#form-errors");
  const invalids = Array.from(
    form.querySelectorAll("input:invalid,select:invalid,textarea:invalid"),
  ).filter((input) => !draft || ["title", "quantity"].includes(input.name));
  form
    .querySelectorAll("[aria-invalid]")
    .forEach((input) => input.removeAttribute("aria-invalid"));
  if (!invalids.length) {
    errors.hidden = true;
    return false;
  }
  const messages = {
    title: translate("請填寫資料名稱。"),
    type: translate("請選擇資料類型。"),
    quantity: translate("數量請填 1 至 9999 的整數。"),
    license: translate("請選擇公開授權情況。"),
    agreement: translate("請勾選示範流程與權利確認。"),
  };
  errors.innerHTML =
    "<p>" + translate(translate("還有幾個欄位需要確認")) + "</p><ul>" +
    invalids
      .map((input) => {
        input.setAttribute("aria-invalid", "true");
        if (!input.id) input.id = "field-" + input.name;
        const message =
          input.id === "file-input"
            ? input.validationMessage && uploadedFile
              ? input.validationMessage
              : translate("請選擇一個有效檔案（上限 100 MB）。")
            : messages[input.name] || translate("請確認欄位內容。");
        return `<li><button type="button" data-error-target="${esc(input.id)}">${esc(message)}</button></li>`;
      })
      .join("") +
    "</ul>";
  errors.hidden = false;
  errors.focus({ preventScroll: true });
  errors.scrollIntoView({
    block: "center",
    behavior: matchMedia("(prefers-reduced-motion: reduce)").matches
      ? "auto"
      : "smooth",
  });
  return true;
}
function acceptFile(file) {
  if (!file) {
    if (uploadedFile) removeFile();
    return;
  }
  const preview = $("#file-preview"),
    input = $("#file-input");
  const ext = file.name.toLowerCase().split(".").pop();
  const type =
    {
      jpg: "照片",
      jpeg: "照片",
      png: "照片",
      webp: "照片",
      mp4: "影片",
      webm: "影片",
      mp3: "音檔",
      wav: "音檔",
      m4a: "音檔",
      ogg: "音檔",
      pdf: "文檔",
      txt: "文檔",
      docx: "文檔",
    }[ext] || null;
  clearPreview();
  input.setCustomValidity("");
  input.removeAttribute("aria-invalid");
  preview.classList.remove("error");
  if (!type || file.size > 100 * 1024 * 1024) {
    input.value = "";
    preview.textContent = !type
      ? translate("不支援此檔案類型，請選擇照片、影片、音檔或指定文檔。")
      : translate("檔案超過 100 MB，請選擇較小的檔案。");
    preview.classList.add("error");
    input.setCustomValidity(preview.textContent);
    input.setAttribute("aria-invalid", "true");
    return;
  }
  uploadedFile = file;
  uploadDirty = true;
  previewURL = URL.createObjectURL(file);
  preview.replaceChildren();
  const head = document.createElement("div");
  head.className = "file-preview-head";
  const name = document.createElement("div");
  name.className = "file-preview-info";
  name.textContent = translate("已選取：:name（:size MB）· 送出表單後才會上傳", { name: file.name, size: (file.size / 1024 / 1024).toFixed(2) });
  const remove = document.createElement("button");
  remove.type = "button";
  remove.className = "remove-file";
  remove.id = "remove-file";
  remove.setAttribute("aria-label", translate("移除已選檔案"));
  remove.innerHTML = uiIcon("close");
  head.append(name, remove);
  preview.append(head);
  if (["照片", "影片", "音檔"].includes(type)) {
    const el = document.createElement(
      type === "照片" ? "img" : type === "影片" ? "video" : "audio",
    );
    el.src = previewURL;
    if (type === "照片") el.alt = translate("你選取的本機圖片預覽");
    else {
      el.controls = true;
      el.preload = "metadata";
    }
    preview.append(el);
  } else {
    const p = document.createElement("p");
    p.textContent = translate("文檔已選取；上傳後將提供 PDF 或文字閱讀預覽。");
    preview.append(p);
  }
  const form = $("#upload-form");
  form.elements.type.value = type;
  if (!form.elements.title.value || form.elements.title.value === autoTitle) {
    autoTitle = file.name.replace(/\.[^.]+$/, "");
    form.elements.title.value = autoTitle;
  }
  refreshResolvedErrors();
}
if ($("#upload-fields")) $("#upload-fields").disabled = false;
document.querySelectorAll("textarea[maxlength]").forEach((input) => {
  const output = document.querySelector(`[data-count-for="${input.name}"]`);
  if (output) output.textContent = `${input.value.length} / ${input.maxLength}`;
});
document.querySelectorAll("[data-nav]").forEach((a) => {
  const name = a.dataset.nav,
    active =
      name === "home"
        ? location.pathname === "/"
        : name === "search"
          ? location.pathname.startsWith("/collections")
          : name === "about" && location.pathname === "/about";
  a.classList.toggle("active", active);
  if (active) a.setAttribute("aria-current", "page");
});
document.addEventListener("click", (event) => {
  const reading = $(".reading-settings");
  if (reading?.open && !reading.contains(event.target)) reading.open = false;
  const t = event.target.closest("button,a");
  if (!t) return;
  if (t.hasAttribute("data-close")) t.closest("dialog").close();
  if (t.hasAttribute("data-help")) $("#help-dialog").showModal();
  if (t.id === "menu-toggle") {
    const open = $(".header nav").classList.toggle("open");
    t.setAttribute("aria-expanded", String(open));
    t.setAttribute("aria-label", open ? translate("收合導覽") : translate("展開導覽"));
    t.innerHTML =
      uiIcon(open ? "close" : "menu") + '<span class="sr-only">' + translate(translate("選單")) + '</span>';
  }
  if (t.hasAttribute("data-zoom")) {
    $("#lightbox img").src = t.dataset.src;
    $("#lightbox img").alt = t.dataset.title + translate("，介面示範圖片");
    $("#lightbox p").textContent = t.dataset.title + translate(" · 示範影像");
    $("#lightbox").showModal();
  }
  if (t.id === "filter-toggle") {
    const open = $("#collection-filters").classList.toggle("open");
    t.setAttribute("aria-expanded", String(open));
    $("span", t).textContent = open ? translate("收合篩選條件") : translate("展開篩選條件");
  }
  if (t.id === "remove-file") removeFile();
  if (t.dataset.errorTarget)
    document.getElementById(t.dataset.errorTarget)?.focus();
  if (t.id.startsWith("font-")) {
    textScale = Number(
      (t.id === "font-reset"
        ? 1
        : Math.max(
            minTextScale,
            Math.min(
              maxTextScale,
              textScale + (t.id === "font-up" ? 0.1 : -0.1),
            ),
          )
      ).toFixed(1),
    );
    applyFontScale();
    try {
      sessionStorage.setItem("museum-font-scale", textScale.toFixed(1));
    } catch {}
    toast(translate("字體大小：:size%", { size: Math.round(textScale * 100) }));
  }
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && !document.querySelector("dialog[open]")) {
    const reading = $(".reading-settings");
    if (reading?.open) {
      reading.open = false;
      $("#reading-toggle").focus();
    } else if ($(".header nav").classList.contains("open")) {
      closeMenu();
      $("#menu-toggle").focus();
    }
  }
});
matchMedia("(min-width:1181px)").addEventListener("change", (event) => {
  if (event.matches) closeMenu();
});
document.addEventListener("submit", (event) => {
  if (event.target.id === "upload-form") {
    const form = event.target;
    if (form.dataset.submitting === "true") {
      event.preventDefault();
      return;
    }
    const draft = event.submitter?.value === "draft";
    if (validationErrors(form, draft)) {
      event.preventDefault();
      return;
    }
    uploadDirty = false;
    form.dataset.submitting = "true";
    form.setAttribute("aria-busy", "true");
    form
      .querySelectorAll("button[type=submit]")
      .forEach((button) => button.setAttribute("aria-disabled", "true"));
    if ($("#upload-status")) $("#upload-status").hidden = false;
  }
});
document.addEventListener("change", (event) => {
  if (event.target.matches("[data-auto-submit]"))
    event.target.form.requestSubmit();
  if (event.target.id === "file-input") acceptFile(event.target.files[0]);
  if (event.target.name === "license" && $("#license-preview-note"))
    $("#license-preview-note").hidden = !event.target.value.includes("待確認");
  if (event.target.closest("#upload-form")) {
    uploadDirty = true;
    refreshResolvedErrors();
  }
});
document.addEventListener("input", (event) => {
  if (event.target.id === "font-scale-range") {
    textScale = Number(event.target.value) / 100;
    applyFontScale();
    try {
      sessionStorage.setItem("museum-font-scale", textScale.toFixed(2));
    } catch {}
    return;
  }
  if (event.target.closest("#upload-form")) {
    uploadDirty = true;
    refreshResolvedErrors();
  }
  if (event.target.matches("textarea[maxlength]")) {
    const output = document.querySelector(
      `[data-count-for="${event.target.name}"]`,
    );
    if (output)
      output.textContent = `${event.target.value.length} / ${event.target.maxLength}`;
  }
  if (["year-from", "year-to"].includes(event.target.id)) {
    const from = $("#year-from"),
      to = $("#year-to");
    to.setCustomValidity(
      from.value && to.value && Number(from.value) > Number(to.value)
        ? translate("結束年份不得早於起始年份。")
        : "",
    );
  }
});
document.addEventListener("dragover", (event) => {
  const zone = event.target.closest("#drop-zone");
  if (zone) {
    event.preventDefault();
    zone.classList.add("dragging");
  }
});
document.addEventListener("dragleave", (event) => {
  const zone = event.target.closest("#drop-zone");
  if (zone && !zone.contains(event.relatedTarget))
    zone.classList.remove("dragging");
});
document.addEventListener("drop", (event) => {
  const zone = event.target.closest("#drop-zone");
  if (zone) {
    event.preventDefault();
    zone.classList.remove("dragging");
    if (event.dataTransfer.files.length !== 1) {
      toast(translate("每次請選擇一個檔案"));
      return;
    }
    $("#file-input").files = event.dataTransfer.files;
    acceptFile(event.dataTransfer.files[0]);
  }
});
document.querySelectorAll("dialog").forEach((d) =>
  d.addEventListener("click", (event) => {
    if (event.target === d) {
      const r = d.getBoundingClientRect();
      if (
        event.clientX < r.left ||
        event.clientX > r.right ||
        event.clientY < r.top ||
        event.clientY > r.bottom
      )
        d.close();
    }
  }),
);
window.addEventListener("pagehide", clearPreview);
window.addEventListener("pageshow", (event) => {
  if (event.persisted && $("#upload-form")) {
    $("#upload-form").reset();
    $("#file-preview").replaceChildren();
    $("#form-errors").hidden = true;
    document.querySelectorAll("[data-count-for]").forEach((output) => {
      const input = document.querySelector(
        '[name="' + output.dataset.countFor + '"]',
      );
      output.textContent = (input?.value.length || 0) + " / 4000";
    });
    $("#upload-form").dataset.submitting = "false";
    $("#upload-form").removeAttribute("aria-busy");
    $("#upload-form")
      .querySelectorAll("[aria-disabled]")
      .forEach((button) => button.removeAttribute("aria-disabled"));
    if ($("#upload-status")) $("#upload-status").hidden = true;
    uploadDirty = false;
    autoTitle = null;
  }
});
window.addEventListener("beforeunload", (event) => {
  if (uploadDirty) {
    event.preventDefault();
    event.returnValue = "";
  }
});

// Recovery cooldown is presentation only; the server independently validates challenges and limits mail.
const recoveryButton = document.querySelector("[data-recovery-submit]");
if (recoveryButton) {
  const label = recoveryButton.querySelector("[data-recovery-label]");
  const until = Number(recoveryButton.dataset.cooldownUntil) * 1000;
  const update = () => {
    const seconds = Math.max(0, Math.ceil((until - Date.now()) / 1000));
    recoveryButton.disabled = seconds > 0;
    if (label)
      label.textContent =
        seconds > 0 ? translate("請稍候 :seconds 秒後再申請", { seconds: seconds }) : translate("寄送密碼重設連結");
    return seconds;
  };
  if (update() > 0) {
    const interval = setInterval(() => {
      if (update() === 0) clearInterval(interval);
    }, 1000);
  }
}

const documentReader = $("[data-document-reader]");
if (documentReader) {
  const track = $(".document-track", documentReader);
  const slides = Array.from(track.querySelectorAll(".document-slide"));
  const statuses = documentReader.querySelectorAll("[data-document-status]");
  const controls = Array.from(
    documentReader.querySelectorAll("[data-document-step]"),
  );
  let current = Number(documentReader.dataset.currentPage) - 1;
  let scrollTimer;

  function updatePage(index) {
    current = index;
    const label = translate("第 :page / :total 頁", { page: current + 1, total: slides.length });
    for (const status of statuses) {
      if (status.textContent !== label) status.textContent = label;
    }
    for (const control of controls) {
      const target = slides[current + Number(control.dataset.documentStep)];
      if (target) {
        control.href = target.dataset.pageUrl;
        control.removeAttribute("aria-disabled");
      } else {
        control.removeAttribute("href");
        control.setAttribute("aria-disabled", "true");
      }
    }
  }

  function scrollToPage(index, behavior) {
    track.scrollTo({ left: track.clientWidth * index, behavior });
  }

  function turnPage(direction) {
    const index = Math.max(0, Math.min(slides.length - 1, current + direction));
    if (index === current) return;
    updatePage(index);
    scrollToPage(
      index,
      matchMedia("(prefers-reduced-motion: reduce)").matches
        ? "instant"
        : "smooth",
    );
  }

  slides.forEach((slide) => {
    slide.hidden = false;
  });
  scrollToPage(current, "instant");
  track.addEventListener(
    "scroll",
    () => {
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(() => {
        const index = Math.min(
          slides.length - 1,
          Math.round(track.scrollLeft / track.clientWidth),
        );
        updatePage(index);
        const url = new URL(slides[index].dataset.pageUrl, location.href);
        if (url.href !== location.href) {
          try {
            history.replaceState(history.state, "", url);
          } catch {}
        }
      }, 160);
    },
    { passive: true },
  );
  for (const control of controls) {
    control.addEventListener("click", (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)
        return;
      event.preventDefault();
      turnPage(Number(control.dataset.documentStep));
    });
  }
  track.addEventListener("keydown", (event) => {
    if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
    event.preventDefault();
    turnPage(event.key === "ArrowLeft" ? -1 : 1);
  });
  let trackWidth = track.clientWidth;
  new ResizeObserver(() => {
    if (track.clientWidth === trackWidth) return;
    trackWidth = track.clientWidth;
    scrollToPage(current, "instant");
  }).observe(track);
}

for (const form of document.querySelectorAll("[data-inline-validation]")) {
  const fields = new Map(
    Array.from(form.querySelectorAll("[data-field-error]"), (message) => [
      form.elements.namedItem(message.dataset.fieldError),
      message,
    ]),
  );
  const password = form.elements.namedItem("password");
  const confirmation = form.elements.namedItem("password_confirmation");
  const touched = new Set();

  function fieldError(input) {
    const value = input.value;
    if (input.validity.valueMissing || (input.required && !value.trim()))
      return translate("請填寫此欄位。");
    if (input.validity.typeMismatch) return translate("請輸入有效的電子郵件地址。");
    if (input.validity.patternMismatch) return translate("請輸入 1 或 2 位數字。");
    if (input.validity.tooLong) return translate("請輸入最多 :max 個字元。", { max: input.maxLength });
    if (input === confirmation && value !== password.value)
      return translate("兩次輸入的密碼不一致。");
    if (input === password && confirmation) {
      if (Array.from(value).length < input.minLength)
        return translate("密碼至少需要 :min 個字元。", { min: input.minLength });
      if (!/\p{L}/u.test(value) || !/\p{N}/u.test(value))
        return translate("密碼須包含字母與數字。");
      if (new TextEncoder().encode(value).length > 72)
        return translate("密碼不得超過 72 個位元組。");
    }
    return "";
  }

  function showError(input, error) {
    const message = fields.get(input);
    if (message.textContent !== error) message.textContent = error;
    if (error) input.setAttribute("aria-invalid", "true");
    else input.removeAttribute("aria-invalid");
  }

  form.noValidate = true;
  function validateEditedField(event) {
    const input = event.target;
    if (!fields.has(input) || event.isComposing) return;
    touched.add(input);
    showError(input, fieldError(input));
    if (
      input === password &&
      confirmation &&
      (touched.has(confirmation) || confirmation.value)
    ) {
      showError(confirmation, fieldError(confirmation));
    }
  }
  form.addEventListener("input", validateEditedField);
  form.addEventListener("focusout", validateEditedField);
  form.addEventListener("submit", (event) => {
    let firstInvalid;
    for (const input of fields.keys()) {
      const error = fieldError(input);
      showError(input, error);
      if (error && !firstInvalid) firstInvalid = input;
    }
    if (firstInvalid) {
      event.preventDefault();
      firstInvalid.focus();
    }
  });
}
