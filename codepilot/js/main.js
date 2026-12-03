const userTrigger = document.getElementById('user-menu-trigger');
const userDropdown = document.getElementById('user-dropdown');

if (userTrigger && userDropdown) {
    userTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown.classList.toggle('active');
    });
}

async function globalLogout() {
    try {
        const response = await fetch("php/auth/logout.php", {
            method: "POST",
            credentials: "include"
        });
        const data = await response.json();
        if (data.success) {
            window.location.href = "index.php";
        }
    } catch (e) { console.log(e); }
}

const themeToggleBtn = document.getElementById("theme-toggle");
if (themeToggleBtn) {
    themeToggleBtn.addEventListener("click", () => {
        const isDark = document.documentElement.getAttribute("data-theme") === "dark";
        if (isDark) {
            document.documentElement.removeAttribute("data-theme");
            localStorage.setItem("theme", "light");
        } else {
            document.documentElement.setAttribute("data-theme", "dark");
            localStorage.setItem("theme", "dark");
        }
    });
}

const burgerBtn = document.getElementById("burger-btn");
const mobileMenu = document.getElementById("mobile-menu");

if (burgerBtn && mobileMenu) {
    burgerBtn.addEventListener("click", () => {
        mobileMenu.classList.toggle("active");
    });
}

document.addEventListener("click", (e) => {
    if (userDropdown && !e.target.closest('#user-menu-trigger')) {
        userDropdown.classList.remove('active');
    }
    if (mobileMenu && burgerBtn && !burgerBtn.contains(e.target) && !mobileMenu.contains(e.target)) {
        mobileMenu.classList.remove("active");
    }
});