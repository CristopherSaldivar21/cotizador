// Por ahora, no es obligatorio, pero aquí podrías poner animaciones globales o lógica JS modular.
// Ejemplo: animación de entrada de las cards.
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".card").forEach((card, i) => {
    card.style.opacity = 0;
    card.style.transform = "translateY(40px)";
    setTimeout(() => {
      card.style.transition = "all 0.5s cubic-bezier(.8,-0.5,.2,1.5)";
      card.style.opacity = 1;
      card.style.transform = "none";
    }, 150 + i * 120);
  });
});
