<?php
require_once 'C:/xampp/htdocs/VSMS/config/db.php';

if (isset($conn)) {
    echo "Database connection works!";
} else {
    echo "No connection!";
}
