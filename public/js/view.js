// Results table for view/. Expects globals `poll` and `results` (set by the page)
// and `questionTypes` / `escapeHtml` from polling.js.

function showResults() {
  const table = document.getElementById("results");
  const first = poll.entries[0];
  document.getElementById("polltitle").textContent =
    first && first.type == "heading" && first.caption ? first.caption : "Poll";

  const tallies = {}; // per-entry running totals for the summary row
  const keys = Object.keys(results);
  keys.sort((a, b) => results[a]._time - results[b]._time);

  let buf = "<thead><tr>" + poll.entries.map(getHeaderForEntry).join("") + "<th class='delete'>delete</th></tr></thead>";
  buf += "<tbody>";
  keys.forEach((key) => {
    const res = results[key];
    buf += "<tr>" + poll.entries.map((entry) => getResponseForEntry(entry, res, tallies)).join("") +
      `<td class='delete'><input type='checkbox' name='${escapeHtml(key)}'></td></tr>`;
  });
  buf += "<tr>" + poll.entries.map((entry) => getTalliesForEntry(entry, tallies, keys.length)).join("") + "</tr>";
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

// Instant-runoff: each round, count every ballot for its highest-ranked candidate still
// in the running. A majority wins; otherwise drop the last-place candidate(s) and repeat.
// ballots: arrays of option ids, most preferred first. Returns [result, explanation].
function instantRunoffVoting(ids, ballots, id2Caption) {
  const cap = (id) => id2Caption[id] ?? "???";
  let remaining = [...ids];
  let explain = "";
  let round = 0;

  if (ballots.length == 0) return ["no votes", "No votes yet.\n"];

  while (remaining.length > 0) {
    explain += `Round ${++round}\n`;

    const count = {};
    remaining.forEach((id) => (count[id] = 0));
    ballots.forEach((ballot) => {
      const choice = ballot.find((id) => remaining.includes(id));
      if (choice) count[choice]++;
    });
    const sorted = [...remaining].sort((a, b) => count[b] - count[a]);
    explain += "Vote count: " + sorted.map((id) => `${cap(id)}(${count[id]})`).join(", ") + "\n";

    const totalVotes = remaining.reduce((sum, id) => sum + count[id], 0);
    const leader = sorted[0];
    if (count[leader] > totalVotes / 2) {
      explain += `${cap(leader)} wins with more than 50% of the votes!\n`;
      return [cap(leader), explain];
    }

    const minVotes = Math.min(...remaining.map((id) => count[id]));
    const lowest = remaining.filter((id) => count[id] == minVotes);

    // Everyone left is tied: it's a tie between all of them.
    if (lowest.length == remaining.length) {
      const names = remaining.map(cap).join(" and ");
      explain += `It's a tie between ${names}!\n`;
      return [`tie: ${names}`, explain];
    }

    remaining = remaining.filter((id) => !lowest.includes(id));
    explain += `Removing ${lowest.map(cap).join(", ")} and transferring their votes\n`;
  }
  return ["no candidates", explain];
}

function toggleDeletes(wasOpen) {
  document.querySelectorAll(".delete").forEach((el) => {
    el.style.display = wasOpen ? "none" : "table-cell";
  });
}
