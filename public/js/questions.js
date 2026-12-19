// The question types, and drawing a poll. Used by every page.
//
// Each type has:
//   label    what the editor calls it
//   fields   what the editor lets you change: caption, text, required, options, colors
//   sample   an example, shown when picking what to add
//   display  HTML for the question as people taking the poll see it
//   result   HTML for one answer in the results table (leave out if it has no answers)

const questionTypes = {
  heading: {
    label: "Heading",
    fields: ["caption"],
    sample: { caption: "Band Night" },
    display: (q) => `<h2>${captionOf(q)}</h2>`,
  },

  "text-block": {
    label: "Text",
    fields: ["text"],
    sample: { text: "Some details, or a link to https://kirk.is" },
    display: (q) => linkify(nl2br(escapeHtml(q.text))) || "Text",
  },

  "text-input": {
    label: "Short answer",
    fields: ["caption", "required"],
    sample: { caption: "Your name" },
    display: (q) =>
      `<label class="field">${captionLine(q)}<input name="${q.id}" ${q.required ? "required" : ""}></label>`,
    result: (val) => escapeHtml(val),
  },

  "large-text-input": {
    label: "Long answer",
    fields: ["caption", "required"],
    sample: { caption: "Any comments?" },
    display: (q) =>
      `<label class="field">${captionLine(q)}<textarea name="${q.id}" rows="4" ${q.required ? "required" : ""}></textarea></label>`,
    result: (val) => nl2br(escapeHtml(val)),
  },

  "radio-buttons": {
    label: "Pick one",
    fields: ["caption", "options", "colors"],
    sample: { caption: "Can you make it?", options: [{ id: "a", caption: "Yes", color: "green" }, { id: "b", caption: "No", color: "red" }] },
    display: (q) =>
      `<fieldset class="choices"><legend class="caption">${captionOf(q)}</legend>` +
      q.options.map((o) =>
        `<label class="choice ${escapeHtml(o.color)}"><input type="radio" name="${q.id}" value="${o.id}"> ${escapeHtml(o.caption)}</label>`
      ).join("") +
      `</fieldset>`,
    result: (val, q) => optionCaption(q, val),
  },

  "check-box": {
    label: "Checkbox",
    fields: ["caption"],
    sample: { caption: "I'll bring snacks" },
    display: (q) => `<label class="choice"><input type="checkbox" name="${q.id}"> ${captionOf(q)}</label>`,
    result: (val) => (val == "on" ? "<center>X</center>" : ""),
  },

  // The answer is the option ids in ranked order, with commas between.
  "ranked-choice-voting": {
    label: "Ranked choice",
    fields: ["caption", "options"],
    sample: { caption: "Rank these", options: [{ id: "a", caption: "Pizza" }, { id: "b", caption: "Tacos" }] },
    display: (q) =>
      `<fieldset class="choices"><legend class="caption">${captionOf(q)}</legend>
      <input type="hidden" name="${q.id}" value="${q.options.map((o) => o.id).join(",")}">
      <small>Drag into order, favorite first</small>
      <ol class="ranking">` +
      q.options.map((o) =>
        `<li data-id="${o.id}"><span class="drag-handle">&#x2630;</span><span>${escapeHtml(o.caption)}</span></li>`
      ).join("") +
      `</ol></fieldset>`,
    result: (val, q) =>
      val ? val.split(",").map((id) => optionCaption(q, id)).join("<br>\n") : "???",
  },
};

// ---- helpers ----

// Outline icons. They take the color of the text around them.
const icon = (paths) =>
  `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const icons = {
  trash: icon('<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/>'),
  pencil: icon('<path d="M4 20l1-5L16 4l4 4L9 19z"/>'),
  comment: icon('<path d="M4 5h16v11H11l-5 4v-4H4z"/>'),
};

function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}

function nl2br(escaped) {
  return escaped.replace(/\n/g, "<br>\n");
}

// Turn bare http(s) URLs into links. Run it on already-escaped text.
function linkify(escaped) {
  return escaped.replace(/https?:\/\/[^\s<]+/g, (url) => `<a href="${url}" target="_blank" rel="noopener">${url}</a>`);
}

// A question's caption, or its type's name if it doesn't have one yet.
function captionOf(q) {
  return escapeHtml(q.caption || questionTypes[q.type].label);
}

function captionLine(q) {
  return `<span class="caption">${captionOf(q)}${q.required ? " <small>(required)</small>" : ""}</span>`;
}

function optionCaption(q, id) {
  const option = (q.options || []).find((o) => o.id === id);
  return escapeHtml(option?.caption || "???");
}

function displayQuestion(q) {
  const type = questionTypes[q.type];
  return type ? type.display(q) : "";
}

// ---- taking a poll ----

function drawPoll(entries) {
  const dom = document.getElementById("poll");
  dom.innerHTML = entries.map((q) => {
    // Each voter gets ranked choices in a random order, so being listed first is no advantage.
    if (q.type === "ranked-choice-voting") q = { ...q, options: shuffled(q.options) };
    return `<div class="question">${displayQuestion(q)}</div>`;
  }).join("");

  const rankings = dom.querySelectorAll(".ranking");
  rankings.forEach((list) => {
    // only the handle drags, so you can still scroll by touching the list
    new Sortable(list, { animation: 150, handle: ".drag-handle" });
  });

  // Read the rankings off the page at the last moment, so what's sent is what the voter sees.
  dom.closest("form").addEventListener("submit", () => {
    rankings.forEach((list) => {
      list.parentElement.querySelector("input[type=hidden]").value =
        [...list.children].map((li) => li.dataset.id).join(",");
    });
  });
}

function shuffled(items) {
  const out = [...items];
  for (let i = out.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [out[i], out[j]] = [out[j], out[i]];
  }
  return out;
}
