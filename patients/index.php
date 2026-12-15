<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook - Clinic Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #2d7b71;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            right: 0;
        }

        .dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        .dropdown-content a:hover {
            background-color: #3a9688;
        }

        .show {
            display: block !important;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-teal-100 to-white min-h-screen">
    <nav class="bg-teal-700 p-4 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-md">
        <div class="flex items-center">
            <a href="#" class="text-xl font-bold mr-4 flex items-center">
                <i class="fa-solid fa-briefcase-medical text-2xl mr-2"></i> MediBook
            </a>
        </div>
        <div>
            <a href="index.php" class="mr-4 hover:text-teal-200">Home</a>
            <div class="dropdown inline-block relative">
                <button onclick="toggleDropdown(event)" class="mr-4 hover:text-teal-200 inline-flex items-center">
                    Login <i class="fa fa-caret-down ml-1"></i>
                </button>
                <div id="loginDropdown" class="dropdown-content absolute text-white pt-1 rounded-md" onclick="event.stopPropagation()">
                    <a href="/project_appointment/patients/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap rounded-t-md">Login as Patient</a>
                    <a href="/project_appointment/doctor/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap">Login as Doctor</a>
                    <a href="/project_appointment/admin/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap rounded-b-md">Login as Admin</a>
                </div>
            </div>
            <a href="signup.php" class="mr-4 hover:text-teal-200">Register</a>
            <button onclick="redirectToBooking()" class="bg-white text-teal-700 py-2 px-4 rounded-md font-semibold hover:bg-teal-100 transition">
                Book Appointment
            </button>
        </div>
    </nav>

    <div class="flex justify-center items-center min-h-screen">
        <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md text-center mt-16">
            <h1 class="text-3xl font-extrabold text-teal-700 mb-4">Welcome to MediBook</h1>
            <p class="text-gray-700 mb-6">Book your appointment easily with our system.</p>
            <button onclick="redirectToBooking()" class="w-full bg-teal-700 text-white py-3 rounded-lg font-semibold hover:bg-teal-800 transition">
                Book Your Appointment
            </button>
        </div>
    </div>

    <script>
        function redirectToBooking() {
            window.location.href = "login.php";
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            document.getElementById("loginDropdown").classList.toggle("show");
        }

        window.onclick = function(event) {
            if (!event.target.matches('.dropdown button')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
    </script>
</body>
</html>
