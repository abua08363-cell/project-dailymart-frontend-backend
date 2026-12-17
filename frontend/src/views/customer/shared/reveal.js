const observers = new WeakMap();

export const vReveal = {
  mounted(element, binding) {
    const delay = Number(binding.value) || 0;
    const show = () => {
      element.style.opacity = "1";
      element.style.transform = "translateY(0)";
    };

    if (
      typeof IntersectionObserver === "undefined" ||
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
      show();
      return;
    }

    element.style.opacity = "0";
    element.style.transform = "translateY(24px)";
    element.style.transition = "opacity 600ms ease, transform 600ms ease";
    element.style.transitionDelay = `${delay}ms`;

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          show();
          observer.unobserve(element);
        }
      },
      { threshold: 0.1 },
    );

    observers.set(element, observer);
    observer.observe(element);
  },

  unmounted(element) {
    observers.get(element)?.disconnect();
    observers.delete(element);
  },
};
