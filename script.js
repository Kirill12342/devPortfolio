const siteHeader = document.getElementById("siteHeader");
const menuToggle = document.getElementById("menuToggle");
const mainNav = document.getElementById("mainNav");

const toggleHeaderState = () => {
    siteHeader.classList.toggle("scrolled", window.scrollY > 16);
};

toggleHeaderState();
window.addEventListener("scroll", toggleHeaderState);

menuToggle.addEventListener("click", () => {
    const isOpen = mainNav.classList.toggle("open");
    menuToggle.setAttribute("aria-expanded", String(isOpen));
});

mainNav.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
        mainNav.classList.remove("open");
        menuToggle.setAttribute("aria-expanded", "false");
    });
});

const fades = document.querySelectorAll(".fade");
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add("visible");
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.2 });

fades.forEach((item) => observer.observe(item));

const thumbs = document.querySelectorAll(".project-thumb");
thumbs.forEach((thumb) => {
    const image = thumb.querySelector("img");
    if (!image) return;

    if (image.complete) {
        thumb.classList.add("loaded");
        return;
    }

    image.addEventListener("load", () => {
        thumb.classList.add("loaded");
    });

    image.addEventListener("error", () => {
        thumb.classList.add("loaded");
        thumb.style.background = "#1f2e4d";
    });
});
