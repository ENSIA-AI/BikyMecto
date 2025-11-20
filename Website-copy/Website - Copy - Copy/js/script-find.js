document.addEventListener("DOMContentLoaded", () => {
  // Select only meaningful elements (not every single element on the page)
  const elements = document.querySelectorAll(
    "h1, h2, h3, p, button, img, .card, .ride-card, form, .section"
  );

  // Add initial 'reveal' class
  elements.forEach((el, i) => {
    el.classList.add("reveal");
    el.style.transitionDelay = (i * 0.015) + "s"; // faster stagger effect
  });

  // Faster triggering IntersectionObserver
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("show");
        observer.unobserve(entry.target); // stop observing once shown → faster
      }
    });
  }, { threshold: 0.1 }); // slightly higher threshold = quicker reveal

  elements.forEach(el => observer.observe(el));
});

