<?php
session_start();
session_destroy();

echo "<h2>Session Cleared</h2>";
echo "<p>All session data has been cleared.</p>";
echo "<a href='debug_auth.php'>Go back to debug page</a>";
?>