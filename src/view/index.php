<!doctype html>

<style>
    table {
        border-collapse: collapse;
    }

    table,
    th,
    td {
        border: 1px solid black;
        padding: 8px;
        text-align: left;
    }

    .delete {
        display: none;
    }
</style>

<script>
    function showResults() {
        const table = document.getElementById("results");
        const pollh1 = document.getElementById("polltitle");
        let buf = "";


        pollh1.innerHTML = (poll.entries.length > 0 && poll.entries[0].type == "heading") ? poll.entries[0].caption : "Poll";



        buf += "<thead><tr>" + poll.entries.map((entry) => `${getHeaderForEntry(entry)}`).join("") + "<th class='delete'>delete</th></tr></thead>";
        buf += "<tbody>";
        const tallies = {}; // map to ids of checkboxes and radios for summarizing totals


        const resultsKeys = Object.keys(results);
        const resultsCount = resultsKeys.length;
        resultsKeys.sort((a, b) => results[a]._time - results[b]._time);
        resultsKeys.forEach((key) => {
            const res = results[key];
            buf += "<tr>" + poll.entries.map((entry, i) => `${getResponseForEntry(entry,res, tallies)}`).join("") + `<td class='delete'><input type='checkbox' name='${key}'></td>` + "</tr>";
        });

        buf += "<tr>" + poll.entries.map((entry) => `${getTalliesForEntry(entry, tallies, resultsCount)}`).join("") + "</tr>";

        buf += "</tbody>";
        table.innerHTML = buf;
    }

    function getMetaForEntry(entry) {
        return meta[entry.type];
    }

    function getHeaderForEntry(entry) {
        const thismeta = getMetaForEntry(entry);
        return thismeta.tableshow ? `<th>${entry.caption}</th>` : ""
    }


    function getResponseForEntry(entry, response, tallies) {
        const thismeta = getMetaForEntry(entry);

        //"meta",thismeta,

        if (entry.type == 'radio-buttons') {
            tallies[entry.id] = tallies[entry.id] || {};
            tallies[entry.id][response[entry.id]] = tallies[entry.id][response[entry.id]] ? tallies[entry.id][response[entry.id]] + 1 : 1;
        }
        if (entry.type == 'check-box') {
            tallies[entry.id] = tallies[entry.id] || 0;
            tallies[entry.id] += response[entry.id] == "on" ? 1 : 0;
        }
        if (entry.type == 'ranked-choice-voting') {
            tallies[entry.id] = tallies[entry.id] || "";
            tallies[entry.id] += response[entry.id] + "\n";
        }        

        let colorbuf = "";
        if (thismeta.getColorClass) {

            const pickedOptionId = response[entry.id];
            const entryPicked = entry.options.find((option) => {

                return option.id == pickedOptionId;
            });
            colorbuf = entryPicked?.color;
        }



        return thismeta.tableshow ? `<td class="${colorbuf}"> ${thismeta.tableshow(response[entry.id], entry)}</td>` : ""
    }

    function getTalliesForEntry(entry, tallies, total) {
        const thismeta = getMetaForEntry(entry);

        let buf = '';


        if (entry.type == 'radio-buttons') {
            buf = entry.options.map(option => {
                return `<label class="summary ${option.color}"><span>${option.caption}:</span><span>${tallies[entry.id][option.id] || "0"}<span></label>`;
            }).join("");

        }
        if (entry.type == 'check-box') {
            buf = `<center>${tallies[entry.id] || 0}/${total}</center>`
        }


        if (entry.type == 'ranked-choice-voting') {
            

            
            const ids = entry.options.map((option)=>option.id);
            const id2Caption = entry.options.reduce((acc, option) => {
                acc[option.id] = option.caption;
                return acc;
            }, {});
            
            const [winner,explain] = instantRunoffVoting(ids,tallies[entry.id],id2Caption);
            buf = winner;
            
            document.getElementById('rcv-results').innerHTML += `<pre>${explain}</pre>`;
        }
        


        return thismeta.tableshow ? `<th>${buf}</th>` : ""
    }



function instantRunoffVoting(ids, tallies, id2Caption) {
    
    let explainer = "";
    
    // Step 1: Parse tallies into an array of votes
    const votes = tallies.trim().split('\n').map(vote => vote.split(','));
    
    let remainingCandidates = [...ids];
    let round = 0;

    // Function to count first-choice votes
    function countVotes(votes, candidates) {
        const voteCount = {};
        for (const candidate of candidates) {
            voteCount[candidate] = 0;
        }

        // Count first-choice votes for remaining candidates
        for (const vote of votes) {
            const firstChoice = vote.find(vote => candidates.includes(vote));
            if (firstChoice) {
                voteCount[firstChoice]++;
            }
        }
        return voteCount;
    }

    // Function to find the candidate(s) with the least votes
    function findLowestCandidates(voteCount) {
        const minVotes = Math.min(...Object.values(voteCount));
        return Object.keys(voteCount).filter(candidate => voteCount[candidate] === minVotes);
    }

    while (true) {
        explainer += `Round ${++round}\n`;
        const voteCount = countVotes(votes, remainingCandidates);
        explainer += "Vote count:" + Object.keys(voteCount).sort((a,b)=>voteCount[b]-voteCount[a]).map(id=>`${id2Caption[id]}(${voteCount[id]})`).join(", ")+"\n";

        // Step 2: Check if any candidate has more than 50% of votes
        const totalVotes = Object.values(voteCount).reduce((sum, count) => sum + count, 0);
        for (const candidate in voteCount) {
            if (voteCount[candidate] > totalVotes / 2) {
                explainer += `${id2Caption[candidate]} wins with more than 50% of the votes!\n`;
                return [id2Caption[candidate],explainer];
            }
        }

        // Step 3: If no candidate has more than 50%, eliminate the lowest vote getter(s)
        const lowestCandidates = findLowestCandidates(voteCount);

        // Step 4: If there's a tie between two candidates left, return the tie
        if (remainingCandidates.length === 2 && lowestCandidates.length === 2) {
            explainer += `It's a tie between ${id2Caption[remainingCandidates[0]]} and ${id2Caption[remainingCandidates[1]]}!\n`;
            return [
                    `tie: ${id2Caption[remainingCandidates[0]]} and ${id2Caption[remainingCandidates[1]]}`,
                explainer];
        }

        // Step 5: Eliminate the lowest vote getter(s)
        remainingCandidates = remainingCandidates.filter(candidate => !lowestCandidates.includes(candidate));
        
        // Step 6: Redistribute votes of eliminated candidates to their next preferences
        votes.forEach(vote => {
            vote = vote.filter(choice => remainingCandidates.includes(choice));
        });

        explainer += `Removing candidate ${ lowestCandidates.map(id=>id2Caption[id]).join(", ")} and transferring votes\n`;
    }
}



    function toggleDeletes(wasOpen) {
        const show = !wasOpen;
        const deleteElements = document.querySelectorAll('.delete');
        deleteElements.forEach(function(element, index) {
            element.style.display = show ? 'table-cell' : 'none'
            // You can perform any action on each element here, e.g., add event listeners, modify content, etc.
        });
    }
</script>

<?php
require "../util.php";
printTop();


?><?php

                                            $isadmin = false;
                                            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                                                $filename = makeSafeFilename(getGet());
                                            } else {
                                                $filename = makeSafeFilename(grabPost("filename"));
                                                $password = makeSafeFilename(grabPost("password"));
                                            }

                                            $path = $metadir . "/" . $filename . ".json";

                                            $resultspath = $resultsdir . "/" . $filename;


                                            if (file_exists($path) && is_dir($resultspath)) {
                                                $metaraw = file_get_contents($path);
                                                
                                                $meta = json_decode($metaraw,true);
                                                $adminview = $meta["adminview"];
                                                
                                                
                                                if($adminview){
                                                    if($meta["password"] == encryptPassword($password)){

                                                    } else {
                                                        print "<form method='POST'>\n";
                                                        print "Results are Admin Only<br>";
                                                        print "<input type='hidden' name='filename' value='$filename'>";
                                                        print '<label>admin password:<input type="password" name="password"></label>';
                                                        print '<button>See Results</button></form>';
                                                        die;
                                                    }
                                                                                                    
                                                }

                                                $files = array_values(array_diff(scandir($resultspath), array('.', '..')));

                                                $allresults = array();

                                                foreach ($files as $resultfile) {
                                                    $allresults[$resultfile] = json_decode(file_get_contents($resultspath . "/" . $resultfile), true);
                                                }
                                                
                                                print "<script>\n";
                                                print "const results = " . json_encode($allresults) . ";\n";
                                                print "const poll=" . $metaraw . ";\n";
                                                print "document.addEventListener('DOMContentLoaded',showResults);\n";
                                                print "</script>\n";
                                            } else {
                                                print "Sorry, could not find that poll";
                                                die;
                                            }
                                            $url = "$APPROOT/?" . $filename;
                                            $editurl = "$APPROOT/edit/?" . $filename;
                                            $viewurl = "$APPROOT/view/?" . $filename;
                                            ?>
    <br>

    <h1 id="polltitle"></h1>
<form method="POST" action="../delete/">
    <table id="results"></table>
    <br><br>
    <div id="rcv-results">
    
    </div>
    
    
   <br><br> <details>
        <summary onclick="toggleDeletes(this.parentElement.open)">admin mode</summary>
        <br><br>
        You can select entries for deletion with checkboxes above or <a href="../edit/?<?php echo $filename ?>">edit this poll</a><br><br>
        <input name="filename" type="hidden" value="<?php echo $filename ?>">
        <label>password:<input type="password" name="password"></label>
        <button>remove entries</button><br>
        <br>
        
        </div>
    </details>

</form>
<?php printFooter() ?>