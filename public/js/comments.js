// Comments on the results page. Expects globals set by the page:
// `poll`, `pollName`, `results`, `isAdmin` and `comments` (lists keyed by response).

let commentKey = null; // the response whose comments are showing

function setUpComments() {
  document.getElementById("results").addEventListener("click", (evt) => {
    const button = evt.target.closest("[data-comments]");
    if (button) openComments(button.dataset.comments);
  });

  const dialog = document.getElementById("commentbox");
  document.getElementById("closecomments").onclick = () => dialog.close();
  dialog.addEventListener("click", (evt) => {
    if (evt.target === dialog) dialog.close(); // the backdrop
  });

  document.getElementById("commentform").addEventListener("submit", async (evt) => {
    evt.preventDefault();
    const form = evt.target;
    const ok = await sendComment({ name: form.elements.name.value, text: form.elements.text.value });
    if (!ok) return;
    form.elements.text.value = ""; // keep the name for the next one
    dialog.close();
  });

  document.getElementById("addcomment").onclick = () => {
    showCommentForm(true);
    document.querySelector("#commentform [name=text]").focus();
  };

  document.getElementById("commentlist").addEventListener("click", (evt) => {
    const id = evt.target.closest("[data-delete]")?.dataset.delete;
    if (id && confirm("Delete this comment?")) sendComment({ delete: id });
  });
}

// The speech bubble for a row, with a count if there are any comments.
function commentButton(key) {
  const count = (comments[key] || []).length;
  return `<button type="button" class="iconbutton" data-comments="${escapeHtml(key)}"
    aria-label="comments (${count})" title="comments">${icons.comment}${count || ""}</button>`;
}

function openComments(key) {
  const text = document.querySelector("#commentform [name=text]");
  if (key !== commentKey) text.value = ""; // don't carry a half-written comment to another row
  commentKey = key;
  showCommentForm(!comments[key]?.length || text.value !== "");
  const nameQuestion = poll.entries.find((q) => q.type === "text-input" && results[key][q.id]);
  document.getElementById("commenttitle").textContent =
    nameQuestion ? `Comments: ${results[key][nameQuestion.id]}` : "Comments";
  showCommentError("");
  drawComments();
  document.getElementById("commentbox").showModal();
}

// Either the comment form, or the "Add comment" button that brings it up.
function showCommentForm(show) {
  document.getElementById("commentform").hidden = !show;
  document.getElementById("addcomment").hidden = show;
}

function drawComments() {
  const list = comments[commentKey] || [];
  document.getElementById("commentlist").innerHTML = list.map((c) => `<div class="comment">
      <div class="commentmeta">
        <span><b>${escapeHtml(c.name || "Anonymous")}</b> ${new Date(c.time * 1000).toLocaleString([], { dateStyle: "medium", timeStyle: "short" })}</span>
        ${isAdmin ? `<button type="button" class="iconbutton" data-delete="${c.id}" aria-label="delete comment" title="delete comment">${icons.trash}</button>` : ""}
      </div>
      ${nl2br(escapeHtml(c.text))}
    </div>`).join("") || "<p>No comments yet.</p>";
}

// Add or delete a comment, then show the new list. Returns true if it worked.
async function sendComment(fields) {
  const key = commentKey;
  const button = document.querySelector("#commentform .primary");
  const body = new FormData();
  Object.entries({ poll: pollName, response: key, ...fields }).forEach(([k, v]) => body.set(k, v));

  button.disabled = true; // no double posts
  let answer;
  try {
    answer = await (await fetch("../comment/", { method: "POST", body })).json();
  } catch {
    answer = { error: "Couldn't reach the server." };
  }
  button.disabled = false;

  showCommentError(answer.error || "");
  if (answer.error) return false;
  comments[key] = answer.comments;
  document.querySelector(`[data-comments="${key}"]`).outerHTML = commentButton(key);
  if (key === commentKey) {
    drawComments();
    if (!answer.comments.length) showCommentForm(true);
  }
  return true;
}

function showCommentError(message) {
  document.getElementById("commenterror").textContent = message;
}
