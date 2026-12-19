// The poll editor. The page shows the poll as people will see it;
// tapping a question opens that one (and only that one) for editing.

const colors = [
  "white", "red", "orange", "yellow", "green", "blue", "indigo", "violet",
  "pink", "brown", "black", "gray", "cyan", "teal", "magenta",
];

let entries = [];  // the poll's questions, in order
let openId = null; // id of the question being edited, if any

function startEditor(poll) {
  entries = poll.entries;

  const list = document.getElementById("questions");
  list.addEventListener("click", onClick);
  list.addEventListener("input", onInput);
  new Sortable(list, {
    animation: 150,
    handle: ".move",
    onEnd: (evt) => entries.splice(evt.newIndex, 0, entries.splice(evt.oldIndex, 1)[0]),
  });

  const adders = document.getElementById("adders");
  adders.innerHTML = Object.entries(questionTypes)
    .map(([type, t]) => `<button type="button" data-type="${type}">${t.label}</button>`).join(" ");
  adders.addEventListener("click", (evt) => {
    if (evt.target.dataset.type) addQuestion(evt.target.dataset.type);
  });

  document.getElementById("saveform").addEventListener("submit", () => {
    document.getElementById("guts").value = JSON.stringify({ entries });
  });

  draw();
}

// ---- drawing ----

function draw() {
  document.getElementById("questions").innerHTML = entries.map((q) => {
    const open = q.id === openId;
    return `<div class="card ${open ? "open" : ""}" data-id="${q.id}">
      <span class="drag-handle move" title="drag to move">&#x2630;</span>
      <div class="cardbody">${open ? editForm(q) : `<div inert>${displayQuestion(q)}</div>`}</div>
      ${open ? "" : `<button type="button" data-do="open">edit</button>`}
    </div>`;
  }).join("");
}

function editForm(q) {
  const type = questionTypes[q.type];
  const has = (field) => type?.fields.includes(field);
  let html = `<b>${type ? type.label : escapeHtml(q.type)}</b>`;

  if (has("caption")) {
    html += `<input data-field="caption" placeholder="${has("options") ? "Question" : "Caption"}" value="${escapeHtml(q.caption)}">`;
  }
  if (has("text")) {
    html += `<textarea data-field="text" rows="4" placeholder="Text to show">${escapeHtml(q.text)}</textarea>`;
  }
  if (has("options")) {
    html += q.options.map((o, i) => `<div class="option" data-index="${i}">
        <input data-field="option" placeholder="Choice" value="${escapeHtml(o.caption)}">
        ${has("colors") ? colorSelect(o.color) : ""}
        <button type="button" data-do="deleteOption" aria-label="remove choice">x</button>
      </div>`).join("");
    html += `<button type="button" data-do="addOption">add choice</button>`;
  }
  if (has("required")) {
    html += `<label><input type="checkbox" data-field="required" ${q.required ? "checked" : ""}> Required</label>`;
  }

  return html + `<div class="cardbuttons">
      <button type="button" data-do="close">done</button>
      <button type="button" data-do="copy">copy</button>
      <button type="button" data-do="delete">delete</button>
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

function openQuestion(id) {
  openId = id;
  draw();
  const card = document.querySelector(".card.open");
  card?.querySelector("input, textarea")?.focus();
  card?.scrollIntoView({ block: "nearest" });
}

function addQuestion(type) {
  const fields = questionTypes[type].fields;
  const q = { type, id: newId() };
  if (fields.includes("caption")) q.caption = "";
  if (fields.includes("text")) q.text = "";
  if (fields.includes("options")) q.options = [newOption(), newOption()];
  entries.push(q);
  openQuestion(q.id);
}

function newOption() {
  return { id: newId(), caption: "", color: "white" };
}

// Typing goes straight into the question. No redraw, so the cursor stays put.
function onInput(evt) {
  const el = evt.target;
  const q = entries.find((q) => q.id === openId);
  const option = q?.options?.[el.closest(".option")?.dataset.index];

  switch (el.dataset.field) {
    case "caption": q.caption = el.value; break;
    case "text": q.text = el.value; break;
    case "required": q.required = el.checked; break;
    case "option": option.caption = el.value; break;
    case "color": option.color = el.className = el.value; break;
  }
}

function onClick(evt) {
  const card = evt.target.closest(".card");
  if (!card || evt.target.closest(".move")) return;

  const index = entries.findIndex((q) => q.id === card.dataset.id);
  const q = entries[index];
  if (q.id !== openId) return openQuestion(q.id); // a tap anywhere on a closed card opens it

  switch (evt.target.dataset.do) {
    case "close":
      return openQuestion(null);
    case "delete":
      entries.splice(index, 1);
      return openQuestion(null);
    case "copy": {
      const copy = { ...structuredClone(q), id: newId() };
      entries.splice(index + 1, 0, copy);
      return openQuestion(copy.id);
    }
    case "addOption":
      q.options.push(newOption());
      draw();
      return [...document.querySelectorAll(".card.open .option input")].pop().focus();
    case "deleteOption":
      q.options.splice(evt.target.closest(".option").dataset.index, 1);
      return draw();
  }
}
