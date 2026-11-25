<!doctype html>
<?php
require "util.php";
printTop();
?>




<?php
if (empty($_GET)) {
?>
    <h1><?php echo $APPNAME; ?></h1>

    <p>The quickest way to setup an online poll or survey.</p>

    <p>No account or signup needed! Just add the questions, pick a poll name, set an admin password, and get a shareable link. </p>

    <form action="edit/" method="GET">

        <button>make a new poll</button>
    </form>

    <h2>Overview video:</h2>
    <iframe width="560" height="315" src="https://www.youtube.com/embed/xBJH-UT6ISw?si=R-w4dFD2z-4v_swZ" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>


    <br><br><i><a href="https://github.com/kirkjerk/polling">view on github</a></i>

<?php
    die;
} else {
    $safefilename = getSafeFileNameFromParams();
    $guts = loadGutsFromParams($safefilename, true);

    if (!$guts) {
        print "Can't find the poll $safefilename, sorry";
        die;
    }
    
    
    if($guts["closed"]) {
        print "Poll is closed!";
        die;
    } 
    print "<script>window.poll = " . json_encode($guts) . ";document.addEventListener('DOMContentLoaded', ()=>redrawPoll(true));</script>";
    
}

?>

<form method="POST" action="record/">
    <input type="hidden" name="_id" value="<?php echo $safefilename ?>">
    <div id="poll"></div>
    <br><br><button>Submit Response</button>
</form>
</div>
<?php printFooter() ?>

</body>

</html>