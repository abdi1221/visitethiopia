/**
 * Visit Ethiopia - Public Website JavaScript
 * File: assets/js/script.js
 */

document.addEventListener('DOMContentLoaded', function () {
  // Auto-calculate total price on the booking form
  const packageSelect = document.getElementById('bookingPackage');
  const peopleInput = document.getElementById('bookingPeople');
  const unitPriceEl = document.getElementById('bookingUnitPrice');
  const totalPriceEl = document.getElementById('bookingTotalPrice');

  if (packageSelect && peopleInput && totalPriceEl) {
    const currency = totalPriceEl.getAttribute('data-currency') || '$';

    const updateBookingSummary = function () {
      const selected = packageSelect.options[packageSelect.selectedIndex];
      const price = parseFloat(selected ? selected.getAttribute('data-price') : '0') || 0;
      const people = Math.max(1, parseInt(peopleInput.value, 10) || 1);
      const total = price * people;

      if (unitPriceEl) {
        unitPriceEl.textContent = currency + price.toFixed(2);
      }
      totalPriceEl.textContent = currency + total.toFixed(2);
    };

    packageSelect.addEventListener('change', updateBookingSummary);
    peopleInput.addEventListener('input', updateBookingSummary);
    updateBookingSummary();
  }
});
