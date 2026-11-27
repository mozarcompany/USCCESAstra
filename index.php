<?php
session_start();
include("db_connection.php");

// Check if the user has logged out
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    unset($_SESSION['user_name']);
    header('location: index.php'); // Redirect to the login page
    exit;
}

// Check if the user is already logged in, redirect to user-home.php
if (isset($_SESSION['user_name'])) {
    header('location: homepage.php?pageid=Home');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>USC CES</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>
        .fade-in {
            opacity: 1;
        }
    </style>
</head>
<body class="index-body">
    <?php include ('index_header.php')?>
    <?php include ('index_sidebar.php')?>
    <div class="container">
        <div style="display: flex; flex-direction: column; align-items: center; margin-top: 115px;">
            <img src="images/CES Logo.png" class="logo" style="width: 150px; filter: drop-shadow(5px 5px 5px #222); ">
            <div class="index-title">COMMUNITY EXTENSION SERVICES</div>
        </div>
        <br>
        <div class="row">
            <div class="col-1">
                <h2>About Us</h2>
                <h3>Renowned for its commitment in service of the community, the University of San Carlos develops its students’ professional competence, character, and social transformation and encourages them to use it for the benefit of the society. Since its founding, USC offers its learners varied academic environments that foster academic excellence and lifelong learning, developing future professionals who will leave their marks as leaders in their respective fields.</h3>
                <p>Welcome to Community Extension Services at the University of San Carlos! We bridge education and communities, empowering lives for a brighter, more inclusive future. Join us in our mission of knowledge and compassion. Together, let's make a lasting impact! Caritas et Scientia.</p>
                <p>The University of San Carlos envisions its Community Extension Services to empower communities, foster social transformation, and promote sustainable development through academic integration and collaboration with stakeholders. It aims to create a socially just and inclusive society while preserving cultural heritage and instilling global citizenship in its students.</p>
                <p>The Community Extension Services at the University of San Carlos have empowered local communities through education, sustainable development projects, health programs, and social justice advocacy. They have preserved and promoted local culture, fostered partnerships, provided educational outreach, and played a crucial role in disaster response and resilience-building efforts.</p>
            </div>
            <div class="col-2">
                <div class="slideshow-container">
                    <img src="images/ces-1.jpg" class="ces-act-image">
                    <img src="images/ces-2.jpg" class="ces-act-image">
                    <img src="images/ces-3.jpg" class="ces-act-image">
                    <img src="images/ces-4.jpg" class="ces-act-image">

                </div>
            </div>
        </div>
    </div>
    <br><br>
    <footer>Community Extension Services</footer>
    <script>
        var menuList = document.getElementById("menu-list");

        function toggleMenu() {
            if(menuList.style.maxHeight == "0px"){
                menuList.style.maxHeight = "120px";
            }
            else{
                menuList.style.maxHeight = "0px";
            }
        }

        var slideIndex = 0;
    showSlides();

    function showSlides() {
        var i;
        var slides = document.getElementsByClassName("ces-act-image");
        for (i = 0; i < slides.length; i++) {
            slides[i].classList.remove("fade-in");
            slides[i].style.display = "none";
        }
        slideIndex++;
        if (slideIndex > slides.length) {
            slideIndex = 1;
        }
        slides[slideIndex - 1].classList.add("fade-in");
        slides[slideIndex - 1].style.display = "block";
        
        setTimeout(showSlides, 5000); // Change image every 2 seconds
    }

    function plusSlides(n) {
        showSlides(slideIndex += n);
    }

    function previousSlide(n) {
        showSlides(slideIndex -= n);
    }
        

    </script>
</body>
</html>