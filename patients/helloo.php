fetch(`fetch_booked_slots.php?doctor=${doctor}&date=${date}`)
    .then(response => response.json())
    .then(bookedSlots => {
        console.log("Booked slots from server:", bookedSlots); // Debugging step

        // Normalize all to uppercase just to be safe (AM/PM casing)
        bookedSlots = bookedSlots.map(time => time.toUpperCase());

        console.log("Normalized booked slots:", bookedSlots); // Debugging step

        // Create buttons for available slots
        timeSlots.forEach(time => {
            const button = document.createElement("button");
            button.textContent = time;
            button.type = "button";
            
            // Check if the time slot is booked
            const isBooked = bookedSlots.includes(time.toUpperCase());

            button.className = isBooked
                ? "px-4 py-2 bg-gray-600 text-white rounded-lg text-sm cursor-not-allowed"
                : "px-4 py-2 bg-black text-white rounded-lg text-sm hover:bg-gray-800 transition";
            button.disabled = isBooked;

            if (!isBooked) {
                button.onclick = function () {
                    document.getElementById("selected_time").value = time;
                    document.querySelectorAll("#available_times button").forEach(btn => btn.classList.remove("bg-green-500"));
                    this.classList.add("bg-green-500");
                };
            }

            availableTimesDiv.appendChild(button);
        });
    })
    .catch(error => console.error("Error fetching booked slots:", error));
