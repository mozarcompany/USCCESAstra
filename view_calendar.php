<?php

include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Check if the required session variables are set
if (!isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['user_id'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$user_id = $_SESSION['user_id'];

$page = basename($_SERVER['PHP_SELF']);

// Fetch events from the tblevents table
$query = "SELECT * FROM tblevent WHERE isCancelled=0";
$result = mysqli_query($conn, $query);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.4.0/fullcalendar.css" />
    <script src='fullcalendar/main.js'></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.18.1/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.4.0/fullcalendar.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
</head>
<body>
    <div class="main-section" id="all-content">
        <?php include('top_header.php'); ?>
        <?php include('sidebar.php'); ?>

        <div class="main-container">
            <div class="column1">
                <div class="form-wrapper">
                    <h1 class="content-title-no-background" style="color: black"><i class="fa fa-calendar" style="padding-right: 5px"></i>Calendar</h1>
                    <div class="calendar-divider">
                        <div class="calendar" id='calendar'></div>
                        <div class="event-this-month">
                            <h1 class="content-title-no-background" style="margin-bottom: 0">Summary</h1>
                            <p class="content-title-no-background-2" style="font-size: 14px">Events in [month]</p>
                            <div class="scroll-div" style="height: 450px">
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include('create_pdfviewer.php'); ?>
    <script>
    $(document).ready(function() {
        var calendar = $('#calendar').fullCalendar({
            header: {
                left: 'prev,next',
                center: 'title',
                right: 'today'
            },
            events: 'fetch_calendar_event.php',
            selectable: false,
            viewRender: function(view, element) {
                // Get the start date of the currently displayed month
                var start = view.intervalStart.format('MMMM-YYYY');
                // Update the month title in the event summary
                $('.content-title-no-background-2').text('Events in ' + start);
                // Extract the month and year from the start date
                var yearMonth = view.intervalStart.format('YYYY-MM');
                // Send an AJAX request to fetch events for the selected month
                $.ajax({
                    url: 'fetch_events_summary.php',
                    type: 'POST',
                    dataType: 'html',
                    data: {
                        month: yearMonth.split("-")[1], // Extract the month from yearMonth
                        year: yearMonth.split("-")[0]   // Extract the year from yearMonth
                    },
                    success: function(response) {
                        // Update the event summary with the response
                        $('.scroll-div').html(response);
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error: ' + error);
                    }
                });
            }
        });
    });
    
    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }
    </script>
</body>
</html>
