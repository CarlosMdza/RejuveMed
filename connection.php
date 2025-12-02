<?php
    $serverName = "bhxzxm0uqe9hklt6iqhf-mysql.services.clever-cloud.com";
    $databaseName = "bhxzxm0uqe9hklt6iqhf";
    $username = "uqvtesdsi5ueisce";
    $password = "xW4pJ2SyGuIwrrBBrBVk";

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