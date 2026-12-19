// The poll editor. The page shows the poll as people will see it;
// tapping an item opens that one (and only that one) for editing.

const colors = [
  "white", "red", "orange", "yellow", "green", "blue", "indigo", "violet",
  "pink", "brown", "black", "gray", "cyan", "teal", "magenta",
];

// Outline icons. They take the color of the text around them.
const icon = (paths) =>
  `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const icons = {
  trash: icon('<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/>'),
  pencil: icon('<path d="M4 20l1-5L16 4l4 4L9 19z"/>'),
};

let pollName = "";
let entries = [];  // the poll's items, in order
let unsaved = false;
const hasMouse = matchMedia("(hover: hover)").matches;
let openId = null; // id of the question being edited, if any

function startEditor(name, items) {
  pollName = name;
  entries = items;

  const list = document.getElementById("questions");
  list.addEventListener("click", onClick);
  list.addEventListener("input", onInput);
  list.addEventListener("keydown", onKey);
  new Sortable(list, {
    animation: 150,
    handle: ".move",
    onEnd: (evt) => {
      entries.splice(evt.newIndex, 0, entries.splice(evt.oldIndex, 1)[0]);
      changed();
    },
  });

  setUpPicker();

  document.getElementById("save").onclick = save;
  document.getElementById("settings").onchange = changed;
  window.addEventListener("beforeunload", (evt) => {
    if (unsaved) evt.preventDefault(); // the browser asks "leave without saving?"
  });

  draw();
}

// ---- saving ----

function changed() {
  unsaved = true;
  showStatus("Unsaved changes");
}

function showStatus(html) {
  document.getElementById("savestatus").innerHTML = html;
}

// Saving goes to the "Poll saved!" page. If it fails, stay here with the edits intact.
async function save() {
  openQuestion(null);
  const checked = (id) => (document.getElementById(id).checked ? "1" : "");
  const body = new FormData();
  body.set("name", pollName);
  body.set("entries", JSON.stringify(entries));
  body.set("adminview", checked("adminview"));
  body.set("closed", checked("closed"));

  unsaved = false; // so leaving for the saved page doesn't warn
  showStatus("Saving...");
  let error;
  try {
    const response = await fetch("../save/", { method: "POST", body });
    error = (await response.json()).error;
  } catch {
    error = "Couldn't reach the server.";
  }

  if (error) {
    unsaved = true;
    showStatus(error === "locked"
      ? `Not saved. <a href="" target="_blank">Unlock this poll again</a>, then come back and save.`
      : `Not saved. ${escapeHtml(error)}`);
  } else {
    location.href = `../saved/?${pollName}`;
  }
}

// ---- drawing ----

function draw() {
  document.getElementById("questions").innerHTML = entries.map((q) => {
    const open = q.id === openId;
    return `<div class="card ${open ? "open" : ""}" data-id="${q.id}">
      <span class="drag-handle move" title="drag to move">&#x2630;</span>
      <div class="cardbody">${open ? editForm(q) : `<div inert>${displayQuestion(q)}</div>`}</div>
      ${open ? "" : `<button type="button" class="iconbutton" data-do="open" aria-label="edit" title="edit">${icons.pencil}</button>`}
    </div>`;
  }).join("");

  const options = document.querySelector(".card.open .options");
  if (options) {
    const q = entries.find((q) => q.id === openId);
    new Sortable(options, {
      animation: 150,
      handle: ".drag-handle",
      onEnd: (evt) => {
        q.options.splice(evt.newIndex, 0, q.options.splice(evt.oldIndex, 1)[0]);
        changed();
      },
    });
  }
}

function editForm(q) {
  const type = questionTypes[q.type];
  const has = (field) => type?.fields.includes(field);
  let html = `<div class="cardtype">${type ? type.label : escapeHtml(q.type)}</div>`;

  if (has("caption")) {
    html += `<input data-field="caption" placeholder="${has("options") ? "Question" : "Caption"}" value="${escapeHtml(q.caption)}">`;
  }
  if (has("text")) {
    html += `<textarea data-field="text" rows="4" placeholder="Text to show">${escapeHtml(q.text)}</textarea>`;
  }
  if (has("options")) {
    html += `<div class="options">${q.options.map((o) => optionRow(q, o)).join("")}</div>`;
    html += `<button type="button" class="textbutton" data-do="addOption">+ add choice</button>`;
    if (q.type === "ranked-choice-voting") {
      html += `<small>Each voter will see these in a random order.</small>`;
    }
  }
  if (has("required")) {
    html += `<label><input type="checkbox" data-field="required" ${q.required ? "checked" : ""}> Required</label>`;
  }

  return html + `<div class="cardbuttons">
      <button type="button" class="iconbutton" data-do="delete">${icons.trash} Delete item</button>
      <button type="button" class="primary" data-do="close">Done</button>
    </div>`;
}

function optionRow(q, o) {
  return `<div class="option">
      <span class="drag-handle" title="drag to move">&#x2630;</span>
      <input data-field="option" placeholder="Choice" value="${escapeHtml(o.caption)}">
      ${questionTypes[q.type].fields.includes("colors") ? colorSelect(o.color) : ""}
      <button type="button" class="iconbutton" data-do="deleteOption" aria-label="delete choice" title="delete choice">${icons.trash}</button>
    </div>`;
}

function colorSelect(current) {
  current = colors.includes(current) ? current : "white";
  return `<select data-field="color" aria-label="color" class="${current}">` +
    colors.map((c) => `<option class="${c}" ${c === current ? "selected" : ""}>${c}</option>`).join("") +
    `</select>`;
}

// ---- changes ----

function newId() {
  let id = "";
  for (let i = 0; i < 8; i++) id += "abcdefghijklmnopqrstuvwxyz"[Math.floor(Math.random() * 26)];
  return id;
}

// Pressing Enter after the last choice leaves a blank one, so clear those out.
// (If they're all blank, leave them: the item isn't filled in yet.)
function dropBlankChoices() {
  const q = entries.find((q) => q.id === openId);
  const filled = (q?.options || []).filter((o) => o.caption.trim() !== "");
  if (filled.length > 0) q.options = filled;
}

// Open an item for editing, or pass null to just close the open one.
function openQuestion(id, isNew = false) {
  // Items above may grow or shrink, so keep the one you tapped at the same spot on the screen.
  const anchor = `.card[data-id="${id ?? openId}"]`;
  const before = document.querySelector(anchor)?.getBoundingClientRect().top;

  dropBlankChoices();
  openId = id;
  draw();

  const card = document.querySelector(anchor);
  if (!card) return;
  if (before !== undefined) window.scrollBy(0, card.getBoundingClientRect().top - before);

  // On a touch screen, focusing brings up the keyboard, so only do that for a new item.
  if (id && (isNew || hasMouse)) card.querySelector("input, textarea")?.focus({ preventScroll: hasMouse });
  card.scrollIntoView({ block: "nearest", behavior: "smooth" });
}

// The "Add item" button opens a dialog with an example of each type to choose from.
function setUpPicker() {
  const picker = document.getElementById("picker");
  document.getElementById("additem").onclick = () => picker.showModal();
  document.getElementById("cancelpick").onclick = () => picker.close();

  document.getElementById("samples").innerHTML = Object.entries(questionTypes).map(([type, t]) =>
    `<div class="sample" data-type="${type}">
      <button type="button">${t.label}</button>
      <div inert>${displayQuestion({ type, id: "sample", ...t.sample })}</div>
    </div>`).join("");

  picker.addEventListener("click", (evt) => {
    if (evt.target === picker) return picker.close(); // the backdrop
    const sample = evt.target.closest(".sample");
    if (!sample) return;
    picker.close();
    addQuestion(sample.dataset.type);
  });
}

function addQuestion(type) {
  const fields = questionTypes[type].fields;
  const q = { type, id: newId() };
  if (fields.includes("caption")) q.caption = "";
  if (fields.includes("text")) q.text = "";
  if (fields.includes("options")) q.options = [newOption(), newOption()];
  entries.push(q);
  changed();
  openQuestion(q.id, true);
}

// Show "Item deleted. Undo" for 10 seconds. Only the latest delete can be undone.
let undoTimer;
function offerUndo(q, index) {
  const bar = document.getElementById("undo");
  bar.hidden = false;
  bar.querySelector("button").onclick = () => {
    bar.hidden = true;
    entries.splice(index, 0, q);
    changed();
    openQuestion(q.id);
  };
  clearTimeout(undoTimer);
  undoTimer = setTimeout(() => (bar.hidden = true), 10000);
}

function newOption() {
  return { id: newId(), caption: "", color: "white" };
}

// Typing goes straight into the question. No redraw, so the cursor stays put.
function onInput(evt) {
  changed();
  const el = evt.target;
  const q = entries.find((q) => q.id === openId);
  const option = q?.options?.[optionIndex(el)];

  switch (el.dataset.field) {
    case "caption": q.caption = el.value; break;
    case "text": q.text = el.value; break;
    case "required": q.required = el.checked; break;
    case "option": option.caption = el.value; break;
    case "color": option.color = el.className = el.value; break;
  }
}

// Enter in a choice goes to the next one, adding it if needed, so you can type a whole list.
function onKey(evt) {
  if (evt.key !== "Enter" || evt.isComposing || evt.target.dataset.field !== "option") return;
  evt.preventDefault();
  if (evt.target.value.trim() === "") return;

  const q = entries.find((q) => q.id === openId);
  const next = optionIndex(evt.target) + 1;
  if (q.options[next]?.caption === "") focusOption(next);
  else addOption(q, next);
}

// These change just the one row. Redrawing the rest would make the keyboard bounce on a phone.
function addOption(q, index) {
  const option = newOption();
  q.options.splice(index, 0, option);
  const list = document.querySelector(".card.open .options");
  if (index < list.children.length) list.children[index].insertAdjacentHTML("beforebegin", optionRow(q, option));
  else list.insertAdjacentHTML("beforeend", optionRow(q, option));
  changed();
  focusOption(index);
}

function deleteOption(q, el) {
  q.options.splice(optionIndex(el), 1);
  el.closest(".option").remove();
  changed();
}

function focusOption(index) {
  document.querySelectorAll(".card.open .option input")[index].focus();
}

// Which choice an element belongs to (-1 if none).
function optionIndex(el) {
  return [...document.querySelectorAll(".card.open .option")].indexOf(el.closest(".option"));
}

function onClick(evt) {
  const card = evt.target.closest(".card");
  if (!card || evt.target.closest(".move")) return;

  const index = entries.findIndex((q) => q.id === card.dataset.id);
  const q = entries[index];
  if (q.id !== openId) return openQuestion(q.id); // a tap anywhere on a closed card opens it

  switch (evt.target.closest("[data-do]")?.dataset.do) {
    case "close":
      return openQuestion(null);
    case "delete":
      entries.splice(index, 1);
      changed();
      openQuestion(null);
      return offerUndo(q, index);
    case "addOption":
      return addOption(q, q.options.length);
    case "deleteOption":
      return deleteOption(q, evt.target);
  }
}
