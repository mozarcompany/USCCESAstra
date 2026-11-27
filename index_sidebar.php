<style>
    .blur-background {
        filter: blur(5px);
    }
    .overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5); 
        display: none;
        z-index: 1; 
    }

    .overlay.active-overlay {
        display: block;
    }
</style>
<div class="sidebar">
    <nav class="navbar2">
        <!--<div style="display: flex; justify-content: center; align-items: center; margin-top: 10px">-->
        <!--    <img src="images/USC Logo.png" style="width: 50px">-->
        <!--    <img src="images/SOE Department Logo.png" style="width: 50px">-->
        <!--    <img src="images/CES Logo.png" style="width: 50px">-->
        <!--</div>-->
        <a href="login.php?pageid=Login"><i class="fa fa-sign-in" style="padding-right: 8px"></i>Login</a>
        <a href="create_account.php"><i class="fa fa-user-plus" style="padding-right: 8px"></i>Create Account</a>
    </nav>
</div>

<div class="overlay" id="overlay"></div>

<script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function () {
        const toggleButton = document.querySelector('.toggle');
        const sidebar = document.querySelector('.sidebar');
        const logo = document.getElementById('logo');
        const mainContent = document.querySelector('.container');
        const overlay = document.getElementById('overlay');

        toggleButton.addEventListener('click', function () {
            toggleButton.classList.toggle('active');
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('blur-background');
            overlay.classList.toggle('active-overlay'); 

            if (logo.classList.contains('hide-logo')) {
                logo.classList.remove('hide-logo');
            } else {
                logo.classList.add('hide-logo');
            }
        });

        overlay.addEventListener('click', function (event) {
            if (sidebar.classList.contains('active') && !sidebar.contains(event.target) && !toggleButton.contains(event.target)) {
                sidebar.classList.remove('active');
                toggleButton.classList.remove('active');
                mainContent.classList.remove('blur-background');
                overlay.classList.remove('active-overlay');
                logo.classList.remove('hide-logo');
            }
        });

        
    });
    
</script>