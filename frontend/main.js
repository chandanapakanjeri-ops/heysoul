
    // ---- Function 1: Toggle the mobile menu ----
    // Runs when the hamburger button is clicked
    function toggleMenu() {
      var menu = document.getElementById("mobileMenu");
      menu.classList.toggle("open"); // adds or removes the "open" class
    }

    // ---- Function 2: Count-up animation for the statistics ----
    // Makes the number count up from 0 to 50,000
    function animateCounter() {
      var counterElement = document.getElementById("profileCount");

      if (counterElement === null) return; // safety check

      var finalNumber   = 50000;
      var currentNumber = 0;
      var step          = 800;

      var timer = setInterval(function () {
        currentNumber += step;
        counterElement.textContent = currentNumber.toLocaleString() + "+";

        if (currentNumber >= finalNumber) {
          counterElement.textContent = "50,000+";
          clearInterval(timer); // stop counting
        }
      }, 25);
    }

    // ---- Runs automatically when the page loads ----
    window.onload = function () {
      animateCounter();
    };

