/* Admin console extras — small, dependency free */
(function () {
  'use strict';
  // Animate occupancy bars in on load
  const bars = document.querySelectorAll('.occ-row__fill');
  bars.forEach((b) => {
    const target = b.style.width;
    b.style.width = '0%';
    requestAnimationFrame(() => setTimeout(() => { b.style.width = target; }, 60));
  });
})();
