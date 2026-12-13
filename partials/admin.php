<?php
// The admin page moved to the site root (with a password). Send old links there.
header('Location: ../admin.php', true, 301);
exit;
