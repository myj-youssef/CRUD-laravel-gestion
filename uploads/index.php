<?php
declare(strict_types=1);

// Empêche le listage direct des fichiers du répertoire uploads/
header('Location: ../index.php');
exit;
