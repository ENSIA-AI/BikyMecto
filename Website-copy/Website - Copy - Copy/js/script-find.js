document.addEventListener("DOMContentLoaded", () => {
  // select all text elements automatically
  const elements = document.querySelectorAll("h1, h2, h3, p");

  // add 'reveal' class automatically
  elements.forEach((el, i) => {
    el.classList.add("reveal");
    el.style.transitionDelay = (i * 0.05) + "s"; // optional stagger effect
  });

  // IntersectionObserver to detect scroll
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("show");
      }
    });
  }, { threshold: 0.1 });

  elements.forEach(el => observer.observe(el));
});
