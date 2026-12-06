<?php
session_start();

include ('../config.php');
include ('../baseurl.php');

if (!isset($_SESSION['id_user'] )) {
    header('Location: login.php');
    exit();
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
  <title>Pojok Logika - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!--style css-->
  <link rel="stylesheet" href="<?php echo $baseurl; ?>/admin/style.css?v=<?php echo time(); ?>"/>
</head>
<body>
  
<!--appcontainer-->
<div id="appContainer"> </div>
<?php include 'sidebar.php'; ?>