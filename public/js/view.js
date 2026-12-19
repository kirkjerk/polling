// Results table for view/. Expects globals `poll` and `results` (set by the page)
// and `questionTypes` / `escapeHtml` from questions.js.

function showResults() {
  const table = document.getElementById("results");
  const first = poll.entries[0];
  document.getElementById("polltitle").textContent =
    first && first.type == "heading" && first.caption ? first.caption : "Poll";

  const tallies = {}; // per-entry running totals for the summary row
  const keys = Object.keys(results);
  keys.sort((a, b) => results[a]._time - results[b]._time);

  let buf = "<thead><tr>" + poll.entries.map(getHeaderForEntry).join("") +
    (poll.comments ? "<th>Comments</th>" : "") + "<th class='delete'>delete</th></tr></thead>";
  buf += "<tbody>";
  keys.forEach((key) => {
    const res = results[key];
    buf += "<tr>" + poll.entries.map((entry) => getResponseForEntry(entry, res, tallies)).join("") +
      (poll.comments ? `<td>${commentButton(key)}</td>` : "") +
      `<td class='delete'><input type='checkbox' name='${escapeHtml(key)}'></td></tr>`;
  });
  buf += "<tr>" + poll.entries.map((entry) => getTalliesForEntry(entry, tallies, keys.length)).join("") +
    (poll.comments ? "<th></th>" : "") + "</tr>";
  buf += "</tbody>";
  table.innerHTML = buf;
}

function getMetaForEntry(entry) {
  return questionTypes[entry.type] || {};
}

function getHeaderForEntry(entry) {
  return getMetaForEntry(entry).result ? `<th>${escapeHtml(entry.caption)}</th>` : "";
}

function getResponseForEntry(entry, response, tallies) {
  const thismeta = getMetaForEntry(entry);
  if (!thismeta.result) return "";
  const val = response[entry.id];

  if (entry.type == "radio-buttons") {
    tallies[entry.id] = tallies[entry.id] || {};
    tallies[entry.id][val] = (tallies[entry.id][val] || 0) + 1;
  }
  if (entry.type == "check-box") {
    tallies[entry.id] = (tallies[entry.id] || 0) + (val == "on" ? 1 : 0);
  }
  if (entry.type == "ranked-choice-voting") {
    tallies[entry.id] = tallies[entry.id] || [];
    if (val) tallies[entry.id].push(val.split(","));
  }

  let colorClass = "";
  if (entry.type == "radio-buttons") {
    const picked = (entry.options || []).find((option) => option.id == val);
    colorClass = picked?.color || "";
  }

  return `<td class="${escapeHtml(colorClass)}">${thismeta.result(val, entry)}</td>`;
}

function getTalliesForEntry(entry, tallies, total) {
  const thismeta = getMetaForEntry(entry);
  if (!thismeta.result) return "";
  let buf = "";

  if (entry.type == "radio-buttons") {
    const counts = tallies[entry.id] || {};
    buf = entry.options
      .map((option) =>
        `<label class="summary ${escapeHtml(option.color)}"><span>${escapeHtml(option.caption)}:</span><span>${counts[option.id] || 0}</span></label>`)
      .join("");
  }
  if (entry.type == "check-box") {
    buf = `<center>${tallies[entry.id] || 0}/${total}</center>`;
  }
  if (entry.type == "ranked-choice-voting") {
    const ids = entry.options.map((option) => option.id);
    const id2Caption = {};
    entry.options.forEach((option) => (id2Caption[option.id] = option.caption));

    const [winner, explain] = instantRunoffVoting(ids, tallies[entry.id] || [], id2Caption);
    buf = escapeHtml(winner);
    document.getElementById("rcv-results").innerHTML +=
      `<h3>${escapeHtml(entry.caption)}</h3><pre>${escapeHtml(explain)}</pre>`;
  }

  return `<th>${buf}</th>`;
}

// Instant-runoff: each round, count every ballot for its highest-ranked choice still in the
// running. A majority wins; otherwise drop the last-place choice and go again.
// Only one choice is dropped per round, because dropping several can change who wins.
// ballots: arrays of option ids, most preferred first. Returns [result, explanation].
function instantRunoffVoting(ids, ballots, id2Caption) {
  const cap = (id) => id2Caption[id] ?? "???";
  ballots = ballots.map((ballot) => ballot.filter((id) => ids.includes(id))); // skip deleted options
  let remaining = [...ids];
  let explain = "";

  if (ids.length == 0) return ["no candidates", ""];
  if (ballots.length == 0) return ["no votes", "No votes yet.\n"];

  for (let round = 1; ; round++) {
    const count = {};
    remaining.forEach((id) => (count[id] = 0));
    ballots.forEach((ballot) => {
      const choice = ballot.find((id) => remaining.includes(id));
      if (choice) count[choice]++;
    });
    const sorted = [...remaining].sort((a, b) => count[b] - count[a]);
    explain += `Round ${round}\nVote count: ` + sorted.map((id) => `${cap(id)}(${count[id]})`).join(", ") + "\n";

    const leader = sorted[0];
    const totalVotes = remaining.reduce((sum, id) => sum + count[id], 0);
    if (count[leader] > totalVotes / 2) {
      explain += `${cap(leader)} wins with more than 50% of the votes!\n`;
      return [cap(leader), explain];
    }

    const minVotes = count[sorted[sorted.length - 1]];
    const lowest = remaining.filter((id) => count[id] == minVotes);
    const [loser, reason] = breakTie(lowest, ballots, ids.length);

    // Everyone left is tied and nothing separates them: call it a tie.
    if (!loser && lowest.length == remaining.length) {
      const names = remaining.map(cap).join(" and ");
      explain += `It's a tie between ${names}!\n`;
      return [`tie: ${names}`, explain];
    }

    const dropped = loser ?? lowest[lowest.length - 1];
    if (lowest.length > 1) {
      explain += `Tied for last: ${lowest.map(cap).join(", ")}. ` +
        `${cap(dropped)} goes out: ${loser ? reason : "still tied, so the one listed last in the poll"}\n`;
    }
    explain += `Removing ${cap(dropped)} and transferring their votes\n`;
    remaining = remaining.filter((id) => id != dropped);
  }
}

// Of the choices tied for last, find the one to drop: fewest 1st choices on the original
// ballots, then fewest 2nd choices, and so on. Returns [id, reason], or [null] if still tied.
function breakTie(tied, ballots, places) {
  for (let place = 0; place < places && tied.length > 1; place++) {
    const votes = (id) => ballots.filter((ballot) => ballot[place] == id).length;
    const fewest = Math.min(...tied.map(votes));
    tied = tied.filter((id) => votes(id) == fewest);
    if (tied.length == 1) return [tied[0], `fewest #${place + 1} votes (${fewest})`];
  }
  return tied.length == 1 ? [tied[0], ""] : [null];
}

function toggleDeletes(wasOpen) {
  document.querySelectorAll(".delete").forEach((el) => {
    el.style.display = wasOpen ? "none" : "table-cell";
  });
}
