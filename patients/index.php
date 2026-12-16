
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> MyAppointment </title>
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
            background-color: #164e50;
            min-width: 180px;
            box-shadow: 0px 10px 25px rgba(0,0,0,0.18);
            z-index: 1;
            right: 0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 12px;
        }

        .dropdown-content a {
            color: white;
            padding: 13px 16px;
            text-decoration: none;
            display: block;
            font-size: 14px;
            transition: background-color 0.2s ease;
        }

        .dropdown-content a:hover {
            background-color: #287d78;
        }

        .show {
            display: block !important;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-100 via-teal-50 to-white min-h-screen">

    <nav class="bg-[#164e50] px-8 py-5 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-lg">

        <div class="flex items-center">
            <a href="#" class="text-2xl font-bold mr-4 flex items-center tracking-tight">
                <i class="fa-solid fa-briefcase-medical text-2xl mr-3 text-teal-300"></i>
                MyAppointment
            </a>
        </div>

        <div class="flex items-center gap-7">

            <a href="index.php" class="hover:text-teal-300 transition font-medium">Home</a>

            <div class="dropdown inline-block relative">
                <button onclick="toggleDropdown(event)" class="hover:text-teal-300 inline-flex items-center font-medium transition">
                    Login <i class="fa fa-caret-down ml-2"></i>
                </button>

                <div id="loginDropdown" class="dropdown-content absolute text-white pt-1 rounded-md" onclick="event.stopPropagation()">
                    <a href="/patients/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap rounded-t-md">Login as Patient</a>
                    <a href="/doctor/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap">Login as Doctor</a>
                    <a href="/admin/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap rounded-b-md">Login as Admin</a>
                </div>
            </div>

            <a href="signup.php" class="hover:text-teal-300 transition font-medium">Register</a>

            <button onclick="redirectToBooking()" class="bg-white text-[#164e50] py-2.5 px-6 rounded-lg font-semibold hover:bg-teal-100 transition shadow-md">
                Book Appointment <i class="fa-solid fa-arrow-right ml-2"></i>
            </button>

        </div>
    </nav>

    <div class="flex justify-center items-center min-h-screen px-5">

        <div class="bg-white p-12 rounded-2xl shadow-xl w-full max-w-lg text-center mt-20 border border-teal-100">

            <div class="w-16 h-16 bg-teal-50 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fa-solid fa-calendar-check text-3xl text-teal-700"></i>
            </div>

            <h1 class="text-3xl font-extrabold text-[#164e50] mb-4">
                Welcome to MyAppointment
            </h1>

            <p class="text-gray-500 mb-8 leading-relaxed">
                Book your appointment easily with our system.
                Your health and convenience are our priority.
            </p>

            <button onclick="redirectToBooking()" class="w-full bg-[#164e50] text-white py-3.5 rounded-lg font-semibold hover:bg-teal-800 transition shadow-md">
                Book Your Appointment
                <i class="fa-solid fa-arrow-right ml-2"></i>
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
