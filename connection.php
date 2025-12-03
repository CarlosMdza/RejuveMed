<?php
    $serverName = "b0be6jhnwgtc4fumfrjj-mysql.services.clever-cloud.com";
    $databaseName = "b0be6jhnwgtc4fumfrjj";
    $username = "usuqxwwcto5notlo";
    $password = "XJgbBQJq0XKE0DUPrCBn";

    try {
        $con = new mysqli($serverName, $username, $password, $databaseName);

        // Check connection
        if ($con->connect_error) {
            throw new Exception("Connection failed: " . $con->connect_error);
        } 
    } catch (Exception $e) {
        die("Database connection failed: " . $e->getMessage());
    }
?>