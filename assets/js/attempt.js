const form = document.getElementById("quiz");
const pages = [...form.querySelectorAll(".q")];
const nav = [...form.querySelectorAll(".navq button")];
const end = Date.now() + Number(form.dataset.left) * 1000;
let current = 0;

function show(i) {
  current = Math.max(0, Math.min(pages.length - 1, i));
  pages.forEach((p, n) => p.classList.toggle("on", n === current));
  nav.forEach((b, n) => {
    b.classList.toggle("here", n === current);
    b.classList.toggle("done", !!pages[n].querySelector("input:checked"));
  });
  document.getElementById("prev").disabled = current === 0;
  document.getElementById("next").disabled = current === pages.length - 1;
}

nav.forEach((b, n) => b.onclick = () => show(n));
document.getElementById("prev").onclick = () => show(current - 1);
document.getElementById("next").onclick = () => show(current + 1);

// Save after every choice, so a refresh loses nothing
form.addEventListener("change", async () => {
  show(current);
  const data = new FormData(form);
  data.append("ajax", "1");
  const status = document.getElementById("status");
  try {
    const res = await fetch("attempt.php", { method: "POST", body: data });
    status.textContent = res.ok ? "Saved" : "Not saved. Reload the page.";
  } catch {
    status.textContent = "Not saved. Check your connection.";
  }
});

document.getElementById("finish").onclick = event => {
  if (!confirm("Submit your quiz? You cannot change answers after this.")) event.preventDefault();
};

function tick() {
  const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
  document.getElementById("timer").textContent =
    String(Math.floor(left / 60)).padStart(2, "0") + ":" + String(left % 60).padStart(2, "0");
  if (left === 0) {
    clearInterval(timer);
    form.submit();
  }
}
const timer = setInterval(tick, 250);
show(0);
tick();
