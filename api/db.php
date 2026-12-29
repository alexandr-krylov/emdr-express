<?php

$db = new PDO('sqlite:' . (getenv('SQLITE_PATH') ?: __DIR__ . '/../db/database.sqlite'));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
