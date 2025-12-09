<?php
require_once 'config.php';

function createDatabaseAndTables() {
    $conn = getDBConnection();
    
    // Read SQL commands from database.db file
    $sqlCommands = file_get_contents('database.db');
    
    // Split commands by semicolon
    $commands = array_filter(array_map('trim', explode(';', $sqlCommands)));
    
    foreach ($commands as $command) {
        if (!empty($command)) {
            if (!$conn->query($command)) {
                echo "Error executing command: " . $conn->error . "<br>";
                echo "Command: " . $command . "<br><br>";
            }
        }
    }
    
    $conn->close();
    return true;
}

// Run only if accessed directly
if (basename($_SERVER['PHP_SELF']) == 'create_database.php') {
    if (createDatabaseAndTables()) {
        echo "Database and tables created successfully!";
    } else {
        echo "Error creating database.";
    }
}
?>