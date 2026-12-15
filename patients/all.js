

function redirectToBooking() {
    
    const isLoggedIn = localStorage.getItem("loggedIn");

    if (isLoggedIn === "true") {
        window.location.href = "appoint.php"; 
    } else {
        window.location.href = "login.php"; 
    }
}

function loginUser(event) {
    event.preventDefault();
    sessionStorage.setItem("userLoggedIn", "true");
    window.location.href = "appoint.php"; 
}

function signUpUser(event) {
    event.preventDefault();
    alert("Signup successful! Please log in.");
    window.location.href = "login.php";
}
// signup

$(document).ready(function () {
    // Form validation before submission
    $('#signupForm').on('submit', function (e) {
        let valid = true;

        // Name validation
        if ($('#name').val().trim() === '') {
            $('#nameError').removeClass('hidden');
            valid = false;
        } else {
            $('#nameError').addClass('hidden');
        }

        // Email validation
        if (!$('#email').val().match(/^[^@\s]+@[^@\s]+\.[^@\s]+$/)) {
            $('#emailError').removeClass('hidden');
            valid = false;
        } else {
            $('#emailError').addClass('hidden');
        }

        // Phone number validation (must be exactly 10 digits)
        if (!$('#phone').val().match(/^\d{10}$/)) {
            $('#phoneError').removeClass('hidden');
            valid = false;
        } else {
            $('#phoneError').addClass('hidden');
        }

        // Password validation (min 6 chars, at least one special character)
        if (!$('#password').val().match(/^(?=.*[!@#%_])[A-Za-z0-9!@#%_]{6,}$/)) {
            $('#passwordError').removeClass('hidden');
            valid = false;
        } else {
            $('#passwordError').addClass('hidden');
        }

        if (!valid) {
            e.preventDefault(); // Stop form submission if validation fails
        }
    });
});
