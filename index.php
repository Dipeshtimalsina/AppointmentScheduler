
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyAppointment | Healthcare Made Simple</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            scroll-behavior: smooth;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #172554;
            min-width: 190px;
            box-shadow: 0px 12px 30px rgba(0,0,0,0.2);
            z-index: 20;
            right: 0;
            border-radius: 12px;
            overflow: hidden;
        }

        .dropdown-content a {
            color: white;
            padding: 13px 16px;
            text-decoration: none;
            display: block;
            transition: 0.3s;
        }

        .dropdown-content a:hover {
            background-color: #2563eb;
        }

        .show {
            display: block !important;
        }

        .hero-bg {
            background:
                radial-gradient(circle at 85% 20%, rgba(59,130,246,0.15), transparent 30%),
                radial-gradient(circle at 10% 80%, rgba(96,165,250,0.12), transparent 30%),
                linear-gradient(135deg, #f8fbff, #eaf2ff);
        }

        .hero-card {
            background: linear-gradient(145deg, #172554, #1e40af);
        }

        .float-card {
            animation: float 4s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .main-button {
            transition: all 0.3s ease;
        }

        .main-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(37,99,235,0.25);
        }

        .service-card {
            transition: all 0.3s ease;
        }

        .service-card:hover {
            transform: translateY(-5px);
            border-color: #93c5fd;
            box-shadow: 0 12px 25px rgba(30,64,175,0.08);
        }

        @media (max-width: 640px) {
            .navbar-links {
                gap: 12px;
                font-size: 12px;
            }
        }
    </style>
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
</head>

<body class="bg-slate-50 min-h-screen">

    <!-- NAVIGATION BAR -->

    <nav class="bg-[#101d38] px-5 md:px-12 py-5 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-xl">

        <div class="flex items-center">
            <a href="/" class="text-xl md:text-2xl font-bold flex items-center tracking-tight">
                <div class="bg-blue-600 rounded-lg p-2 mr-3">
                    <i class="fa-solid fa-heart-pulse text-xl text-white"></i>
                </div>
                MyAppointment
            </a>
        </div>

        <div class="navbar-links flex items-center gap-3 md:gap-8">

            <a href="/" class="text-blue-300 font-semibold hover:text-white transition">
                Home
            </a>

            <div class="dropdown inline-block relative">

                <button onclick="toggleDropdown(event)" class="hover:text-blue-300 inline-flex items-center transition">
                    Login <i class="fa fa-caret-down ml-2"></i>
                </button>

                <div id="loginDropdown" class="dropdown-content absolute text-white pt-1 rounded-md" onclick="event.stopPropagation()">

                    <a href="/patients/login.php">
                        <i class="fa-solid fa-user mr-2"></i> Login as Patient
                    </a>

                    <a href="/doctor/login.php">
                        <i class="fa-solid fa-user-doctor mr-2"></i> Login as Doctor
                    </a>

                    <a href="/admin/login.php">
                        <i class="fa-solid fa-user-shield mr-2"></i> Login as Admin
                    </a>

                </div>
            </div>

            <a href="/patients/signup.php" class="hover:text-blue-300 transition">
                Register
            </a>

            <button onclick="redirectToBooking()" class="bg-blue-600 text-white py-2.5 px-4 md:px-6 rounded-lg font-semibold hover:bg-blue-500 transition shadow-lg main-button hidden sm:block">
                Book Appointment
                <i class="fa-solid fa-arrow-right ml-2"></i>
            </button>

        </div>
    </nav>


    <!-- HERO SECTION -->

    <section class="hero-bg min-h-screen flex items-center pt-28 pb-16 px-6 md:px-14 lg:px-24">

        <div class="max-w-7xl mx-auto w-full grid md:grid-cols-2 gap-14 items-center">

            <!-- LEFT CONTENT -->

            <div>

                <div class="inline-flex items-center gap-2 bg-blue-100 text-blue-700 px-4 py-2 rounded-full text-xs font-bold tracking-wider mb-7">
                    <i class="fa-solid fa-heart-pulse"></i>
                    YOUR HEALTH, OUR PRIORITY
                </div>

                <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-slate-900 leading-tight mb-6">
                    Healthcare made
                    <span class="text-blue-600">simpler.</span>
                    Appointments made
                    <span class="text-blue-600">easier.</span>
                </h1>

                <p class="text-slate-600 text-base md:text-lg leading-relaxed mb-9 max-w-lg">
                    Your healthcare journey starts here. Book appointments, connect with doctors, and manage your visits through one convenient platform.
                </p>

                <div class="flex flex-wrap gap-4">

                    <button onclick="redirectToBooking()" class="main-button bg-blue-600 text-white px-7 py-4 rounded-xl font-bold shadow-lg hover:bg-blue-700 transition">
                        Book an Appointment
                        <i class="fa-solid fa-arrow-right ml-3"></i>
                    </button>

                    <a href="/patients/signup.php" class="border-2 border-slate-300 text-slate-700 px-7 py-4 rounded-xl font-semibold hover:border-blue-500 hover:text-blue-600 transition">
                        Create Account
                    </a>

                </div>

                <div class="flex flex-wrap gap-6 mt-10 text-sm text-slate-500">

                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-blue-600"></i>
                        Easy Booking
                    </div>

                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-blue-600"></i>
                        Convenient Scheduling
                    </div>

                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-blue-600"></i>
                        Simple Management
                    </div>

                </div>

            </div>


            <!-- RIGHT VISUAL SECTION -->

            <div class="relative flex justify-center items-center">

                <div class="absolute w-72 h-72 md:w-96 md:h-96 bg-blue-200 rounded-full blur-3xl opacity-50"></div>

                <div class="hero-card relative w-full max-w-md rounded-3xl p-7 md:p-9 shadow-2xl text-white">

                    <div class="flex justify-between items-center mb-9">

                        <div>
                            <p class="text-blue-200 text-sm">Welcome to</p>
                            <h2 class="text-2xl font-bold">MyAppointment</h2>
                        </div>

                        <div class="bg-white/15 p-3 rounded-xl">
                            <i class="fa-solid fa-heart-pulse text-2xl"></i>
                        </div>

                    </div>

                    <div class="bg-white rounded-2xl p-6 text-slate-800 shadow-lg">

                        <div class="flex items-center justify-between mb-6">

                            <div>
                                <p class="text-slate-400 text-sm">Healthcare access</p>
                                <h3 class="text-xl font-bold">Made Convenient</h3>
                            </div>

                            <div class="bg-blue-100 text-blue-600 p-3 rounded-xl">
                                <i class="fa-solid fa-calendar-check text-2xl"></i>
                            </div>

                        </div>

                        <div class="space-y-4">

                            <div class="flex items-center gap-4 bg-blue-50 p-4 rounded-xl">
                                <div class="bg-blue-600 text-white p-3 rounded-lg">
                                    <i class="fa-solid fa-user-doctor text-xl"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold">Connect with Doctors</h4>
                                    <p class="text-xs text-slate-500">Access your healthcare professionals</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 bg-indigo-50 p-4 rounded-xl">
                                <div class="bg-indigo-600 text-white p-3 rounded-lg">
                                    <i class="fa-solid fa-clock text-xl"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold">Manage Appointments</h4>
                                    <p class="text-xs text-slate-500">Organize your visits conveniently</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 bg-sky-50 p-4 rounded-xl">
                                <div class="bg-sky-600 text-white p-3 rounded-lg">
                                    <i class="fa-solid fa-shield-heart text-xl"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold">Simple Experience</h4>
                                    <p class="text-xs text-slate-500">A convenient appointment platform</p>
                                </div>
                            </div>

                        </div>

                    </div>

                    <div class="mt-7 text-center text-blue-200 text-sm">
                        <i class="fa-solid fa-heart mr-2"></i>
                        Your health matters.
                    </div>

                </div>


                <!-- FLOATING CARD -->

                <div class="float-card absolute -bottom-7 -left-2 md:-left-10 bg-white shadow-xl rounded-2xl p-4 hidden sm:block">

                    <div class="flex items-center gap-3">

                        <div class="bg-green-100 text-green-600 rounded-xl p-3">
                            <i class="fa-solid fa-check-circle text-xl"></i>
                        </div>

                        <div>
                            <p class="font-bold text-slate-800 text-sm">Easy & Convenient</p>
                            <p class="text-xs text-slate-500">Appointment management</p>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- FEATURES SECTION -->

    <section class="bg-white py-20 px-6 md:px-14">

        <div class="max-w-7xl mx-auto">

            <div class="text-center max-w-2xl mx-auto mb-14">

                <p class="text-blue-600 font-bold text-sm tracking-widest mb-3">
                    WHY MYAPPOINTMENT
                </p>

                <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-4">
                    Everything you need in one place
                </h2>

                <p class="text-slate-500 leading-relaxed">
                    A simple and convenient way to organize your healthcare appointments and connect with medical professionals.
                </p>

            </div>


            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-7">

                <div class="service-card bg-slate-50 border border-slate-200 p-8 rounded-2xl">

                    <div class="w-14 h-14 bg-blue-100 text-blue-600 flex items-center justify-center rounded-xl mb-6">
                        <i class="fa-solid fa-calendar-plus text-2xl"></i>
                    </div>

                    <h3 class="text-xl font-bold text-slate-900 mb-3">
                        Easy Appointment Booking
                    </h3>

                    <p class="text-slate-500 leading-relaxed text-sm">
                        Book your appointments through a simple and convenient online process.
                    </p>

                </div>


                <div class="service-card bg-slate-50 border border-slate-200 p-8 rounded-2xl">

                    <div class="w-14 h-14 bg-indigo-100 text-indigo-600 flex items-center justify-center rounded-xl mb-6">
                        <i class="fa-solid fa-user-doctor text-2xl"></i>
                    </div>

                    <h3 class="text-xl font-bold text-slate-900 mb-3">
                        Doctor Management
                    </h3>

                    <p class="text-slate-500 leading-relaxed text-sm">
                        Connect with healthcare professionals and manage your consultation appointments.
                    </p>

                </div>


                <div class="service-card bg-slate-50 border border-slate-200 p-8 rounded-2xl">

                    <div class="w-14 h-14 bg-sky-100 text-sky-600 flex items-center justify-center rounded-xl mb-6">
                        <i class="fa-solid fa-clock text-2xl"></i>
                    </div>

                    <h3 class="text-xl font-bold text-slate-900 mb-3">
                        Convenient Scheduling
                    </h3>

                    <p class="text-slate-500 leading-relaxed text-sm">
                        Keep your appointments organized and manage your scheduled visits easily.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- CALL TO ACTION -->

    <section class="bg-[#101d38] py-16 px-6 text-center">

        <div class="max-w-3xl mx-auto">

            <div class="text-blue-400 text-3xl mb-5">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>

            <h2 class="text-3xl md:text-4xl font-extrabold text-white mb-5">
                Take the first step towards better healthcare.
            </h2>

            <p class="text-slate-300 mb-8 leading-relaxed">
                Make your healthcare appointments simpler and more convenient with MyAppointment.
            </p>

            <button onclick="redirectToBooking()" class="main-button bg-blue-600 text-white py-4 px-9 rounded-xl font-bold hover:bg-blue-500 shadow-lg">
                Book Your Appointment
                <i class="fa-solid fa-arrow-right ml-2"></i>
            </button>

        </div>

    </section>


    <!-- FOOTER -->

    <footer class="bg-[#0b1429] text-slate-400 py-7 px-6">

        <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-4">

            <div class="flex items-center text-white font-bold text-lg">
                <i class="fa-solid fa-heart-pulse text-blue-500 mr-2"></i>
                MyAppointment
            </div>

            <p class="text-sm text-center">
                &copy; <?php echo date("Y"); ?> MyAppointment. All Rights Reserved.
            </p>

            <p class="text-xs">
                Your health, our priority.
            </p>

        </div>

    </footer>


    <!-- JAVASCRIPT -->

    <script>

        function redirectToBooking() {
            window.location.href = "/patients/login.php";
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
